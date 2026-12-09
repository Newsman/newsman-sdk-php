<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Unit;

use Newsman\Sdk\Client;
use Newsman\Sdk\Config;
use Newsman\Sdk\Testing\MockTransport;
use Newsman\Sdk\Tests\TestCase;

final class ClientTest extends TestCase
{
    private const URL = 'https://api.newsman.app/v2/';

    /**
     * @return array{0: Client, 1: MockTransport}
     */
    private function client(): array
    {
        return $this->mockClient(
            Config::fromCredentials(123, 'abcdef0123456789abcdef0123456789')->withUserAgentSuffix('Check/1.0')->withMaxRetries(0)
        );
    }

    public function testTheDecodedResultIsReturned(): void
    {
        [$client, $transport] = $this->client();
        $transport->queueResult([['list_id' => '1']]);

        $this->assertSame([['list_id' => '1']], $client->call('list.all'));
    }

    public function testAGetOperationIsSentWithGet(): void
    {
        [$client, $transport] = $this->client();
        $transport->queueResult([]);
        $client->call('list.all');

        $this->assertSame('GET', $transport->getLastRequest()->getMethod());
    }

    public function testAGetOperationUsesTheOperationUrl(): void
    {
        [$client, $transport] = $this->client();
        $transport->queueResult([]);
        $client->call('list.all');

        $this->assertSame(self::URL . 'list/all', $transport->getLastRequest()->getUrl());
    }

    public function testAGetRequestHasNoBody(): void
    {
        [$client, $transport] = $this->client();
        $transport->queueResult([]);
        $client->call('list.all');

        $this->assertSame('', $transport->getLastRequest()->getBody());
    }

    public function testAGetRequestHasNoContentType(): void
    {
        [$client, $transport] = $this->client();
        $transport->queueResult([]);
        $client->call('list.all');

        $this->assertNull($transport->getLastRequest()->getHeader('Content-Type'));
    }

    public function testAnUnknownOperationIsSentWithPost(): void
    {
        [$client, $transport] = $this->client();
        $transport->queueResult(true);
        $client->call('future.newMethod');

        $this->assertSame('POST', $transport->getLastRequest()->getMethod());
    }

    public function testAnUnknownOperationSendsAnEmptyJsonObject(): void
    {
        [$client, $transport] = $this->client();
        $transport->queueResult(true);
        $client->call('future.newMethod');

        $this->assertSame('{}', $transport->getLastRequest()->getBody());
    }

    public function testAnUnknownOperationSendsAJsonContentType(): void
    {
        [$client, $transport] = $this->client();
        $transport->queueResult(true);
        $client->call('future.newMethod');

        $this->assertSame('application/json', $transport->getLastRequest()->getHeader('content-type'));
    }

    public function testAGetOperationPutsParametersInTheQueryString(): void
    {
        [$client, $transport] = $this->client();
        $transport->queueResult(5);
        $client->call('list.count', ['list_id' => 12]);

        $this->assertSame(self::URL . 'list/count?list_id=12', $transport->getLastRequest()->getUrl());
    }

    public function testAStructuredValueInAGetQueryIsEncodedAsJson(): void
    {
        [$client, $transport] = $this->client();
        $transport->queueResult([]);
        $client->call('subscriber.getSubscribersBatch', ['list_id' => '12', 'subscribers' => ['a+b@x.ro', 'ă@y.ro']]);

        $this->assertSame(
            self::URL . 'subscriber/getSubscribersBatch?list_id=12&subscribers=' . rawurlencode('["a+b@x.ro","ă@y.ro"]'),
            $transport->getLastRequest()->getUrl()
        );
    }

    public function testScalarsInAGetQueryAreEncodedAsText(): void
    {
        [$client, $transport] = $this->client();
        $transport->queueResult([]);
        $client->call('list.getSubscribers', ['list_id' => 1, 'x_null' => null, 'x_true' => true, 'x_false' => false, 'x_float' => 1.5, 'x_str' => 'a b&c=d']);

        $this->assertSame(
            self::URL . 'list/getSubscribers?list_id=1&x_null=null&x_true=true&x_false=false&x_float=1.5&x_str=a%20b%26c%3Dd',
            $transport->getLastRequest()->getUrl()
        );
    }

    public function testATooLongGetFallsBackToPost(): void
    {
        [$client, $transport] = $this->client();
        $transport->queueResult([]);
        $client->call('subscriber.getSubscribersBatch', ['list_id' => 12, 'subscribers' => array_fill(0, 400, 'someone@example.com')]);

        $this->assertSame('POST', $transport->getLastRequest()->getMethod());
    }

    public function testATooLongGetKeepsTheUrlWithoutQueryString(): void
    {
        [$client, $transport] = $this->client();
        $transport->queueResult([]);
        $client->call('subscriber.getSubscribersBatch', ['list_id' => 12, 'subscribers' => array_fill(0, 400, 'someone@example.com')]);

        $this->assertSame(self::URL . 'subscriber/getSubscribersBatch', $transport->getLastRequest()->getUrl());
    }

    public function testATooLongGetSendsAllParametersInTheBody(): void
    {
        [$client, $transport] = $this->client();
        $transport->queueResult([]);
        $client->call('subscriber.getSubscribersBatch', ['list_id' => 12, 'subscribers' => array_fill(0, 400, 'someone@example.com')]);

        $this->assertCount(400, $transport->getLastParams()['subscribers']);
    }

    public function testTheAuthorizationHeaderCarriesTheToken(): void
    {
        [$client, $transport] = $this->client();
        $transport->queueResult([]);
        $client->call('list.all');

        $this->assertSame('Bearer 123-abcdef0123456789abcdef0123456789', $transport->getLastRequest()->getHeader('authorization'));
    }

    public function testTheUserAgentNamesTheSdkPhpAndTheSuffix(): void
    {
        [$client, $transport] = $this->client();
        $transport->queueResult([]);
        $client->call('list.all');

        $this->assertMatchesRegularExpression(
            '#^newsman-sdk-php/\S+ php/\d\.\d Check/1\.0$#',
            (string) $transport->getLastRequest()->getHeader('User-Agent')
        );
    }

    public function testAScalarResultIsReturned(): void
    {
        [$client, $transport] = $this->client();
        $transport->queueResult(65002);

        $result = $client->call('subscriber.saveSubscribe', ['list_id' => 5, 'email' => 'a@b.ro', 'firstname' => null, 'lastname' => null, 'ip' => '1.2.3.4', 'props' => ['oraș' => 'Iași', 'u' => 'https://x.ro/a']]);

        $this->assertSame(65002, $result);
    }

    public function testNullParametersAreSentInThePostBody(): void
    {
        [$client, $transport] = $this->client();
        $transport->queueResult(65002);
        $client->call('subscriber.saveSubscribe', ['list_id' => 5, 'email' => 'a@b.ro', 'firstname' => null, 'lastname' => null, 'ip' => '1.2.3.4', 'props' => ['oraș' => 'Iași', 'u' => 'https://x.ro/a']]);

        $this->assertSame(
            '{"list_id":5,"email":"a@b.ro","firstname":null,"lastname":null,"ip":"1.2.3.4","props":{"oraș":"Iași","u":"https://x.ro/a"}}',
            $transport->getLastRequest()->getBody()
        );
    }

    public function testAStringResultIsReturned(): void
    {
        [$client, $transport] = $this->client();
        $transport->queueResult('https://x/y.csv');

        $this->assertSame('https://x/y.csv', $client->call('download.reported_spam', ['list_id' => 1]));
    }

    public function testAJsonNullAnswerIsAValidResult(): void
    {
        [$client, $transport] = $this->client();
        $transport->queueResponse(new \Newsman\Sdk\Http\Response(200, [], 'null'));

        $this->assertNull($client->call('list.getProp'));
    }
}
