<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Unit;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response as PsrResponse;
use Newsman\Sdk\Client;
use Newsman\Sdk\Config;
use Newsman\Sdk\Exception\ApiException;
use Newsman\Sdk\Exception\TransportException;
use Newsman\Sdk\Http\Psr18Transport;
use Newsman\Sdk\Http\Request;
use Newsman\Sdk\Tests\LocalServerTestCase;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * The PSR-18 transport: with Guzzle against the web server on this computer, and with a client
 * made for the test where a failure has to be staged.
 */
final class Psr18TransportTest extends LocalServerTestCase
{
    public function testAPostCarriesTheBodyAndTheHeaders(): void
    {
        $response = $this->guzzleTransport()->send(new Request(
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
        $response = $this->guzzleTransport()->send(new Request('GET', self::$baseUrl . '/echo', [], 'ignored', 5.0, 2.0));

        $seen = json_decode($response->getBody(), true);
        self::assertIsArray($seen);
        self::assertSame('GET', $seen['method']);
        self::assertSame('', $seen['body']);
    }

    public function testAnErrorStatusIsAResponseNotAFailure(): void
    {
        $response = $this->guzzleTransport()->send(new Request('GET', self::$baseUrl . '/error', [], '', 5.0, 2.0));

        self::assertSame(400, $response->getStatusCode());
    }

    public function testGuzzleDoesNotFollowARedirectThroughPsr18(): void
    {
        $response = $this->guzzleTransport()->send(new Request('GET', self::$baseUrl . '/redirect', ['Authorization' => 'Bearer 7-abc'], '', 5.0, 2.0));

        self::assertSame(302, $response->getStatusCode());
        self::assertSame('/echo', $response->getHeader('Location'));
    }

    public function testARefusedConnectionKeepsTheCurlNumberSoAWriteCanBeRepeated(): void
    {
        $transport = $this->guzzleTransport();

        $thrown = $this->thrownBy(static function () use ($transport): void {
            $transport->send(new Request('POST', 'http://127.0.0.1:1/echo', [], '{}', 2.0, 2.0));
        });

        self::assertInstanceOf(TransportException::class, $thrown);
        self::assertSame(7, $thrown->getCode());
        self::assertStringContainsString('127.0.0.1', $thrown->getMessage());
        self::assertInstanceOf(ClientExceptionInterface::class, $thrown->getPrevious());
    }

    public function testATimeoutOfTheClientIsATransportFailure(): void
    {
        $transport = $this->guzzleTransport(['timeout' => 0.3]);

        $thrown = $this->thrownBy(static function () use ($transport): void {
            $transport->send(new Request('GET', self::$baseUrl . '/slow', [], '', 30.0, 30.0));
        });

        self::assertInstanceOf(TransportException::class, $thrown);
        self::assertSame(28, $thrown->getCode());
    }

    public function testTheClientWorksEndToEndOverTheTransport(): void
    {
        $config = Config::fromToken(self::TOKEN)->withEndpoint(self::$baseUrl . '/echo/')->withMaxRetries(0);
        $client = new Client($config, $this->guzzleTransport());

        $seen = $client->call('subscriber.saveSubscribe', ['list_id' => 5, 'email' => 'john@example.org']);

        self::assertIsArray($seen);
        self::assertSame('POST', $seen['method']);
        self::assertSame('/echo/subscriber/saveSubscribe', $seen['uri']);
        self::assertSame('Bearer ' . self::TOKEN, $seen['authorization']);
        self::assertStringStartsWith('newsman-sdk-php/', (string) $seen['user_agent']);
        self::assertSame(['list_id' => 5, 'email' => 'john@example.org'], json_decode((string) $seen['body'], true));
    }

    public function testAnApiErrorComesOutAsTheSameExceptionAsOverCurl(): void
    {
        $psrClient = $this->stagedClient(new PsrResponse(400, ['Content-Type' => 'application/json'], '{"err":true,"message":"Invalid list","code":150}'));
        $client = new Client($this->config(), new Psr18Transport($psrClient, new HttpFactory(), new HttpFactory()));

        $thrown = $this->thrownBy(static function () use ($client): void {
            $client->call('list.all');
        });

        self::assertInstanceOf(ApiException::class, $thrown);
        self::assertSame(150, $thrown->getErrorCode());
    }

    public function testSeveralValuesOfOneResponseHeaderAreJoined(): void
    {
        $psrClient = $this->stagedClient(new PsrResponse(200, ['X-Many' => ['a', 'b']], '[]'));
        $transport = new Psr18Transport($psrClient, new HttpFactory(), new HttpFactory());

        $response = $transport->send(new Request('GET', 'https://api.newsman.app/v2/list/all', [], '', 5.0, 2.0));

        self::assertSame('a, b', $response->getHeader('x-many'));
    }

    public function testAFailureWithoutACurlNumberHasCodeZeroSoAWriteIsNotRepeated(): void
    {
        $failure = new class ('The proxy said no') extends \RuntimeException implements ClientExceptionInterface {};
        $psrClient = $this->stagedClient($failure);
        $calls = 0;
        $counting = new class ($psrClient, $calls) implements ClientInterface {
            private ClientInterface $inner;

            /** @var int */
            private $calls;

            public function __construct(ClientInterface $inner, int &$calls)
            {
                $this->inner = $inner;
                $this->calls = &$calls;
            }

            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                ++$this->calls;

                return $this->inner->sendRequest($request);
            }
        };
        $config = $this->config()->withMaxRetries(2)->withRetryDelay(0.0);
        $client = new Client($config, new Psr18Transport($counting, new HttpFactory(), new HttpFactory()));

        $thrown = $this->thrownBy(static function () use ($client): void {
            $client->call('subscriber.saveSubscribe', ['list_id' => 5, 'email' => 'john@example.org']);
        });

        self::assertInstanceOf(TransportException::class, $thrown);
        self::assertSame(0, $thrown->getCode());
        self::assertStringContainsString('The proxy said no', $thrown->getMessage());
        self::assertSame($failure, $thrown->getPrevious());
        self::assertSame(1, $calls);
    }

    public function testTheCurlNumberIsReadFromTheTextOfTheFailure(): void
    {
        $failure = new class ('cURL error 6: Could not resolve host: api.newsman.app') extends \RuntimeException implements ClientExceptionInterface {};
        $transport = new Psr18Transport($this->stagedClient($failure), new HttpFactory(), new HttpFactory());

        $thrown = $this->thrownBy(static function () use ($transport): void {
            $transport->send(new Request('POST', 'https://api.newsman.app/v2/list/all', [], '{}', 5.0, 2.0));
        });

        self::assertInstanceOf(TransportException::class, $thrown);
        self::assertSame(6, $thrown->getCode());
    }

    /**
     * @param array<string, mixed> $options
     */
    private function guzzleTransport(array $options = []): Psr18Transport
    {
        $factory = new HttpFactory();

        return new Psr18Transport(new GuzzleClient($options + ['timeout' => 5, 'connect_timeout' => 2]), $factory, $factory);
    }

    /**
     * A PSR-18 client that answers every request with the given response, or throws the given failure.
     *
     * @param ResponseInterface|ClientExceptionInterface $outcome
     */
    private function stagedClient($outcome): ClientInterface
    {
        return new class ($outcome) implements ClientInterface {
            /** @var ResponseInterface|ClientExceptionInterface */
            private $outcome;

            /**
             * @param ResponseInterface|ClientExceptionInterface $outcome
             */
            public function __construct($outcome)
            {
                $this->outcome = $outcome;
            }

            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                if ($this->outcome instanceof ResponseInterface) {
                    return $this->outcome;
                }

                throw $this->outcome;
            }
        };
    }
}
