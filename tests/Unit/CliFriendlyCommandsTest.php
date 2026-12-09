<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Unit;

use Newsman\Sdk\Cli\ExitCode;
use Newsman\Sdk\Testing\MockTransport;

final class CliFriendlyCommandsTest extends CliTestCase
{
    public function testListsPrintsATableAndNeutralisesControlCharacters(): void
    {
        $transport = (new MockTransport())->queueResult([
            ['list_id' => '5', 'list_name' => "Shop\x1b[31m", 'list_type' => 'newsletter'],
            ['list_id' => '16', 'list_name' => 'Alerts', 'list_type' => 'sms'],
        ]);

        [$exit, $out] = $this->cli(['lists'], $transport);

        $this->assertSame(0, $exit);
        $this->assertSame("ID  TYPE        NAME\n5   newsletter  Shop [31m\n16  sms         Alerts\n", $out);
    }

    public function testSubscribeSavesTheSubscriberAndPrintsItsId(): void
    {
        $transport = (new MockTransport())->queueResult(65002);

        [$exit, $out] = $this->cli(['subscribe', '5', 'a@x.ro', '--firstname=Ana', '--prop', 'city=Cluj', '--prop', 'tag_vip=1'], $transport);

        $this->assertSame(0, $exit);
        $this->assertStringContainsString('subscriber id 65002', $out);
    }

    public function testSubscribeCallsSaveSubscribeWithTheGivenValues(): void
    {
        $transport = (new MockTransport())->queueResult(65002);

        $this->cli(['subscribe', '5', 'a@x.ro', '--firstname=Ana', '--prop', 'city=Cluj', '--prop', 'tag_vip=1'], $transport);

        $this->assertSame('/subscriber/saveSubscribe', substr($transport->getLastRequest()->getUrl(), -25));
        $this->assertSame(
            ['list_id' => 5, 'email' => 'a@x.ro', 'firstname' => 'Ana', 'lastname' => null, 'ip' => '0.0.0.0', 'props' => ['city' => 'Cluj', 'tag_vip' => '1']],
            $transport->getLastParams()
        );
    }

    public function testSubscribeWithAConfirmationEmailIsRefusedWithoutYes(): void
    {
        [$exit, , , $transport] = $this->cli(['subscribe', '5', 'a@x.ro', '--double-opt-in']);

        $this->assertSame(ExitCode::REFUSED, $exit);
        $this->assertCount(0, $transport->getRequests());
    }

    public function testSubscribeWithAConfirmationEmailCallsInitSubscribe(): void
    {
        $transport = (new MockTransport())->queueResult('ok');

        [$exit] = $this->cli(['subscribe', '5', 'a@x.ro', '--double-opt-in', '--form-id=f1', '--ip=1.2.3.4', '--yes'], $transport);

        $this->assertSame(0, $exit);
        $this->assertSame('/subscriber/initSubscribe', substr($transport->getLastRequest()->getUrl(), -25));
        $this->assertSame(['form_id' => 'f1'], $transport->getLastParams()['options']);
        $this->assertSame('1.2.3.4', $transport->getLastParams()['ip']);
    }

    public function testSubscribeWithTheArgumentsInTheWrongOrderIsAUsageError(): void
    {
        [$exit] = $this->cli(['subscribe', 'a@x.ro', '5']);

        $this->assertSame(ExitCode::USAGE, $exit);
    }

    public function testSubscribeWithAFormIdButNoConfirmationEmailIsAUsageError(): void
    {
        [$exit] = $this->cli(['subscribe', '5', 'a@x.ro', '--form-id=f1']);

        $this->assertSame(ExitCode::USAGE, $exit);
    }

    public function testSubscribeWithAnUnknownOptionIsAUsageError(): void
    {
        [$exit] = $this->cli(['subscribe', '5', 'a@x.ro', '--nope=1']);

        $this->assertSame(ExitCode::USAGE, $exit);
    }

    public function testUnsubscribeIsRefusedWithoutYes(): void
    {
        [$exit, , , $transport] = $this->cli(['unsubscribe', '5', 'a@x.ro']);

        $this->assertSame(ExitCode::REFUSED, $exit);
        $this->assertCount(0, $transport->getRequests());
    }

    public function testUnsubscribeWithYesUnsubscribesTheAddress(): void
    {
        $transport = (new MockTransport())->queueResult(true);

        [$exit, $out] = $this->cli(['unsubscribe', '5', 'a@x.ro', '-y'], $transport);

        $this->assertSame(0, $exit);
        $this->assertSame(['list_id' => 5, 'email' => 'a@x.ro', 'ip' => '0.0.0.0'], $transport->getLastParams());
        $this->assertStringContainsString('is unsubscribed', $out);
    }

    public function testSubscriberPrintsTheFieldsOfTheSubscriber(): void
    {
        $transport = (new MockTransport())->queueResult(['email' => 'a@x.ro', 'props' => ['a' => 'b'], 'firstname' => null]);

        [$exit, $out] = $this->cli(['subscriber', '5', 'a@x.ro'], $transport);

        $this->assertSame(0, $exit);
        $this->assertStringContainsString("email      a@x.ro\n", $out);
        $this->assertStringContainsString('props      {"a":"b"}', $out);
    }

    /**
     * @return array<string, mixed> A history entry in the shape the real API returns
     */
    private static function historyEntry(string $action, int $timestamp, ?string $sendId, string $reason = ''): array
    {
        $data = ['meta' => ['subject' => 'Your order'] + ('' === $reason ? [] : ['reason' => $reason]), 'email' => 'john@x.ro'];
        if (null !== $sendId) {
            $data['send_id'] = $sendId;
        }

        return ['action' => $action, 'timestamp' => $timestamp, 'data' => $data];
    }

    public function testSendStatusSaysWhatBecameOfAnEmail(): void
    {
        // A real send id: it was made at 1796501388.
        $sendId = 'd28a6e4a-f0e7-11f1-b74a-f779be742060';
        $transport = (new MockTransport())->queueResult([
            self::historyEntry('view', 1796501500, $sendId),
            self::historyEntry('send', 1796501389, $sendId),
        ]);

        [$exit, $out] = $this->cli(['send-status', '9', $sendId, 'john@x.ro', '--account-id=acc1'], $transport);

        $this->assertSame(0, $exit);
        $this->assertStringContainsString($sendId . ' to john@x.ro: viewed', $out);
        $this->assertStringContainsString('2026-12-05 20:09:49 UTC  send', $out);
        parse_str((string) parse_url($transport->getLastRequest()->getUrl(), PHP_URL_QUERY), $query);
        $this->assertSame('9', $query['list_id'] ?? null);
        $this->assertSame('john@x.ro', $query['email'] ?? null);
        $this->assertSame('acc1', $query['account_id'] ?? null);
    }

    public function testSendStatusAsJsonForScripts(): void
    {
        $sendId = 'd28a6e4a-f0e7-11f1-b74a-f779be742060';
        $transport = (new MockTransport())->queueResult([]);

        [$exit, $out] = $this->cli(['send-status', '9', $sendId, 'john@x.ro', '--json'], $transport);

        $this->assertSame(0, $exit);
        $this->assertSame(
            ['send_id' => $sendId, 'email' => 'john@x.ro', 'state' => 'pending', 'reason' => '', 'events' => []],
            json_decode($out, true)
        );
    }

    public function testSendStatusWithTheArgumentsInTheWrongOrderIsAUsageError(): void
    {
        [$exit, , $err, $transport] = $this->cli(['send-status', '9', 'john@x.ro', 'd28a6e4a-f0e7-11f1-b74a-f779be742060']);

        $this->assertSame(ExitCode::USAGE, $exit);
        $this->assertStringContainsString('newsman send-status <list_id> <send_id> <email>', $err);
        $this->assertCount(0, $transport->getRequests());
    }
}
