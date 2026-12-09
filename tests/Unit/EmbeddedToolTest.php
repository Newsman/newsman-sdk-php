<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Unit;

use Newsman\Sdk\Cli\EmbeddedTool;
use Newsman\Sdk\Cli\ExitCode;
use Newsman\Sdk\Config;
use Newsman\Sdk\Testing\MockTransport;
use PHPUnit\Framework\TestCase;

final class EmbeddedToolTest extends TestCase
{
    /**
     * @param array<int, string>        $argv
     * @param array<string, mixed>|null $env
     *
     * @return array{0: int, 1: string, 2: string}
     */
    private function tool(array $argv, ?Config $config, MockTransport $transport, ?object $logger = null, ?array $env = []): array
    {
        $out = fopen('php://memory', 'w+');
        $err = fopen('php://memory', 'w+');
        $in = fopen('php://memory', 'w+');
        $exit = EmbeddedTool::application($config, $transport, $logger, $out, $err, $in, false, $env)->run($argv);
        rewind($out);
        rewind($err);

        return [$exit, (string) stream_get_contents($out), (string) stream_get_contents($err)];
    }

    public function testTheToolWorksOnTheAccountOfTheApplicationThroughItsTransport(): void
    {
        $transport = (new MockTransport())->queueResult([['list_id' => '5', 'list_name' => 'Shop', 'list_type' => 'newsletter']]);
        $config = Config::fromToken('7-abc')->withEndpoint('https://api.example.test/v2/');

        [$exit, $out] = $this->tool(['lists'], $config, $transport);

        $this->assertSame(0, $exit);
        $this->assertStringContainsString('Shop', $out);
        $request = $transport->getLastRequest();
        $this->assertNotNull($request);
        $this->assertSame('Bearer 7-abc', $request->getHeader('Authorization'));
        $this->assertStringStartsWith('https://api.example.test/v2/', $request->getUrl());
    }

    public function testTheAccountOfTheApplicationBeatsTheEnvironmentAndATokenOptionBeatsBoth(): void
    {
        $env = ['NEWSMAN_API_TOKEN' => '1-env', 'NEWSMAN_USER_ID' => '2', 'NEWSMAN_API_KEY' => 'env'];

        $transport = (new MockTransport())->queueResult([]);
        $this->tool(['lists'], Config::fromToken('7-abc'), $transport, null, $env);
        $this->assertSame('Bearer 7-abc', $transport->getLastRequest()->getHeader('Authorization'));

        $transport = (new MockTransport())->queueResult([]);
        $this->tool(['lists', '--token=9-xyz'], Config::fromToken('7-abc'), $transport, null, $env);
        $this->assertSame('Bearer 9-xyz', $transport->getLastRequest()->getHeader('Authorization'));
    }

    public function testTheDoctorNamesTheConfigurationOfTheApplicationAsTheSourceOfTheToken(): void
    {
        $transport = (new MockTransport())->queueResult([]);

        [, $out] = $this->tool(['doctor'], Config::fromToken('7-abc'), $transport, null, ['NEWSMAN_API_TOKEN' => '1-env']);

        $this->assertStringContainsString('from the configuration of the application, user id 7', $out);
    }

    public function testWithoutAConfigurationTheToolSaysHowToGiveAToken(): void
    {
        $transport = new MockTransport();

        [$exit, , $err] = $this->tool(['lists'], null, $transport);

        $this->assertSame(ExitCode::AUTH, $exit);
        $this->assertStringContainsString('No NewsMAN token is configured', $err);
        $this->assertCount(0, $transport->getRequests());
    }

    public function testTheCallsGoToTheLoggerOfTheApplication(): void
    {
        $logger = new class {
            /** @var array<int, string> */
            public array $levels = [];

            /**
             * @param mixed                $level
             * @param mixed                $message
             * @param array<string, mixed> $context
             */
            public function log($level, $message, array $context = []): void
            {
                $this->levels[] = (string) $level;
            }
        };
        $transport = (new MockTransport())->queueError(132, 'Invalid list');

        [$exit] = $this->tool(['api', 'segment.all', '--list_id=1'], Config::fromToken('7-abc'), $transport, $logger);

        $this->assertSame(ExitCode::API, $exit);
        $this->assertNotSame([], $logger->levels);
    }

    /**
     * @dataProvider commandLines
     *
     * @param array<int, string> $argv
     * @param array<int, string> $expected
     */
    public function testTheArgumentsOfTheToolAreWhatFollowsTheCommandWithoutTheHostOptions(array $argv, array $expected): void
    {
        $this->assertSame($expected, EmbeddedTool::arguments($argv, 'newsman'));
    }

    /**
     * @return array<string, array{0: array<int, string>, 1: array<int, string>}>
     */
    public static function commandLines(): array
    {
        return [
            'plain' => [['artisan', 'newsman', 'lists', '--json'], ['lists', '--json']],
            'nothing after the command' => [['bin/console', 'newsman'], []],
            'host options before and after' => [
                ['bin/console', '--env=prod', 'newsman', 'lists', '-vv', '--no-interaction', '--json', '--ansi', '-e', 'test'],
                ['lists', '--json'],
            ],
            'quiet is kept, the tool has it too' => [['artisan', 'newsman', 'lists', '-q'], ['lists', '-q']],
            'a separator right after the command leaves the rest alone' => [
                ['bin/console', 'newsman', '--', 'api', 'list.all', '--env=x', '-v'],
                ['api', 'list.all', '--env=x', '-v'],
            ],
            'a later separator is the one of the tool' => [
                ['artisan', 'newsman', 'subscribe', '5', '-v', '--', '-odd@x.ro'],
                ['subscribe', '5', '--', '-odd@x.ro'],
            ],
            'a value that looks like the command' => [['artisan', 'newsman', 'api', 'list.all', '--name=newsman'], ['api', 'list.all', '--name=newsman']],
            'the command is not there' => [['artisan', 'other', 'lists'], []],
        ];
    }
}
