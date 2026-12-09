<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Unit;

use Newsman\Sdk\Model\ImportStatus;
use Newsman\Sdk\Model\MailingList;
use Newsman\Sdk\Model\Newsletter;
use Newsman\Sdk\Model\Subscriber;
use Newsman\Sdk\Model\SubscriberEvent;
use Newsman\Sdk\Model\TransactionalEvent;
use Newsman\Sdk\Tests\TestCase;

final class ModelTest extends TestCase
{
    private function subscriber(): Subscriber
    {
        return Subscriber::fromArray(['list_id' => 1234, 'subscriber_id' => 600000001, 'email' => 'a@x.ro', 'status' => 'subscribed', 'subscribe_date' => '2026-12-05 17:54:02', 'firstname' => 'A', 'lastname' => '', 'ip' => '1.2.3.4', 'tags' => ['vip'], 'props' => ['city' => 'Iași']]);
    }

    private function legacySubscriber(): Subscriber
    {
        return Subscriber::fromArray(['abonat_id' => 75005, 'email' => 'b@x.ro', 'subscription_date' => '2017-08-17 16:26:51', 'subscription_status' => 'unsubscribed']);
    }

    public function testASubscriberHasItsIdsAndStatus(): void
    {
        $subscriber = $this->subscriber();

        self::assertSame('600000001', $subscriber->getId());
        self::assertSame('1234', $subscriber->getListId());
        self::assertTrue($subscriber->isSubscribed());
        self::assertSame('2026-12-05 17:54:02', $subscriber->getSubscribeDate());
    }

    public function testASubscriberHasTagsPropsAndRawFields(): void
    {
        $subscriber = $this->subscriber();

        self::assertSame('Iași', $subscriber->getProp('city'));
        self::assertSame('x', $subscriber->getProp('none', 'x'));
        self::assertSame(['vip'], $subscriber->getTags());
        self::assertSame('1.2.3.4', $subscriber->get('ip'));
        self::assertSame('a@x.ro', $subscriber->toArray()['email']);
    }

    public function testASubscriberInTheLegacyFormatIsRead(): void
    {
        $subscriber = $this->legacySubscriber();

        self::assertSame('75005', $subscriber->getId());
        self::assertSame('unsubscribed', $subscriber->getStatus());
        self::assertFalse($subscriber->isSubscribed());
        self::assertSame('2017-08-17 16:26:51', $subscriber->getSubscribeDate());
        self::assertSame([], $subscriber->getProps());
    }

    public function testASubscriberWithANumericSubscriptionStatusIsSubscribed(): void
    {
        $subscriber = Subscriber::fromArray(['subscriber_id' => 1, 'status' => 'subscribed', 'subscription_status' => 1]);

        self::assertTrue($subscriber->isSubscribed());
    }

    public function testASubscriberListFromNullIsEmpty(): void
    {
        self::assertSame([], Subscriber::listFromArray(null));
    }

    public function testMailingListsAreReadFromAnArray(): void
    {
        $lists = MailingList::listFromArray([['list_id' => '1234', 'list_name' => 'Shop', 'list_type' => 'newsletter'], ['list_id' => '1235', 'list_name' => 'SMS', 'list_type' => 'sms']]);

        self::assertCount(2, $lists);
        self::assertSame('1234', $lists[0]->getId());
        self::assertSame('Shop', $lists[0]->getName());
    }

    public function testOnlyASmsListIsSms(): void
    {
        $lists = MailingList::listFromArray([['list_id' => '1234', 'list_name' => 'Shop', 'list_type' => 'newsletter'], ['list_id' => '1235', 'list_name' => 'SMS', 'list_type' => 'sms']]);

        self::assertFalse($lists[0]->isSms());
        self::assertTrue($lists[1]->isSms());
    }

    public function testAFinishedImportStatusHasItsCounts(): void
    {
        $status = ImportStatus::fromArray(['status' => 'finished', 'total_rows' => 1, 'data' => ['new' => 2, 'updated' => 0, 'invalid' => 1]]);

        self::assertTrue($status->isDone());
        self::assertTrue($status->isFinished());
        self::assertFalse($status->isFailed());
        self::assertSame(2, $status->getNewCount());
        self::assertSame(1, $status->getInvalidCount());
        self::assertSame(0, $status->getCount('duplicate'));
        self::assertSame(1, $status->getTotalRows());
    }

    public function testANewImportStatusIsNotDone(): void
    {
        self::assertFalse(ImportStatus::fromArray(['status' => 'new'])->isDone());
    }

    public function testAnImportStatusFromGarbageHasAnEmptyStatus(): void
    {
        self::assertSame('', ImportStatus::fromArray('garbage')->getStatus());
    }

    // The shapes below are the ones the real API returns.

    public function testATransactionalEventOfAViewHasItsSendAndItsDetails(): void
    {
        $event = TransactionalEvent::fromArray(['action' => 'view', 'timestamp' => 1796501411, 'data' => ['meta' => ['ip' => '1.2.3.4', 'subject' => 'Your order 7', 'useragent' => 'Mozilla/5.0'], 'send_id' => 'd28a6e4a-f0e7-11f1-b74a-f779be742060', 'email' => 'a@x.ro']]);

        self::assertSame('view', $event->getAction());
        self::assertTrue($event->is(TransactionalEvent::ACTION_VIEW));
        self::assertFalse($event->is(TransactionalEvent::ACTION_SEND));
        self::assertSame(1796501411, $event->getTimestamp());
        self::assertSame('a@x.ro', $event->getEmail());
        self::assertSame('d28a6e4a-f0e7-11f1-b74a-f779be742060', $event->getSendId());
        self::assertSame('Your order 7', $event->getSubject());
        self::assertSame('', $event->getReason());
        self::assertSame('Mozilla/5.0', $event->getMeta()['useragent']);
    }

    public function testATransactionalEventOfARejectHasAReasonAndNoSendId(): void
    {
        $event = TransactionalEvent::fromArray(['action' => 'reject', 'timestamp' => 1796499356, 'data' => ['meta' => ['reason' => 'notallowed_from_domain gmail.com', 'subject' => 'S'], 'email' => 'a@x.ro']]);

        self::assertTrue($event->is(TransactionalEvent::ACTION_REJECT));
        self::assertSame('', $event->getSendId());
        self::assertSame('a@x.ro', $event->getEmail());
        self::assertSame('notallowed_from_domain gmail.com', $event->getReason());
    }

    public function testATransactionalEventOfABounceGivesTheAnswerOfTheMailServerAsReason(): void
    {
        $event = TransactionalEvent::fromArray(['action' => 'bounce', 'timestamp' => 1773500523, 'data' => ['meta' => ['is_no_user_found' => true, 'bounce_error_message' => 'smtp; 550 5.1.1 Address does not exist', 'email_head' => 'Return-Path: <>', 'bounce_smtp_status' => '5.1.1', 'subject' => 'S'], 'send_id' => 'x', 'email' => 'a@x.ro']]);

        self::assertSame('smtp; 550 5.1.1 Address does not exist', $event->getReason());
        self::assertTrue($event->getMeta()['is_no_user_found']);
    }

    public function testATransactionalEventSurvivesAnAnswerWithoutItsParts(): void
    {
        foreach ([[], ['action' => 'send', 'data' => 'x'], ['action' => 'send', 'data' => ['meta' => 'x', 'email' => ['a'], 'send_id' => null]]] as $answer) {
            $event = TransactionalEvent::fromArray($answer);

            self::assertSame('', $event->getEmail());
            self::assertSame('', $event->getSendId());
            self::assertSame('', $event->getSubject());
            self::assertSame([], $event->getMeta());
            self::assertSame(0, $event->getTimestamp());
        }
    }

    public function testASubscriberEventOfANewsletterHasTheNewsletter(): void
    {
        $event = SubscriberEvent::fromArray(['action' => 'send', 'date' => '2026-12-05 22:01', 'meta' => ['ip' => '', 'newsletter_id' => 1600001, 'subject' => 'testing'], 'timestamp' => 1796500860, 'ip' => '', 'newsletter_id' => 1600001, 'subject' => 'testing']);

        self::assertTrue($event->is(SubscriberEvent::ACTION_SEND));
        self::assertSame(1796500860, $event->getTimestamp());
        self::assertSame('2026-12-05 22:01', $event->getDate());
        self::assertSame('1600001', $event->getNewsletterId());
        self::assertSame('testing', $event->getSubject());
    }

    public function testASubscriberEventOfASubscribeHasNoNewsletter(): void
    {
        $event = SubscriberEvent::fromArray(['action' => 'subscribe', 'date' => '2026-10-26 20:15', 'meta' => ['sub_type' => 'api_saved'], 'timestamp' => 1793038500, 'sub_type' => 'api_saved', 'ip' => '1.2.3.4']);

        self::assertSame('subscribe', $event->getAction());
        self::assertSame('', $event->getNewsletterId());
        self::assertSame('', $event->getSubject());
        self::assertSame(['sub_type' => 'api_saved'], $event->getMeta());
        self::assertSame('1.2.3.4', $event->get('ip'));
    }

    public function testASubscriberEventReadsTheNewsletterBesideMetaWhenMetaIsMissing(): void
    {
        $event = SubscriberEvent::fromArray(['action' => 'send', 'newsletter_id' => 7, 'subject' => 'S']);

        self::assertSame('7', $event->getNewsletterId());
        self::assertSame('S', $event->getSubject());
        self::assertSame([], $event->getMeta());
    }

    private function newsletter(): Newsletter
    {
        return Newsletter::fromArray([
            'newsletter_id' => '1600001', 'subject' => 'testing',
            'segments' => [['segment_id' => '332602', 'segment_name' => 'Test Segment 1']], 'skip_segments' => [['segment_id' => '332603', 'segment_name' => 'Test Segment 2']],
            'status' => '5', 'create_date' => '2026-12-05 21:59:45', 'send_date' => '2026-12-05 22:01:01',
            'stats' => ['unique_views' => '2', 'total_views' => '3', 'unique_view_rate' => '25.00', 'unique_clicks' => '1', 'total_clicks' => '1', 'unique_click_rate' => '', 'ctor' => 0, 'total_sent' => '8', 'sent_per_minute' => '8', 'send_duration_minutes' => 1, 'unsubcribes' => '4', 'unsubscribe_rate' => 0, 'spam_reports' => '5', 'spam_reports_rate' => 0, 'bounces' => '6', 'bounce_rate' => 0, 'ecommerce' => ['no_orders' => 0]],
            'view_online_link' => 'https://nz.ly/0bqEO', 'visual_report_link' => 'https://newsman.app/public/clicksreport/1/2/3',
            'preview' => ['thumb' => ['src' => null, 'width' => 0, 'height' => 0], 'full' => ['src' => null]],
        ]);
    }

    public function testANewsletterHasItsSubjectStatusDatesAndLinks(): void
    {
        $newsletter = $this->newsletter();

        self::assertSame('1600001', $newsletter->getId());
        self::assertSame('testing', $newsletter->getSubject());
        self::assertSame(Newsletter::STATUS_SENT, $newsletter->getStatus());
        self::assertTrue($newsletter->isSent());
        self::assertFalse($newsletter->isSending());
        self::assertSame('2026-12-05 21:59:45', $newsletter->getCreateDate());
        self::assertSame('2026-12-05 22:01:01', $newsletter->getSendDate());
        self::assertSame('https://nz.ly/0bqEO', $newsletter->getViewOnlineLink());
        self::assertSame('https://newsman.app/public/clicksreport/1/2/3', $newsletter->getReportLink());
    }

    public function testANewsletterHasItsSegmentsByIdAndItsFigures(): void
    {
        $newsletter = $this->newsletter();

        self::assertSame(['332602' => 'Test Segment 1'], $newsletter->getSegments());
        self::assertSame(['332603' => 'Test Segment 2'], $newsletter->getSkippedSegments());
        self::assertSame(8, $newsletter->getTotalSent());
        self::assertSame(2, $newsletter->getUniqueViews());
        self::assertSame(1, $newsletter->getUniqueClicks());
        self::assertSame(4, $newsletter->getUnsubscribes());
        self::assertSame(5, $newsletter->getSpamReports());
        self::assertSame(6, $newsletter->getBounces());
        self::assertSame(3, $newsletter->getStat('total_views'));
        self::assertSame(0, $newsletter->getStat('unique_click_rate'));
        self::assertSame(0, $newsletter->getStat('no_such_figure'));
        self::assertSame('25.00', $newsletter->getStats()['unique_view_rate']);
    }

    public function testANewsletterThatWasNotSentYetHasNoSendDateAndTheRightStatus(): void
    {
        $new = Newsletter::fromArray(['newsletter_id' => '9', 'status' => '0', 'send_date' => null, 'segments' => [], 'stats' => null]);
        $sending = Newsletter::fromArray(['status' => '2']);
        $resumed = Newsletter::fromArray(['status' => 4]);
        $cancelled = Newsletter::fromArray(['status' => '-1']);

        self::assertSame(Newsletter::STATUS_NEW, $new->getStatus());
        self::assertFalse($new->isSent());
        self::assertSame('', $new->getSendDate());
        self::assertSame([], $new->getSegments());
        self::assertSame(0, $new->getTotalSent());
        self::assertTrue($sending->isSending());
        self::assertTrue($resumed->isSending());
        self::assertSame(Newsletter::STATUS_CANCELLED, $cancelled->getStatus());
        self::assertFalse($cancelled->isSending());
    }

    public function testTheUnsubscribesOfANewsletterAreReadUnderTheRightSpellingToo(): void
    {
        self::assertSame(3, Newsletter::fromArray(['stats' => ['unsubscribes' => '3', 'unsubcribes' => '9']])->getUnsubscribes());
        self::assertSame(0, Newsletter::fromArray(['stats' => []])->getUnsubscribes());
    }
}
