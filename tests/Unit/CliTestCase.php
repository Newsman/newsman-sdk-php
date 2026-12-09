<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Unit;

use Newsman\Sdk\Cli\Application;
use Newsman\Sdk\Client;
use Newsman\Sdk\Config;
use Newsman\Sdk\Testing\MockTransport;
use Newsman\Sdk\Tests\TestCase;

/**
 * Base of the command line tool tests: runs the application on in-memory streams and a mock transport.
 */
abstract class CliTestCase extends TestCase
{
    /** @var string */
    protected $dir;

    /** @var array<string, string> */
    protected $env;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/newsman-sdk-test-cli-' . getmypid() . '-' . uniqid();
        mkdir($this->dir, 0700);
        $this->env = ['NEWSMAN_API_TOKEN' => '7-abc', 'NEWSMAN_CONFIG' => $this->dir . '/config.json', 'HOME' => $this->dir];
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->dir);
    }

    /**
     * @param array<int, string>        $argv
     * @param array<string, string>|null $env
     *
     * @return array{0: int, 1: string, 2: string, 3: MockTransport} exit code, standard output, standard error, transport
     */
    protected function cli(array $argv, ?MockTransport $transport = null, string $stdin = '', ?array $env = null, bool $interactive = false): array
    {
        $streams = [];
        foreach (['out', 'err', 'in'] as $name) {
            $streams[$name] = fopen('php://memory', 'w+');
        }
        fwrite($streams['in'], $stdin);
        rewind($streams['in']);
        $transport = $transport ?? new MockTransport();
        $app = new Application($env ?? $this->env, $streams['out'], $streams['err'], $streams['in'], function (Config $config) use ($transport) {
            return new Client($config->withMaxRetries(0), $transport);
        }, $interactive);
        $exit = $app->run($argv);
        rewind($streams['out']);
        rewind($streams['err']);

        return [$exit, (string) stream_get_contents($streams['out']), (string) stream_get_contents($streams['err']), $transport];
    }

    private function removeDirectory(string $directory): void
    {
        foreach (glob($directory . '/*') ?: [] as $file) {
            if (is_dir($file)) {
                $this->removeDirectory($file);
            } else {
                unlink($file);
            }
        }
        rmdir($directory);
    }
}
