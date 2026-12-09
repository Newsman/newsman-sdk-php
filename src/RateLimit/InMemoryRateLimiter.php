<?php

declare(strict_types=1);

namespace Newsman\Sdk\RateLimit;

use Newsman\Sdk\Exception\InvalidArgumentException;
use Newsman\Sdk\Exception\RateLimitException;
use Newsman\Sdk\Operations;

/**
 * A rate limiter that lives in the memory of the current PHP process.
 *
 * It knows the account limit and the per-method limits of the NewsMAN spec and waits before a
 * call that would pass one of them. It suits a long-running job that makes all the calls of the
 * account. It knows nothing of the calls other processes make: give it a share below 1 when
 * the account is used from several places.
 *
 *     $config = $config->withRateLimiter(new InMemoryRateLimiter(0.8));
 */
final class InMemoryRateLimiter implements RateLimiterInterface
{
    private float $share;

    private float $maxWait;

    /** @var \Closure(): float */
    private \Closure $clock;

    /** @var \Closure(float): void */
    private \Closure $sleeper;

    /** @var array<string, array<int, float>> Bucket => times of the calls inside the window */
    private array $calls = [];

    /**
     * @param float                        $share   The part of every limit this process may use, above 0 and up to 1
     * @param float                        $maxWait The longest wait, in seconds, before one call; a longer one throws
     * @param (callable(): float)|null     $clock   Returns the current time in seconds (for tests)
     * @param (callable(float): void)|null $sleeper Waits the given number of seconds (for tests)
     */
    public function __construct(float $share = 1.0, float $maxWait = 120.0, ?callable $clock = null, ?callable $sleeper = null)
    {
        if ($share <= 0 || $share > 1) {
            throw new InvalidArgumentException('The share of the rate limits must be above 0 and at most 1.');
        }
        if ($maxWait < 0) {
            throw new InvalidArgumentException('The longest wait cannot be negative.');
        }

        $this->share = $share;
        $this->maxWait = $maxWait;
        $this->clock = null !== $clock
            ? \Closure::fromCallable($clock)
            : static function (): float {
                return microtime(true);
            };
        $this->sleeper = null !== $sleeper
            ? \Closure::fromCallable($sleeper)
            : static function (float $seconds): void {
                usleep((int) round($seconds * 1000000));
            };
    }

    public function acquire(string $operation): void
    {
        $limit = Operations::rateLimit($operation);
        if (null === $limit) {
            return;
        }

        $bucket = $limit['bucket'];
        $allowed = max(1, (int) floor($limit['calls'] * $this->share));
        $window = (float) $limit['seconds'];
        $now = ($this->clock)();

        $calls = $this->prune($this->calls[$bucket] ?? [], $now - $window);

        if (count($calls) >= $allowed) {
            // The oldest call that still has to leave the window before one more fits.
            $wait = $calls[count($calls) - $allowed] + $window - $now;
            if ($wait > $this->maxWait) {
                $this->calls[$bucket] = $calls;

                throw new RateLimitException(
                    sprintf(
                        'Client-side rate limit: %s allows %d calls per %d seconds here; the next call is possible in %d seconds.',
                        'account' === $bucket ? 'the account' : $operation,
                        $allowed,
                        $limit['seconds'],
                        (int) ceil($wait)
                    ),
                    RateLimitException::CODE_RATE_LIMIT,
                    $operation,
                    0
                );
            }
            if ($wait > 0) {
                ($this->sleeper)($wait);
            }
            $now = max($now + max($wait, 0.0), ($this->clock)());
            $calls = $this->prune($calls, $now - $window);
        }

        $calls[] = $now;
        $this->calls[$bucket] = $calls;
    }

    /**
     * @param array<int, float> $calls
     *
     * @return array<int, float>
     */
    private function prune(array $calls, float $olderThan): array
    {
        $kept = [];
        foreach ($calls as $time) {
            if ($time > $olderThan) {
                $kept[] = $time;
            }
        }

        return $kept;
    }
}
