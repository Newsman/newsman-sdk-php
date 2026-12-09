<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Unit;

use Newsman\Sdk\Exception as E;
use Newsman\Sdk\Message\Email;
use Newsman\Sdk\Message\TransactionalMailer;
use Newsman\Sdk\Model\SendResult;
use Newsman\Sdk\Testing\MockTransport;
use Newsman\Sdk\Tests\TestCase;

final class TransactionalMailerTest extends TestCase
{
    /**
     * @return array{0: \Newsman\Sdk\Client, 1: MockTransport}
     */
    private function sentFullEmail(&$results = null): array
    {
        [$client, $transport] = $this->mockClient();
        $transport->queueResult([['email' => 'john@x.ro', 'status' => 'queued', 'reason' => '', 'send_id' => 'abc'], ['email' => 'ana@x.ro', 'status' => 'rejected', 'reason' => 'optout', 'send_id' => '']]);
        $mail = Email::create()->from('shop@x.ro', 'My Shop')->to('john@x.ro', 'John', ['order' => '1042'])->to('ana@x.ro')->subject('Order {{order}}')->html('<p>Hi</p>')->text('Hi')->templateEngine('handlebars')->params(['shop' => 'X'])->replyTo('help@x.ro', 'Help desk')->cc('boss@x.ro', 'Boss')->cc('team@x.ro')->header('X-Tag', 'orders')->attach('a.txt', 'hello');
        $results = (new TransactionalMailer($client, 9))->send($mail);

        return [$client, $transport];
    }

    public function testSendPostsToMessageSendWithTheListId(): void
    {
        [, $transport] = $this->sentFullEmail();
        $body = $this->bodyOf($transport);

        self::assertSame('/transactional/messageSend', substr($transport->getLastRequest()->getUrl(), -26));
        self::assertSame(9, $body['list_id']);
    }

    public function testSendBuildsTheMessage(): void
    {
        [, $transport] = $this->sentFullEmail();

        self::assertSame([
            'from_name' => 'My Shop',
            'from_email' => 'shop@x.ro',
            'subject' => 'Order {{order}}',
            'html' => '<p>Hi</p>',
            'text' => 'Hi',
            'template_engine' => 'handlebars',
            'cc' => [['email' => 'boss@x.ro', 'name' => 'Boss'], ['email' => 'team@x.ro', 'name' => '']],
            'replyto_email' => 'help@x.ro',
            'replyto_name' => 'Help desk',
            'headers' => [['name' => 'X-Tag', 'value' => 'orders']],
            'attachments' => [['name' => 'a.txt', 'content_type' => 'application/octet-stream', 'content' => 'aGVsbG8=']],
        ], $this->bodyOf($transport)['message']);
    }

    public function testSendBuildsTheRecipientsAndTheParams(): void
    {
        [, $transport] = $this->sentFullEmail();
        $body = $this->bodyOf($transport);

        self::assertSame([
            ['email' => 'john@x.ro', 'name' => 'John', 'params' => ['order' => '1042']],
            ['email' => 'ana@x.ro', 'name' => ''],
        ], $body['recipients']);
        self::assertSame(['shop' => 'X'], $body['params']);
    }

    public function testSendWithoutAnAccountSendsNoAccountId(): void
    {
        [, $transport] = $this->sentFullEmail();

        self::assertArrayNotHasKey('account_id', $this->bodyOf($transport));
    }

    public function testSendGivesOneResultPerRecipient(): void
    {
        $this->sentFullEmail($results);

        self::assertCount(2, $results);
        self::assertInstanceOf(SendResult::class, $results[0]);
    }

    public function testAQueuedResultHasItsSendId(): void
    {
        $this->sentFullEmail($results);

        self::assertTrue($results[0]->isQueued());
        self::assertSame('abc', $results[0]->getSendId());
    }

    public function testARejectedResultHasItsReason(): void
    {
        $this->sentFullEmail($results);

        self::assertFalse($results[1]->isQueued());
        self::assertSame('optout', $results[1]->getReason());
    }

    private function sendWithStoredTemplate(): MockTransport
    {
        [$client, $transport] = $this->mockClient();
        $transport->queueResult([]);
        (new TransactionalMailer($client, 9, 'acc1'))->send(Email::create()->from('shop@x.ro')->to('a@x.ro')->subject('S')->htmlTemplate('tpl9'));

        return $transport;
    }

    public function testAStoredTemplateUsesMessageSendTemplate(): void
    {
        $transport = $this->sendWithStoredTemplate();
        $body = $this->bodyOf($transport);

        self::assertSame('/transactional/messageSendTemplate', substr($transport->getLastRequest()->getUrl(), -34));
        self::assertSame('tpl9', $body['message']['html_template_id']);
        self::assertArrayNotHasKey('html', $body['message']);
    }

    public function testAStoredTemplateWithoutParamsSendsNullParams(): void
    {
        $body = $this->bodyOf($this->sendWithStoredTemplate());

        self::assertArrayHasKey('params', $body);
        self::assertNull($body['params']);
    }

    public function testTheAccountIdIsSentWhenTheMailerHasOne(): void
    {
        self::assertSame('acc1', $this->bodyOf($this->sendWithStoredTemplate())['account_id']);
    }

    /**
     * @return array<string, array{0: callable}>
     */
    public static function incompleteEmails(): array
    {
        return [
            'no sender' => [static function (): Email {
                return Email::create()->to('a@x.ro')->subject('S')->html('x');
            }],
            'no subject' => [static function (): Email {
                return Email::create()->from('s@x.ro')->to('a@x.ro')->html('x');
            }],
            'no body' => [static function (): Email {
                return Email::create()->from('s@x.ro')->to('a@x.ro')->subject('S');
            }],
            'no recipient' => [static function (): Email {
                return Email::create()->from('s@x.ro')->subject('S')->html('x');
            }],
            'template and body' => [static function (): Email {
                return Email::create()->from('s@x.ro')->to('a@x.ro')->subject('S')->html('x')->template('t');
            }],
        ];
    }

    /**
     * @dataProvider incompleteEmails
     */
    public function testAnIncompleteEmailIsRefusedAndNothingIsSent(callable $build): void
    {
        [$client, $transport] = $this->mockClient();

        $error = $this->thrownBy(function () use ($client, $build): void {
            (new TransactionalMailer($client, 9))->send($build());
        });

        self::assertInstanceOf(E\InvalidArgumentException::class, $error);
        self::assertCount(0, $transport->getRequests());
    }

    private function sendRaw(&$results = null): MockTransport
    {
        [$client, $transport] = $this->mockClient();
        $transport->queueResult([['email' => 'a@x.ro', 'status' => 'queued', 'send_id' => 'r1']]);
        $results = (new TransactionalMailer($client, 9))->sendRaw("Subject: x\r\n\r\nbody", ['a@x.ro', ['email' => 'b@x.ro', 'name' => 'B']]);

        return $transport;
    }

    public function testSendRawBuildsTheRecipientsAndTheMimeMessage(): void
    {
        $body = $this->bodyOf($this->sendRaw());

        // Plain addresses: the only form NewsMAN delivers a MIME message to.
        self::assertSame(['a@x.ro', 'b@x.ro'], $body['recipients']);
        self::assertSame("Subject: x\r\n\r\nbody", $body['mime_message']);
    }

    public function testSendRawGivesBackTheResults(): void
    {
        $this->sendRaw($results);

        self::assertSame('r1', $results[0]->getSendId());
    }

    public function testSendRawRefusesARecipientWithoutAnAddressBeforeAnyCall(): void
    {
        [$client, $transport] = $this->mockClient();
        $mailer = new TransactionalMailer($client, 9);

        foreach ([[['name' => 'B']], [''], [['email' => ' ']]] as $recipients) {
            $error = $this->thrownBy(static function () use ($mailer, $recipients): void {
                $mailer->sendRaw("Subject: x\r\n\r\nbody", $recipients);
            });
            self::assertInstanceOf(E\InvalidArgumentException::class, $error, json_encode($recipients));
        }
        self::assertCount(0, $transport->getRequests());
    }
}
