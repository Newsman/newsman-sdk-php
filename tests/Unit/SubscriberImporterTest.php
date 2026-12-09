<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Unit;

use Newsman\Sdk\Exception as E;
use Newsman\Sdk\Helper\SubscriberImporter;
use Newsman\Sdk\Tests\TestCase;

final class SubscriberImporterTest extends TestCase
{
    /**
     * @return \Generator<int, array<string, string>>
     */
    private function fiveRows(): \Generator
    {
        for ($i = 1; $i <= 5; ++$i) {
            yield ['email' => "u$i@x.ro", 'firstname' => "Ușer\n$i"];
        }
    }

    public function testRowsAreSentInChunksAndTheImportIdsAreCollected(): void
    {
        [$client, $transport] = $this->mockClient();
        $transport->queueResult(['imp1'])->queueResult(['imp2'])->queueResult(['imp2', 'imp3']);

        $ids = (new SubscriberImporter($client, 2))->import(7, $this->fiveRows(), [50, 'tag_vip']);

        self::assertSame(['imp1', 'imp2', 'imp3'], $ids);
        self::assertCount(3, $transport->getRequests());
    }

    public function testAChunkIsSentAsJsonLines(): void
    {
        [$client, $transport] = $this->mockClient();
        $transport->queueResult(['imp1'])->queueResult(['imp2'])->queueResult(['imp2', 'imp3']);
        (new SubscriberImporter($client, 2))->import(7, $this->fiveRows(), [50, 'tag_vip']);

        $body = $this->bodyOf($transport, 0);

        self::assertSame('/import/jsonl', substr($transport->getRequests()[0]->getUrl(), -13));
        self::assertSame(7, $body['list_id']);
        self::assertSame([50, 'tag_vip'], $body['segments']);
        self::assertSame("{\"email\":\"u1@x.ro\",\"firstname\":\"Ușer\\n1\"}\n{\"email\":\"u2@x.ro\",\"firstname\":\"Ușer\\n2\"}", $body['json_lines']);
    }

    public function testALastChunkOfOneRowHasNoLineBreak(): void
    {
        [$client, $transport] = $this->mockClient();
        $transport->queueResult(['imp1'])->queueResult(['imp2'])->queueResult(['imp2', 'imp3']);
        (new SubscriberImporter($client, 2))->import(7, $this->fiveRows(), [50, 'tag_vip']);

        self::assertSame(0, substr_count($this->bodyOf($transport, 2)['json_lines'], "\n"));
    }

    public function testAScheduledImportSendsTheDelay(): void
    {
        [$client, $transport] = $this->mockClient();
        $transport->queueResult(['s1']);
        (new SubscriberImporter($client))->import('7', [['email' => 'a@x.ro']], [], 600);
        $body = $this->bodyOf($transport);

        self::assertSame('/import/schedulejsonl', substr($transport->getLastRequest()->getUrl(), -21));
        self::assertSame(600, $body['delay']);
    }

    public function testAScheduledImportWithoutSegmentsSendsNullSegments(): void
    {
        [$client, $transport] = $this->mockClient();
        $transport->queueResult(['s1']);
        (new SubscriberImporter($client))->import('7', [['email' => 'a@x.ro']], [], 600);
        $body = $this->bodyOf($transport);

        self::assertArrayHasKey('segments', $body);
        self::assertNull($body['segments']);
    }

    public function testARowWithoutAnEmailIsRefusedAndNothingIsSent(): void
    {
        [$client, $transport] = $this->mockClient();

        $error = $this->thrownBy(function () use ($client): void {
            (new SubscriberImporter($client))->import(7, [['email' => 'a@x.ro'], ['firstname' => 'x']]);
        });

        self::assertInstanceOf(E\InvalidArgumentException::class, $error);
        self::assertCount(0, $transport->getRequests());
    }

    public function testABadRowAfterASentChunkKeepsTheImportsAlreadyQueued(): void
    {
        [$client, $transport] = $this->mockClient();
        $transport->queueResult(['imp1']);
        $rows = [['email' => 'a@x.ro'], ['email' => 'b@x.ro'], ['email' => 'c@x.ro'], ['firstname' => 'no email']];

        $error = $this->thrownBy(function () use ($client, $rows): void {
            (new SubscriberImporter($client, 2))->import(7, $rows);
        });

        self::assertInstanceOf(E\ImportInterruptedException::class, $error);
        self::assertSame(['imp1'], $error->getImportIds());
        self::assertSame(2, $error->getSubscribersSent());
        self::assertInstanceOf(E\InvalidArgumentException::class, $error->getPrevious());
        self::assertStringContainsString('Subscriber 4 has no email', $error->getMessage());
        self::assertCount(1, $transport->getRequests());
    }

    public function testACallThatFailsAfterASentChunkKeepsTheImportsAlreadyQueued(): void
    {
        [$client, $transport] = $this->mockClient();
        $transport->queueResult(['imp1'])->queueError(15, 'Too many requests');

        $error = $this->thrownBy(function () use ($client): void {
            (new SubscriberImporter($client, 2))->import(7, $this->fiveRows());
        });

        self::assertInstanceOf(E\ImportInterruptedException::class, $error);
        self::assertSame(['imp1'], $error->getImportIds());
        self::assertSame(2, $error->getSubscribersSent());
        self::assertInstanceOf(E\RateLimitException::class, $error->getPrevious());
    }

    public function testAFailureOfTheSourceOfTheRowsAfterASentChunkKeepsTheImportsAlreadyQueued(): void
    {
        [$client, $transport] = $this->mockClient();
        $transport->queueResult(['imp1']);
        $rows = (static function (): \Generator {
            yield ['email' => 'a@x.ro'];
            yield ['email' => 'b@x.ro'];
            yield ['email' => 'c@x.ro'];

            throw new \RuntimeException('The database went away');
        })();

        $error = $this->thrownBy(function () use ($client, $rows): void {
            (new SubscriberImporter($client, 2))->import(7, $rows);
        });

        self::assertInstanceOf(E\ImportInterruptedException::class, $error);
        self::assertSame(['imp1'], $error->getImportIds());
        self::assertSame('The database went away', $error->getPrevious()->getMessage());
    }

    public function testTheFirstCallThatFailsIsReportedAsItIs(): void
    {
        [$client, $transport] = $this->mockClient();
        $transport->queueError(15, 'Too many requests');

        $error = $this->thrownBy(function () use ($client): void {
            (new SubscriberImporter($client, 2))->import(7, $this->fiveRows());
        });

        self::assertInstanceOf(E\RateLimitException::class, $error);
    }

    public function testTheByteBudgetCountsTheRequestBodyNotTheRawLines(): void
    {
        [$client, $transport] = $this->mockClient();
        $budget = 20000;
        $rows = [];
        for ($n = 0; $n < 600; ++$n) {
            // Short fields: nearly a third of such a line is quotes, each escaped in the body.
            $rows[] = ['email' => 'u' . $n . '@x.ro', 'a' => 'b', 'c' => 'd', 'e' => "f\ng"];
        }
        for ($n = 0; $n < 10; ++$n) {
            $transport->queueResult(['imp' . $n]);
        }

        (new SubscriberImporter($client, 50000, $budget))->import(7, $rows);

        $requests = $transport->getRequests();
        self::assertGreaterThan(1, count($requests));
        $total = 0;
        foreach ($requests as $index => $request) {
            self::assertLessThanOrEqual($budget, strlen($request->getBody()), 'call ' . $index . ' is over the budget');
            $total += count(explode("\n", $this->bodyOf($transport, $index)['json_lines']));
        }
        self::assertSame(600, $total);
        // The budget is used, not just respected: the calls but the last are close to full.
        self::assertGreaterThan($budget * 0.9, strlen($requests[0]->getBody()));
    }

    public function testAnImportOfNothingSendsNothing(): void
    {
        [$client, $transport] = $this->mockClient();
        (new SubscriberImporter($client))->import(7, []);

        self::assertCount(0, $transport->getRequests());
    }

    /**
     * @return array{0: SubscriberImporter, 1: \Newsman\Sdk\Testing\MockTransport, 2: \ArrayObject}
     */
    private function waitingImporter(): array
    {
        [$client, $transport] = $this->mockClient();
        $importer = new SubscriberImporter($client);
        $slept = new \ArrayObject();
        $importer->setSleeper(function (float $seconds) use ($slept): void {
            $slept->append($seconds);
        });

        return [$importer, $transport, $slept];
    }

    public function testWaitUntilDoneReportsTheStatusOfEveryImport(): void
    {
        [$importer, $transport] = $this->waitingImporter();
        $transport->queueResult(['status' => 'new'])->queueResult(['status' => 'finished', 'data' => ['new' => 1]])->queueResult(['status' => 'running'])->queueResult(['status' => 'error']);

        $status = $importer->waitUntilDone(['a', 'b'], 60, 5);

        self::assertSame('error', $status['a']['status']);
        self::assertSame('finished', $status['b']['status']);
        self::assertFalse(SubscriberImporter::allFinished($status));
    }

    public function testWaitUntilDoneSleepsBetweenPolls(): void
    {
        [$importer, $transport, $slept] = $this->waitingImporter();
        $transport->queueResult(['status' => 'new'])->queueResult(['status' => 'finished', 'data' => ['new' => 1]])->queueResult(['status' => 'running'])->queueResult(['status' => 'error']);
        $importer->waitUntilDone(['a', 'b'], 60, 5);

        self::assertSame([5.0, 5.0], $slept->getArrayCopy());
        self::assertCount(4, $transport->getRequests());
    }

    public function testWaitUntilDoneGivesUpAtTheTimeout(): void
    {
        [$importer, $transport, $slept] = $this->waitingImporter();
        $transport->queueResult(['status' => 'new'])->queueResult(['status' => 'new'])->queueResult(['status' => 'new']);

        $status = $importer->waitUntilDone(['a'], 10, 5);

        self::assertSame('new', $status['a']['status']);
        self::assertSame([5.0, 5.0], $slept->getArrayCopy());
        self::assertCount(3, $transport->getRequests());
    }
}
