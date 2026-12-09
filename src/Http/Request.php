<?php

declare(strict_types=1);

namespace Newsman\Sdk\Http;

/**
 * One HTTP request, as handed to a transport.
 */
final class Request
{
    private string $method;

    private string $url;

    /** @var array<string, string> */
    private array $headers;

    private string $body;

    private float $timeout;

    private float $connectTimeout;

    /**
     * @param array<string, string> $headers Header name => value
     */
    public function __construct(
        string $method,
        string $url,
        array $headers,
        string $body,
        float $timeout,
        float $connectTimeout
    ) {
        $this->method = strtoupper($method);
        $this->url = $url;
        $this->headers = $headers;
        $this->body = $body;
        $this->timeout = $timeout;
        $this->connectTimeout = $connectTimeout;
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function getUrl(): string
    {
        return $this->url;
    }

    /**
     * @return array<string, string> Header name => value
     */
    public function getHeaders(): array
    {
        return $this->headers;
    }

    /**
     * Returns a header value by name, case-insensitive, or null when the header is not set.
     */
    public function getHeader(string $name): ?string
    {
        foreach ($this->headers as $headerName => $value) {
            if (0 === strcasecmp($headerName, $name)) {
                return $value;
            }
        }

        return null;
    }

    public function getBody(): string
    {
        return $this->body;
    }

    public function getTimeout(): float
    {
        return $this->timeout;
    }

    public function getConnectTimeout(): float
    {
        return $this->connectTimeout;
    }

    /**
     * Keeps the Authorization header out of var_dump() and of debugging tools.
     *
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        $headers = $this->headers;
        foreach ($headers as $name => $value) {
            if (0 === strcasecmp($name, 'Authorization')) {
                $headers[$name] = '***';
            }
        }

        return [
            'method' => $this->method,
            'url' => $this->url,
            'headers' => $headers,
            'body' => $this->body,
            'timeout' => $this->timeout,
            'connectTimeout' => $this->connectTimeout,
        ];
    }
}
