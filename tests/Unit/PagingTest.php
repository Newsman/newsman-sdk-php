<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Unit;

use Newsman\Sdk\Client;
use Newsman\Sdk\Exception as E;
use Newsman\Sdk\Operations;
use Newsman\Sdk\Pagination\Paging;
use Newsman\Sdk\Testing\MockTransport;
use Newsman\Sdk\Tests\Fixtures\HistoryServer;
use Newsman\Sdk\Tests\Fixtures\ListHistoryServer;
use Newsman\Sdk\Tests\TestCase;

final class PagingTest extends TestCase
{
    /**
     * @return array<string, array{0: string}>
     */
    public static function pagedOperations(): array
    {
        $cases = [];
        foreach (Paging::operations() as $operation) {
            $cases[$operation] = [$operation];
        }

        return $cases;
    }

    /**
     * @dataProvider pagedOperations
     */
    public function testThePagingTableMatchesTheOperationRegistry(string $operation): void
    {
        $description = Paging::describe($operation);
        $types = Operations::paramTypes($operation);

        self::assertArrayHasKey($description['position_param'], $types);
        self::assertArrayHasKey($description['size_param'], $types);
    }

    private function urlOf(MockTransport $transport, int $index): string
    {
        return $transport->getRequests()[$index]->getUrl();
    }

    public function testThePageStyleReadsEveryPage(): void
    {
        [$client, $transport] = $this->mockClient();
        $transport->queueResult([['a' => 1], ['a' => 2]])->queueResult([['a' => 3], ['a' => 4]])->queueResult([['a' => 5]]);

        $got = iterator_to_array($client->paginate('subscriber.search', ['list_id' => 9, 'keywords' => '', 'status' => 'subscribed', 'since' => null], 2));

        self::assertSame([1, 2, 3, 4, 5], array_column($got, 'a'));
        self::assertCount(3, $transport->getRequests());
    }

    public function testThePageStyleSendsTheStartAndTheSize(): void
    {
        [$client, $transport] = $this->mockClient();
        $transport->queueResult([['a' => 1], ['a' => 2]])->queueResult([['a' => 3], ['a' => 4]])->queueResult([['a' => 5]]);
        iterator_to_array($client->paginate('subscriber.search', ['list_id' => 9, 'keywords' => '', 'status' => 'subscribed', 'since' => null], 2));

        self::assertStringContainsString('since=null&limit=2&start=0', $this->urlOf($transport, 0));
        self::assertStringContainsString('start=2', $this->urlOf($transport, 2));
    }

    public function testThePageStyleStopsOnAnEmptyPage(): void
    {
        [$client, $transport] = $this->mockClient();
        $transport->queueResult([1, 2])->queueResult([]);

        $got = iterator_to_array($client->paginate('coupons.getCouponCodes', ['list_id' => 1, 'coupon_id' => 2, 'filter' => false], 2));

        self::assertSame([1, 2], $got);
        self::assertStringContainsString('start=1', $this->urlOf($transport, 0));
        self::assertStringContainsString('start=2', $this->urlOf($transport, 1));
    }

    public function testTheOffsetStyleAdvancesByThePageSize(): void
    {
        [$client, $transport] = $this->mockClient();
        $transport->queueResult([1, 2, 3])->queueResult([4]);
        iterator_to_array($client->paginate('feeds.getFeedProducts', ['list_id' => 1, 'feed_id' => 2, 'options' => []], 3));

        self::assertStringContainsString('start=0', $this->urlOf($transport, 0));
        self::assertStringContainsString('start=3', $this->urlOf($transport, 1));
    }

    public function testAnItemsKeyIsReadFromTheResult(): void
    {
        [$client, $transport] = $this->mockClient();
        $transport->queueResult(['total' => 3, 'records' => [['r' => 1], ['r' => 2]]])->queueResult(['total' => 3, 'records' => [['r' => 3]]]);

        $got = iterator_to_array($client->paginate('whatsapp.listCatalogProducts', ['list_id' => 1], 2));

        self::assertSame([1, 2, 3], array_column($got, 'r'));
        self::assertStringContainsString('offset=2', $this->urlOf($transport, 1));
    }

    public function testTheBeforeStyleReadsEveryPage(): void
    {
        [$client, $transport] = $this->mockClient();
        $transport->queueResult([['timestamp' => 30.5], ['timestamp' => 20.25]])->queueResult([['timestamp' => 10.0]])->queueResult([]);

        self::assertCount(3, iterator_to_array($client->paginate('list.subscribersHistory', ['list_id' => 1], 2)));
    }

    public function testTheBeforeStyleAsksFromALittleAfterTheLastTimestamp(): void
    {
        [$client, $transport] = $this->mockClient();
        $transport->queueResult([['timestamp' => 30.5], ['timestamp' => 20.25]])->queueResult([['timestamp' => 10.0]])->queueResult([]);
        iterator_to_array($client->paginate('list.subscribersHistory', ['list_id' => 1], 2));

        self::assertStringContainsString('before_timestamp=0', $this->urlOf($transport, 0));
        // Two steps of 1/10000 s after the last entry: one step gives that entry only some of
        // the time on the real API.
        self::assertStringContainsString('before_timestamp=20.2502', $this->urlOf($transport, 1));
        // A page one short of the size is a full page on the real API: the walk asks once more.
        self::assertCount(3, $transport->getRequests());
    }

    /**
     * @return array<string, array{0: int}>
     */
    public static function smallPages(): array
    {
        return ['pages of 4' => [4], 'pages of 7' => [7], 'pages of 10' => [10], 'pages of 50' => [50]];
    }

    /**
     * @dataProvider smallPages
     */
    public function testTheHistoryOfAListIsReadWholeAsTheRealApiAnswersIt(int $pageSize): void
    {
        $server = new ListHistoryServer();
        // A steady run of moments, the same every time: some a few microseconds apart, some a
        // second apart, many whose fourth decimal is 0.
        $seed = 7;
        $next = static function () use (&$seed): float {
            $seed = ($seed * 1103515245 + 12345) % 2147483648;

            return $seed / 2147483648;
        };
        $moment = 1796734200.0;
        for ($n = 0; $n < 160; ++$n) {
            $kind = $next();
            $moment -= $kind < 0.3 ? 0.00003 : ($kind < 0.6 ? 0.0001 : ($kind < 0.8 ? 0.001 : $next() * 2));
            $server->add('e' . $n, 0 === $n % 9 ? round($moment, 3) : $moment);
        }
        $client = new Client($this->config(), $server);

        $emails = array_column(iterator_to_array($client->paginate('list.subscribersHistory', ['list_id' => 1], $pageSize)), 'email');

        self::assertSame($server->emails(), $emails);
        foreach (array_slice($server->queries, 1) as $query) {
            // Never a whole number, never a fourth decimal of 0.
            self::assertMatchesRegularExpression('/^\d+\.\d{3}[1-9]$/', $query['before_timestamp']);
        }
    }

    public function testAHistoryOfAListAnsweredWithTheSamePageAgainAndAgainStops(): void
    {
        [$client, $transport] = $this->mockClient();
        $page = [['timestamp' => 30.5001], ['timestamp' => 30.5001], ['timestamp' => 30.5001]];
        for ($n = 0; $n < 8; ++$n) {
            $transport->queueResult($page);
        }

        self::assertCount(3, iterator_to_array($client->paginate('list.subscribersHistory', ['list_id' => 1], 4)));
        // Nothing new in the second page: the third asks for twice as many, and comes short.
        self::assertCount(3, $transport->getRequests());
        self::assertStringContainsString('count=4&before_timestamp=30.5003', $this->urlOf($transport, 1));
        self::assertStringContainsString('count=8&before_timestamp=30.5003', $this->urlOf($transport, 2));
    }

    public function testAMomentWithMoreEntriesThanTheLargestPageIsSteppedPastAndTheWalkStops(): void
    {
        [$client, $transport] = $this->mockClient();
        // 5000 is the largest page of this operation; the real API then answers 4999 entries.
        $page = array_fill(0, 4999, ['timestamp' => 30.5002]);
        for ($n = 0; $n < 8; ++$n) {
            $transport->queueResult($page);
        }

        self::assertCount(4999, iterator_to_array($client->paginate('list.subscribersHistory', ['list_id' => 1], 5000)));
        // The same page every time: two steps after the moment, one step, the moment, one before.
        self::assertCount(5, $transport->getRequests());
        foreach (['0', '30.5004', '30.5003', '30.5002', '30.5001'] as $index => $cursor) {
            self::assertStringEndsWith('before_timestamp=' . $cursor, $this->urlOf($transport, $index));
        }
    }

    public function testAMicrotimeCursorNeverEndsInAZero(): void
    {
        // Two steps after 1563894796.9118 is ...9120, which NewsMAN would read as ...0912: one more.
        [$client, $transport] = $this->mockClient();
        $transport->queueResult([['timestamp' => 1563894797.5], ['timestamp' => 1563894796.9118]])->queueResult([]);
        iterator_to_array($client->paginate('list.subscribersHistory', ['list_id' => 1], 2));

        self::assertStringContainsString('before_timestamp=1563894796.9121', $this->urlOf($transport, 1));
    }

    public function testTheBeforeStyleLeavesTheCursorOutOfTheFirstCallWhereItIsOptional(): void
    {
        [$client, $transport] = $this->mockClient();
        $transport->queueResult([]);
        iterator_to_array($client->paginate('transactional.emailHistory', ['list_id' => 1, 'email' => 'a@x.ro'], 50));

        self::assertStringNotContainsString('before_timestamp', $this->urlOf($transport, 0));
        self::assertStringContainsString('count=50', $this->urlOf($transport, 0));
    }

    public function testTheBeforeStyleStartsWhereTheCallerSays(): void
    {
        [$client, $transport] = $this->mockClient();
        $transport->queueResult([]);
        iterator_to_array($client->paginate('transactional.emailHistory', ['list_id' => 1, 'email' => 'a@x.ro', 'before_timestamp' => 1700000000], 50));

        self::assertStringContainsString('before_timestamp=1700000000', $this->urlOf($transport, 0));
    }

    /**
     * 120 entries, 40 in each of three seconds, read 50 at a time: every page ends inside a second.
     *
     * @dataProvider serverKinds
     */
    public function testEntriesThatShareATimestampAreNeitherLostNorRepeated(bool $inclusive): void
    {
        $server = new HistoryServer($inclusive);
        foreach ([1700000003, 1700000002, 1700000001] as $second) {
            for ($n = 0; $n < 40; ++$n) {
                $server->add($second . '-' . $n, $second);
            }
        }
        $client = new Client($this->config(), $server);

        $emails = array_column(iterator_to_array($client->paginate('list.subscribersHistory', ['list_id' => 1], 50)), 'email');

        self::assertCount(120, $emails);
        self::assertCount(120, array_unique($emails));
        self::assertLessThanOrEqual(6, count($server->queries));
    }

    /**
     * @dataProvider serverKinds
     */
    public function testMicrotimeEntriesAreAllRead(bool $inclusive): void
    {
        $server = new HistoryServer($inclusive);
        for ($n = 0; $n < 95; ++$n) {
            // Two entries share every other timestamp.
            $server->add('e' . $n, round(1563894796.9118 - intdiv($n, 2) * 0.0003, 4));
        }
        $client = new Client($this->config(), $server);

        $emails = array_column(iterator_to_array($client->paginate('list.subscribersHistory', ['list_id' => 1], 10)), 'email');

        self::assertCount(95, $emails);
        self::assertCount(95, array_unique($emails));
    }

    public function testEntriesAreNotLostWhenTheServerComparesWithMoreDigitsThanItShows(): void
    {
        $server = new HistoryServer();
        $server->add('newest', 1563894797.5, 1563894797.5);
        $server->add('a', 1563894796.9118, 1563894796.911849);
        $server->add('b', 1563894796.9118, 1563894796.911841);
        $server->add('oldest', 1563894790.25, 1563894790.25);
        $client = new Client($this->config(), $server);

        $emails = array_column(iterator_to_array($client->paginate('list.subscribersHistory', ['list_id' => 1], 2)), 'email');

        self::assertSame(['newest', 'a', 'b', 'oldest'], $emails);
    }

    /**
     * @return array<string, array{0: bool}>
     */
    public static function serverKinds(): array
    {
        return ['before means older than' => [false], 'before includes the moment itself' => [true]];
    }

    /**
     * @dataProvider serverKinds
     */
    public function testTwoEntriesThatAreAlikeInEveryFieldAreBothHandedOver(bool $inclusive): void
    {
        $server = new HistoryServer($inclusive);
        $server->add('newest', 1700000003);
        $server->add('twin', 1700000002);
        $server->add('twin', 1700000002);
        $server->add('oldest', 1700000001);
        $client = new Client($this->config(), $server);

        $emails = array_column(iterator_to_array($client->paginate('list.subscribersHistory', ['list_id' => 1], 2)), 'email');

        self::assertSame(['newest', 'twin', 'twin', 'oldest'], $emails);
    }

    public function testTheBeforeStyleCannotLoopForEver(): void
    {
        $server = new HistoryServer(false, true);
        foreach ([30, 20, 10] as $second) {
            $server->add('e' . $second, $second);
        }
        $client = new Client($this->config(), $server);

        $got = iterator_to_array($client->paginate('list.subscribersHistory', ['list_id' => 1], 2));

        self::assertCount(2, $got);
        self::assertLessThanOrEqual(3, count($server->queries));
    }

    /**
     * @dataProvider serverKinds
     */
    public function testMoreEntriesWithOneTimestampThanAPageHoldsDoNotStopTheOlderOnes(bool $inclusive): void
    {
        $server = new HistoryServer($inclusive);
        for ($n = 0; $n < 5; ++$n) {
            $server->add('same' . $n, 1700000002);
        }
        $server->add('older', 1700000001);
        $client = new Client($this->config(), $server);

        $emails = array_column(iterator_to_array($client->paginate('list.subscribersHistory', ['list_id' => 1], 2)), 'email');

        self::assertContains('older', $emails);
        self::assertCount(count($emails), array_unique($emails));
        self::assertLessThanOrEqual(6, count($server->queries));
    }

    public function testAnOperationThatIsNotPagedIsRefused(): void
    {
        [$client] = $this->mockClient();

        $error = $this->thrownBy(function () use ($client): void {
            $client->paginate('list.all');
        });

        self::assertInstanceOf(E\InvalidArgumentException::class, $error);
    }

    public function testAPageSizeAboveTheMaximumIsRefused(): void
    {
        [$client] = $this->mockClient();

        $error = $this->thrownBy(function () use ($client): void {
            $client->paginate('subscriber.search', [], 5000);
        });

        self::assertInstanceOf(E\InvalidArgumentException::class, $error);
    }

    public function testPaginateSendsNothingUntilItIsIterated(): void
    {
        [$client, $transport] = $this->mockClient();
        $client->paginate('subscriber.search', ['list_id' => 1]);

        self::assertCount(0, $transport->getRequests());
    }

    public function testAPageSizeBelowTheSmallestTheOperationTakesIsRefusedBeforeAnyCall(): void
    {
        [$client, $transport] = $this->mockClient();

        $error = $this->thrownBy(function () use ($client): void {
            $client->paginate('transactional.accountHistory', ['list_id' => 1], 49);
        });

        self::assertInstanceOf(E\InvalidArgumentException::class, $error);
        self::assertStringContainsString('between 50 and 10000', $error->getMessage());
        self::assertCount(0, $transport->getRequests());
        self::assertSame(50, Paging::describe('transactional.emailHistory')['min_size'] ?? null);
        self::assertSame(1, Paging::describe('subscriber.search')['min_size'] ?? null);
    }

    /**
     * The transactional history as the real API answers: whole
     * seconds, "before" leaves out the second itself, no cursor in the first call.
     */
    public function testTheTransactionalHistoryIsReadWholeWhenAPageEndsBetweenTwoEntriesOfOneSecond(): void
    {
        $server = new HistoryServer();
        for ($n = 0; $n < 130; ++$n) {
            // Entries 49 and 50, the last of the first page and the first of the second, share a second.
            $server->add('e' . $n, 1787000000 - (50 === $n ? 49 : $n));
        }
        $client = new Client($this->config(), $server);

        $emails = array_column(iterator_to_array($client->paginate('transactional.accountHistory', ['list_id' => 1], 50)), 'email');

        self::assertCount(130, $emails);
        self::assertCount(130, array_unique($emails));
        self::assertArrayNotHasKey('before_timestamp', $server->queries[0]);
        self::assertSame('1786999952', $server->queries[1]['before_timestamp']);
    }
}
