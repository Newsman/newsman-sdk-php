<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Unit;

use Newsman\Sdk\Client;
use Newsman\Sdk\Config;
use Newsman\Sdk\Exception\InvalidResponseException;
use Newsman\Sdk\Exception\TransportException;
use Newsman\Sdk\Http\CurlTransport;
use Newsman\Sdk\Http\Request;
use Newsman\Sdk\Tests\LocalServerTestCase;

/**
 * The built-in transport against a web server on this computer (PHP's own, started for the
 * class). No call leaves the machine.
 */
final class CurlTransportTest extends LocalServerTestCase
{
    public function testAPostCarriesTheBodyAndTheHeaders(): void
    {
        $response = (new CurlTransport())->send(new Request(
            'POST',
            self::$baseUrl . '/echo?x=1',
            ['Authorization' => 'Bearer 7-abc', 'Content-Type' => 'application/json', 'User-Agent' => 'transport-test'],
            '{"list_id":1}',
            5.0,
            2.0
        ));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('from the server', $response->getHeader('X-Test-Header'));
        $seen = json_decode($response->getBody(), true);
        self::assertIsArray($seen);
        self::assertSame('POST', $seen['method']);
        self::assertSame('/echo?x=1', $seen['uri']);
        self::assertSame('Bearer 7-abc', $seen['authorization']);
        self::assertSame('application/json', $seen['content_type']);
        self::assertSame('transport-test', $seen['user_agent']);
        self::assertSame('{"list_id":1}', $seen['body']);
    }

    public function testAGetSendsNoBody(): void
    {
        $response = (new CurlTransport())->send(new Request('GET', self::$baseUrl . '/echo', [], 'ignored', 5.0, 2.0));

        $seen = json_decode($response->getBody(), true);
        self::assertIsArray($seen);
        self::assertSame('GET', $seen['method']);
        self::assertSame('', $seen['body']);
    }

    public function testAnErrorStatusIsAResponseNotAFailure(): void
    {
        $response = (new CurlTransport())->send(new Request('GET', self::$baseUrl . '/error', [], '', 5.0, 2.0));

        self::assertSame(400, $response->getStatusCode());
    }

    public function testARedirectIsNotFollowedEvenWhenTheCallerAsksForIt(): void
    {
        $transport = new CurlTransport([CURLOPT_FOLLOWLOCATION => true]);

        $response = $transport->send(new Request('GET', self::$baseUrl . '/redirect', ['Authorization' => 'Bearer 7-abc'], '', 5.0, 2.0));

        self::assertSame(302, $response->getStatusCode());
        self::assertSame('/echo', $response->getHeader('Location'));
    }

    public function testATimeoutIsATransportFailureWithTheCurlNumber(): void
    {
        $thrown = $this->thrownBy(function (): void {
            (new CurlTransport())->send(new Request('GET', self::$baseUrl . '/slow', [], '', 0.3, 0.3));
        });

        self::assertInstanceOf(TransportException::class, $thrown);
        self::assertSame(28, $thrown->getCode());
        self::assertStringContainsString('127.0.0.1', $thrown->getMessage());
    }

    public function testARefusedConnectionIsATransportFailureWithTheCurlNumber(): void
    {
        $thrown = $this->thrownBy(static function (): void {
            (new CurlTransport())->send(new Request('GET', 'http://127.0.0.1:1/echo', [], '', 2.0, 2.0));
        });

        self::assertInstanceOf(TransportException::class, $thrown);
        self::assertSame(7, $thrown->getCode());
    }

    public function testTheCertificateCheckCannotBeSwitchedOff(): void
    {
        $transport = new CurlTransport([CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => 0]);

        // The local server speaks plain HTTP, so a TLS handshake with it must fail.
        $thrown = $this->thrownBy(static function () use ($transport): void {
            $transport->send(new Request('GET', str_replace('http://', 'https://', self::$baseUrl) . '/echo', [], '', 2.0, 2.0));
        });

        self::assertInstanceOf(TransportException::class, $thrown);
    }

    public function testTheClientWorksEndToEndOverTheTransport(): void
    {
        $client = new Client(Config::fromToken(self::TOKEN)->withEndpoint(self::$baseUrl . '/echo/')->withMaxRetries(0));

        $seen = $client->call('subscriber.getByEmail', ['list_id' => 5, 'email' => 'john@example.org']);

        self::assertIsArray($seen);
        self::assertSame('GET', $seen['method']);
        self::assertSame('Bearer ' . self::TOKEN, $seen['authorization']);
        self::assertStringStartsWith('/echo/subscriber/getByEmail?', $seen['uri']);
        self::assertStringContainsString('email=john%40example.org', $seen['uri']);
        self::assertStringStartsWith('newsman-sdk-php/', (string) $seen['user_agent']);
    }

    public function testAnErrorStatusWithoutANewsmanErrorIsAnInvalidResponse(): void
    {
        $client = new Client(Config::fromToken(self::TOKEN)->withEndpoint(self::$baseUrl . '/error/')->withMaxRetries(0));

        $thrown = $this->thrownBy(static function () use ($client): void {
            $client->call('list.all');
        });

        self::assertInstanceOf(InvalidResponseException::class, $thrown);
        self::assertSame(400, $thrown->getHttpStatus());
    }
}
