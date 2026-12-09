<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Unit;

use Newsman\Sdk\Cli\ExitCode;
use Newsman\Sdk\Testing\MockTransport;

final class CliSafetyTest extends CliTestCase
{
    private const WRITE = ['api', 'subscriber.saveSubscribe', '--list_id=5', '--email=a@x.ro', '--ip=1.2.3.4'];

    public function testTheReadOnlyOptionRefusesAWriteOperationWithoutSendingIt(): void
    {
        [$exit, , $err, $transport] = $this->cli(array_merge(self::WRITE, ['--read-only']));

        $this->assertSame(ExitCode::REFUSED, $exit);
        $this->assertStringContainsString('Read-only', $err);
        $this->assertCount(0, $transport->getRequests());
    }

    public function testTheReadOnlyEnvironmentVariableRefusesAWriteOperationWithoutSendingIt(): void
    {
        [$exit, , , $transport] = $this->cli(self::WRITE, null, '', $this->env + ['NEWSMAN_READ_ONLY' => '1']);

        $this->assertSame(ExitCode::REFUSED, $exit);
        $this->assertCount(0, $transport->getRequests());
    }

    public function testReadOnlyModeStillAllowsReadOperations(): void
    {
        $transport = (new MockTransport())->queueResult([]);

        [$exit] = $this->cli(['api', 'list.all', '--read-only'], $transport);

        $this->assertSame(0, $exit);
    }

    public function testADeleteOperationIsRefusedWithoutYesWhenNobodyIsAtTheKeyboard(): void
    {
        [$exit, , $err, $transport] = $this->cli(['api', 'segment.delete', '--segment_id=4']);

        $this->assertSame(ExitCode::REFUSED, $exit);
        $this->assertStringContainsString('--yes', $err);
        $this->assertCount(0, $transport->getRequests());
    }

    public function testASendOperationIsRefusedWithoutYesAndTheRefusalCanBeJson(): void
    {
        [$exit, , $err, $transport] = $this->cli(['api', 'sms.sendone', '--list_id=4', '--text=Hi', '--to=0723', '--json']);
        $error = json_decode($err, true)['error'];

        $this->assertSame(ExitCode::REFUSED, $exit);
        $this->assertSame('refused', $error['type']);
        $this->assertSame(7, $error['exit_code']);
        $this->assertCount(0, $transport->getRequests());
    }

    public function testTheYesOptionConfirmsADeleteOperation(): void
    {
        $transport = (new MockTransport())->queueResult(true);

        [$exit] = $this->cli(['api', 'segment.delete', '--segment_id=4', '--yes'], $transport);

        $this->assertSame(0, $exit);
        $this->assertCount(1, $transport->getRequests());
    }

    public function testAnInteractiveUserConfirmsByTypingYes(): void
    {
        $transport = (new MockTransport())->queueResult(true);

        [$exit, , $err] = $this->cli(['api', 'segment.delete', '--segment_id=4'], $transport, "yes\n", null, true);

        $this->assertSame(0, $exit);
        $this->assertCount(1, $transport->getRequests());
        $this->assertStringContainsString('Type "yes"', $err);
    }

    public function testAnInteractiveUserAnsweringNoRefusesTheOperation(): void
    {
        [$exit, , , $transport] = $this->cli(['api', 'segment.delete', '--segment_id=4'], null, "no\n", null, true);

        $this->assertSame(ExitCode::REFUSED, $exit);
        $this->assertCount(0, $transport->getRequests());
    }

    public function testAnInteractiveUserGivingNoAnswerRefusesTheOperation(): void
    {
        [$exit, , , $transport] = $this->cli(['api', 'segment.delete', '--segment_id=4'], null, '', null, true);

        $this->assertSame(ExitCode::REFUSED, $exit);
        $this->assertCount(0, $transport->getRequests());
    }

    public function testAnOperationNotInTheCatalogueIsAUsageErrorWithoutForce(): void
    {
        [$exit, , , $transport] = $this->cli(['api', 'nope.newMethod', '--a=1']);

        $this->assertSame(ExitCode::USAGE, $exit);
        $this->assertCount(0, $transport->getRequests());
    }

    public function testAnOperationNotInTheCatalogueIsRefusedWithForceButWithoutYes(): void
    {
        [$exit, , , $transport] = $this->cli(['api', 'nope.newMethod', '--a=1', '--force']);

        $this->assertSame(ExitCode::REFUSED, $exit);
        $this->assertCount(0, $transport->getRequests());
    }

    public function testAnOperationNotInTheCatalogueIsSentAsAPostWithForceAndYes(): void
    {
        $transport = (new MockTransport())->queueResult('x');

        [$exit] = $this->cli(['api', 'nope.newMethod', '--a=1', '--force', '--yes'], $transport);

        $this->assertSame(0, $exit);
        $this->assertSame('POST', $transport->getLastRequest()->getMethod());
        $this->assertSame(['a' => '1'], $transport->getLastParams());
    }

    public function testADryRunSendsNothingEvenWhenReadOnlyIsOn(): void
    {
        [$exit, , , $transport] = $this->cli(['api', 'segment.delete', '--segment_id=4', '--dry-run', '--read-only'], null, '', ['HOME' => $this->dir]);

        $this->assertSame(0, $exit);
        $this->assertCount(0, $transport->getRequests());
    }

    public function testADryRunDescribesTheRequestWithoutTheToken(): void
    {
        [, $out, $err] = $this->cli(['api', 'segment.delete', '--segment_id=4', '--dry-run', '--read-only'], null, '', ['HOME' => $this->dir]);
        $dryRun = json_decode($out, true);

        $this->assertTrue($dryRun['dry_run']);
        $this->assertSame('POST', $dryRun['http_method']);
        $this->assertSame('delete', $dryRun['effect']);
        $this->assertSame(['segment_id' => 4], $dryRun['body']);
        $this->assertSame('/segment/delete', substr($dryRun['url'], -15));
        $this->assertStringContainsString('nothing was sent', $err);
        $this->assertStringNotContainsString('Bearer', $out);
    }

    /**
     * @dataProvider optionsThatFollowAnOptionWithoutValue
     */
    public function testAnOptionWithoutItsValueDoesNotSwallowTheOptionThatFollows(string $next): void
    {
        $transport = new MockTransport();

        [$exit, $out, $err] = $this->cli(
            ['api', 'subscriber.saveSubscribe', '--list_id', '1', '--email', 'a@b.ro', '--ip', '0.0.0.0', '--firstname', $next],
            $transport
        );

        $this->assertSame(ExitCode::USAGE, $exit);
        $this->assertStringContainsString('--firstname needs a value', $err);
        $this->assertStringContainsString('--firstname=VALUE', $err);
        $this->assertCount(0, $transport->getRequests());
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function optionsThatFollowAnOptionWithoutValue(): array
    {
        return ['dry run' => ['--dry-run'], 'read only' => ['--read-only'], 'yes, short' => ['-y'], 'another parameter' => ['--lastname=Doe']];
    }

    public function testAValueThatStartsWithADashIsTakenInBothForms(): void
    {
        $transport = (new MockTransport())->queueResult(1)->queueResult(1);

        $this->cli(['api', 'subscriber.updateProp', '--subscriber_id', '7', '--prop_name', 'balance', '--prop_value', '-5'], $transport);
        // The text "-5" goes out wrapped (text protection), so NewsMAN keeps it as text.
        $this->assertSame('"-5"', $transport->getLastParams()['prop_value'] ?? null);

        $this->cli(['api', 'subscriber.updateProp', '--subscriber_id=7', '--prop_name=note', '--prop_value=--dry-run'], $transport);
        $this->assertCount(2, $transport->getRequests());
    }
}
