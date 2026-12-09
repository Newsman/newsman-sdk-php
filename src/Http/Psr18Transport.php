<?php

declare(strict_types=1);

namespace Newsman\Sdk\Http;

use Newsman\Sdk\Exception\TransportException;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * Sends the SDK's calls through any PSR-18 HTTP client (Guzzle, Symfony HttpClient...), so the
 * proxy, the logging, the profiler and the test doubles of the application's own client apply.
 *
 *     $newsman = new Client($config, new Psr18Transport($httpClient, $requestFactory, $streamFactory));
 *
 * The packages psr/http-client and psr/http-factory are not required by the SDK; they come with
 * the client you use.
 *
 * Two things PSR-18 leaves to the client, so they are yours to set on it:
 * - Timeouts. `Config::withTimeout()` and `withConnectTimeout()` do not reach a PSR-18 client.
 * - Redirects. The API never redirects; a client that follows one may send the token to another
 *   host. Switch redirects off on the client.
 */
final class Psr18Transport implements TransportInterface
{
    private ClientInterface $client;

    private RequestFactoryInterface $requestFactory;

    private StreamFactoryInterface $streamFactory;

    public function __construct(
        ClientInterface $client,
        RequestFactoryInterface $requestFactory,
        StreamFactoryInterface $streamFactory
    ) {
        $this->client = $client;
        $this->requestFactory = $requestFactory;
        $this->streamFactory = $streamFactory;
    }

    public function send(Request $request): Response
    {
        $psrRequest = $this->requestFactory->createRequest($request->getMethod(), $request->getUrl());
        foreach ($request->getHeaders() as $name => $value) {
            $psrRequest = $psrRequest->withHeader($name, $value);
        }
        if ('' !== $request->getBody() && 'GET' !== $request->getMethod() && 'HEAD' !== $request->getMethod()) {
            $psrRequest = $psrRequest->withBody($this->streamFactory->createStream($request->getBody()));
        }

        try {
            $psrResponse = $this->client->sendRequest($psrRequest);
        } catch (ClientExceptionInterface $exception) {
            throw new TransportException(
                sprintf(
                    'The request to %s failed: %s',
                    (string) parse_url($request->getUrl(), PHP_URL_HOST),
                    '' !== $exception->getMessage() ? $exception->getMessage() : get_class($exception)
                ),
                self::curlErrorNumber($exception),
                $exception
            );
        }

        $headers = [];
        foreach ($psrResponse->getHeaders() as $name => $values) {
            $headers[(string) $name] = implode(', ', $values);
        }

        return new Response($psrResponse->getStatusCode(), $headers, (string) $psrResponse->getBody());
    }

    /**
     * The cURL error number behind a client's exception, or 0 when it cannot be told.
     *
     * The SDK repeats a write only after the errors 6 and 7 (nothing was sent). PSR-18 has no
     * such notion, so the number is read where clients are known to leave it: Guzzle's handler
     * context and the "cURL error N" text. With 0 a failed write is simply not repeated.
     */
    private static function curlErrorNumber(\Throwable $exception): int
    {
        if (method_exists($exception, 'getHandlerContext')) {
            $context = $exception->getHandlerContext();
            if (is_array($context) && isset($context['errno']) && is_int($context['errno'])) {
                return $context['errno'];
            }
        }
        if (1 === preg_match('/cURL error (\d+)/', $exception->getMessage(), $match)) {
            return (int) $match[1];
        }

        return 0;
    }
}
