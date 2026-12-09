<?php

declare(strict_types=1);

namespace Newsman\Sdk\Testing;

use Newsman\Sdk\Exception\TransportException;
use Newsman\Sdk\Http\Request;
use Newsman\Sdk\Http\Response;
use Newsman\Sdk\Http\TransportInterface;

/**
 * A transport for tests: it answers with queued responses and records what was sent.
 * Nothing leaves the machine.
 *
 *     $transport = new MockTransport();
 *     $transport->queueResult([['list_id' => '1', 'list_name' => 'Main', 'list_type' => 'newsletter']]);
 *     $newsman = new Client(new Config('1-abc'), $transport);
 */
final class MockTransport implements TransportInterface
{
    /** @var array<int, Response|TransportException> */
    private array $queue = [];

    /** @var array<int, Request> */
    private array $requests = [];

    /**
     * Queues a successful answer: HTTP 200 with the JSON-encoded result.
     *
     * @param mixed $result
     */
    public function queueResult($result): self
    {
        return $this->queueResponse(new Response(200, ['Content-Type' => 'application/json'], self::encode($result)));
    }

    /**
     * Queues an API error, the way NewsMAN returns it: HTTP 400 with the error envelope.
     */
    public function queueError(int $code, string $message): self
    {
        return $this->queueResponse(new Response(
            400,
            ['Content-Type' => 'application/json'],
            self::encode(['err' => true, 'message' => $message, 'code' => $code])
        ));
    }

    /**
     * Queues a raw HTTP response.
     */
    public function queueResponse(Response $response): self
    {
        $this->queue[] = $response;

        return $this;
    }

    /**
     * Queues a network failure: the call throws a TransportException.
     */
    public function queueTransportFailure(string $message = 'Connection timed out'): self
    {
        $this->queue[] = new TransportException($message);

        return $this;
    }

    public function send(Request $request): Response
    {
        $this->requests[] = $request;

        if ([] === $this->queue) {
            throw new \LogicException(sprintf(
                'MockTransport has no queued response left for the request to %s.',
                $request->getUrl()
            ));
        }

        $next = array_shift($this->queue);
        if ($next instanceof TransportException) {
            throw $next;
        }

        return $next;
    }

    /**
     * @return array<int, Request> Every request sent, oldest first
     */
    public function getRequests(): array
    {
        return $this->requests;
    }

    public function getLastRequest(): ?Request
    {
        return [] === $this->requests ? null : $this->requests[count($this->requests) - 1];
    }

    /**
     * The decoded JSON parameters of the last request, or null when nothing was sent.
     *
     * @return array<string, mixed>|null
     */
    public function getLastParams(): ?array
    {
        $request = $this->getLastRequest();
        if (null === $request) {
            return null;
        }

        $params = json_decode($request->getBody(), true);

        /** @var array<string, mixed>|null */
        return is_array($params) ? $params : null;
    }

    /**
     * How many queued responses were not used yet.
     */
    public function countQueued(): int
    {
        return count($this->queue);
    }

    /**
     * @param mixed $value
     */
    private static function encode($value): string
    {
        return json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
