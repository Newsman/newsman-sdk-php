<?php

declare(strict_types=1);

namespace Newsman\Sdk\Cli;

use Newsman\Sdk\Client;
use Newsman\Sdk\Config;
use Newsman\Sdk\Http\TransportInterface;

/**
 * The newsman tool inside the console of a framework: "bin/console newsman lists",
 * "php artisan newsman lists". It works on the NewsMAN account of the application, through
 * the HTTP transport and the logger of the application, so nobody has to log in a second time.
 *
 * The bridge packages for Symfony and Laravel have the console command; this class is what
 * they share.
 */
final class EmbeddedTool
{
    /**
     * Options of the host console (Symfony Console, which artisan is built on too) that say
     * nothing to the tool. --quiet and -q are kept: the tool has them as well.
     */
    private const HOST_FLAGS = ['--ansi', '--no-ansi', '-n', '--no-interaction', '-v', '-vv', '-vvv', '--verbose', '--no-debug'];

    /**
     * Where the tool reads, in the environment it is given, what to call the place its token
     * comes from ("newsman doctor" shows it). Not a setting for people.
     */
    public const TOKEN_SOURCE = 'NEWSMAN_TOKEN_SOURCE';

    /** Host options that take a value, written "--env=prod" or "--env prod". */
    private const HOST_VALUES = ['--env', '-e'];

    /**
     * The tool, set up for the account of the application.
     *
     * The account of the application is used unless the command line names another one
     * (--token, --profile). The other settings of the tool keep working: NEWSMAN_READ_ONLY,
     * --timeout, --no-retry, the saved profiles.
     *
     * @param Config|null                $config      The configuration of the application; null when it has none
     * @param TransportInterface|null    $transport   Sends the calls; null for cURL
     * @param object|null                $logger      Any object with a log($level, $message, array $context) method
     * @param resource|null              $stdout
     * @param resource|null              $stderr
     * @param resource|null              $stdin
     * @param bool|null                  $interactive Whether questions may be asked; null to ask only when
     *                                                the standard input is a terminal
     * @param array<string, mixed>|null  $env         The environment; null for the real one
     */
    public static function application(
        ?Config $config,
        ?TransportInterface $transport = null,
        ?object $logger = null,
        $stdout = null,
        $stderr = null,
        $stdin = null,
        ?bool $interactive = null,
        ?array $env = null
    ): Application {
        $env = $env ?? getenv();
        unset($env[self::TOKEN_SOURCE]);
        if (null !== $config) {
            // The environment is the place the tool looks at after its own options.
            $env['NEWSMAN_API_TOKEN'] = $config->getToken();
            $env[self::TOKEN_SOURCE] = 'the configuration of the application';
            unset($env['NEWSMAN_USER_ID'], $env['NEWSMAN_API_KEY']);
            if (Config::DEFAULT_ENDPOINT !== $config->getEndpoint()) {
                $env['NEWSMAN_API_ENDPOINT'] = $config->getEndpoint();
            }
        }

        $factory = static function (Config $toolConfig) use ($transport, $logger): Client {
            return new Client($toolConfig, $transport, $logger);
        };

        return new Application($env, $stdout, $stderr, $stdin, $factory, $interactive);
    }

    /**
     * What to give the tool, from the command line the host console was started with.
     *
     *     ['artisan', 'newsman', 'lists', '--json', '-vv']  ->  ['lists', '--json']
     *
     * Everything after the name of the command is for the tool, except the options of the
     * host console itself (--env, -v, --no-interaction, --ansi...). A "--" right after the
     * name is dropped: it is how one tells the host console to leave the rest alone.
     *
     * @param array<int, mixed> $argv        The whole command line, the program first
     * @param string            $commandName The name of the console command, "newsman"
     *
     * @return array<int, string>
     */
    public static function arguments(array $argv, string $commandName): array
    {
        $tokens = [];
        foreach (array_slice(array_values($argv), 1) as $token) {
            if (is_string($token)) {
                $tokens[] = $token;
            }
        }

        $start = array_search($commandName, $tokens, true);
        if (false === $start) {
            return [];
        }
        $tokens = array_slice($tokens, (int) $start + 1);
        if ('--' === ($tokens[0] ?? null)) {
            // The person asked for the rest to be left alone.
            return array_slice($tokens, 1);
        }

        $arguments = [];
        $count = count($tokens);
        for ($i = 0; $i < $count; ++$i) {
            $token = $tokens[$i];
            if ('--' === $token) {
                // From here on everything is an argument of the tool, as the tool itself reads it.
                return array_merge($arguments, array_slice($tokens, $i));
            }
            if (in_array($token, self::HOST_FLAGS, true)) {
                continue;
            }
            if (in_array($token, self::HOST_VALUES, true)) {
                ++$i;
                continue;
            }
            foreach (self::HOST_VALUES as $option) {
                if (0 === strpos($token, $option . '=')) {
                    continue 2;
                }
            }
            $arguments[] = $token;
        }

        return $arguments;
    }
}
