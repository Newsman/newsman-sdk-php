<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Unit;

use Newsman\Sdk\Cli\ExitCode;
use Newsman\Sdk\Http\Response;
use Newsman\Sdk\Testing\MockTransport;

final class CliErrorsTest extends CliTestCase
{
    /**
     * @dataProvider apiErrors
     */
    public function testAnApiErrorGivesItsExitCodeAndAJsonErrorOnTheErrorStream(int $code, string $message, int $exitCode, string $type): void
    {
        $transport = (new MockTransport())->queueError($code, $message);

        [$exit, $out, $err] = $this->cli(['api', 'list.all', '--json'], $transport);
        $error = json_decode($err, true)['error'];

        $this->assertSame($exitCode, $exit, "exit code for API error $code");
        $this->assertSame('', $out, "standard output for API error $code");
        $this->assertSame($type, $error['type']);
        $this->assertSame($code, $error['code']);
        $this->assertSame('list.all', $error['operation']);
        $this->assertSame($exitCode, $error['exit_code']);
    }

    /**
     * @return array<string, array{0: int, 1: string, 2: int, 3: string}>
     */
    public static function apiErrors(): array
    {
        return [
            'api error' => [121, 'Could not load subscriber', ExitCode::API, 'api'],
            'rate limit' => [15, 'Rate limit exceeded', ExitCode::RATE_LIMIT, 'rate_limit'],
            'bad authorization header' => [21, 'Invalid Authorization header', ExitCode::AUTH, 'auth'],
            'method not allowed for the key' => [403, 'API method list.all not allowed for this key', ExitCode::AUTH, 'auth'],
        ];
    }

    public function testATransportFailureGivesTheNetworkExitCode(): void
    {
        $transport = (new MockTransport())->queueTransportFailure();

        [$exit, , $err] = $this->cli(['api', 'list.all'], $transport);

        $this->assertSame(ExitCode::NETWORK, $exit);
        $this->assertSame(0, strpos($err, 'Error: '));
    }

    public function testAnAnswerThatIsNotFromTheApiGivesTheNetworkExitCode(): void
    {
        $transport = (new MockTransport())->queueResponse(new Response(502, [], '<html>bad gateway</html>'));

        [$exit] = $this->cli(['api', 'list.all'], $transport);

        $this->assertSame(ExitCode::NETWORK, $exit);
    }

    public function testWithoutATokenTheCommandFailsAndNamesTheVariable(): void
    {
        [$exit, , $err] = $this->cli(['lists'], null, '', ['HOME' => $this->dir, 'NEWSMAN_CONFIG' => $this->dir . '/none.json']);

        $this->assertSame(ExitCode::AUTH, $exit);
        $this->assertStringContainsString('NEWSMAN_API_TOKEN', $err);
    }

    public function testWithoutATokenNothingIsSent(): void
    {
        [, , , $transport] = $this->cli(['lists'], null, '', ['HOME' => $this->dir, 'NEWSMAN_CONFIG' => $this->dir . '/none.json']);

        $this->assertCount(0, $transport->getRequests());
    }

    public function testAMalformedTokenFailsWithoutSendingAndWithoutEchoingIt(): void
    {
        [$exit, , $err, $transport] = $this->cli(['lists', '--token=nonsense']);

        $this->assertSame(ExitCode::AUTH, $exit);
        $this->assertCount(0, $transport->getRequests());
        $this->assertStringNotContainsString('nonsense', $err);
    }

    public function testAPositionalParameterIsRefusedAndTheParametersOfTheOperationAreNamed(): void
    {
        $transport = new MockTransport();

        [$exit, $out, $err] = $this->cli(['api', 'list.count', '1234'], $transport);

        $this->assertSame(ExitCode::USAGE, $exit);
        $this->assertSame('', $out);
        $this->assertStringContainsString('Unexpected argument "1234"', $err);
        $this->assertStringContainsString('list.count takes --list_id.', $err);
        $this->assertStringContainsString('newsman describe list.count', $err);
        $this->assertCount(0, $transport->getRequests());
    }

    public function testTheMcpServerDoesNotStartWithAnAllowPatternThatMatchesNothing(): void
    {
        $transport = new MockTransport();

        [$exit, $out, $err] = $this->cli(['mcp', '--allow=subscriber.saveSubscribe', '--allow=subscriber.saveSubscrib'], $transport);

        $this->assertSame(ExitCode::USAGE, $exit);
        $this->assertSame('', $out);
        $this->assertStringContainsString('--allow=subscriber.saveSubscrib matches no operation', $err);
        $this->assertStringContainsString('Did you mean subscriber.saveSubscribe?', $err);
    }
}
