<?php

declare(strict_types=1);

namespace Newsman\Sdk\Cli;

use Newsman\Sdk\Client;
use Newsman\Sdk\Config;
use Newsman\Sdk\Exception\AccessDeniedException;
use Newsman\Sdk\Exception\ApiException;
use Newsman\Sdk\Exception\AuthenticationException;
use Newsman\Sdk\Exception\ImportInterruptedException;
use Newsman\Sdk\Exception\InvalidArgumentException;
use Newsman\Sdk\Exception\NewsmanException;
use Newsman\Sdk\Exception\RateLimitException;
use Newsman\Sdk\Helper\SubscriberImporter;
use Newsman\Sdk\Message\TransactionalMailer;
use Newsman\Sdk\Model\ImportStatus;
use Newsman\Sdk\Operations;
use Newsman\Sdk\Pagination\Paging;
use Newsman\Sdk\Version;

/**
 * The "newsman" command line tool.
 *
 *     exit((new Application())->run(array_slice($argv, 1)));
 *
 * Results go to the standard output, messages to the standard error, and the exit code says how
 * the command ended (see ExitCode). Nothing is asked when the standard input is not a terminal.
 */
final class Application
{
    private const HELP = [
        'api' => <<<'TXT'
            Usage: newsman api <namespace.method> [--name=value ...] [options]

            Calls any operation of the NewsMAN API and prints the answer as JSON.

            Parameters
              --name=value          One parameter, by its API name: --list_id=1000
              --name:json=JSON      The value as JSON, exactly: --firstname:json=null, --props:json='{"city":"Cluj"}'
              --name:file=PATH      The content of a file as the value: --html:file=newsletter.html
              -p name=value         The same as --name=value, for a name that clashes with an option
              --data=JSON           All the parameters as one JSON object; --data=@file.json, or --data=- for the standard input
            A required parameter that may be null is sent as null when it is left out.

            Options
              --all                 Follow the pages of a paged operation and print every item
              --page-size=N         Items asked per call, with --all
              --max-items=N         Stop after N items, with --all
              --jsonl               Print a list one item per line
              --compact             Print JSON on one line
              --csv                 Ask for CSV, for the operations that offer it
              --dry-run             Show the request and send nothing
              --yes                 Do not ask before an operation that sends messages or deletes
              --force               Call an operation this version does not know

            Examples
              newsman api list.all
              newsman api subscriber.getByEmail --list_id=1000 --email=john@example.org
              newsman api subscriber.search --list_id=1000 --keywords=example.org --status=subscribed --all --jsonl
            TXT,
        'describe' => <<<'TXT'
            Usage: newsman describe <namespace.method> [--json]

            Shows what an operation does: its parameters, its answer, its errors and its rate limit.
            TXT,
        'list-methods' => <<<'TXT'
            Usage: newsman list-methods [namespace] [--read | --write] [--search=TEXT] [--names] [--json]

            Lists the operations of the API. The third column says what an operation does:
            read, write, send (makes NewsMAN send messages) or delete (removes or unsubscribes).

              --read          Only the operations that read
              --write         Only the operations that change something
              --search=TEXT   Only the operations whose name or summary has the text
              --names         Only the names, one per line
            TXT,
        'lists' => <<<'TXT'
            Usage: newsman lists [--json]

            Shows the lists of the account: id, type (newsletter or sms) and name.
            TXT,
        'subscriber' => <<<'TXT'
            Usage: newsman subscriber <list_id> <email> [--json]

            Looks up a subscriber of a list by email address.
            TXT,
        'send-status' => <<<'TXT'
            Usage: newsman send-status <list_id> <send_id> <email> [--account-id=ID] [--json]

            Says what became of a transactional email for one recipient: pending (nothing known yet),
            sent, viewed, clicked, bounced or rejected, with the history entries it was read from.
            The send id is the one NewsMAN answered the send with. NewsMAN writes the history a
            moment after the send, so a status asked at once is usually "pending".

              --account-id=ID      The SMTP account the message was sent from. Pass it when NewsMAN
                                   answers "Could not find the SMTP account".

            The exit code is 0 whatever the state is; read the state from the output (--json for scripts).
            TXT,
        'subscribe' => <<<'TXT'
            Usage: newsman subscribe <list_id> <email> [options]

            Subscribes an address to a list. An address that unsubscribed before is subscribed again.

              --firstname=NAME     First name
              --lastname=NAME      Last name
              --ip=ADDRESS         The IP address the person subscribed from. Default 0.0.0.0, for "not known":
                                   NewsMAN refuses an empty value and 127.0.0.1
              --prop name=value    A property of the subscriber; may be repeated
              --double-opt-in      Send a confirmation email first; the person is subscribed after the click.
                                   This sends an email, so it asks first (or needs --yes)
              --form-id=ID         With --double-opt-in: the NewsMAN form whose confirmation email is used
            TXT,
        'unsubscribe' => <<<'TXT'
            Usage: newsman unsubscribe <list_id> <email> [--ip=ADDRESS] [--yes]

            Unsubscribes an address from a list. Asks first, or needs --yes.
            TXT,
        'import' => <<<'TXT'
            Usage: newsman import <list_id> <file> [options]

            Imports subscribers from a file. NewsMAN does the import in the background.

            The file is CSV with a header line (.csv; comma, semicolon or tab), JSON Lines (.jsonl,
            .ndjson: one JSON object per line) or JSON (.json: a list of objects). The column
            "email" is required; "firstname", "lastname" and "ip" are the usual others; any other
            column is saved as a property of the subscriber.

              --segment=ID         Add the subscribers to a segment; may be repeated
              --delay=SECONDS      Start the import later
              --wait               Wait until NewsMAN finishes and print the result
              --wait-timeout=SEC   The longest time to wait (default 600)
            TXT,
        'login' => <<<'TXT'
            Usage: newsman login [--profile=NAME] [--token=TOKEN] [--endpoint=URL] [--read-only] [--make-default]

            Checks a token against NewsMAN and saves it as a profile on this computer, in a file
            only you can read. The token is your user id, a dash and an API key: 12345-abcdef...
            Without --token the token is asked for, or read from the standard input.

              --profile=NAME    The name of the profile (default: "default")
              --read-only       Commands that use this profile never change anything
              --make-default    Use this profile when no profile is named
            TXT,
        'logout' => <<<'TXT'
            Usage: newsman logout [--profile=NAME]

            Removes a saved profile from this computer. The API key itself stays valid: delete it
            in the NewsMAN account (Account > API) to revoke it.
            TXT,
        'profiles' => <<<'TXT'
            Usage: newsman profiles [--json]

            Lists the saved profiles. The API keys are never shown.
            TXT,
        'doctor' => <<<'TXT'
            Usage: newsman doctor [--json]

            Checks the PHP setup, where the token comes from, and that NewsMAN accepts it.
            TXT,
        'mcp' => <<<'TXT'
            Usage: newsman mcp [--allow-writes] [--allow=PATTERN ...]

            Runs as a Model Context Protocol server on the standard input and output, so an AI
            agent can explore and call the NewsMAN API.

            The server is read-only unless --allow-writes is given. Even then, an operation that
            sends messages or deletes runs only when the agent passes "confirm": true, and each
            tool has a dry run.

              --allow-writes     Let the agent run operations that change data
              --allow=PATTERN    Only offer the operations that match; may be repeated.
                                 A pattern is an operation or a namespace with a star: subscriber.*, list.all
            TXT,
    ];

    /** Sent when the IP address of the person is not known: NewsMAN refuses an empty value and 127.0.0.1. */
    private const UNKNOWN_IP = '0.0.0.0';

    private Output $output;

    /** @var resource */
    private $stdin;

    /** @var array<string, string> */
    private array $env;

    /** @var \Closure(Config): Client */
    private \Closure $clientFactory;

    private bool $interactive;

    private bool $json = false;

    private bool $compact = false;

    /**
     * @param array<string, mixed>|null       $env           The environment; null for the real one
     * @param resource|null                   $stdout
     * @param resource|null                   $stderr
     * @param resource|null                   $stdin
     * @param (callable(Config): Client)|null $clientFactory Builds the API client; for tests
     * @param bool|null                       $interactive   Whether questions may be asked; null to ask
     *                                                       only when the standard input is a terminal
     */
    public function __construct(?array $env = null, $stdout = null, $stderr = null, $stdin = null, ?callable $clientFactory = null, ?bool $interactive = null)
    {
        $this->env = [];
        foreach ($env ?? getenv() as $name => $value) {
            if (is_string($value)) {
                $this->env[(string) $name] = $value;
            }
        }

        $this->output = new Output(
            is_resource($stdout) ? $stdout : self::stream('php://stdout', 'w'),
            is_resource($stderr) ? $stderr : self::stream('php://stderr', 'w')
        );
        $this->stdin = is_resource($stdin) ? $stdin : self::stream('php://stdin', 'r');
        $this->clientFactory = null === $clientFactory
            ? static function (Config $config): Client {
                return new Client($config);
            }
        : \Closure::fromCallable($clientFactory);
        $this->interactive = $interactive ?? self::isTerminal($this->stdin);
    }

    /**
     * @param array<int, string> $argv The command line without the program name
     *
     * @return int The exit code: one of the ExitCode values
     */
    public function run(array $argv): int
    {
        $this->json = in_array('--json', $argv, true);
        $this->compact = in_array('--compact', $argv, true);

        try {
            $input = new Input($argv);
            $this->output->setQuiet($input->flag('quiet'));
            $this->json = $input->flag('json');
            $this->compact = $input->flag('compact');

            return $this->dispatch($input);
        } catch (UsageException $exception) {
            return $this->fail(ExitCode::USAGE, 'usage', $exception->getMessage());
        } catch (RefusedException $exception) {
            return $this->fail(ExitCode::REFUSED, 'refused', $exception->getMessage());
        } catch (ConfigurationException $exception) {
            return $this->fail(ExitCode::AUTH, 'configuration', $exception->getMessage());
        } catch (RateLimitException $exception) {
            return $this->fail(ExitCode::RATE_LIMIT, 'rate_limit', $exception->getMessage(), $exception);
        } catch (AuthenticationException | AccessDeniedException $exception) {
            return $this->fail(ExitCode::AUTH, 'auth', $exception->getMessage(), $exception);
        } catch (ApiException $exception) {
            // A server error (HTTP 5xx) is NewsMAN being unwell, not the call being wrong.
            return $exception->getHttpStatus() >= 500
                ? $this->fail(ExitCode::NETWORK, 'server', $exception->getMessage(), $exception)
                : $this->fail(ExitCode::API, 'api', $exception->getMessage(), $exception);
        } catch (InvalidArgumentException $exception) {
            return $this->fail(ExitCode::USAGE, 'usage', $exception->getMessage());
        } catch (NewsmanException $exception) {
            return $this->fail(ExitCode::NETWORK, 'network', $exception->getMessage());
        } catch (\Throwable $exception) {
            return $this->fail(ExitCode::FAILURE, 'failure', get_class($exception) . ': ' . $exception->getMessage());
        }
    }

    private function dispatch(Input $input): int
    {
        $command = $input->getCommand();

        if ('version' === $command || (null === $command && $input->flag('version'))) {
            $this->output->line('newsman-sdk-php ' . Version::VERSION);

            return ExitCode::OK;
        }
        if (null === $command || 'help' === $command || $input->flag('help')) {
            return $this->help('help' === $command ? $input->argument(0) : $command);
        }

        switch ($command) {
            case 'api':
                return $this->commandApi($input);
            case 'describe':
                return $this->commandDescribe($input);
            case 'list-methods':
            case 'methods':
                return $this->commandListMethods($input);
            case 'lists':
                return $this->commandLists($input);
            case 'subscriber':
                return $this->commandSubscriber($input);
            case 'subscribe':
                return $this->commandSubscribe($input);
            case 'unsubscribe':
                return $this->commandUnsubscribe($input);
            case 'import':
                return $this->commandImport($input);
            case 'send-status':
                return $this->commandSendStatus($input);
            case 'login':
                return $this->commandLogin($input);
            case 'logout':
                return $this->commandLogout($input);
            case 'profiles':
                return $this->commandProfiles($input);
            case 'doctor':
                return $this->commandDoctor($input);
            case 'mcp':
                return $this->commandMcp($input);
        }

        if (Operations::has($command)) {
            throw new UsageException(sprintf('"%s" is an API operation: run "newsman api %s".', $command, $command));
        }
        $closest = ParamParser::closest($command, array_keys(self::HELP));

        throw new UsageException(sprintf(
            'Unknown command "%s".%s Run "newsman help".',
            $command,
            null === $closest ? '' : sprintf(' Did you mean "%s"?', $closest)
        ));
    }

    private function help(?string $topic): int
    {
        if (null !== $topic && isset(self::HELP[$topic])) {
            $this->output->line(self::HELP[$topic]);
            $this->output->line();
            $this->output->line('Run "newsman help" for the options every command takes.');

            return ExitCode::OK;
        }
        if (null !== $topic && 'help' !== $topic) {
            throw new UsageException(sprintf('There is no command "%s". Run "newsman help".', $topic));
        }

        $version = Version::VERSION;
        $count = count(Operations::ids());
        $this->output->line(<<<TXT
            NewsMAN command line tool (newsman-sdk-php {$version})

            Usage: newsman <command> [arguments] [options]
                   newsman help <command>

            Explore the API
              list-methods [namespace]      List the {$count} operations of the API
              describe <namespace.method>   Show the parameters, the answer and the errors of an operation
              api <namespace.method>        Call any operation: newsman api list.all

            Common jobs
              lists                         The lists of the account
              subscriber <list> <email>     Look up a subscriber
              subscribe <list> <email>      Subscribe an address
              unsubscribe <list> <email>    Unsubscribe an address
              import <list> <file>          Import subscribers from a CSV or JSON Lines file
              send-status <list> <send_id> <email>   What became of a transactional email

            Account
              login                         Save a token as a profile on this computer
              logout                        Remove a saved profile
              profiles                      List the saved profiles
              doctor                        Check the setup and the connection

            For AI agents
              mcp                           Run as an MCP server on the standard input and output

            Options for every command
              --token=TOKEN       The token: user id, a dash, the API key. Other users of this computer can
                                  see a command line, so prefer the environment or a profile
              --profile=NAME      Use a saved profile
              --endpoint=URL      The API base URL (default https://api.newsman.app/v2/)
              --timeout=SECONDS   Give up on a call after this long (default 30)
              --no-retry          Do not repeat a call that failed
              --read-only         Refuse every operation that changes something
              --json              Print results and errors as JSON
              --compact           Print JSON on one line
              --quiet, -q         Print no notes, only results and errors
              --help, -h          Show the help of a command
              --version, -V       Show the version

            Where the token comes from, first match wins
              1. --token                       3. NEWSMAN_API_TOKEN, or NEWSMAN_USER_ID with NEWSMAN_API_KEY
              2. --profile                     4. the profile named by NEWSMAN_PROFILE, or the default profile
            Also read from the environment: NEWSMAN_API_ENDPOINT, NEWSMAN_READ_ONLY=1, NEWSMAN_CONFIG (the profile file).

            Exit codes
              0 done    2 wrong command line    4 NewsMAN answered with an error    6 NewsMAN not reachable
              1 failed  3 token missing/refused 5 rate limit reached                7 refused: read-only, or not confirmed
            TXT);

        return ExitCode::OK;
    }

    private function commandApi(Input $input): int
    {
        $operation = $input->argument(0);
        if (null === $operation) {
            throw new UsageException('Give the operation to call: newsman api <namespace.method>. Run "newsman list-methods" to see them.');
        }
        if ($input->countArguments() > 1) {
            $names = array_keys(Operations::paramTypes($operation));
            $hint = [] === $names
                ? ''
                : sprintf(' %s takes --%s. Run "newsman describe %s" for what each one is.', $operation, implode(', --', $names), $operation);

            throw new UsageException(sprintf('Unexpected argument "%s". Parameters are given as --name=value.%s', (string) $input->argument(1), $hint));
        }

        $force = $input->flag('force');
        if (!Operations::has($operation) && !$force) {
            $closest = ParamParser::closest($operation, Operations::ids());

            throw new UsageException(sprintf(
                'Unknown operation "%s".%s Run "newsman list-methods", or add --force to call it anyway.',
                $operation,
                null === $closest ? '' : sprintf(' Did you mean "%s"?', $closest)
            ));
        }

        $settings = $this->settings($input);
        $dryRun = $input->flag('dry-run');
        $confirmed = $input->flag('yes');
        $csv = $input->flag('csv');
        $all = $input->flag('all');
        $jsonl = $input->flag('jsonl');
        $pageSize = $this->positiveInt($input, 'page-size');
        $maxItems = $this->positiveInt($input, 'max-items');

        $data = $input->value('data');
        $pairs = [];
        foreach ($input->values('param') as $pair) {
            $equals = strpos($pair, '=');
            if (false === $equals || 0 === $equals) {
                throw new UsageException(sprintf('-p takes name=value; "%s" is not.', $pair));
            }
            $pairs[] = [substr($pair, 0, $equals), substr($pair, $equals + 1)];
        }
        foreach ($input->remaining() as $option) {
            $pairs[] = $option;
        }
        if ($all && !Paging::supports($operation)) {
            throw new UsageException(sprintf('%s is not a paged operation. --all works with: %s.', $operation, implode(', ', Paging::operations())));
        }

        // With --all the tool sets the paging parameters itself.
        $pages = $all ? Paging::describe($operation) : null;
        $params = ParamParser::build(
            $operation,
            $pairs,
            null === $data ? [] : ParamParser::data($data, $this->stdin),
            null === $pages ? [] : [$pages['position_param'], $pages['size_param']]
        );

        $this->guard($operation, $settings['read_only'] && !$dryRun, $confirmed || $dryRun);

        if ($dryRun) {
            return $this->dryRun($operation, $params, $settings, $csv);
        }

        $client = $this->client($settings);

        if ($csv) {
            $this->output->write($client->callCsv($operation, $params));

            return ExitCode::OK;
        }

        if ($all) {
            $items = [];
            $count = 0;
            foreach ($client->paginate($operation, $params, $pageSize) as $item) {
                if ($jsonl) {
                    $this->output->json($item, true);
                } else {
                    $items[] = $item;
                }
                if (null !== $maxItems && ++$count >= $maxItems) {
                    break;
                }
            }
            if (!$jsonl) {
                $this->output->json($items, $this->compact);
            }

            return ExitCode::OK;
        }

        $result = $client->call($operation, $params);
        if ($jsonl && is_array($result) && array_keys($result) === range(0, count($result) - 1)) {
            foreach ($result as $item) {
                $this->output->json($item, true);
            }
        } else {
            $this->output->json($result, $this->compact || $jsonl);
        }

        return ExitCode::OK;
    }

    /**
     * @param array<string, mixed>                                                               $params
     * @param array{token: string|null, source: string, endpoint: string, read_only: bool, timeout: float|null, no_retry: bool} $settings
     */
    private function dryRun(string $operation, array $params, array $settings, bool $csv): int
    {
        if (null === $settings['token']) {
            $settings['token'] = '0-dryrun';
        }
        $transport = new DryRunTransport();
        $client = new Client($this->config($settings)->withMaxRetries(0), $transport);
        if ($csv) {
            try {
                $client->callCsv($operation, $params);
            } catch (NewsmanException $exception) {
                if (null === $transport->getRequest()) {
                    throw $exception;
                }
            }
        } else {
            $client->call($operation, $params);
        }

        $request = $transport->getRequest();
        $body = null === $request ? '' : $request->getBody();
        $this->output->json([
            'dry_run' => true,
            'operation' => $operation,
            'effect' => Operations::risk($operation),
            'http_method' => null === $request ? '' : $request->getMethod(),
            'url' => null === $request ? '' : $request->getUrl(),
            'body' => '' === $body ? null : json_decode($body, true),
        ], $this->compact);
        $this->output->note('Dry run: nothing was sent.');

        return ExitCode::OK;
    }

    private function commandDescribe(Input $input): int
    {
        $operation = $input->argument(0);
        $input->rejectRemaining();
        if (null === $operation) {
            throw new UsageException('Give the operation to describe: newsman describe <namespace.method>.');
        }
        $info = Operations::describe($operation);
        if (null === $info) {
            $closest = ParamParser::closest($operation, Operations::ids());

            throw new UsageException(sprintf(
                'Unknown operation "%s".%s Run "newsman list-methods".',
                $operation,
                null === $closest ? '' : sprintf(' Did you mean "%s"?', $closest)
            ));
        }

        $paging = Paging::describe($operation);
        if ($this->json) {
            $this->output->json($info + ['effect' => Operations::risk($operation), 'paging' => $paging], $this->compact);

            return ExitCode::OK;
        }

        $out = $this->output;
        $out->line(sprintf('%s   %s   %s', $info['id'], $info['http'], Operations::risk($operation)) . ($info['deprecated'] ? '   DEPRECATED' : ''));
        if ('' !== $info['summary']) {
            $out->line(self::wrap($info['summary'], ''));
        }
        if ('' !== $info['description'] && $info['description'] !== $info['summary']) {
            $out->line();
            $out->line(self::wrap($info['description'], ''));
        }

        if ([] !== $info['notes']) {
            $out->line();
            $out->line('Notes (seen in practice, not in NewsMAN\'s reference)');
            foreach ($info['notes'] as $note) {
                $out->line(self::wrap('- ' . $note, '  '));
            }
        }

        $out->line();
        $out->line('Parameters');
        if ([] === $info['params']) {
            $out->line('  none');
        }
        $example = 'newsman api ' . $operation;
        foreach ($info['params'] as $name => $param) {
            $out->line(sprintf('  --%s   %s   %s', $name, str_replace('|', ' | ', $param['types']), $param['required'] ? 'required' : 'optional'));
            if ('' !== $param['description']) {
                $out->line(self::wrap($param['description'], '      '));
            }
            if (array_key_exists('example', $param)) {
                $out->line('      Example: ' . Output::encode($param['example'], true));
                if ($param['required'] && null !== $param['example']) {
                    $example .= sprintf(' --%s=%s', $name, self::shellQuote(is_scalar($param['example']) ? (string) $param['example'] : Output::encode($param['example'], true)));
                }
            }
        }

        $out->line();
        $out->line('Answer');
        $returns = $info['returns'];
        $out->line('  ' . str_replace('|', ' | ', is_string($returns['types'] ?? null) ? $returns['types'] : 'unknown'));
        if (is_string($returns['description'] ?? null) && '' !== $returns['description']) {
            $out->line(self::wrap($returns['description'], '  '));
        }
        if (array_key_exists('example', $returns)) {
            $out->line('  Example: ' . Output::encode($returns['example'], true));
        }

        if (null !== $paging) {
            $out->line();
            $out->line(sprintf('Paged: add --all to get every item (%s%d per call).', $paging['min_size'] > 1 ? $paging['min_size'] . ' to ' : 'up to ', $paging['max_size']));
        }
        if ($info['csv']) {
            $out->line();
            $out->line('Also answers as CSV: add --csv.');
        }
        // The limit of the whole account holds for every operation: only an own limit is worth a line.
        $limit = Operations::rateLimit($operation);
        if (null !== $limit && 'account' !== $limit['bucket']) {
            $out->line();
            $out->line(sprintf('Rate limit: %d calls per %d seconds (%s)', $limit['calls'], $limit['seconds'], $limit['bucket']));
        }

        if ([] !== $info['errors']) {
            $out->line();
            $out->line('Errors');
            foreach ($info['errors'] as $error) {
                $out->line(sprintf('  %-6s %s', (string) $error['code'], Output::cell($error['message'])));
            }
        }

        $out->line();
        $out->line('Example');
        $out->line('  ' . $example);

        return ExitCode::OK;
    }

    private function commandListMethods(Input $input): int
    {
        $namespace = $input->argument(0);
        $onlyRead = $input->flag('read');
        $onlyWrite = $input->flag('write');
        $names = $input->flag('names');
        $search = $input->value('search');
        $input->rejectRemaining();

        if (null !== $namespace && !in_array($namespace, Operations::namespaces(), true)) {
            throw new UsageException(sprintf('Unknown namespace "%s". The namespaces: %s.', $namespace, implode(', ', Operations::namespaces())));
        }

        $rows = [];
        foreach (Operations::ids() as $id) {
            if (null !== $namespace && 0 !== strpos($id, $namespace . '.')) {
                continue;
            }
            $risk = Operations::risk($id);
            if (($onlyRead && Operations::RISK_READ !== $risk) || ($onlyWrite && Operations::RISK_READ === $risk)) {
                continue;
            }
            $info = Operations::describe($id);
            $summary = null === $info ? '' : $info['summary'];
            if (null !== $search && '' !== $search && false === stripos($id . ' ' . $summary, $search)) {
                continue;
            }
            $rows[] = ['operation' => $id, 'http_method' => (string) Operations::httpMethod($id), 'effect' => $risk, 'summary' => $summary];
        }

        if ($names) {
            foreach ($rows as $row) {
                $this->output->line($row['operation']);
            }
        } elseif ($this->json) {
            $this->output->json($rows, $this->compact);
        } else {
            $table = [];
            foreach ($rows as $row) {
                $summary = Output::cell($row['summary']);
                $table[] = [$row['operation'], $row['http_method'], $row['effect'], strlen($summary) > 90 ? substr($summary, 0, 87) . '...' : $summary];
            }
            $this->output->table(['OPERATION', 'HTTP', 'EFFECT', 'SUMMARY'], $table);
            $this->output->note(sprintf('%d operations. "newsman describe <operation>" shows one in full.', count($rows)));
        }

        return ExitCode::OK;
    }

    private function commandLists(Input $input): int
    {
        $settings = $this->settings($input);
        $input->rejectRemaining();

        $lists = $this->client($settings)->call('list.all');
        if ($this->json) {
            $this->output->json($lists, $this->compact);

            return ExitCode::OK;
        }

        $rows = [];
        foreach (is_array($lists) ? $lists : [] as $list) {
            if (is_array($list)) {
                $rows[] = [Output::cell($list['list_id'] ?? ''), Output::cell($list['list_type'] ?? ''), Output::cell($list['list_name'] ?? '')];
            }
        }
        $this->output->table(['ID', 'TYPE', 'NAME'], $rows);

        return ExitCode::OK;
    }

    private function commandSubscriber(Input $input): int
    {
        [$listId, $email] = $this->listAndEmail($input, 'subscriber');
        $settings = $this->settings($input);
        $input->rejectRemaining();

        $subscriber = $this->client($settings)->call('subscriber.getByEmail', ['list_id' => $listId, 'email' => $email]);
        if ($this->json || !is_array($subscriber)) {
            $this->output->json($subscriber, $this->compact);

            return ExitCode::OK;
        }

        $rows = [];
        foreach ($subscriber as $field => $value) {
            $rows[] = [(string) $field, Output::cell($value)];
        }
        $this->output->table(['FIELD', 'VALUE'], $rows);

        return ExitCode::OK;
    }

    private function commandSubscribe(Input $input): int
    {
        [$listId, $email] = $this->listAndEmail($input, 'subscribe');
        $settings = $this->settings($input);
        $doubleOptIn = $input->flag('double-opt-in');
        $confirmed = $input->flag('yes');
        $formId = $input->value('form-id');

        $props = [];
        foreach ($input->values('prop') as $pair) {
            $equals = strpos($pair, '=');
            if (false === $equals || 0 === $equals) {
                throw new UsageException(sprintf('--prop takes name=value; "%s" is not.', $pair));
            }
            $props[substr($pair, 0, $equals)] = substr($pair, $equals + 1);
        }

        $params = [
            'list_id' => $listId,
            'email' => $email,
            'firstname' => $input->value('firstname'),
            'lastname' => $input->value('lastname'),
            'ip' => $input->value('ip') ?? self::UNKNOWN_IP,
            'props' => [] === $props ? null : $props,
        ];
        $input->rejectRemaining();

        if (null !== $formId && !$doubleOptIn) {
            throw new UsageException('--form-id is used with --double-opt-in.');
        }

        $operation = 'subscriber.saveSubscribe';
        if ($doubleOptIn) {
            $operation = 'subscriber.initSubscribe';
            $params['options'] = null === $formId || '' === $formId ? null : ['form_id' => $formId];
        }

        $this->guard($operation, $settings['read_only'], $confirmed);
        $result = $this->client($settings)->call($operation, $params);

        if ($this->json) {
            $this->output->json(['operation' => $operation, 'result' => $result], $this->compact);
        } elseif ($doubleOptIn) {
            $this->output->line(sprintf('A confirmation email is on its way to %s. The address is subscribed after the click.', $email));
        } else {
            $this->output->line(sprintf('%s is subscribed to list %s (subscriber id %s).', $email, (string) $listId, Output::cell($result)));
        }

        return ExitCode::OK;
    }

    private function commandUnsubscribe(Input $input): int
    {
        [$listId, $email] = $this->listAndEmail($input, 'unsubscribe');
        $settings = $this->settings($input);
        $confirmed = $input->flag('yes');
        $ip = $input->value('ip') ?? self::UNKNOWN_IP;
        $input->rejectRemaining();

        $this->guard('subscriber.saveUnsubscribe', $settings['read_only'], $confirmed, sprintf('Unsubscribe %s from list %s?', $email, (string) $listId));
        $result = $this->client($settings)->call('subscriber.saveUnsubscribe', ['list_id' => $listId, 'email' => $email, 'ip' => $ip]);

        if ($this->json) {
            $this->output->json(['operation' => 'subscriber.saveUnsubscribe', 'result' => $result], $this->compact);
        } else {
            $this->output->line(sprintf('%s is unsubscribed from list %s.', $email, (string) $listId));
        }

        return ExitCode::OK;
    }

    private function commandImport(Input $input): int
    {
        $listArgument = $input->argument(0);
        $path = $input->argument(1);
        if (null === $listArgument || null === $path || $input->countArguments() > 2) {
            throw new UsageException('Usage: newsman import <list_id> <file>. Run "newsman help import".');
        }
        $listId = self::id($listArgument);
        $settings = $this->settings($input);
        $segments = [];
        foreach ($input->values('segment') as $segment) {
            $segments[] = self::id($segment);
        }
        $delay = $this->positiveInt($input, 'delay') ?? 0;
        $wait = $input->flag('wait');
        $waitTimeout = (float) ($this->positiveInt($input, 'wait-timeout') ?? 600);
        $input->rejectRemaining();

        if (!is_file($path) || !is_readable($path)) {
            throw new UsageException(sprintf('The file %s cannot be read.', $path));
        }

        $this->guard('import.jsonl', $settings['read_only'], true);

        $importer = new SubscriberImporter($this->client($settings));
        $skipped = 0;
        $read = 0;
        try {
            $importIds = $importer->import($listId, self::subscribersFromFile($path, $read, $skipped), $segments, $delay);
        } catch (ImportInterruptedException $exception) {
            // Part of the file is already with NewsMAN: say which imports, then fail as the cause would.
            $this->output->error(sprintf(
                'The import stopped part-way. The first %d subscribers were sent; NewsMAN is importing them as: %s. Do not send them again.',
                $exception->getSubscribersSent(),
                implode(', ', $exception->getImportIds())
            ));

            throw $exception->getPrevious() ?? $exception;
        }

        $this->output->note(sprintf(
            '%d subscribers sent in %d call(s)%s.',
            $read,
            count($importIds),
            $skipped > 0 ? sprintf(', %d line(s) without an email skipped', $skipped) : ''
        ));

        if (!$wait) {
            if ($this->json) {
                $this->output->json(['import_ids' => $importIds, 'subscribers' => $read, 'skipped' => $skipped], $this->compact);
            } else {
                foreach ($importIds as $importId) {
                    $this->output->line($importId);
                }
                $this->output->note('NewsMAN imports in the background. Follow one with: newsman api import.status --import_id=ID');
            }

            return ExitCode::OK;
        }

        $statuses = $importer->waitUntilDone($importIds, $waitTimeout);
        $failed = false;
        $rows = [];
        foreach ($statuses as $importId => $status) {
            $model = ImportStatus::fromArray($status);
            $failed = $failed || !$model->isFinished();
            $rows[] = [(string) $importId, '' === $model->getStatus() ? 'unknown' : $model->getStatus(), (string) $model->getNewCount(), (string) $model->getUpdatedCount(), (string) $model->getInvalidCount()];
        }
        if ($this->json) {
            $this->output->json(['import_ids' => $importIds, 'subscribers' => $read, 'skipped' => $skipped, 'statuses' => $statuses], $this->compact);
        } else {
            $this->output->table(['IMPORT', 'STATUS', 'NEW', 'UPDATED', 'INVALID'], $rows);
        }
        if ($failed) {
            $this->output->error('Not every import finished: see the status above.');

            return ExitCode::API;
        }

        return ExitCode::OK;
    }

    private function commandSendStatus(Input $input): int
    {
        $listId = $input->argument(0);
        $sendId = $input->argument(1);
        $email = $input->argument(2);
        if (null === $listId || null === $sendId || null === $email || $input->countArguments() > 3) {
            throw new UsageException('Usage: newsman send-status <list_id> <send_id> <email>. Run "newsman help send-status".');
        }
        if (false === strpos($email, '@')) {
            throw new UsageException(sprintf('"%s" is not an email address. The order is: newsman send-status <list_id> <send_id> <email>.', $email));
        }
        $accountId = $input->value('account-id');
        $settings = $this->settings($input);
        $input->rejectRemaining();

        $mailer = new TransactionalMailer($this->client($settings), self::id($listId), null === $accountId || '' === $accountId ? null : $accountId);
        $status = $mailer->status($sendId, $email);

        $events = [];
        foreach ($status->getEvents() as $event) {
            $events[] = [
                'action' => $event->getAction(),
                'timestamp' => $event->getTimestamp(),
                'time' => gmdate('Y-m-d H:i:s', $event->getTimestamp()) . ' UTC',
                'reason' => $event->getReason(),
                'subject' => $event->getSubject(),
            ];
        }

        if ($this->json) {
            $this->output->json([
                'send_id' => $status->getSendId(),
                'email' => $status->getEmail(),
                'state' => $status->getState(),
                'reason' => $status->getReason(),
                'events' => $events,
            ], $this->compact);

            return ExitCode::OK;
        }

        $this->output->line(sprintf('%s to %s: %s', $status->getSendId(), $status->getEmail(), $status->getState()));
        if ('' !== $status->getReason()) {
            $this->output->line('Reason: ' . Output::cell($status->getReason()));
        }
        if ([] === $events) {
            $this->output->line('The history has nothing about this message yet.');

            return ExitCode::OK;
        }

        $rows = [];
        foreach ($events as $event) {
            $rows[] = [$event['time'], Output::cell($event['action']), Output::cell($event['reason'])];
        }
        $this->output->line();
        $this->output->table(['TIME', 'EVENT', 'REASON'], $rows);

        return ExitCode::OK;
    }

    private function commandLogin(Input $input): int
    {
        $name = $input->value('profile') ?? ($this->env['NEWSMAN_PROFILE'] ?? ProfileStore::DEFAULT_PROFILE);
        $token = $input->value('token');
        $endpoint = $input->value('endpoint') ?? '';
        $readOnly = $input->flag('read-only');
        $makeDefault = $input->flag('make-default');
        $timeout = $this->positiveInt($input, 'timeout');
        $input->rejectRemaining();

        if (!ProfileStore::isValidName($name)) {
            throw new UsageException('A profile name has letters, digits, dots, dashes and underscores, and starts with a letter or a digit.');
        }
        $store = $this->store();

        if (null === $token) {
            $token = $this->askSecret('NewsMAN token (user id, a dash, the API key): ');
        }
        $token = trim($token);
        if ('' === $token) {
            throw new UsageException('No token was given. Pass --token, or pipe the token on the standard input.');
        }

        $settings = ['token' => $token, 'source' => 'the token given', 'endpoint' => $endpoint, 'read_only' => $readOnly, 'timeout' => null === $timeout ? null : (float) $timeout, 'no_retry' => false];
        $lists = $this->client($settings)->call('list.all');
        $store->set($name, $token, $endpoint, $readOnly, $makeDefault);

        $count = is_array($lists) ? count($lists) : 0;
        if ($this->json) {
            $this->output->json(['profile' => $name, 'path' => $store->getPath(), 'lists' => $count, 'read_only' => $readOnly], $this->compact);
        } else {
            $this->output->line(sprintf('NewsMAN accepted the token (%d lists). Profile "%s" saved in %s.', $count, $name, $store->getPath()));
        }

        return ExitCode::OK;
    }

    private function commandLogout(Input $input): int
    {
        $store = $this->store();
        $name = $input->value('profile') ?? ($this->env['NEWSMAN_PROFILE'] ?? $store->getDefaultName());
        $input->rejectRemaining();

        if (!$store->remove($name)) {
            throw new UsageException(sprintf('There is no profile "%s". Run "newsman profiles".', $name));
        }
        if ($this->json) {
            $this->output->json(['removed' => $name], $this->compact);
        } else {
            $this->output->line(sprintf('Profile "%s" removed from this computer. The API key is still valid: delete it in the NewsMAN account (Account > API) to revoke it.', $name));
        }

        return ExitCode::OK;
    }

    private function commandProfiles(Input $input): int
    {
        $input->rejectRemaining();
        $store = $this->store();
        $default = $store->getDefaultName();

        $rows = [];
        $json = [];
        foreach ($store->all() as $name => $profile) {
            $userId = substr($profile['token'], 0, (int) strpos($profile['token'], '-'));
            $endpoint = '' === $profile['endpoint'] ? Config::DEFAULT_ENDPOINT : $profile['endpoint'];
            $rows[] = [$name === $default ? '*' : '', $name, $userId, $profile['read_only'] ? 'read-only' : 'read and write', $endpoint];
            $json[] = ['name' => $name, 'default' => $name === $default, 'user_id' => $userId, 'read_only' => $profile['read_only'], 'endpoint' => $endpoint];
        }

        if ($this->json) {
            $this->output->json(['path' => $store->getPath(), 'profiles' => $json], $this->compact);
        } elseif ([] === $rows) {
            $this->output->line(sprintf('No profile is saved in %s. Run "newsman login".', $store->getPath()));
        } else {
            $this->output->table(['', 'NAME', 'USER ID', 'MODE', 'ENDPOINT'], $rows);
            $this->output->note(sprintf('Saved in %s. * is the default profile.', $store->getPath()));
        }

        return ExitCode::OK;
    }

    private function commandDoctor(Input $input): int
    {
        $checks = [];
        $exit = ExitCode::OK;

        $checks[] = ['name' => 'PHP', 'ok' => PHP_VERSION_ID >= 70400, 'detail' => PHP_VERSION . ' (7.4 or above is needed)'];
        foreach (['curl', 'json'] as $extension) {
            $checks[] = ['name' => 'PHP extension ' . $extension, 'ok' => extension_loaded($extension), 'detail' => extension_loaded($extension) ? 'loaded' : 'missing'];
        }
        $checks[] = ['name' => 'SDK', 'ok' => true, 'detail' => sprintf('newsman-sdk-php %s, %d API operations', Version::VERSION, count(Operations::ids()))];

        $settings = null;
        try {
            $settings = $this->settings($input);
            $input->rejectRemaining();
            $config = $this->config($settings);
            $checks[] = ['name' => 'Token', 'ok' => true, 'detail' => sprintf('from %s, user id %s', $settings['source'], $config->getUserId())];
            $checks[] = ['name' => 'Endpoint', 'ok' => true, 'detail' => $config->getEndpoint()];
            $checks[] = ['name' => 'Mode', 'ok' => true, 'detail' => $settings['read_only'] ? 'read-only' : 'read and write'];
        } catch (ConfigurationException $exception) {
            $settings = null;
            $exit = ExitCode::AUTH;
            $checks[] = ['name' => 'Token', 'ok' => false, 'detail' => $exception->getMessage()];
        }

        if (null !== $settings) {
            try {
                $started = microtime(true);
                $lists = $this->client($settings)->call('list.all');
                $checks[] = ['name' => 'NewsMAN', 'ok' => true, 'detail' => sprintf('accepted the token: %d lists, answer in %d ms', is_array($lists) ? count($lists) : 0, (int) round((microtime(true) - $started) * 1000))];
            } catch (AuthenticationException | AccessDeniedException $exception) {
                $exit = ExitCode::AUTH;
                $checks[] = ['name' => 'NewsMAN', 'ok' => false, 'detail' => 'refused the token: ' . $exception->getMessage()];
            } catch (NewsmanException $exception) {
                $exit = $exception instanceof ApiException && $exception->getHttpStatus() < 500 ? ExitCode::API : ExitCode::NETWORK;
                $checks[] = ['name' => 'NewsMAN', 'ok' => false, 'detail' => $exception->getMessage()];
            }
        }

        foreach ($checks as $check) {
            if (!$check['ok'] && ExitCode::OK === $exit) {
                $exit = ExitCode::FAILURE;
            }
        }

        if ($this->json) {
            $this->output->json(['ok' => ExitCode::OK === $exit, 'checks' => $checks], $this->compact);
        } else {
            foreach ($checks as $check) {
                $this->output->line(sprintf('%-5s %-20s %s', $check['ok'] ? 'ok' : 'FAIL', $check['name'], $check['detail']));
            }
        }

        return $exit;
    }

    private function commandMcp(Input $input): int
    {
        $settings = $this->settings($input);
        $allowWrites = $input->flag('allow-writes');
        $allow = $input->values('allow');
        $input->rejectRemaining();

        // A pattern that covers nothing is a typing mistake; started anyway, the agent would
        // silently miss the operations the pattern was meant to offer.
        foreach ($allow as $pattern) {
            $pattern = trim($pattern);
            foreach (Operations::ids() as $id) {
                if (\Newsman\Sdk\Mcp\Server::patternMatches($pattern, $id)) {
                    continue 2;
                }
            }
            $closest = ParamParser::closest($pattern, Operations::ids());

            throw new UsageException(sprintf(
                '--allow=%s matches no operation.%s A pattern is an operation (list.all) or a namespace with a star (subscriber.*). Run "newsman list-methods" to see the operations.',
                $pattern,
                null === $closest ? '' : sprintf(' Did you mean %s?', $closest)
            ));
        }

        $server = new \Newsman\Sdk\Mcp\Server(
            $this->client($settings),
            $allowWrites && !$settings['read_only'],
            $allow
        );

        return $server->run($this->stdin, $this->output->getStdout()) ? ExitCode::OK : ExitCode::FAILURE;
    }

    /**
     * Where the token and the other connection settings come from. See the main help for the order.
     *
     * @return array{token: string|null, source: string, endpoint: string, read_only: bool, timeout: float|null, no_retry: bool}
     */
    private function settings(Input $input): array
    {
        $token = $input->value('token');
        $profileName = $input->value('profile');
        $endpoint = $input->value('endpoint') ?? ($this->env['NEWSMAN_API_ENDPOINT'] ?? '');
        $readOnly = $input->flag('read-only') || in_array(strtolower($this->env['NEWSMAN_READ_ONLY'] ?? ''), ['1', 'true', 'yes', 'on'], true);
        $timeout = $this->positiveInt($input, 'timeout');
        $noRetry = $input->flag('no-retry');
        $source = '--token';

        if (null === $token && null === $profileName) {
            if ('' !== ($this->env['NEWSMAN_API_TOKEN'] ?? '')) {
                $token = $this->env['NEWSMAN_API_TOKEN'];
                // EmbeddedTool names the place the token really comes from.
                $source = '' !== ($this->env[EmbeddedTool::TOKEN_SOURCE] ?? '') ? $this->env[EmbeddedTool::TOKEN_SOURCE] : 'the environment (NEWSMAN_API_TOKEN)';
            } elseif ('' !== ($this->env['NEWSMAN_USER_ID'] ?? '') && '' !== ($this->env['NEWSMAN_API_KEY'] ?? '')) {
                $token = $this->env['NEWSMAN_USER_ID'] . '-' . $this->env['NEWSMAN_API_KEY'];
                $source = 'the environment (NEWSMAN_USER_ID, NEWSMAN_API_KEY)';
            }
        }

        if (null === $token) {
            $path = ProfileStore::defaultPath($this->env);
            $store = null === $path ? null : new ProfileStore($path);
            $name = $profileName ?? ($this->env['NEWSMAN_PROFILE'] ?? (null === $store ? ProfileStore::DEFAULT_PROFILE : $store->getDefaultName()));
            $profile = null === $store ? null : $store->get($name);
            if (null === $profile && (null !== $profileName || '' !== ($this->env['NEWSMAN_PROFILE'] ?? ''))) {
                throw new ConfigurationException(sprintf('There is no profile "%s". Run "newsman profiles", or "newsman login --profile=%s".', $name, $name));
            }
            if (null !== $profile && null !== $store) {
                $token = $profile['token'];
                $source = sprintf('the profile "%s" (%s)', $name, $store->getPath());
                $readOnly = $readOnly || $profile['read_only'];
                if ('' === $endpoint) {
                    $endpoint = $profile['endpoint'];
                }
            }
        }

        return [
            'token' => $token,
            'source' => $source,
            'endpoint' => $endpoint,
            'read_only' => $readOnly,
            'timeout' => null === $timeout ? null : (float) $timeout,
            'no_retry' => $noRetry,
        ];
    }

    /**
     * @param array{token: string|null, source: string, endpoint: string, read_only: bool, timeout: float|null, no_retry: bool} $settings
     */
    private function config(array $settings): Config
    {
        if (null === $settings['token'] || '' === $settings['token']) {
            throw new ConfigurationException(
                'No NewsMAN token is configured. Set NEWSMAN_API_TOKEN (user id, a dash, the API key), run "newsman login", or pass --token.'
            );
        }

        try {
            $config = Config::fromToken($settings['token'])->withUserAgentSuffix('cli');
            if ('' !== $settings['endpoint']) {
                $config = $config->withEndpoint($settings['endpoint']);
            }
            if (null !== $settings['timeout']) {
                $config = $config->withTimeout($settings['timeout']);
            }
            if ($settings['no_retry']) {
                $config = $config->withMaxRetries(0);
            }
        } catch (InvalidArgumentException $exception) {
            throw new ConfigurationException(sprintf('The settings from %s cannot be used: %s', $settings['source'], $exception->getMessage()));
        }

        return $config;
    }

    /**
     * @param array{token: string|null, source: string, endpoint: string, read_only: bool, timeout: float|null, no_retry: bool} $settings
     */
    private function client(array $settings): Client
    {
        return ($this->clientFactory)($this->config($settings));
    }

    private function store(): ProfileStore
    {
        $path = ProfileStore::defaultPath($this->env);
        if (null === $path) {
            throw new ConfigurationException('No home directory is known for the profile file. Set NEWSMAN_CONFIG to the path of the file.');
        }

        return new ProfileStore($path);
    }

    /**
     * Stops an operation that must not run: any change in read-only mode, and a send or a delete
     * that nobody confirmed.
     */
    private function guard(string $operation, bool $readOnly, bool $confirmed, ?string $question = null): void
    {
        $risk = Operations::risk($operation);
        if (Operations::RISK_READ === $risk) {
            return;
        }
        if ($readOnly) {
            throw new RefusedException(sprintf('Read-only mode: %s changes data, so it was not run.', $operation));
        }
        if ($confirmed || Operations::RISK_WRITE === $risk) {
            return;
        }

        $effects = [
            Operations::RISK_SEND => 'makes NewsMAN send messages to people',
            Operations::RISK_DELETE => 'removes data, unsubscribes or cancels, and may not be undoable',
            Operations::RISK_UNKNOWN => 'is not an operation this version knows, so what it does is not known',
        ];
        $effect = $effects[$risk] ?? 'changes data';

        if (!$this->interactive) {
            throw new RefusedException(sprintf('%s %s. Nothing was done. Add --yes to run it, or --dry-run to see the request.', $operation, $effect));
        }

        $this->output->error(sprintf('%s %s.', $operation, $effect));
        $this->output->error(($question ?? 'Run it?') . ' Type "yes" to go on:');
        $answer = fgets($this->stdin);
        if (false === $answer || !in_array(strtolower(trim($answer)), ['yes', 'y'], true)) {
            throw new RefusedException('Not confirmed. Nothing was done.');
        }
    }

    /**
     * @return array{0: int|string, 1: string}
     */
    private function listAndEmail(Input $input, string $command): array
    {
        $listId = $input->argument(0);
        $email = $input->argument(1);
        if (null === $listId || null === $email || $input->countArguments() > 2) {
            throw new UsageException(sprintf('Usage: newsman %s <list_id> <email>. Run "newsman help %s".', $command, $command));
        }
        if (false === strpos($email, '@')) {
            throw new UsageException(sprintf('"%s" is not an email address. The list id comes first: newsman %s <list_id> <email>.', $email, $command));
        }

        return [self::id($listId), $email];
    }

    private function positiveInt(Input $input, string $name): ?int
    {
        $value = $input->value($name);
        if (null === $value) {
            return null;
        }
        if (1 !== preg_match('/^[1-9]\d{0,8}$/D', $value)) {
            throw new UsageException(sprintf('--%s takes a whole number above 0.', $name));
        }

        return (int) $value;
    }

    private function askSecret(string $prompt): string
    {
        // The settings of the terminal as they were, to put back: set only when echo was switched off.
        $restore = null;
        if ($this->interactive) {
            $this->output->error($prompt);
            if ('\\' !== DIRECTORY_SEPARATOR && function_exists('exec') && self::isTerminal($this->stdin)) {
                // exec(), not shell_exec(): stty prints nothing, and shell_exec() answers null both
                // for "no output" and for "failed", so success could not be told.
                $lines = [];
                $status = 1;
                $state = @exec('stty -g 2>/dev/null', $lines, $status);
                if (0 === $status && is_string($state) && 1 === preg_match('/^[A-Za-z0-9:=-]+$/D', $state)) {
                    @exec('stty -echo 2>/dev/null', $lines, $status);
                    $restore = 0 === $status ? $state : null;
                }
            }
        }
        try {
            $line = fgets($this->stdin);
        } finally {
            if (null !== $restore) {
                @exec('stty ' . $restore . ' 2>/dev/null');
                // The Enter key was not shown either.
                $this->output->error('');
            }
        }

        return false === $line ? '' : $line;
    }

    /**
     * @return int|string A whole number as an integer, anything else as it is
     */
    private static function id(string $value)
    {
        return 1 === preg_match('/^[1-9]\d{0,17}$/D', $value) ? (int) $value : $value;
    }

    /**
     * Reads the subscribers of a CSV, JSON Lines or JSON file, one at a time.
     *
     * @return \Generator<int, array<string, mixed>>
     */
    private static function subscribersFromFile(string $path, int &$read, int &$skipped): \Generator
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if ('json' === $extension) {
            $decoded = json_decode((string) file_get_contents($path), true);
            if (!is_array($decoded)) {
                throw new UsageException(sprintf('The file %s is not a JSON list of subscribers.', $path));
            }
            foreach ($decoded as $row) {
                if (is_array($row) && is_string($row['email'] ?? null) && '' !== trim($row['email'])) {
                    ++$read;
                    yield self::stringKeys($row);
                } else {
                    ++$skipped;
                }
            }

            return;
        }

        $handle = fopen($path, 'r');
        if (false === $handle) {
            throw new UsageException(sprintf('The file %s cannot be read.', $path));
        }

        try {
            if (in_array($extension, ['jsonl', 'ndjson'], true)) {
                $lineNumber = 0;
                while (false !== ($line = fgets($handle))) {
                    ++$lineNumber;
                    if ('' === trim($line)) {
                        continue;
                    }
                    $row = json_decode($line, true);
                    if (!is_array($row)) {
                        throw new UsageException(sprintf('Line %d of %s is not a JSON object.', $lineNumber, $path));
                    }
                    if (is_string($row['email'] ?? null) && '' !== trim($row['email'])) {
                        ++$read;
                        yield self::stringKeys($row);
                    } else {
                        ++$skipped;
                    }
                }

                return;
            }

            // CSV. A byte order mark is skipped; the separator is the one the header line uses most.
            if ("\xEF\xBB\xBF" !== fread($handle, 3)) {
                rewind($handle);
            }
            $start = ftell($handle);
            $first = fgets($handle);
            if (false === $first) {
                throw new UsageException(sprintf('The file %s is empty.', $path));
            }
            $separator = ',';
            foreach ([';', "\t"] as $candidate) {
                if (substr_count($first, $candidate) > substr_count($first, $separator)) {
                    $separator = $candidate;
                }
            }
            fseek($handle, false === $start ? 0 : $start);

            $header = fgetcsv($handle, 0, $separator, '"', '');
            $columns = [];
            foreach (is_array($header) ? $header : [] as $column) {
                $name = trim((string) $column);
                $columns[] = in_array(strtolower($name), ['email', 'firstname', 'lastname', 'ip'], true) ? strtolower($name) : $name;
            }
            if (!in_array('email', $columns, true)) {
                throw new UsageException(sprintf('The first line of %s must name the columns, and one of them must be "email".', $path));
            }

            while (false !== ($cells = fgetcsv($handle, 0, $separator, '"', ''))) {
                if ([null] === $cells) {
                    continue;
                }
                $row = [];
                foreach ($columns as $index => $column) {
                    if ('' !== $column && isset($cells[$index]) && '' !== $cells[$index]) {
                        $row[$column] = (string) $cells[$index];
                    }
                }
                if ('' === trim((string) ($row['email'] ?? ''))) {
                    ++$skipped;
                    continue;
                }
                $row['email'] = trim((string) $row['email']);
                ++$read;
                yield $row;
            }
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param array<mixed> $row
     *
     * @return array<string, mixed>
     */
    private static function stringKeys(array $row): array
    {
        $clean = [];
        foreach ($row as $key => $value) {
            $clean[(string) $key] = $value;
        }

        return $clean;
    }

    private function fail(int $exitCode, string $type, string $message, ?ApiException $exception = null): int
    {
        if ($this->json) {
            $error = ['type' => $type, 'message' => $message, 'exit_code' => $exitCode];
            if (null !== $exception) {
                $error['code'] = $exception->getErrorCode();
                $error['operation'] = $exception->getOperation();
            }
            $this->output->error(Output::encode(['error' => $error], true));
        } else {
            $this->output->error('Error: ' . $message . (null === $exception ? '' : sprintf(' (%s, code %d)', $exception->getOperation(), $exception->getErrorCode())));
        }

        return $exitCode;
    }

    private static function wrap(string $text, string $indent): string
    {
        $lines = [];
        foreach (preg_split('/\R/', trim($text)) ?: [] as $line) {
            $lines[] = $indent . wordwrap(Output::cell($line), max(40, 100 - strlen($indent)), "\n" . $indent);
        }

        return implode("\n", $lines);
    }

    private static function shellQuote(string $value): string
    {
        return 1 === preg_match('#^[A-Za-z0-9_@%+=:,./-]+$#D', $value) ? $value : "'" . str_replace("'", "'\\''", $value) . "'";
    }

    /**
     * @return resource
     */
    private static function stream(string $name, string $mode)
    {
        $stream = fopen($name, $mode);
        if (false === $stream) {
            throw new \RuntimeException(sprintf('Cannot open %s.', $name));
        }

        return $stream;
    }

    /**
     * @param resource $stream
     */
    private static function isTerminal($stream): bool
    {
        if (function_exists('stream_isatty')) {
            return @stream_isatty($stream);
        }

        return function_exists('posix_isatty') && @posix_isatty($stream);
    }
}
