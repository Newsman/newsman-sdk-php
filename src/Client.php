<?php

declare(strict_types=1);

namespace Newsman\Sdk;

use Newsman\Sdk\Api\ApiAccessors;
use Newsman\Sdk\Exception\ApiException;
use Newsman\Sdk\Exception\InvalidArgumentException;
use Newsman\Sdk\Exception\InvalidResponseException;
use Newsman\Sdk\Exception\NewsmanException;
use Newsman\Sdk\Exception\RateLimitException;
use Newsman\Sdk\Exception\ServerException;
use Newsman\Sdk\Exception\TransportException;
use Newsman\Sdk\Http\CurlTransport;
use Newsman\Sdk\Http\Request;
use Newsman\Sdk\Http\Response;
use Newsman\Sdk\Http\TransportInterface;
use Newsman\Sdk\Internal\ParamEncoder;
use Newsman\Sdk\Pagination\Paging;

/**
 * The NewsMAN API V2 client.
 *
 *     $newsman = Client::create('<user_id>-<api_key>');
 *     $lists = $newsman->list()->all();
 *     $count = $newsman->call('list.count', ['list_id' => 1000]);
 */
class Client
{
    use ApiAccessors;

    /**
     * A GET operation whose query string would be longer than this many bytes is sent as POST with
     * a JSON body, which NewsMAN accepts for every GET operation.
     */
    public const MAX_QUERY_STRING_LENGTH = 4096;

    /** Seconds NewsMAN refuses an account after its rate limit was hit, plus a margin. */
    private const RATE_LIMIT_WAIT = 61.0;

    private const FORMAT_JSON = 'json';
    private const FORMAT_CSV = 'csv';

    private Config $config;

    private TransportInterface $transport;

    /** @var (\Closure(string, string, array<string, mixed>): mixed)|null The log() method of the logger */
    private ?\Closure $logger = null;

    /** @var (\Closure(float): void)|null */
    private ?\Closure $sleeper = null;

    /**
     * @param object|null $logger A PSR-3 logger (Psr\Log\LoggerInterface), or any object with the
     *                            same log($level, $message, array $context) method
     */
    public function __construct(Config $config, ?TransportInterface $transport = null, ?object $logger = null)
    {
        if (null !== $logger) {
            $log = [$logger, 'log'];
            if (!is_callable($log)) {
                throw new InvalidArgumentException(
                    'The logger must have a public log($level, $message, array $context) method.'
                );
            }
            $this->logger = \Closure::fromCallable($log);
        }

        $this->config = $config;
        $this->transport = $transport ?? new CurlTransport();
    }

    /**
     * @param string $token The authorization token from Account > API: "<user_id>-<api_key>"
     */
    public static function create(
        #[\SensitiveParameter]
        string $token
    ): self {
        return new self(new Config($token));
    }

    public function getConfig(): Config
    {
        return $this->config;
    }

    public function getTransport(): TransportInterface
    {
        return $this->transport;
    }

    /**
     * Calls one API operation and returns its decoded result.
     *
     * The HTTP verb is the one NewsMAN documents for the operation: GET with the parameters in the
     * query string, or POST with a JSON body. An operation the SDK does not know yet is sent as POST.
     * Parameters whose value is null are sent, because NewsMAN requires some parameters even when
     * they are null.
     *
     * @param string               $operation The operation id, "namespace.method", for example "list.all"
     * @param array<string, mixed> $params    Parameter name => value
     *
     * @return mixed The decoded JSON result: an array, a string, a number, a boolean or null
     *
     * @throws ApiException             When NewsMAN refuses the call (see its subclasses)
     * @throws TransportException       When no HTTP response was received
     * @throws InvalidResponseException When the response is not one the API documents
     * @throws InvalidArgumentException When the operation id or the parameters cannot be sent
     */
    public function call(string $operation, array $params = [])
    {
        return $this->execute($operation, $params, self::FORMAT_JSON);
    }

    /**
     * Calls one API operation with the CSV output format and returns the CSV text.
     *
     * Only a few operations support it (see Operations::describe()); the others answer with
     * error code 405.
     *
     * @param string               $operation The operation id, for example "newsletter.all"
     * @param array<string, mixed> $params    Parameter name => value
     *
     * @throws ApiException             When NewsMAN refuses the call (see its subclasses)
     * @throws TransportException       When no HTTP response was received
     * @throws InvalidResponseException When the response is not one the API documents
     * @throws InvalidArgumentException When the operation id or the parameters cannot be sent
     */
    public function callCsv(string $operation, array $params = []): string
    {
        $result = $this->execute($operation, $params, self::FORMAT_CSV);

        return is_string($result) ? $result : '';
    }

    /**
     * Walks through all the results of a paged operation, one item at a time, fetching the pages
     * as they are needed.
     *
     *     foreach ($newsman->paginate('subscriber.search', ['list_id' => 1000, 'keywords' => '',
     *         'status' => 'subscribed', 'since' => null]) as $subscriber) { ... }
     *
     * The paging parameters (start, limit, count, before_timestamp and the like) are set by the
     * SDK; pass the other parameters of the operation.
     *
     * @param string               $operation One of the operations of Pagination\Paging::operations()
     * @param array<string, mixed> $params    The parameters of the operation, without the paging ones
     * @param int|null             $pageSize  Items fetched per call; null for the SDK's default
     *
     * @return \Generator<int, mixed>
     *
     * @throws InvalidArgumentException When the operation is not a paged one
     * @throws NewsmanException         When a call fails, while iterating
     */
    public function paginate(string $operation, array $params = [], ?int $pageSize = null): \Generator
    {
        return Paging::iterate($this, $operation, $params, $pageSize);
    }

    /**
     * Replaces the function that waits between retries. For tests.
     *
     * @internal
     *
     * @param callable(float): void $sleeper
     */
    public function setSleeper(callable $sleeper): void
    {
        $this->sleeper = \Closure::fromCallable($sleeper);
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return mixed
     */
    private function execute(string $operation, array $params, string $format)
    {
        $request = $this->buildRequest($operation, $params, $format);
        $limiter = $this->config->getRateLimiter();
        $retries = 0;
        $waitedOnRateLimit = false;

        while (true) {
            if (null !== $limiter) {
                $limiter->acquire($operation);
            }

            try {
                return $this->attempt($operation, $request, $format);
            } catch (NewsmanException $exception) {
                $delay = null;
                if ($exception instanceof RateLimitException) {
                    if (!$waitedOnRateLimit && $this->config->isWaitingOnRateLimit() && !$exception->isMethodLimit()) {
                        $waitedOnRateLimit = true;
                        $delay = self::RATE_LIMIT_WAIT;
                    }
                } elseif ($retries < $this->config->getMaxRetries() && $this->isRetryable($operation, $exception)) {
                    $delay = $this->config->getRetryDelay() * (2 ** $retries);
                    $delay += $delay * mt_rand(0, 250) / 1000;
                    ++$retries;
                }

                if (null === $delay) {
                    throw $exception;
                }

                $this->log('info', 'NewsMAN API call {operation} is tried again in {delay_ms} ms', [
                    'operation' => $operation,
                    'delay_ms' => (int) round($delay * 1000),
                    'retry' => $retries,
                ]);
                $this->sleep($delay);
            }
        }
    }

    /**
     * A failure is tried again only when repeating the call cannot do a thing twice.
     */
    private function isRetryable(string $operation, NewsmanException $exception): bool
    {
        $isRead = Operations::isRead($operation);

        if ($exception instanceof TransportException) {
            // 6: the host could not be resolved, 7: the connection could not be made. Nothing was sent.
            return $isRead || in_array($exception->getCode(), [6, 7], true);
        }
        if ($exception instanceof ServerException) {
            return $isRead;
        }
        if ($exception instanceof InvalidResponseException) {
            return $isRead && $exception->getHttpStatus() >= 500;
        }

        return false;
    }

    private function sleep(float $seconds): void
    {
        if (null !== $this->sleeper) {
            ($this->sleeper)($seconds);

            return;
        }

        usleep((int) round($seconds * 1000000));
    }

    /**
     * @return mixed
     */
    private function attempt(string $operation, Request $request, string $format)
    {
        $startedAt = microtime(true);
        $context = ['operation' => $operation, 'http_method' => $request->getMethod()];

        try {
            $response = $this->transport->send($request);
        } catch (TransportException $exception) {
            $this->log('error', 'NewsMAN API call {operation} got no response: {error}', $context + [
                'error' => $exception->getMessage(),
                'duration_ms' => $this->elapsedMs($startedAt),
            ]);

            throw $exception;
        }

        $context['http_status'] = $response->getStatusCode();

        try {
            $result = self::FORMAT_CSV === $format
                ? $this->readCsvResponse($operation, $response)
                : $this->decodeResponse($operation, $response);
        } catch (ApiException $exception) {
            $this->log('warning', 'NewsMAN API call {operation} failed with code {error_code}: {error}', $context + [
                'error_code' => $exception->getErrorCode(),
                'error' => $exception->getMessage(),
                'duration_ms' => $this->elapsedMs($startedAt),
            ]);

            throw $exception;
        } catch (NewsmanException $exception) {
            $this->log('error', 'NewsMAN API call {operation} returned an unexpected response: {error}', $context + [
                'error' => $exception->getMessage(),
                'duration_ms' => $this->elapsedMs($startedAt),
            ]);

            throw $exception;
        }

        $this->log('debug', 'NewsMAN API call {operation} succeeded', $context + [
            'duration_ms' => $this->elapsedMs($startedAt),
        ]);

        return $result;
    }

    /**
     * @param array<string, mixed> $params
     */
    private function buildRequest(string $operation, array $params, string $format): Request
    {
        if (1 !== preg_match('/^([a-z][a-z0-9]*)\.([A-Za-z][A-Za-z0-9_]*)$/D', $operation, $matches)) {
            throw new InvalidArgumentException(
                'The operation must be "namespace.method", for example "subscriber.saveSubscribe".'
            );
        }

        foreach (array_keys($params) as $name) {
            if (!is_string($name) || '' === $name) {
                throw new InvalidArgumentException(
                    sprintf('The parameters of %s must be an array of parameter name => value.', $operation)
                );
            }
        }

        if ($this->config->hasTextProtection()) {
            $params = ParamEncoder::protect($params, Operations::paramTypes($operation));
        }

        $url = $this->config->getEndpoint() . $matches[1] . '/' . $matches[2]
            . (self::FORMAT_CSV === $format ? '.csv' : '');
        $headers = [
            'Authorization' => 'Bearer ' . $this->config->getToken(),
            'Accept' => self::FORMAT_CSV === $format ? 'text/csv, application/json' : 'application/json',
            'User-Agent' => $this->config->getUserAgent(),
        ];

        if ('GET' === Operations::httpMethod($operation)) {
            $query = ParamEncoder::toQueryString($params);
            if (strlen($query) <= self::MAX_QUERY_STRING_LENGTH) {
                return new Request(
                    'GET',
                    '' === $query ? $url : $url . '?' . $query,
                    $headers,
                    '',
                    $this->config->getTimeout(),
                    $this->config->getConnectTimeout()
                );
            }
        }

        return new Request(
            'POST',
            $url,
            $headers + ['Content-Type' => 'application/json'],
            ParamEncoder::toJsonBody($params),
            $this->config->getTimeout(),
            $this->config->getConnectTimeout()
        );
    }

    /**
     * @return mixed
     */
    private function decodeResponse(string $operation, Response $response)
    {
        $status = $response->getStatusCode();
        $body = $response->getBody();

        try {
            $data = json_decode($body, true, 512, JSON_BIGINT_AS_STRING | JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new InvalidResponseException(
                sprintf('NewsMAN answered %s with HTTP %d and a body that is not JSON.', $operation, $status),
                $operation,
                $status,
                $body
            );
        }

        $this->throwIfErrorEnvelope($operation, $status, $data);

        if (200 !== $status) {
            throw new InvalidResponseException(
                sprintf('NewsMAN answered %s with HTTP %d and no error envelope.', $operation, $status),
                $operation,
                $status,
                $body
            );
        }

        return $data;
    }

    /**
     * A CSV call answers HTTP 200 with the file; errors still come as the JSON envelope.
     */
    private function readCsvResponse(string $operation, Response $response): string
    {
        $status = $response->getStatusCode();
        $body = $response->getBody();

        if (200 === $status && false === stripos((string) $response->getHeader('Content-Type'), 'json')) {
            return $body;
        }

        $data = json_decode($body, true);
        $this->throwIfErrorEnvelope($operation, $status, $data);

        throw new InvalidResponseException(
            sprintf('NewsMAN answered %s with HTTP %d and no CSV.', $operation, $status),
            $operation,
            $status,
            $body
        );
    }

    /**
     * @param mixed $data The decoded response body
     */
    private function throwIfErrorEnvelope(string $operation, int $status, $data): void
    {
        if (
            is_array($data)
            && true === ($data['err'] ?? null)
            && isset($data['code'], $data['message'])
            && is_scalar($data['code'])
            && is_scalar($data['message'])
        ) {
            throw ApiException::fromEnvelope((string) $data['message'], (int) $data['code'], $operation, $status);
        }
    }

    /**
     * The log context never holds the token, the parameters or the response body.
     *
     * @param array<string, mixed> $context
     */
    private function log(string $level, string $message, array $context): void
    {
        if (null === $this->logger) {
            return;
        }

        try {
            ($this->logger)($level, $message, $context);
        } catch (\Throwable $exception) {
            // A failing logger must never break an API call.
        }
    }

    private function elapsedMs(float $startedAt): int
    {
        return (int) round((microtime(true) - $startedAt) * 1000);
    }
}
