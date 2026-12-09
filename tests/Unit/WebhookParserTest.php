<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Unit;

use Newsman\Sdk\Exception as E;
use Newsman\Sdk\Operations;
use Newsman\Sdk\Tests\TestCase;
use Newsman\Sdk\Webhook\WebhookEvent;
use Newsman\Sdk\Webhook\WebhookParser;

final class WebhookParserTest extends TestCase
{
    /**
     * @return WebhookEvent[]
     */
    private function events(): array
    {
        return WebhookParser::fromPost(['newsman_events' => json_encode([
            ['type' => 'subscribe', 'data' => ['email' => ' a@x.ro ']],
            ['type' => 'subscribe_confirm', 'data' => ['email' => 'b@x.ro']],
            ['type' => 'unsub', 'data' => ['email' => 'c@x.ro', 'send_id' => 's1']],
            ['type' => 'bounce', 'data' => ['email' => 'd@x.ro', 'hard_bounce' => true]],
            ['type' => 'bounce', 'data' => ['email' => 'e@x.ro', 'hard_bounce' => false]],
            ['type' => 'bounce', 'data' => ['email' => 'f@x.ro', 'meta' => ['reason' => 'soft bounce: mailbox full', 'subject' => 'S']]],
            ['type' => 'bounce', 'data' => ['email' => 'g@x.ro', 'meta' => ['reason' => 'hard']]],
            ['type' => 'spam', 'data' => ['email' => 'h@x.ro']],
            ['type' => 'import', 'data' => []],
            ['type' => 'click', 'data' => ['email' => 'i@x.ro', 'url' => 'https://x.ro']],
            ['no_type' => true], 'garbage', ['type' => ''],
            ['type' => 'view'],
        ])]);
    }

    public function testEntriesWithoutAUsableTypeAreSkipped(): void
    {
        self::assertCount(11, $this->events());
    }

    public function testTheEmailIsTrimmed(): void
    {
        self::assertSame('a@x.ro', $this->events()[0]->getEmail());
    }

    public function testAnEventWithoutAnEmailHasAnEmptyEmail(): void
    {
        self::assertSame('', $this->events()[8]->getEmail());
    }

    public function testSubscribeAndConfirmationEventsAreSubscribes(): void
    {
        $events = $this->events();

        self::assertTrue($events[0]->isSubscribe());
        self::assertTrue($events[1]->isSubscribe());
    }

    public function testAnUnsubscribeEventHasItsSendId(): void
    {
        $event = $this->events()[2];

        self::assertTrue($event->isUnsubscribe());
        self::assertSame('s1', $event->getSendId());
    }

    public function testAHardBounceIsRecognisedFromTheFlag(): void
    {
        $events = $this->events();

        self::assertTrue($events[3]->isHardBounce());
        self::assertFalse($events[4]->isHardBounce());
    }

    public function testABounceIsRecognisedFromTheReason(): void
    {
        $events = $this->events();

        self::assertFalse($events[5]->isHardBounce());
        self::assertTrue($events[6]->isHardBounce());
    }

    public function testAnEventGivesItsMetaAndData(): void
    {
        $events = $this->events();

        self::assertSame('S', $events[5]->getMeta('subject'));
        self::assertSame('https://x.ro', $events[9]->get('url'));
        self::assertSame([], $events[10]->getData());
        self::assertTrue($events[10]->is(WebhookEvent::TYPE_VIEW));
    }

    public function testTheEventsThatMeanStopSendingAreFlagged(): void
    {
        $flags = array_map(static function (WebhookEvent $event): bool {
            return $event->shouldStopSending();
        }, $this->events());

        self::assertSame([false, false, true, true, false, false, true, true, false, false, false], $flags);
    }

    public function testAnEmptyPostGivesNoEvents(): void
    {
        self::assertSame([], WebhookParser::fromPost([]));
    }

    public function testAnEmptyEventsFieldGivesNoEvents(): void
    {
        self::assertSame([], WebhookParser::fromPost(['newsman_events' => '']));
    }

    public function testASingleEventObjectIsParsed(): void
    {
        self::assertCount(1, WebhookParser::parse(['type' => 'unsub', 'data' => ['email' => 'z@x.ro']]));
    }

    public function testAListWithOneEventWithoutDataIsParsed(): void
    {
        self::assertCount(1, WebhookParser::parse([['type' => 'unsub']]));
    }

    public function testInvalidJsonIsRefused(): void
    {
        $error = $this->thrownBy(static function (): void {
            WebhookParser::fromPost(['newsman_events' => 'not json']);
        });

        self::assertInstanceOf(E\InvalidArgumentException::class, $error);
    }

    public function testAScalarPayloadIsRefused(): void
    {
        $error = $this->thrownBy(static function (): void {
            WebhookParser::parse(5);
        });

        self::assertInstanceOf(E\InvalidArgumentException::class, $error);
    }

    public function testTheSameSecretIsValid(): void
    {
        self::assertTrue(WebhookParser::isSecretValid('s3cret', 's3cret'));
    }

    public function testASecretWithAnotherCaseIsInvalid(): void
    {
        self::assertFalse(WebhookParser::isSecretValid('s3cret', 'S3cret'));
    }

    public function testAnEmptySecretIsInvalid(): void
    {
        self::assertFalse(WebhookParser::isSecretValid('', ''));
    }

    public function testAMissingSecretIsInvalid(): void
    {
        self::assertFalse(WebhookParser::isSecretValid('s3cret', null));
    }

    public function testASecretGivenAsAnArrayIsInvalid(): void
    {
        self::assertFalse(WebhookParser::isSecretValid('s3cret', ['s3cret']));
    }

    public function testTheListEventsAreNineAndMatchTheSpecification(): void
    {
        $description = Operations::describe('webhook.setListWebhook')['params']['events']['description'];

        self::assertCount(9, WebhookEvent::LIST_EVENTS);
        foreach (WebhookEvent::LIST_EVENTS as $event) {
            self::assertStringContainsString('"' . $event . '"', $description, "The event $event is missing from the specification.");
        }
    }

    /**
     * The payloads as NewsMAN describes them.
     *
     * @return WebhookEvent[]
     */
    private function listEvents(): array
    {
        $subscriber = [
            'newsletter_id' => 512345,
            'subject' => 'Reduceri de iarnă -30%',
            'view_online_url' => 'https://short.example/aB3xY',
            'subscriber_id' => 98765432,
            'email' => 'ana.popescu@example.com',
            'firstname' => 'Ana',
            'lastname' => 'Popescu',
        ];

        return WebhookParser::fromPost(['newsman_events' => json_encode([
            ['type' => 'view', 'timestamp' => 1765195320, 'data' => $subscriber],
            ['type' => 'click', 'timestamp' => 1765195377, 'data' => $subscriber + ['link' => 'https://shop.example.com/promo?utm_source=newsman']],
            ['type' => 'newsletter_status', 'timestamp' => 1765190400, 'data' => ['newsletter_id' => 512345, 'status' => 5]],
        ])]);
    }

    public function testAViewAndAClickGiveTheirFieldsByName(): void
    {
        [$view, $click] = $this->listEvents();

        self::assertSame('view', $view->getType());
        self::assertSame(1765195320, $view->getTimestamp());
        self::assertNotNull($view->getDate());
        self::assertSame('2025-12-08T12:02:00+00:00', $view->getDate()->format(DATE_ATOM));
        self::assertSame('512345', $view->getNewsletterId());
        self::assertSame('98765432', $view->getSubscriberId());
        self::assertSame('Reduceri de iarnă -30%', $view->getSubject());
        self::assertSame('https://short.example/aB3xY', $view->getViewOnlineUrl());
        self::assertSame('ana.popescu@example.com', $view->getEmail());
        self::assertSame('Ana', $view->getFirstname());
        self::assertSame('Popescu', $view->getLastname());
        self::assertSame('', $view->getLink());
        self::assertNull($view->getNewsletterStatus());
        self::assertFalse($view->shouldStopSending());

        self::assertSame(1765195377, $click->getTimestamp());
        self::assertSame('https://shop.example.com/promo?utm_source=newsman', $click->getLink());
        self::assertSame('512345', $click->getNewsletterId());
    }

    public function testANewsletterStatusEventGivesTheStatusAsANumber(): void
    {
        $status = $this->listEvents()[2];

        self::assertSame('512345', $status->getNewsletterId());
        self::assertSame(5, $status->getNewsletterStatus());
        self::assertSame('', $status->getEmail());
        self::assertSame('', $status->getSubscriberId());
        self::assertSame(2, (new WebhookEvent('newsletter_status', ['status' => '2']))->getNewsletterStatus());
        self::assertNull((new WebhookEvent('newsletter_status', ['status' => '']))->getNewsletterStatus());
        self::assertNull((new WebhookEvent('newsletter_status', []))->getNewsletterStatus());
    }

    public function testAnEventWithoutTheseFieldsGivesNoTimeAndEmptyTexts(): void
    {
        $event = new WebhookEvent('subscribe', ['email' => 'a@example.org']);

        self::assertNull($event->getTimestamp());
        self::assertNull($event->getDate());
        self::assertSame('', $event->getNewsletterId());
        self::assertSame('', $event->getSubject());
        self::assertSame('', $event->getViewOnlineUrl());
        self::assertSame('', $event->getFirstname());
        self::assertSame('', $event->getLastname());
        // A time sent as text is read; one that is not a number is not.
        self::assertSame(1765195320, (new WebhookEvent('view', [], ['type' => 'view', 'timestamp' => '1765195320']))->getTimestamp());
        self::assertNull((new WebhookEvent('view', [], ['type' => 'view', 'timestamp' => 'soon']))->getTimestamp());
        self::assertNull((new WebhookEvent('view', [], ['type' => 'view', 'timestamp' => '']))->getTimestamp());
    }

    public function testTheSubjectOfATransactionalEventComesFromItsMetaPart(): void
    {
        self::assertSame('S', $this->events()[5]->getSubject());
        self::assertSame('Own', (new WebhookEvent('view', ['subject' => ' Own ', 'meta' => ['subject' => 'Meta']]))->getSubject());
        self::assertSame('', (new WebhookEvent('view', ['meta' => ['subject' => 7]]))->getSubject());
    }
}
