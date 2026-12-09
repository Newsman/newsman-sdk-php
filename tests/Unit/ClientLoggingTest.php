<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Unit;

use Newsman\Sdk\Client;
use Newsman\Sdk\Config;
use Newsman\Sdk\Exception\InvalidArgumentException;
use Newsman\Sdk\Testing\MockTransport;
use Newsman\Sdk\Tests\TestCase;

final class ClientLoggingTest extends TestCase
{
    private const SECRET = 'abcdef0123456789abcdef0123456789';

    /**
     * @return array{0: Client, 1: MockTransport, 2: object}
     */
    private function loggedClient(): array
    {
        $logger = new class {
            /** @var array<int, array{0: mixed, 1: mixed, 2: array}> */
            public $entries = [];

            public function log($level, $message, array $context = [])
            {
                $this->entries[] = [$level, $message, $context];
            }
        };
        $transport = new MockTransport();
        $config = Config::fromCredentials(123, self::SECRET)->withUserAgentSuffix('Check/1.0')->withMaxRetries(0);

        return [new Client($config, $transport, $logger), $transport, $logger];
    }

    public function testACallWritesLogEntriesStartingWithDebug(): void
    {
        [$client, $transport, $logger] = $this->loggedClient();
        $transport->queueResult([]);
        $client->call('list.all');

        $this->assertNotEmpty($logger->entries);
        $this->assertSame('debug', $logger->entries[0][0]);
    }

    public function testEveryCallWritesAtLeastOneLogEntry(): void
    {
        [$client, $transport, $logger] = $this->loggedClient();
        for ($i = 0; $i < 8; ++$i) {
            $transport->queueResult([]);
            $client->call('list.all');
        }

        $this->assertGreaterThanOrEqual(8, count($logger->entries));
    }

    public function testTheTokenIsNotWrittenToTheLogs(): void
    {
        [$client, $transport, $logger] = $this->loggedClient();
        $transport->queueResult([]);
        $client->call('list.all');
        $transport->queueError(21, 'Invalid Authorization header. Use: ...');
        $this->thrownBy(function () use ($client) {
            $client->call('list.count', ['list_id' => 1]);
        });

        $this->assertStringNotContainsString('abcdef0123456789', (string) json_encode($logger->entries));
    }

    public function testTheTokenIsNotInAVarDumpOfTheConfigRequestOrClient(): void
    {
        [$client, $transport] = $this->loggedClient();
        $transport->queueResult([]);
        $client->call('list.all');
        $config = new Config(" 99-KEYkey123 \n");

        ob_start();
        var_dump($config, $transport->getLastRequest(), $client);
        $dump = (string) ob_get_clean();

        $this->assertStringNotContainsString('KEYkey123', $dump);
        $this->assertStringNotContainsString(self::SECRET, $dump);
    }

    public function testTheTokenIsNotInTheExceptionOfABadToken(): void
    {
        $error = $this->thrownBy(static function () {
            Client::create('bad token value SECRETKEY');
        });

        $this->assertNotNull($error);
        $text = $error->getMessage() . (PHP_VERSION_ID >= 80200 ? $error->getTraceAsString() : '');
        $this->assertStringNotContainsString('SECRETKEY', $text);
    }

    public function testALoggerWithoutALogMethodIsRefused(): void
    {
        $config = $this->config();

        $error = $this->thrownBy(static function () use ($config) {
            new Client($config, null, new \stdClass());
        });

        $this->assertInstanceOf(InvalidArgumentException::class, $error);
    }
}
