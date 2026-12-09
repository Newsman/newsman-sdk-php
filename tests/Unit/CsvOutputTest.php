<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Unit;

use Newsman\Sdk\Config;
use Newsman\Sdk\Exception\ApiException;
use Newsman\Sdk\Exception\InvalidResponseException;
use Newsman\Sdk\Http\Response;
use Newsman\Sdk\Tests\TestCase;

final class CsvOutputTest extends TestCase
{
    private function csvResponse(): Response
    {
        return new Response(200, ['Content-Type' => 'text/csv;charset=UTF-8'], "\"a\",\"b\"\n1,2\n");
    }

    public function testTheCsvMethodReturnsTheCsvText(): void
    {
        [$client, $transport] = $this->mockClient(Config::fromCredentials(123, 'abc')->withMaxRetries(0));
        $transport->queueResponse($this->csvResponse());

        $this->assertSame("\"a\",\"b\"\n1,2\n", $client->newsletter()->allCsv(9));
    }

    public function testTheCsvMethodCallsTheCsvUrl(): void
    {
        [$client, $transport] = $this->mockClient(Config::fromCredentials(123, 'abc')->withMaxRetries(0));
        $transport->queueResponse($this->csvResponse());
        $client->newsletter()->allCsv(9);

        $this->assertStringContainsString('/newsletter/all.csv?list_id=9', $transport->getLastRequest()->getUrl());
    }

    public function testTheCsvMethodAsksForCsvOrJson(): void
    {
        [$client, $transport] = $this->mockClient(Config::fromCredentials(123, 'abc')->withMaxRetries(0));
        $transport->queueResponse($this->csvResponse());
        $client->newsletter()->allCsv(9);

        $this->assertSame('text/csv, application/json', $transport->getLastRequest()->getHeader('Accept'));
    }

    public function testAnErrorEnvelopeIsRaisedAsAnApiException(): void
    {
        [$client, $transport] = $this->mockClient(Config::fromCredentials(123, 'abc')->withMaxRetries(0));
        $transport->queueError(405, 'CSV output format not allowed for this namespace and method');

        $error = $this->thrownBy(function () use ($client) {
            $client->callCsv('list.count', ['list_id' => 1]);
        });

        $this->assertInstanceOf(ApiException::class, $error);
        $this->assertSame(405, $error->getErrorCode());
    }

    public function testAJsonAnswerToACsvCallIsAnInvalidResponse(): void
    {
        [$client, $transport] = $this->mockClient(Config::fromCredentials(123, 'abc')->withMaxRetries(0));
        $transport->queueResponse(new Response(200, ['Content-Type' => 'application/json'], '{"x":1}'));

        $error = $this->thrownBy(function () use ($client) {
            $client->callCsv('newsletter.all', ['list_id' => 1]);
        });

        $this->assertInstanceOf(InvalidResponseException::class, $error);
    }
}
