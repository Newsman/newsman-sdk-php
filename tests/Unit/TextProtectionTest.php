<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Unit;

use Newsman\Sdk\Client;
use Newsman\Sdk\Config;
use Newsman\Sdk\Testing\MockTransport;
use Newsman\Sdk\Tests\TestCase;

final class TextProtectionTest extends TestCase
{
    /**
     * @return array{0: Client, 1: MockTransport}
     */
    private function client(): array
    {
        return $this->mockClient(Config::fromCredentials(123, 'abcdef0123456789abcdef0123456789')->withMaxRetries(0));
    }

    /**
     * @return array<string, mixed>
     */
    private function updated(array $extra): array
    {
        [$client, $transport] = $this->client();
        $transport->queueResult(true);
        $client->call('subscriber.update', $extra);

        return $transport->getLastParams();
    }

    public function testNumericLookingTextIsQuotedInTheJsonBody(): void
    {
        $params = $this->updated(['x_id' => '1234', 'subscriber_id' => 5, 'email' => 'a@b.ro', 'firstname' => '1e3', 'lastname' => 'null']);

        $this->assertSame('"1e3"', $params['firstname']);
    }

    public function testTheWordNullAsTextIsQuotedInTheJsonBody(): void
    {
        $params = $this->updated(['x_id' => '1234', 'subscriber_id' => 5, 'email' => 'a@b.ro', 'firstname' => '1e3', 'lastname' => 'null']);

        $this->assertSame('"null"', $params['lastname']);
    }

    public function testAnEmailIsNotQuoted(): void
    {
        $params = $this->updated(['x_id' => '1234', 'subscriber_id' => 5, 'email' => 'a@b.ro', 'firstname' => '1e3', 'lastname' => 'null']);

        $this->assertSame('a@b.ro', $params['email']);
    }

    public function testAnExtraIdParameterIsNotQuoted(): void
    {
        $params = $this->updated(['x_id' => '1234', 'subscriber_id' => 5, 'email' => 'a@b.ro', 'firstname' => '1e3', 'lastname' => 'null']);

        $this->assertSame('1234', $params['x_id']);
    }

    public function testAnIntegerIdIsNotQuoted(): void
    {
        $params = $this->updated(['x_id' => '1234', 'subscriber_id' => 5, 'email' => 'a@b.ro', 'firstname' => '1e3', 'lastname' => 'null']);

        $this->assertSame(5, $params['subscriber_id']);
    }

    public function testPlainTextIsLeftUntouched(): void
    {
        $params = $this->updated(['list_id' => 1, 'subscriber_id' => 5, 'email' => 'a@b.ro', 'firstname' => 'Ion', 'lastname' => null]);

        $this->assertSame('Ion', $params['firstname']);
    }

    public function testANullNameIsStillSentAsNull(): void
    {
        $params = $this->updated(['list_id' => 1, 'subscriber_id' => 5, 'email' => 'a@b.ro', 'firstname' => 'Ion', 'lastname' => null]);

        $this->assertArrayHasKey('lastname', $params);
        $this->assertNull($params['lastname']);
    }

    /**
     * @return array<string, mixed>
     */
    private function saved(): array
    {
        [$client, $transport] = $this->client();
        $transport->queueResult(1);
        $client->call('subscriber.saveSubscribe', ['list_id' => 1, 'email' => 'a@b.ro', 'firstname' => 'true', 'lastname' => '"q"', 'ip' => '1', 'props' => ['a' => 'null', 'b' => '12']]);

        return $transport->getLastParams();
    }

    public function testTheIpParameterIsExemptFromProtection(): void
    {
        $this->assertSame('1', $this->saved()['ip']);
    }

    public function testThePropsAreNotProtected(): void
    {
        $this->assertSame(['a' => 'null', 'b' => '12'], $this->saved()['props']);
    }

    public function testBooleanLookingTextIsQuoted(): void
    {
        $this->assertSame('"true"', $this->saved()['firstname']);
    }

    public function testQuotesInsideTextAreEscaped(): void
    {
        $this->assertSame('"\\"q\\""', $this->saved()['lastname']);
    }

    public function testTextIsProtectedInTheQueryStringOfAGetRequest(): void
    {
        [$client, $transport] = $this->client();
        $transport->queueResult([]);
        $client->call('subscriber.getByEmail', ['list_id' => 1, 'email' => '123']);

        $this->assertSame('https://api.newsman.app/v2/subscriber/getByEmail?list_id=1&email=%22123%22', $transport->getLastRequest()->getUrl());
    }

    public function testProtectionCanBeSwitchedOff(): void
    {
        [$client, $transport] = $this->mockClient(Config::fromCredentials(1, 'k')->withTextProtection(false));
        $transport->queueResult(true);
        $client->call('subscriber.update', ['list_id' => 1, 'subscriber_id' => 5, 'email' => 'a@b.ro', 'firstname' => '1e3', 'lastname' => 'null']);

        $this->assertSame('1e3', $transport->getLastParams()['firstname']);
    }
}
