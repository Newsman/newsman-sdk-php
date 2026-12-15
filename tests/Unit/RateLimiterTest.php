<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Unit;

use Newsman\Sdk\Config;
use Newsman\Sdk\Exception as E;
use Newsman\Sdk\Operations;
use Newsman\Sdk\RateLimit\InMemoryRateLimiter;
use Newsman\Sdk\RateLimit\RateLimiterInterface;
use Newsman\Sdk\Tests\TestCase;

final class RateLimiterTest extends TestCase
{
    /** @var float */
    private $now = 1000.0;

    /** @var float[] */
    private $waits = [];

    private function limiter(float $share = 1.0): InMemoryRateLimiter
    {
        $this->now = 1000.0;
        $this->waits = [];

        return new InMemoryRateLimiter($share, 120.0, function (): float {
            return $this->now;
        }, function (float $seconds): void {
            $this->waits[] = $seconds;
            $this->now += $seconds;
        });
    }

    private function useUpTheMethodLimit(InMemoryRateLimiter $limiter): void
    {
        for ($i = 0; $i < 20; ++$i) {
            $limiter->acquire('segment.all');
            $this->now += 1.0;
        }
    }

    public function testTheLimiterLetsTwentyCallsOfALimitedMethodThrough(): void
    {
        $limiter = $this->limiter();
        $this->useUpTheMethodLimit($limiter);

        self::assertSame([], $this->waits);
    }

    public function testTheLimiterWaitsForTheWindowAfterTheLimit(): void
    {
        $limiter = $this->limiter();
        $this->useUpTheMethodLimit($limiter);
        $limiter->acquire('segment.all');

        self::assertCount(1, $this->waits);
        self::assertEqualsWithDelta(40.0, $this->waits[0], 0.001);
    }

    public function testExemptOperationsAndOtherBucketsDoNotWait(): void
    {
        $limiter = $this->limiter();
        $this->useUpTheMethodLimit($limiter);
        $limiter->acquire('segment.all');
        $limiter->acquire('remarketing.saveOrder');
        $limiter->acquire('list.all');

        self::assertCount(1, $this->waits);
    }

    public function testTheSharedImportBucketRefusesALongWait(): void
    {
        $limiter = $this->limiter();
        $operations = ['import.jsonl', 'import.csvfile', 'import.schedulejsonl'];
        for ($i = 0; $i < 29; ++$i) {
            $limiter->acquire($operations[$i % 3]);
        }
        $limiter->acquire('import.csvfile');

        $error = $this->thrownBy(function () use ($limiter): void {
            $limiter->acquire('import.jsonl');
        });

        self::assertInstanceOf(E\RateLimitException::class, $error);
        self::assertTrue($error->isClientSide());
        self::assertSame('import.jsonl', $error->getOperation());
        self::assertSame([], $this->waits);
    }

    public function testAShareOfHalfAllowsFiveHundredAccountCalls(): void
    {
        $limiter = $this->limiter(0.5);
        for ($i = 0; $i < 500; ++$i) {
            $limiter->acquire('list.all');
        }

        self::assertSame([], $this->waits);
    }

    public function testAShareOfHalfWaitsAtTheFiveHundredAndFirstCall(): void
    {
        $limiter = $this->limiter(0.5);
        for ($i = 0; $i < 500; ++$i) {
            $limiter->acquire('list.all');
        }
        $limiter->acquire('list.count');

        self::assertCount(1, $this->waits);
        self::assertEqualsWithDelta(60.0, $this->waits[0], 0.001);
    }

    public function testAShareOfZeroIsRefused(): void
    {
        $error = $this->thrownBy(function (): void {
            new InMemoryRateLimiter(0.0);
        });

        self::assertInstanceOf(E\InvalidArgumentException::class, $error);
    }

    public function testAShareAboveOneIsRefused(): void
    {
        $error = $this->thrownBy(function (): void {
            new InMemoryRateLimiter(1.5);
        });

        self::assertInstanceOf(E\InvalidArgumentException::class, $error);
    }

    public function testTheLimiterIsAskedBeforeEveryAttempt(): void
    {
        $spy = new class implements RateLimiterInterface {
            /** @var string[] */
            public $acquired = [];

            public function acquire(string $operation): void
            {
                $this->acquired[] = $operation;
            }
        };
        [$client, $transport] = $this->mockClient(Config::fromCredentials(1, 'k')->withRateLimiter($spy));
        $client->setSleeper(function (float $seconds): void {});
        $transport->queueTransportFailure('x')->queueResult([]);
        $client->call('list.all');

        self::assertSame(['list.all', 'list.all'], $spy->acquired);
    }

    public function testAnOperationWithoutALimitHasNoRateLimit(): void
    {
        self::assertNull(Operations::rateLimit('remarketing.saveOrder'));
    }

    public function testTheOrderBatchOperationsShareALimitOfThirtyCallsAMinute(): void
    {
        $orders = Operations::rateLimit('remarketing.saveOrders');
        $xml = Operations::rateLimit('remarketing.saveOrdersFromXML');

        self::assertSame(['bucket' => 'remarketing.saveOrders,remarketing.saveOrdersFromXML', 'calls' => 30, 'seconds' => 60], $orders);
        self::assertSame($orders, $xml);
    }

    public function testAnAccountOperationHasTheAccountLimit(): void
    {
        self::assertSame(['bucket' => 'account', 'calls' => 1000, 'seconds' => 60], Operations::rateLimit('list.all'));
    }

    public function testTheImportLimitIsThirtyCalls(): void
    {
        $limit = Operations::rateLimit('import.jsonl');

        self::assertNotNull($limit);
        self::assertSame(30, $limit['calls']);
    }

    public function testImportOperationsShareABucket(): void
    {
        $jsonl = Operations::rateLimit('import.jsonl');
        $csv = Operations::rateLimit('import.csvfile');

        self::assertNotNull($jsonl);
        self::assertNotNull($csv);
        self::assertSame($jsonl['bucket'], $csv['bucket']);
    }

    public function testAnUnknownOperationUsesTheAccountBucket(): void
    {
        $limit = Operations::rateLimit('unknown.op');

        self::assertNotNull($limit);
        self::assertSame('account', $limit['bucket']);
    }
}
