<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Unit;

use Newsman\Sdk\Cli\ExitCode;
use Newsman\Sdk\Testing\MockTransport;

final class CliImportTest extends CliTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        file_put_contents($this->dir . '/people.csv', "\xEF\xBB\xBF\"Email\";firstname;City\n a@x.ro ;Ana;Cluj\n;Nobody;X\nb@x.ro;;\"Ia;și\"\n\n");
        file_put_contents($this->dir . '/people.jsonl', "{\"email\":\"c@x.ro\",\"vip\":true}\n\n{\"firstname\":\"NoEmail\"}\n");
        file_put_contents($this->dir . '/people.json', '[{"email":"d@x.ro"},{"x":1}]');
    }

    public function testACsvFileIsImportedAndTheImportIdIsPrinted(): void
    {
        $transport = (new MockTransport())->queueResult(['imp1']);

        [$exit, $out, $err] = $this->cli(['import', '5', $this->dir . '/people.csv', '--segment=12'], $transport);

        $this->assertSame(0, $exit);
        $this->assertSame('imp1', trim($out));
        $this->assertStringContainsString('2 subscribers sent in 1 call(s), 1 line(s) without an email skipped', $err);
    }

    public function testACsvFileIsSentAsJsonLinesWithTheListAndSegment(): void
    {
        $transport = (new MockTransport())->queueResult(['imp1']);

        $this->cli(['import', '5', $this->dir . '/people.csv', '--segment=12'], $transport);
        $body = json_decode($transport->getLastRequest()->getBody(), true);

        $this->assertSame('/import/jsonl', substr($transport->getLastRequest()->getUrl(), -13));
        $this->assertSame(5, $body['list_id']);
        $this->assertSame([12], $body['segments']);
    }

    public function testTheCsvRowsAreSentWithoutTheBomAndWithTheSemicolonDelimiterAndAreTrimmed(): void
    {
        $transport = (new MockTransport())->queueResult(['imp1']);

        $this->cli(['import', '5', $this->dir . '/people.csv', '--segment=12'], $transport);
        $body = json_decode($transport->getLastRequest()->getBody(), true);
        $lines = array_map(function ($line) {
            return json_decode($line, true);
        }, explode("\n", trim($body['json_lines'])));

        $this->assertSame([['email' => 'a@x.ro', 'firstname' => 'Ana', 'City' => 'Cluj'], ['email' => 'b@x.ro', 'City' => 'Ia;și']], $lines);
    }

    public function testAJsonLinesFileCanBeImportedAndWaitedFor(): void
    {
        $transport = (new MockTransport())->queueResult(['imp2'])->queueResult(['status' => 'finished', 'total_rows' => 1, 'data' => ['new' => 1, 'updated' => 0, 'invalid' => 0]]);

        [$exit, $out] = $this->cli(['import', '5', $this->dir . '/people.jsonl', '--wait', '--json'], $transport);
        $result = json_decode($out, true);

        $this->assertSame(0, $exit);
        $this->assertSame(['imp2'], $result['import_ids']);
        $this->assertSame(1, $result['subscribers']);
        $this->assertSame(1, $result['skipped']);
        $this->assertSame('finished', $result['statuses']['imp2']['status']);
    }

    public function testAnImportThatEndsInAnErrorGivesTheApiExitCode(): void
    {
        $transport = (new MockTransport())->queueResult(['imp3'])->queueResult(['status' => 'error', 'data' => []]);

        [$exit] = $this->cli(['import', '5', $this->dir . '/people.json', '--wait'], $transport);

        $this->assertSame(ExitCode::API, $exit);
    }

    public function testAMissingFileIsAUsageError(): void
    {
        [$exit] = $this->cli(['import', '5', $this->dir . '/missing.csv']);

        $this->assertSame(ExitCode::USAGE, $exit);
    }

    public function testAnImportIsRefusedInReadOnlyMode(): void
    {
        [$exit, , , $transport] = $this->cli(['import', '5', $this->dir . '/people.csv', '--read-only']);

        $this->assertSame(ExitCode::REFUSED, $exit);
        $this->assertCount(0, $transport->getRequests());
    }

    public function testACsvFileWithoutAnEmailColumnIsAUsageErrorAndNothingIsSent(): void
    {
        file_put_contents($this->dir . '/bad.csv', "name,city\nAna,Cluj\n");

        [$exit, , , $transport] = $this->cli(['import', '5', $this->dir . '/bad.csv']);

        $this->assertSame(ExitCode::USAGE, $exit);
        $this->assertCount(0, $transport->getRequests());
    }

    public function testAnImportThatStopsPartWayNamesTheImportsAlreadyQueuedAndFailsAsItsCause(): void
    {
        // More rows than one call takes (50000), so there is a second call to fail.
        $rows = "email\n";
        for ($n = 0; $n < 50001; ++$n) {
            $rows .= 'u' . $n . "@x.ro\n";
        }
        file_put_contents($this->dir . '/many.csv', $rows);
        $transport = (new MockTransport())->queueResult(['imp1'])->queueError(15, 'Too many requests');

        [$exit, $out, $err] = $this->cli(['import', '5', $this->dir . '/many.csv'], $transport);

        $this->assertSame(ExitCode::RATE_LIMIT, $exit);
        $this->assertSame('', $out);
        $this->assertStringContainsString('The first 50000 subscribers were sent; NewsMAN is importing them as: imp1.', $err);
        $this->assertStringContainsString('Too many requests', $err);
        $this->assertCount(2, $transport->getRequests());
    }
}
