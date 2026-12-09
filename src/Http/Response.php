<?php

declare(strict_types=1);

namespace Newsman\Sdk\Http;

/**
 * One HTTP response, as returned by a transport.
 */
final class Response
{
    private int $statusCode;

    /** @var array<string, string> */
    private array $headers = [];

    private string $body;

    /**
     * @param array<string, string> $headers Header name => value
     */
    public function __construct(int $statusCode, array $headers, string $body)
    {
        $this->statusCode = $statusCode;
        $this->body = $body;
        foreach ($headers as $name => $value) {
            $this->headers[strtolower($name)] = $value;
        }
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * @return array<string, string> Lower-case header name => value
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
        return $this->headers[strtolower($name)] ?? null;
    }

    public function getBody(): string
    {
        return $this->body;
    }
}
