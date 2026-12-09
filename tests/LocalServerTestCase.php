<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests;

/**
 * For tests that need a real HTTP exchange: starts PHP's own web server on this computer with
 * `tests/Fixtures/http-server.php` for the class and stops it afterwards. No call leaves the
 * machine. The tests are skipped where the server cannot be started.
 */
abstract class LocalServerTestCase extends TestCase
{
    /** @var resource|null */
    private static $server;

    protected static string $baseUrl = '';

    public static function setUpBeforeClass(): void
    {
        if (!function_exists('proc_open') || !function_exists('curl_init')) {
            return;
        }
        $socket = @stream_socket_server('tcp://127.0.0.1:0');
        if (false === $socket) {
            return;
        }
        $port = (int) substr((string) strrchr((string) stream_socket_get_name($socket, false), ':'), 1);
        fclose($socket);

        $command = [PHP_BINARY, '-S', '127.0.0.1:' . $port, __DIR__ . '/Fixtures/http-server.php'];
        $server = @proc_open($command, [0 => ['file', '/dev/null', 'r'], 1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes);
        if (!is_resource($server)) {
            return;
        }
        self::$server = $server;

        for ($attempt = 0; $attempt < 100; ++$attempt) {
            $connection = @fsockopen('127.0.0.1', $port, $errorNumber, $errorMessage, 0.1);
            if (false !== $connection) {
                fclose($connection);
                self::$baseUrl = 'http://127.0.0.1:' . $port;

                return;
            }
            usleep(50000);
        }
    }

    public static function tearDownAfterClass(): void
    {
        if (is_resource(self::$server)) {
            proc_terminate(self::$server);
            proc_close(self::$server);
        }
        self::$server = null;
        self::$baseUrl = '';
    }

    protected function setUp(): void
    {
        if ('' === self::$baseUrl) {
            self::markTestSkipped('The local test web server could not be started.');
        }
    }
}
