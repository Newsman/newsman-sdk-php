<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Live;

use Newsman\Sdk\Client;
use Newsman\Sdk\Config;
use Newsman\Sdk\Exception as E;
use Newsman\Sdk\Helper\CsvDownloader;
use Newsman\Sdk\Message\TransactionalMailer;
use Newsman\Sdk\Model;
use Newsman\Sdk\Remarketing\TrackingScript;

/**
 * Read-only calls against the real API.
 */
final class LiveReadTest extends LiveTestCase
{
    /** @var array<int, array<string, mixed>> */
    private $lists = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->lists = $this->live->call('list.all');
    }

    public function testListAllReturnsTheLists(): void
    {
        $this->assertIsArray($this->lists);
        $this->assertGreaterThan(0, count($this->lists));
        $this->assertArrayHasKey('list_id', $this->lists[0]);
    }

    public function testListCountIsANumber(): void
    {
        $count = $this->live->call('list.count', ['list_id' => $this->lists[0]['list_id']]);

        $this->assertIsNumeric($count);
    }

    public function testAMissingParameterIsReportedBeforeTheCall(): void
    {
        $error = $this->thrownBy(function () {
            $this->live->call('list.count');
        });

        $this->assertInstanceOf(E\MissingParameterException::class, $error);
        $this->assertSame('list_id', $error->getParameter());
    }

    public function testAnUnknownNamespaceIsAnUnknownOperation(): void
    {
        $error = $this->thrownBy(function () {
            $this->live->call('nope.nope');
        });

        $this->assertInstanceOf(E\UnknownOperationException::class, $error);
    }

    public function testAWrongKeyIsAnAuthenticationError(): void
    {
        $error = $this->thrownBy(function () {
            Client::create('1-00000000000000000000000000000000')->call('list.all');
        });

        $this->assertInstanceOf(E\AuthenticationException::class, $error);
    }

    public function testAnAddressThatIsNotTheApiEndpointIsAnInvalidResponse(): void
    {
        $token = $this->token;

        $error = $this->thrownBy(function () use ($token) {
            (new Client((new Config($token))->withEndpoint('https://api.newsman.app/')))->call('list.all');
        });

        $this->assertInstanceOf(E\InvalidResponseException::class, $error);
    }

    public function testAHostThatDoesNotExistIsATransportError(): void
    {
        $token = $this->token;

        $error = $this->thrownBy(function () use ($token) {
            (new Client((new Config($token))->withEndpoint('https://nonexistent.invalid/v2/')->withConnectTimeout(3)))->call('list.all');
        });

        $this->assertInstanceOf(E\TransportException::class, $error);
    }

    public function testNewsletterCsvStartsWithTheNewsletterIdColumn(): void
    {
        $csv = $this->live->newsletter()->allCsv($this->testListId(), ['limit' => 1]);

        $this->assertSame(0, strpos($csv, '"newsletter_id"'));
    }

    public function testAnOperationWithoutACsvVariantIsRefusedWithCode405(): void
    {
        $listId = $this->testListId();

        $error = $this->thrownBy(function () use ($listId) {
            $this->live->callCsv('list.count', ['list_id' => $listId]);
        });

        $this->assertInstanceOf(E\ApiException::class, $error);
        $this->assertSame(405, $error->getErrorCode());
    }

    public function testListModelsAreBuiltFromTheLists(): void
    {
        $this->testListId();

        $models = Model\MailingList::listFromArray($this->lists);

        $this->assertCount(count($this->lists), $models);
        $this->assertNotSame('', $models[0]->getId());
        $this->assertNotSame('', $models[0]->getName());
        $this->assertContains($models[0]->getType(), ['newsletter', 'sms']);
    }

    public function testRemarketingSettingsGiveATrackingScript(): void
    {
        $listId = $this->testListId();

        $script = TrackingScript::fromSettings($this->live->remarketing()->getSettings($listId));

        $this->assertMatchesRegularExpression('/^\d+-' . $listId . '-[0-9a-f]+-[0-9a-f]+$/', $script->getRemarketingId());
        $this->assertStringContainsString('data-site-id', $script->render());
    }

    public function testPagingSubscriberSearchGivesEverySubscriberOnceAtLeastAsManyAsTheCount(): void
    {
        $listId = $this->testListId();

        $all = $this->searchEmails($listId);
        $total = $this->live->list()->count($listId);

        $this->assertGreaterThanOrEqual((int) $total, count($all));
        $this->assertCount(count($all), array_unique($all));
    }

    public function testPagingWithADifferentPageSizeGivesTheSameSubscribers(): void
    {
        $listId = $this->testListId();
        $all = $this->searchEmails($listId);

        $all2 = [];
        foreach ($this->live->paginate('list.getSubscribers', ['list_id' => $listId, 'status' => 'subscribed', 'since' => null], 70) as $row) {
            $all2[] = $row['email'];
        }

        $this->assertCount(count($all), $all2);
        $this->assertCount(count($all2), array_unique($all2));
    }

    public function testTheSubscriberHistoryIsPagedNewestFirst(): void
    {
        $listId = $this->testListId();

        $history = [];
        foreach ($this->live->paginate('list.subscribersHistory', ['list_id' => $listId], 50) as $entry) {
            $history[] = $entry['timestamp'] ?? null;
            if (count($history) >= 120) {
                break;
            }
        }
        $sorted = $history;
        rsort($sorted);

        $this->assertSame($sorted, $history);
    }

    /**
     * What Pagination\Paging relies on for the transactional history: whole seconds, newest
     * first, pages that add up to the answer of one large call, and no page below 50.
     */
    public function testTheTransactionalHistoryPagedIsTheHistoryOfOneCall(): void
    {
        $params = ['list_id' => $this->testListId(), 'account_id' => $this->smtpAccountId()];

        $once = $this->live->call('transactional.accountHistory', $params + ['count' => 10000]);
        $this->assertIsArray($once);
        if (count($once) >= 10000) {
            $this->markTestSkipped('The account has more history than one call returns.');
        }
        $paged = iterator_to_array($this->live->paginate('transactional.accountHistory', $params, 50), false);
        if (count($paged) !== count($once)) {
            // An entry may have been added between the two reads: read once more.
            $once = $this->live->call('transactional.accountHistory', $params + ['count' => 10000]);
        }

        $this->assertSame($once, $paged);
        foreach ($once as $entry) {
            $this->assertIsString($entry['action']);
            $this->assertIsInt($entry['timestamp']);
            $this->assertIsArray($entry['data']);
        }
        $timestamps = array_column($once, 'timestamp');
        $sorted = $timestamps;
        rsort($sorted);
        $this->assertSame($sorted, $timestamps);
    }

    public function testTheTransactionalHistoryStillRefusesAPageBelowFifty(): void
    {
        $live = $this->live;
        $params = ['list_id' => $this->testListId(), 'account_id' => $this->smtpAccountId(), 'count' => 49];

        $error = null;
        try {
            $live->call('transactional.accountHistory', $params);
        } catch (E\ApiException $exception) {
            $error = $exception;
        }

        $this->assertNotNull($error, 'The API takes a page below 50 now: drop the minimum in Pagination\Paging.');
        $this->assertStringContainsString('between 50 and 10000', $error->getMessage());
    }

    public function testTheStatusOfARealSendIsReadFromTheHistory(): void
    {
        $listId = $this->testListId();
        $accountId = $this->smtpAccountId();
        $sent = null;
        foreach (Model\TransactionalEvent::listFromArray($this->live->call('transactional.accountHistory', ['list_id' => $listId, 'account_id' => $accountId, 'count' => 1000])) as $event) {
            $this->assertNotSame('', $event->getAction());
            $this->assertGreaterThan(1500000000, $event->getTimestamp());
            $this->assertNotSame('', $event->getEmail());
            if (null === $sent && $event->is(Model\TransactionalEvent::ACTION_SEND)) {
                $sent = $event;
            }
        }
        if (null === $sent) {
            $this->markTestSkipped('The SMTP account has no sent message in its history.');
        }

        $status = (new TransactionalMailer($this->live, $listId, $accountId))->status($sent->getSendId(), $sent->getEmail());

        $this->assertTrue($status->isSent());
        $this->assertFalse($status->isRejected());
        $this->assertNotSame([], $status->getEvents());
        foreach ($status->getEvents() as $event) {
            $this->assertSame($sent->getSendId(), $event->getSendId());
        }
        // The send id carries the time of the send: the "send" entry is from that moment.
        $unknown = (new TransactionalMailer($this->live, $listId, $accountId))->status('00000000-0000-1000-8000-000000000000', $sent->getEmail());
        $this->assertTrue($unknown->isPending());
    }

    public function testNewsletterModelsAreBuiltFromTheNewsletters(): void
    {
        $listId = $this->testListId();

        $all = $this->live->newsletter()->all($listId, ['status' => 'all', 'days' => 3650]);
        if ([] === $all) {
            $this->markTestSkipped('The test list has no newsletter.');
        }

        foreach (Model\Newsletter::listFromArray($all) as $newsletter) {
            $this->assertNotSame('', $newsletter->getId());
            $this->assertContains($newsletter->getStatus(), [-1, 0, 1, 2, 3, 4, 5]);
            $this->assertNotSame('', $newsletter->getCreateDate());
            $this->assertArrayHasKey('total_sent', $newsletter->getStats());
            $this->assertGreaterThanOrEqual($newsletter->getUniqueViews(), $newsletter->getTotalSent());
            if ($newsletter->isSent()) {
                $this->assertNotSame('', $newsletter->getSendDate());
            }
        }
        // What the notes of newsletter.all say about status: numbers, not words.
        $sent = $this->live->newsletter()->all($listId, ['status' => Model\Newsletter::STATUS_SENT, 'days' => 3650]);
        $this->assertLessThanOrEqual(count($all), count($sent));
        $this->assertSame([], $this->live->newsletter()->all($listId, ['status' => 'sent', 'days' => 3650]));
    }

    public function testSubscriberEventModelsAreBuiltFromTheHistoryOfASubscriber(): void
    {
        $subscriber = $this->live->subscriber()->getByEmail($this->testListId(), $this->testEmail());

        $events = Model\SubscriberEvent::listFromArray($this->live->subscriber()->history($subscriber['subscriber_id']));

        $this->assertNotSame([], $events);
        $previous = PHP_INT_MAX;
        foreach ($events as $event) {
            $this->assertNotSame('', $event->getAction());
            $this->assertNotSame('', $event->getDate());
            $this->assertLessThanOrEqual($previous, $event->getTimestamp());
            $previous = $event->getTimestamp();
        }
    }

    public function testTheSubscribedDownloadHasAtLeastTheSubscribersAndAnEmailColumn(): void
    {
        $listId = $this->testListId();
        $all = $this->searchEmails($listId);

        $link = $this->live->download()->subscribed($listId);
        $rows = 0;
        $firstRow = null;
        foreach ((new CsvDownloader())->rows($link) as $row) {
            $firstRow = $firstRow ?? $row;
            ++$rows;
        }

        $this->assertGreaterThanOrEqual(count($all), $rows);
        $this->assertArrayHasKey('email', (array) $firstRow);
    }

    /**
     * @return array<int, string>
     */
    private function searchEmails(int $listId): array
    {
        $emails = [];
        foreach ($this->live->paginate('subscriber.search', ['list_id' => $listId, 'keywords' => '', 'status' => 'subscribed', 'since' => null], 100) as $row) {
            $emails[] = $row['email'];
        }

        return $emails;
    }

    private function thrownBy(callable $callable): ?\Throwable
    {
        try {
            $callable();
        } catch (\Throwable $throwable) {
            return $throwable;
        }

        return null;
    }
}
