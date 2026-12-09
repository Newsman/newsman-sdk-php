<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Unit;

use Newsman\Sdk\Exception as E;
use Newsman\Sdk\Message\TransactionalMailer;
use Newsman\Sdk\Model\SendResult;
use Newsman\Sdk\Model\SendStatus;
use Newsman\Sdk\Testing\MockTransport;
use Newsman\Sdk\Tests\TestCase;

/**
 * What became of a transactional email, read from the history. The entries have the shape the
 * real API returns: the send is made at 1796501388, and its "send" entry has 1796501389.
 */
final class SendStatusTest extends TestCase
{
    private const SEND_ID = 'd28a6e4a-f0e7-11f1-b74a-f779be742060';
    private const SENT_AT = 1796501388;
    private const EMAIL = 'john@x.ro';

    /**
     * @param array<string, mixed> $meta
     *
     * @return array<string, mixed>
     */
    private static function entry(string $action, int $timestamp, ?string $sendId, array $meta = []): array
    {
        $data = ['meta' => $meta + ['subject' => 'Your order'], 'email' => self::EMAIL];
        if (null !== $sendId) {
            $data['send_id'] = $sendId;
        }

        return ['action' => $action, 'timestamp' => $timestamp, 'data' => $data];
    }

    /**
     * @param array<int, array<string, mixed>> ...$pages The history, one answer per call, newest first
     */
    private function statusFrom(array ...$pages): SendStatus
    {
        return $this->statusAndTransport(self::SEND_ID, ...$pages)[0];
    }

    /**
     * @param array<int, array<string, mixed>> ...$pages
     *
     * @return array{0: SendStatus, 1: MockTransport}
     */
    private function statusAndTransport(string $sendId, array ...$pages): array
    {
        [$client, $transport] = $this->mockClient();
        foreach ($pages as $page) {
            $transport->queueResult($page);
        }

        return [(new TransactionalMailer($client, 9, 'acc1'))->status($sendId, self::EMAIL), $transport];
    }

    public function testAMessageThatWasSentAndOpenedIsViewed(): void
    {
        $status = $this->statusFrom([
            self::entry('view', self::SENT_AT + 23, self::SEND_ID, ['ip' => '1.2.3.4', 'useragent' => 'Mozilla/5.0']),
            self::entry('send', self::SENT_AT + 1, self::SEND_ID),
        ]);

        self::assertSame(SendStatus::STATE_VIEWED, $status->getState());
        self::assertTrue($status->isSent());
        self::assertTrue($status->isViewed());
        self::assertFalse($status->isFailed());
        self::assertFalse($status->isPending());
        self::assertSame('', $status->getReason());
        self::assertSame(['view', 'send'], array_map(static function ($event): string {
            return $event->getAction();
        }, $status->getEvents()));
        self::assertSame(self::SEND_ID, $status->getSendId());
        self::assertSame(self::EMAIL, $status->getEmail());
    }

    public function testAMessageThatWasOnlySentIsSent(): void
    {
        $status = $this->statusFrom([self::entry('send', self::SENT_AT + 1, self::SEND_ID)]);

        self::assertSame(SendStatus::STATE_SENT, $status->getState());
        self::assertTrue($status->isSent());
        self::assertFalse($status->isViewed());
    }

    public function testTheHistoryOfTheRecipientIsAskedFromTheSmtpAccountOfTheMailer(): void
    {
        [, $transport] = $this->statusAndTransport(self::SEND_ID, []);
        $url = $transport->getLastRequest()->getUrl();

        self::assertCount(1, $transport->getRequests());
        self::assertStringContainsString('/transactional/emailHistory?', $url);
        self::assertStringContainsString('list_id=9', $url);
        self::assertStringContainsString('email=john%40x.ro', $url);
        self::assertStringContainsString('account_id=acc1', $url);
        self::assertStringContainsString('count=100', $url);
    }

    public function testOnlyTheEntriesOfThisSendCount(): void
    {
        $status = $this->statusFrom([
            self::entry('bounce', self::SENT_AT + 9, 'ffffffff-f0e7-11f1-b74a-f779be742060', ['bounce_error_message' => 'smtp; 550 no such user']),
            self::entry('send', self::SENT_AT + 1, self::SEND_ID),
            self::entry('send', self::SENT_AT, 'ffffffff-f0e7-11f1-b74a-f779be742060'),
        ]);

        self::assertSame(SendStatus::STATE_SENT, $status->getState());
        self::assertCount(1, $status->getEvents());
    }

    public function testNothingInTheHistoryIsPending(): void
    {
        $status = $this->statusFrom([]);

        self::assertSame(SendStatus::STATE_PENDING, $status->getState());
        self::assertTrue($status->isPending());
        self::assertFalse($status->isSent());
        self::assertSame([], $status->getEvents());
    }

    public function testAMessageGivenBackIsBouncedWithTheAnswerOfTheMailServer(): void
    {
        $status = $this->statusFrom([
            self::entry('bounce', self::SENT_AT + 6, self::SEND_ID, ['is_no_user_found' => true, 'bounce_error_message' => 'smtp; 550 5.1.1 Recipient address rejected', 'bounce_smtp_status' => '5.1.1']),
            self::entry('send', self::SENT_AT + 1, self::SEND_ID),
        ]);

        self::assertSame(SendStatus::STATE_BOUNCED, $status->getState());
        self::assertTrue($status->isBounced());
        self::assertTrue($status->isFailed());
        self::assertTrue($status->isSent(), 'It was handed over before it came back.');
        self::assertSame('smtp; 550 5.1.1 Recipient address rejected', $status->getReason());
    }

    public function testARejectFromTheMomentOfTheSendIsThisSendsAlthoughItCarriesNoSendId(): void
    {
        $status = $this->statusFrom([
            self::entry('reject', self::SENT_AT + 1, null, ['reason' => 'notallowed_from_domain example.org']),
        ]);

        self::assertSame(SendStatus::STATE_REJECTED, $status->getState());
        self::assertTrue($status->isRejected());
        self::assertTrue($status->isFailed());
        self::assertFalse($status->isSent());
        self::assertSame('notallowed_from_domain example.org', $status->getReason());
    }

    /**
     * @dataProvider rejectsOfOtherMoments
     */
    public function testARejectFromAnotherMomentIsNotThisSends(int $secondsFromTheSend): void
    {
        $status = $this->statusFrom([
            self::entry('reject', self::SENT_AT + $secondsFromTheSend, null, ['reason' => 'notallowed_from_domain example.org']),
        ]);

        self::assertSame(SendStatus::STATE_PENDING, $status->getState());
    }

    /**
     * @return array<string, array{0: int}>
     */
    public static function rejectsOfOtherMoments(): array
    {
        return ['a minute later' => [31], 'an hour later' => [3600], 'just before' => [-3], 'a day before' => [-86400]];
    }

    public function testTheEdgesOfTheMomentOfTheSendStillCount(): void
    {
        foreach ([-2, 0, 30] as $seconds) {
            $status = $this->statusFrom([self::entry('reject', self::SENT_AT + $seconds, null, ['reason' => 'r'])]);
            self::assertTrue($status->isRejected(), $seconds . ' seconds from the send');
        }
    }

    public function testARejectOfTheSameMomentDoesNotCountWhenTheMessageHasItsOwnEntries(): void
    {
        $status = $this->statusFrom([
            self::entry('reject', self::SENT_AT + 2, null, ['reason' => 'notallowed_from_domain other.org']),
            self::entry('send', self::SENT_AT + 1, self::SEND_ID),
        ]);

        self::assertSame(SendStatus::STATE_SENT, $status->getState());
        self::assertFalse($status->isRejected());
    }

    public function testReadingStopsAtTheEntriesOlderThanTheSend(): void
    {
        $page = [self::entry('send', self::SENT_AT + 1, self::SEND_ID)];
        for ($n = 1; $n < 100; ++$n) {
            $page[] = self::entry('send', self::SENT_AT - 100 * $n, 'ffffffff-f0e7-11f1-b74a-f779be742060');
        }

        [$status, $transport] = $this->statusAndTransport(self::SEND_ID, $page);

        self::assertTrue($status->isSent());
        self::assertCount(1, $transport->getRequests(), 'A full page of older entries must not lead to a second call.');
    }

    public function testASendIdWithoutATimeIsMatchedByItsIdOnlyAndNeverToAReject(): void
    {
        [$status] = $this->statusAndTransport('abc-123', [
            self::entry('reject', self::SENT_AT + 1, null, ['reason' => 'r']),
            self::entry('view', self::SENT_AT - 500000, 'ABC-123'),
            self::entry('send', self::SENT_AT - 500100, 'abc-123'),
        ]);

        self::assertSame(SendStatus::STATE_VIEWED, $status->getState());
        self::assertCount(2, $status->getEvents());
    }

    public function testTheStatusOfASendResultUsesItsIdAndAddress(): void
    {
        [$client, $transport] = $this->mockClient();
        $transport->queueResult([self::entry('send', self::SENT_AT + 1, self::SEND_ID)]);
        $result = SendResult::fromArray(['email' => self::EMAIL, 'status' => 'queued', 'reason' => '', 'send_id' => self::SEND_ID]);

        $status = (new TransactionalMailer($client, 9))->statusOf($result);

        self::assertTrue($status->isSent());
        self::assertStringNotContainsString('account_id', $transport->getLastRequest()->getUrl());
    }

    public function testARefusedRecipientHasNoStatusToAskFor(): void
    {
        [$client, $transport] = $this->mockClient();
        $mailer = new TransactionalMailer($client, 9);
        $refused = SendResult::fromArray(['email' => self::EMAIL, 'status' => 'invalid', 'reason' => 'Invalid regex email', 'send_id' => null]);

        self::assertInstanceOf(E\InvalidArgumentException::class, $this->thrownBy(static function () use ($mailer, $refused): void {
            $mailer->statusOf($refused);
        }));
        self::assertInstanceOf(E\InvalidArgumentException::class, $this->thrownBy(static function () use ($mailer): void {
            $mailer->status(self::SEND_ID, ' ');
        }));
        self::assertCount(0, $transport->getRequests());
    }

    public function testAClickIsFurtherThanAView(): void
    {
        $status = $this->statusFrom([
            self::entry('view', self::SENT_AT + 50, self::SEND_ID),
            self::entry('click', self::SENT_AT + 40, self::SEND_ID),
            self::entry('view', self::SENT_AT + 30, self::SEND_ID),
            self::entry('send', self::SENT_AT + 1, self::SEND_ID),
        ]);

        self::assertSame(SendStatus::STATE_CLICKED, $status->getState());
        self::assertTrue($status->has('click'));
        self::assertFalse($status->has('bounce'));
    }

    public function testReadingStopsAfterAThousandEntriesWhenTheSendIdCarriesNoTime(): void
    {
        $pages = [];
        for ($page = 0; $page < 12; ++$page) {
            $entries = [];
            for ($n = 0; $n < 100; ++$n) {
                $entries[] = self::entry('send', self::SENT_AT - ($page * 100 + $n), 'other-' . $page . '-' . $n);
            }
            $pages[] = $entries;
        }

        [$status, $transport] = $this->statusAndTransport('abc-123', ...$pages);

        self::assertTrue($status->isPending());
        self::assertCount(10, $transport->getRequests());
    }
}
