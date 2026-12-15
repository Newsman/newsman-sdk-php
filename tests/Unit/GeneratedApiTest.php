<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Unit;

use Newsman\Sdk\Api\SubscriberApi;
use Newsman\Sdk\Client;
use Newsman\Sdk\Config;
use Newsman\Sdk\Operations;
use Newsman\Sdk\Testing\MockTransport;
use Newsman\Sdk\Tests\TestCase;

final class GeneratedApiTest extends TestCase
{
    /**
     * @return array{0: Client, 1: MockTransport}
     */
    private function client(): array
    {
        return $this->mockClient(Config::fromCredentials(123, 'abcdef0123456789abcdef0123456789')->withMaxRetries(0));
    }

    public function testListAllReturnsTheResult(): void
    {
        [$client, $transport] = $this->client();
        $transport->queueResult([['list_id' => '1']]);

        $this->assertSame([['list_id' => '1']], $client->list()->all());
    }

    public function testListAllCallsTheListAllUrl(): void
    {
        [$client, $transport] = $this->client();
        $transport->queueResult([]);
        $client->list()->all();

        $this->assertSame('https://api.newsman.app/v2/list/all', $transport->getLastRequest()->getUrl());
    }

    public function testAnAccessorGivesTheSameObjectEveryTime(): void
    {
        [$client] = $this->client();

        $this->assertSame($client->list(), $client->list());
    }

    public function testTheSubscriberAccessorGivesASubscriberApi(): void
    {
        [$client] = $this->client();

        $this->assertInstanceOf(SubscriberApi::class, $client->subscriber());
    }

    public function testSaveSubscribeReturnsTheResult(): void
    {
        [$client, $transport] = $this->client();
        $transport->queueResult(77);

        $this->assertSame(77, $client->subscriber()->saveSubscribe(9, 'a@b.ro', null, null, '1.2.3.4', null));
    }

    public function testSaveSubscribeSendsTheRequiredNulls(): void
    {
        [$client, $transport] = $this->client();
        $transport->queueResult(77);
        $client->subscriber()->saveSubscribe(9, 'a@b.ro', null, null, '1.2.3.4', null);

        $this->assertSame(
            '{"list_id":9,"email":"a@b.ro","firstname":null,"lastname":null,"ip":"1.2.3.4","props":null}',
            $transport->getLastRequest()->getBody()
        );
    }

    public function testOptionalParametersAreSentInTheQueryString(): void
    {
        [$client, $transport] = $this->client();
        $transport->queueResult([]);
        $client->newsletter()->all(9, ['status' => 5, 'limit' => 5]);

        $this->assertStringContainsString('/newsletter/all?list_id=9&status=5&limit=5', $transport->getLastRequest()->getUrl());
    }

    public function testAMethodWithAnUnderscoreInItsNameUsesItInTheUrl(): void
    {
        [$client, $transport] = $this->client();
        $transport->queueResult('https://x/y.csv');

        $this->assertSame('https://x/y.csv', $client->download()->reportedSpam(1));
        $this->assertSame('https://api.newsman.app/v2/download/reported_spam?list_id=1', $transport->getLastRequest()->getUrl());
    }

    public function testTheRegistryHoldsTheKnownOperations(): void
    {
        $this->assertCount(218, Operations::ids());
    }

    public function testTheRegistryHoldsTheKnownNamespaces(): void
    {
        $this->assertCount(17, Operations::namespaces());
    }

    public function testAGetOperationIsRegisteredAsGet(): void
    {
        $this->assertSame('GET', Operations::httpMethod('list.all'));
    }

    public function testAPostOperationIsRegisteredAsPost(): void
    {
        $this->assertSame('POST', Operations::httpMethod('subscriber.saveSubscribe'));
    }

    public function testAnUnknownOperationHasNoHttpMethod(): void
    {
        $this->assertNull(Operations::httpMethod('x.y'));
    }

    public function testTheRequiredParametersAreListedInOrder(): void
    {
        $this->assertSame(
            ['list_id', 'email', 'firstname', 'lastname', 'ip', 'props'],
            Operations::requiredParams('subscriber.saveSubscribe')
        );
    }

    public function testDescribeGivesTheHttpMethod(): void
    {
        $this->assertSame('POST', Operations::describe('import.csvfile')['http']);
    }

    public function testDescribeGivesTheRateLimit(): void
    {
        $this->assertSame(30, Operations::describe('import.csvfile')['rate_limit']['count']);
    }

    public function testDescribeGivesTheParameterDescription(): void
    {
        $description = Operations::describe('import.csvfile');

        $this->assertNotNull($description);
        $this->assertArrayHasKey('description', $description['params']['list_id']);
    }

    public function testDescribeMarksARequiredParameter(): void
    {
        $this->assertTrue(Operations::describe('import.csvfile')['params']['list_id']['required']);
    }

    public function testDescribeListsTheErrors(): void
    {
        $this->assertGreaterThan(3, count(Operations::describe('import.csvfile')['errors']));
    }

    public function testDescribeGivesNothingForAnUnknownOperation(): void
    {
        $this->assertNull(Operations::describe('x.y'));
    }

    public function testTheGeneratedMethodsCoverEveryOperationAndTheCsvVariants(): void
    {
        [$client] = $this->client();
        $count = 0;
        foreach (Operations::namespaces() as $namespace) {
            foreach (get_class_methods($client->$namespace()) as $method) {
                if ('__construct' !== $method) {
                    ++$count;
                }
            }
        }

        $this->assertSame(221, $count);
    }
}
