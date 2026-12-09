<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests;

use Newsman\Sdk\Client;
use Newsman\Sdk\Config;
use Newsman\Sdk\Testing\MockTransport;

/**
 * Base of the SDK's tests: a client on a mock transport, so no test touches the network.
 */
abstract class TestCase extends \PHPUnit\Framework\TestCase
{
    protected const TOKEN = '7-abc';

    /**
     * A configuration with the test token and no retries (a queued failure is then seen once).
     */
    protected function config(): Config
    {
        return Config::fromToken(self::TOKEN)->withMaxRetries(0);
    }

    /**
     * @return array{0: Client, 1: MockTransport}
     */
    protected function mockClient(?Config $config = null): array
    {
        $transport = new MockTransport();

        return [new Client($config ?? $this->config(), $transport), $transport];
    }

    /**
     * Runs the callable and gives back what it threw, or null.
     */
    protected function thrownBy(callable $callable): ?\Throwable
    {
        try {
            $callable();
        } catch (\Throwable $throwable) {
            return $throwable;
        }

        return null;
    }

    /**
     * The decoded JSON body of a request the mock transport received.
     *
     * @return array<string, mixed>
     */
    protected function bodyOf(MockTransport $transport, int $index = -1): array
    {
        $requests = $transport->getRequests();
        $request = $requests[$index < 0 ? count($requests) + $index : $index] ?? null;
        self::assertNotNull($request, 'The transport received no such request.');
        $decoded = json_decode($request->getBody(), true);
        self::assertIsArray($decoded, 'The request body is not a JSON object.');

        return $decoded;
    }
}
