<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Unit;

use Newsman\Sdk\Cli\ExitCode;
use Newsman\Sdk\Version;

final class CliExploreTest extends CliTestCase
{
    public function testHelpIsShownWithoutArguments(): void
    {
        [$exit, $out] = $this->cli([]);

        $this->assertSame(0, $exit);
        $this->assertStringContainsString('list-methods', $out);
        $this->assertStringContainsString('Exit codes', $out);
    }

    public function testHelpOfACommandShowsItsOptions(): void
    {
        [$exit, $out] = $this->cli(['help', 'api']);

        $this->assertSame(0, $exit);
        $this->assertStringContainsString('--name:json=JSON', $out);
    }

    public function testTheHelpOptionShowsTheHelpOfACommand(): void
    {
        [$exit, $out] = $this->cli(['subscribe', '--help']);

        $this->assertSame(0, $exit);
        $this->assertStringContainsString('--double-opt-in', $out);
    }

    public function testHelpOfAnUnknownCommandIsAUsageError(): void
    {
        [$exit] = $this->cli(['help', 'nope']);

        $this->assertSame(ExitCode::USAGE, $exit);
    }

    public function testTheVersionIsPrinted(): void
    {
        [$exit, $out] = $this->cli(['--version']);

        $this->assertSame(0, $exit);
        $this->assertSame('newsman-sdk-php ' . Version::VERSION, trim($out));
    }

    public function testAMistypedCommandGetsASuggestion(): void
    {
        [$exit, , $err] = $this->cli(['lisst']);

        $this->assertSame(ExitCode::USAGE, $exit);
        $this->assertStringContainsString('Did you mean "lists"', $err);
    }

    public function testAnOperationNameGivenAsACommandPointsToTheApiCommand(): void
    {
        [$exit, , $err] = $this->cli(['list.all']);

        $this->assertSame(ExitCode::USAGE, $exit);
        $this->assertStringContainsString('newsman api list.all', $err);
    }

    public function testAnOptionWithoutAValueIsAUsageError(): void
    {
        [$exit, , $err] = $this->cli(['api', 'list.all', '--data']);

        $this->assertSame(ExitCode::USAGE, $exit);
        $this->assertStringContainsString('needs a value', $err);
    }

    public function testListMethodsCanListOnlyTheReadOperations(): void
    {
        [$exit, $out] = $this->cli(['list-methods', '--read', '--names']);

        $this->assertSame(0, $exit);
        $this->assertCount(96, explode("\n", trim($out)));
    }

    public function testListMethodsCanListANamespaceAsJson(): void
    {
        [$exit, $out] = $this->cli(['list-methods', 'webhook', '--json']);
        $rows = json_decode($out, true);

        $this->assertSame(0, $exit);
        $this->assertCount(3, $rows);
        $this->assertSame(['operation' => 'webhook.getListWebhook', 'http_method' => 'GET', 'effect' => 'read', 'summary' => 'Returns a hash array with the webhook settings of a list'], $rows[0]);
    }

    public function testListMethodsCanFilterByEffectAndSearchText(): void
    {
        [$exit, $out] = $this->cli(['list-methods', '--write', '--search=unsubscribe', '--names']);

        $this->assertSame(0, $exit);
        $this->assertStringContainsString('subscriber.saveUnsubscribe', $out);
        $this->assertStringNotContainsString('download.unsubscribed', $out);
    }

    public function testListMethodsOfAnUnknownNamespaceIsAUsageError(): void
    {
        [$exit] = $this->cli(['list-methods', 'nope']);

        $this->assertSame(ExitCode::USAGE, $exit);
    }

    public function testDescribeShowsTheParametersAndAnExample(): void
    {
        [$exit, $out] = $this->cli(['describe', 'subscriber.saveSubscribe']);

        $this->assertSame(0, $exit);
        $this->assertStringContainsString('--firstname   null | string   required', $out);
        $this->assertStringContainsString('newsman api subscriber.saveSubscribe --list_id=my_list_id --email=test@example.com', $out);
    }

    public function testDescribeAsJsonShowsTheEffectPagingAndParameters(): void
    {
        [$exit, $out] = $this->cli(['describe', 'subscriber.search', '--json']);
        $description = json_decode($out, true);

        $this->assertSame(0, $exit);
        $this->assertSame('read', $description['effect']);
        $this->assertSame('start', $description['paging']['position_param']);
        $this->assertArrayHasKey('keywords', $description['params']);
    }

    public function testDescribeOfAMistypedOperationGetsASuggestion(): void
    {
        [$exit, , $err] = $this->cli(['describe', 'subscriber.saveSubscrib']);

        $this->assertSame(ExitCode::USAGE, $exit);
        $this->assertStringContainsString('Did you mean "subscriber.saveSubscribe"', $err);
    }

    public function testDescribeShowsTheOwnRateLimitOfAnOperationAndNotTheLimitOfTheAccount(): void
    {
        [, $out] = $this->cli(['describe', 'segment.all']);
        $this->assertStringContainsString('Rate limit: 20 calls per 60 seconds (segment.all)', $out);

        [, $plain] = $this->cli(['describe', 'list.all']);
        $this->assertStringNotContainsString('Rate limit', $plain);
    }

    public function testDescribeShowsTheNotesFromPractice(): void
    {
        [$exit, $out] = $this->cli(['describe', 'subscriber.saveSubscribe']);

        $this->assertSame(ExitCode::OK, $exit);
        $this->assertStringContainsString('Notes (seen in practice', $out);
        $this->assertStringContainsString('127.0.0.1', $out);

        [, $plain] = $this->cli(['describe', 'list.all']);
        $this->assertStringNotContainsString('Notes (seen in practice', $plain);
    }
}
