<?php

declare(strict_types=1);

namespace Newsman\Sdk;

use Newsman\Sdk\Exception\InvalidArgumentException;
use Newsman\Sdk\RateLimit\RateLimiterInterface;

/**
 * Immutable settings of a client: the authorization token, the API endpoint and the timeouts.
 */
final class Config
{
    public const DEFAULT_ENDPOINT = 'https://api.newsman.app/v2/';
    public const DEFAULT_TIMEOUT = 30.0;
    public const DEFAULT_CONNECT_TIMEOUT = 10.0;
    public const DEFAULT_MAX_RETRIES = 2;
    public const DEFAULT_RETRY_DELAY = 0.5;

    private string $token;

    private string $endpoint = self::DEFAULT_ENDPOINT;

    private float $timeout = self::DEFAULT_TIMEOUT;

    private float $connectTimeout = self::DEFAULT_CONNECT_TIMEOUT;

    private string $userAgentSuffix = '';

    private bool $textProtection = true;

    private int $maxRetries = self::DEFAULT_MAX_RETRIES;

    private float $retryDelay = self::DEFAULT_RETRY_DELAY;

    private bool $waitOnRateLimit = false;

    private ?RateLimiterInterface $rateLimiter = null;

    /**
     * @param string $token The authorization token from Account > API: "<user_id>-<api_key>"
     */
    public function __construct(
        #[\SensitiveParameter]
        string $token
    ) {
        $token = trim($token);
        if (1 !== preg_match('/^\d+-[A-Za-z0-9]+$/D', $token)) {
            throw new InvalidArgumentException(
                'The NewsMAN authorization token must be the numeric user id and the API key joined by a dash: "<user_id>-<api_key>".'
            );
        }

        $this->token = $token;
    }

    /**
     * @param string $token The authorization token from Account > API: "<user_id>-<api_key>"
     */
    public static function fromToken(
        #[\SensitiveParameter]
        string $token
    ): self {
        return new self($token);
    }

    /**
     * @param int|string $userId The numeric user id of the account
     * @param string     $apiKey The API key of the account
     */
    public static function fromCredentials(
        $userId,
        #[\SensitiveParameter]
        string $apiKey
    ): self {
        return new self(trim((string) $userId) . '-' . trim($apiKey));
    }

    public function getToken(): string
    {
        return $this->token;
    }

    /**
     * The numeric user id, the part of the token before the dash.
     */
    public function getUserId(): string
    {
        return substr($this->token, 0, (int) strpos($this->token, '-'));
    }

    public function getEndpoint(): string
    {
        return $this->endpoint;
    }

    public function getTimeout(): float
    {
        return $this->timeout;
    }

    public function getConnectTimeout(): float
    {
        return $this->connectTimeout;
    }

    public function getUserAgentSuffix(): string
    {
        return $this->userAgentSuffix;
    }

    public function getUserAgent(): string
    {
        $userAgent = 'newsman-sdk-php/' . Version::VERSION . ' php/' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;

        return '' === $this->userAgentSuffix ? $userAgent : $userAgent . ' ' . $this->userAgentSuffix;
    }

    /**
     * Sets the API base URL, for example the "api_endpoint" value an OAuth exchange returned.
     *
     * The URL must use https. Plain http is accepted for a loopback host only.
     */
    public function withEndpoint(string $endpoint): self
    {
        $endpoint = trim($endpoint);
        $parts = parse_url($endpoint);
        $scheme = is_array($parts) && isset($parts['scheme']) ? strtolower($parts['scheme']) : '';
        $host = is_array($parts) && isset($parts['host']) ? strtolower($parts['host']) : '';

        if ('' === $host || !in_array($scheme, ['https', 'http'], true)) {
            throw new InvalidArgumentException('The NewsMAN API endpoint must be an absolute https URL.');
        }
        if ('http' === $scheme && !in_array($host, ['localhost', '127.0.0.1', '[::1]'], true)) {
            throw new InvalidArgumentException(
                'The NewsMAN API endpoint must use https: the authorization token would travel unencrypted over http.'
            );
        }
        if (isset($parts['user']) || isset($parts['query']) || isset($parts['fragment'])) {
            throw new InvalidArgumentException(
                'The NewsMAN API endpoint must not carry credentials, a query string or a fragment.'
            );
        }

        $clone = clone $this;
        $clone->endpoint = rtrim($endpoint, '/') . '/';

        return $clone;
    }

    /**
     * Sets how long, in seconds, one API call may take in total.
     */
    public function withTimeout(float $seconds): self
    {
        if ($seconds <= 0) {
            throw new InvalidArgumentException('The timeout must be greater than zero.');
        }

        $clone = clone $this;
        $clone->timeout = $seconds;

        return $clone;
    }

    /**
     * Sets how long, in seconds, connecting to the API may take.
     */
    public function withConnectTimeout(float $seconds): self
    {
        if ($seconds <= 0) {
            throw new InvalidArgumentException('The connect timeout must be greater than zero.');
        }

        $clone = clone $this;
        $clone->connectTimeout = $seconds;

        return $clone;
    }

    /**
     * Adds the name and version of the calling application to the User-Agent, for example "MyShop/2.1".
     */
    public function withUserAgentSuffix(string $suffix): self
    {
        $suffix = trim($suffix);
        if (1 === preg_match('/[\x00-\x1F\x7F]/', $suffix)) {
            throw new InvalidArgumentException('The User-Agent suffix must not contain control characters.');
        }

        $clone = clone $this;
        $clone->userAgentSuffix = $suffix;

        return $clone;
    }

    /**
     * Whether text values that NewsMAN would turn into a number, a boolean or null are protected.
     */
    public function hasTextProtection(): bool
    {
        return $this->textProtection;
    }

    /**
     * Switches the protection of text values on or off. It is on by default.
     *
     * NewsMAN passes every scalar parameter through a JSON decode step: sent as they are, the last
     * name "1e3" is stored as 1000 and the name "null" as nothing. With the protection on, such a
     * value is sent in a form that survives the step, for the parameters the API types as text only.
     */
    public function withTextProtection(bool $enabled): self
    {
        $clone = clone $this;
        $clone->textProtection = $enabled;

        return $clone;
    }

    public function getMaxRetries(): int
    {
        return $this->maxRetries;
    }

    /**
     * Sets how many times a failed call is tried again. The default is 2; 0 switches retries off.
     *
     * Only failures that are safe to repeat are retried: for an operation that reads (GET), a
     * network failure, NewsMAN's internal error (code 500) or a 5xx answer; for an operation that
     * writes, only a failure to connect, when nothing was sent.
     */
    public function withMaxRetries(int $maxRetries): self
    {
        if ($maxRetries < 0) {
            throw new InvalidArgumentException('The number of retries cannot be negative.');
        }

        $clone = clone $this;
        $clone->maxRetries = $maxRetries;

        return $clone;
    }

    public function getRetryDelay(): float
    {
        return $this->retryDelay;
    }

    /**
     * Sets the wait, in seconds, before the first retry. It doubles with every further retry.
     */
    public function withRetryDelay(float $seconds): self
    {
        if ($seconds < 0) {
            throw new InvalidArgumentException('The retry delay cannot be negative.');
        }

        $clone = clone $this;
        $clone->retryDelay = $seconds;

        return $clone;
    }

    public function isWaitingOnRateLimit(): bool
    {
        return $this->waitOnRateLimit;
    }

    /**
     * When the account-wide rate limit is hit (code 15), wait until NewsMAN accepts calls again
     * (about a minute) and try once more, instead of failing. Off by default: meant for command
     * line jobs, not for web requests. A limit of one method is never waited for.
     */
    public function withWaitOnRateLimit(bool $wait = true): self
    {
        $clone = clone $this;
        $clone->waitOnRateLimit = $wait;

        return $clone;
    }

    public function getRateLimiter(): ?RateLimiterInterface
    {
        return $this->rateLimiter;
    }

    /**
     * Sets a client-side rate limiter that paces the calls so that NewsMAN's limits are not hit.
     * None by default. See Newsman\Sdk\RateLimit\InMemoryRateLimiter.
     */
    public function withRateLimiter(?RateLimiterInterface $rateLimiter): self
    {
        $clone = clone $this;
        $clone->rateLimiter = $rateLimiter;

        return $clone;
    }

    /**
     * Keeps the token out of var_dump() and of debugging tools.
     *
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return [
            'token' => $this->getUserId() . '-***',
            'endpoint' => $this->endpoint,
            'timeout' => $this->timeout,
            'connectTimeout' => $this->connectTimeout,
            'userAgentSuffix' => $this->userAgentSuffix,
            'textProtection' => $this->textProtection,
            'maxRetries' => $this->maxRetries,
            'retryDelay' => $this->retryDelay,
            'waitOnRateLimit' => $this->waitOnRateLimit,
            'rateLimiter' => null === $this->rateLimiter ? null : get_class($this->rateLimiter),
        ];
    }
}
