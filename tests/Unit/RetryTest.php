<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Unit;

use Newsman\Sdk\Client;
use Newsman\Sdk\Config;
use Newsman\Sdk\Exception as E;
use Newsman\Sdk\Http\Response;
use Newsman\Sdk\Testing\MockTransport;
use Newsman\Sdk\Tests\TestCase;

final class RetryTest extends TestCase
{
    /** @var float[] */
    private $slept = [];

    /**
     * @return array{0: Client, 1: MockTransport}
     */
    private function retryingClient(?Config $config = null): array
    {
        $this->slept = [];
        [$client, $transport] = $this->mockClient($config ?? Config::fromCredentials(1, 'k'));
        $client->setSleeper(function (float $seconds): void {
            $this->slept[] = $seconds;
        });

        return [$client, $transport];
    }

    public function testAReadIsRetriedTwiceThenSucceeds(): void
    {
        [$client, $transport] = $this->retryingClient();
        $transport->queueTransportFailure('timeout')->queueError(500, 'Internal ERROR')->queueResult([1]);

        self::assertSame([1], $client->call('list.all'));
        self::assertCount(3, $transport->getRequests());
        self::assertCount(2, $this->slept);
    }

    public function testTheWaitBetweenRetriesGrowsWithJitter(): void
    {
        [$client, $transport] = $this->retryingClient();
        $transport->queueTransportFailure('timeout')->queueError(500, 'Internal ERROR')->queueResult([1]);
        $client->call('list.all');

        self::assertGreaterThanOrEqual(0.5, $this->slept[0]);
        self::assertLessThanOrEqual(0.63, $this->slept[0]);
        self::assertGreaterThanOrEqual(1.0, $this->slept[1]);
        self::assertLessThanOrEqual(1.26, $this->slept[1]);
    }

    public function testAReadGivesUpAfterTheMaximumOfRetries(): void
    {
        [$client, $transport] = $this->retryingClient();
        $transport->queueTransportFailure('a')->queueTransportFailure('b')->queueTransportFailure('c');

        $error = $this->thrownBy(function () use ($client): void {
            $client->call('list.all');
        });

        self::assertInstanceOf(E\TransportException::class, $error);
        self::assertCount(3, $transport->getRequests());
        self::assertSame(0, $transport->countQueued());
    }

    public function testAWriteIsNotRetriedAfterATimeout(): void
    {
        [$client, $transport] = $this->retryingClient();
        $transport->queueTransportFailure('timeout');

        $error = $this->thrownBy(function () use ($client): void {
            $client->call('subscriber.saveSubscribe', ['list_id' => 1]);
        });

        self::assertInstanceOf(E\TransportException::class, $error);
        self::assertCount(1, $transport->getRequests());
        self::assertSame([], $this->slept);
    }

    public function testAWriteIsNotRetriedAfterAServerError(): void
    {
        [$client, $transport] = $this->retryingClient();
        $transport->queueError(500, 'Internal ERROR');

        $error = $this->thrownBy(function () use ($client): void {
            $client->call('subscriber.saveSubscribe', ['list_id' => 1]);
        });

        self::assertInstanceOf(E\ServerException::class, $error);
        self::assertCount(1, $transport->getRequests());
    }

    public function testAWriteIsRetriedWhenNothingWasSent(): void
    {
        [$client, $transport] = $this->retryingClient();
        $queue = new \ReflectionProperty(MockTransport::class, 'queue');
        $queue->setAccessible(true);
        $queue->setValue($transport, [new E\TransportException('could not connect', 7), new Response(200, [], '5')]);

        self::assertSame(5, $client->call('subscriber.saveSubscribe', ['list_id' => 1]));
        self::assertCount(2, $transport->getRequests());
    }

    public function testRetriesCanBeTurnedOff(): void
    {
        [$client, $transport] = $this->retryingClient(Config::fromCredentials(1, 'k')->withMaxRetries(0));
        $transport->queueTransportFailure('x');

        $error = $this->thrownBy(function () use ($client): void {
            $client->call('list.all');
        });

        self::assertInstanceOf(E\TransportException::class, $error);
        self::assertCount(1, $transport->getRequests());
    }

    public function testARateLimitIsNotRetriedByDefault(): void
    {
        [$client, $transport] = $this->retryingClient();
        $transport->queueError(15, 'Api usage limit exceeded. Max 1000 calls / 60 seconds allowed.');

        $error = $this->thrownBy(function () use ($client): void {
            $client->call('list.all');
        });

        self::assertInstanceOf(E\RateLimitException::class, $error);
        self::assertFalse($error->isMethodLimit());
        self::assertFalse($error->isClientSide());
        self::assertSame([], $this->slept);
    }

    public function testARateLimitIsWaitedForWhenAsked(): void
    {
        [$client, $transport] = $this->retryingClient(Config::fromCredentials(1, 'k')->withWaitOnRateLimit());
        $transport->queueError(15, 'Api usage limit exceeded. Max 1000 calls / 60 seconds allowed.')->queueResult(true);

        self::assertTrue($client->call('subscriber.saveSubscribe', ['list_id' => 1]));
        self::assertSame([61.0], $this->slept);
    }

    public function testAMethodLimitIsNeverWaitedFor(): void
    {
        [$client, $transport] = $this->retryingClient(Config::fromCredentials(1, 'k')->withWaitOnRateLimit());
        $transport->queueError(15, 'Api usage limit exceeded. For method segment.all max 20 calls / minute are allowed.');

        $error = $this->thrownBy(function () use ($client): void {
            $client->call('segment.all', ['list_id' => 1]);
        });

        self::assertInstanceOf(E\RateLimitException::class, $error);
        self::assertTrue($error->isMethodLimit());
        self::assertSame([], $this->slept);
    }

    public function testAClientErrorIsNotRetried(): void
    {
        [$client, $transport] = $this->retryingClient();
        $transport->queueError(407, 'Missing required param list_id');

        $error = $this->thrownBy(function () use ($client): void {
            $client->call('list.count');
        });

        self::assertInstanceOf(E\MissingParameterException::class, $error);
        self::assertCount(1, $transport->getRequests());
    }
}
