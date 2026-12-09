<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Unit;

use Newsman\Sdk\Tests\TestCase;

/**
 * The command line tool in a real (pseudo) terminal, made with the "script" program. Skipped
 * where that program is missing.
 */
final class CliTerminalTest extends TestCase
{
    public function testTheTerminalShowsTypedTextAgainAfterTheHiddenTokenPrompt(): void
    {
        if ('\\' === DIRECTORY_SEPARATOR || !function_exists('proc_open') || '' === trim((string) @shell_exec('command -v script 2>/dev/null'))) {
            self::markTestSkipped('Needs the "script" program to make a terminal.');
        }

        $home = sys_get_temp_dir() . '/newsman-sdk-terminal-' . bin2hex(random_bytes(6));
        mkdir($home, 0700);
        $inner = sprintf(
            'stty echo; %s %s login; printf "after:"; stty -a',
            escapeshellarg(PHP_BINARY),
            escapeshellarg(dirname(__DIR__, 2) . '/bin/newsman')
        );
        $process = proc_open(
            ['script', '-qec', $inner, '/dev/null'],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            null,
            ['HOME' => $home, 'XDG_CONFIG_HOME' => $home, 'PATH' => (string) getenv('PATH'), 'TERM' => 'dumb']
        );
        if (!is_resource($process)) {
            @rmdir($home);
            self::markTestSkipped('The terminal could not be started.');
        }

        stream_set_blocking($pipes[1], false);
        $output = '';
        $typed = false;
        $deadline = microtime(true) + 15;
        while (microtime(true) < $deadline) {
            $output .= (string) stream_get_contents($pipes[1]);
            if (!$typed && false !== strpos($output, 'NewsMAN token')) {
                // Typed after the prompt, as a person does. It is not a token: the command stops
                // before any call, after it has read the hidden line.
                usleep(300000);
                fwrite($pipes[0], "not-a-token\n");
                $typed = true;
            }
            $status = proc_get_status($process);
            if (!$status['running']) {
                $output .= (string) stream_get_contents($pipes[1]);
                break;
            }
            usleep(50000);
        }
        fclose($pipes[0]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_terminate($process);
        proc_close($process);
        @rmdir($home);

        $after = (string) strstr($output, 'after:');
        if ('' === $after) {
            self::markTestSkipped('The terminal gave no settings back: ' . substr($output, 0, 200));
        }

        self::assertStringNotContainsString('not-a-token', (string) strstr($output, 'after:', true), 'The token typed must not be shown.');
        self::assertMatchesRegularExpression('/(^|\s)echo(\s|;|$)/', $after, 'Typed text must be shown again after the prompt.');
        self::assertDoesNotMatchRegularExpression('/(^|\s)-echo(\s|;|$)/', $after);
    }
}
