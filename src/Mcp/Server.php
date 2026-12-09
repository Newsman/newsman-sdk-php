<?php

declare(strict_types=1);

namespace Newsman\Sdk\Mcp;

use Newsman\Sdk\Client;
use Newsman\Sdk\Exception\ApiException;
use Newsman\Sdk\Exception\NewsmanException;
use Newsman\Sdk\Operations;
use Newsman\Sdk\Pagination\Paging;
use Newsman\Sdk\Version;

/**
 * A Model Context Protocol server over a pair of streams (the "stdio" transport): one JSON-RPC
 * message per line. It lets an AI agent explore the NewsMAN API and call it.
 *
 * The agent gets a few tools, not one per operation: it lists the operations, reads the
 * description of the one it needs, then calls it.
 *
 *     newsman_list_operations      find operations
 *     newsman_describe_operation   parameters, answer and errors of one operation
 *     newsman_read                 call an operation that only reads
 *     newsman_write                call an operation that changes something (only with writes allowed)
 *
 * Safety: without $allowWrites there is no write tool at all. With it, an operation that sends
 * messages or deletes runs only when the agent passes "confirm": true, and "dry_run": true shows
 * the request without sending it. $allow narrows the operations the agent can see and call.
 */
final class Server
{
    public const PROTOCOL_VERSIONS = ['2025-06-18', '2025-03-26', '2024-11-05'];

    private const DEFAULT_MAX_ITEMS = 100;
    private const MAX_MAX_ITEMS = 1000;

    /** A list longer than this as JSON is cut: an agent's client refuses or truncates huge results. */
    private const MAX_RESULT_BYTES = 60000;

    private Client $client;

    private bool $allowWrites;

    /** @var array<int, string> */
    private array $allow;

    /**
     * @param array<int, string> $allow Patterns of the operations offered: an operation id, or a
     *                                  namespace with a star ("subscriber.*"). Empty for all.
     */
    public function __construct(Client $client, bool $allowWrites = false, array $allow = [])
    {
        $this->client = $client;
        $this->allowWrites = $allowWrites;
        $this->allow = array_values(array_filter(array_map('trim', $allow), static function (string $pattern): bool {
            return '' !== $pattern;
        }));
    }

    /**
     * Serves until the input ends.
     *
     * @param resource $input
     * @param resource $output
     *
     * @return bool False when the output could not be written
     */
    public function run($input, $output): bool
    {
        while (false !== ($line = fgets($input))) {
            if ('' === trim($line)) {
                continue;
            }
            $response = $this->handle($line);
            if (null !== $response) {
                if (false === @fwrite($output, $response . "\n")) {
                    return false;
                }
                fflush($output);
            }
        }

        return true;
    }

    /**
     * Answers one JSON-RPC message.
     *
     * @return string|null The response as JSON on one line; null when the message needs none
     */
    public function handle(string $message): ?string
    {
        $request = json_decode($message, true);
        if (!is_array($request)) {
            return self::encode(['jsonrpc' => '2.0', 'id' => null, 'error' => ['code' => -32700, 'message' => 'Parse error']]);
        }

        $id = $request['id'] ?? null;
        $method = $request['method'] ?? null;
        if (!is_string($method) || (null !== $id && !is_string($id) && !is_int($id))) {
            return self::encode(['jsonrpc' => '2.0', 'id' => null, 'error' => ['code' => -32600, 'message' => 'Invalid request']]);
        }
        $isNotification = !array_key_exists('id', $request);
        /** @var array<string, mixed> $params */
        $params = is_array($request['params'] ?? null) ? $request['params'] : [];

        try {
            $result = $this->dispatch($method, $params);
        } catch (RpcError $error) {
            return $isNotification ? null : self::encode(['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => $error->getCode(), 'message' => $error->getMessage()]]);
        } catch (\Throwable $error) {
            return $isNotification ? null : self::encode(['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => -32603, 'message' => 'Internal error: ' . get_class($error)]]);
        }

        return $isNotification ? null : self::encode(['jsonrpc' => '2.0', 'id' => $id, 'result' => $result]);
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>|\stdClass
     */
    private function dispatch(string $method, array $params)
    {
        switch ($method) {
            case 'initialize':
                $asked = $params['protocolVersion'] ?? null;

                return [
                    'protocolVersion' => is_string($asked) && in_array($asked, self::PROTOCOL_VERSIONS, true) ? $asked : self::PROTOCOL_VERSIONS[0],
                    'capabilities' => ['tools' => ['listChanged' => false]],
                    'serverInfo' => ['name' => 'newsman', 'title' => 'NewsMAN', 'version' => Version::VERSION],
                    'instructions' => $this->instructions(),
                ];
            case 'ping':
                return new \stdClass();
            case 'tools/list':
                return ['tools' => $this->tools()];
            case 'tools/call':
                $name = $params['name'] ?? null;
                /** @var array<string, mixed> $arguments */
                $arguments = is_array($params['arguments'] ?? null) ? $params['arguments'] : [];
                if (!is_string($name)) {
                    throw new RpcError('Invalid params: the tool name is missing', -32602);
                }

                return $this->callTool($name, $arguments);
        }

        if (0 === strpos($method, 'notifications/')) {
            return new \stdClass();
        }

        throw new RpcError('Method not found: ' . $method, -32601);
    }

    private function instructions(): string
    {
        $text = 'NewsMAN is an email, SMS and WhatsApp marketing service. This server calls the NewsMAN API with the account'
            . ' configured on the server; you never need a key. Operations are named "namespace.method", for example "list.all".'
            . ' Work in three steps: newsman_list_operations to find an operation, newsman_describe_operation to read its'
            . ' parameters (its "notes" tell how the API behaves; read them), then newsman_read to call it.'
            . ' Most operations need a list_id: '
            . ($this->isOffered('list.all') ? 'get the lists with newsman_read {"operation": "list.all"}.' : 'ask the user for it.')
            . ' Every required parameter must be given, with null where a value may be null.';
        if ([] !== $this->allow) {
            $text .= ' This server offers only a part of the API: newsman_list_operations shows which operations.';
        }

        if ($this->allowWrites) {
            return $text . ' Operations that change something go through newsman_write. They act on real people: an "effect" of'
                . ' "send" delivers email, SMS or WhatsApp messages, and "delete" removes data or unsubscribes people. Run those'
                . ' only when the user asked for exactly that; they need "confirm": true. Use "dry_run": true to see a request'
                . ' without sending it.';
        }

        return $text . ' This server is read-only: operations that change something are not available.';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function tools(): array
    {
        $operation = ['type' => 'string', 'description' => 'The operation, as "namespace.method", for example "subscriber.getByEmail".'];
        $params = [
            'type' => 'object',
            'description' => 'The parameters of the operation, by their API names (see newsman_describe_operation).',
            'additionalProperties' => true,
        ];

        $tools = [
            [
                'name' => 'newsman_list_operations',
                'title' => 'List NewsMAN API operations',
                'description' => 'Lists the operations of the NewsMAN API with a one-line summary and their effect (read, write, send, delete).'
                    . ' Narrow the list with a namespace or with a search text. Namespaces: ' . implode(', ', Operations::namespaces()) . '.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'namespace' => ['type' => 'string', 'description' => 'Only the operations of this namespace, for example "subscriber".'],
                        'search' => ['type' => 'string', 'description' => 'Only the operations whose name or summary has this text.'],
                        'effect' => ['type' => 'string', 'enum' => ['read', 'write', 'send', 'delete'], 'description' => 'Only the operations with this effect.'],
                    ],
                    'additionalProperties' => false,
                ],
                'annotations' => ['readOnlyHint' => true, 'openWorldHint' => false],
            ],
            [
                'name' => 'newsman_describe_operation',
                'title' => 'Describe a NewsMAN API operation',
                'description' => 'Shows one operation in full: what it does, each parameter with its type and whether it is required,'
                    . ' the answer, the error codes, the rate limit and whether it is paged. Read it before calling an operation.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => ['operation' => $operation],
                    'required' => ['operation'],
                    'additionalProperties' => false,
                ],
                'annotations' => ['readOnlyHint' => true, 'openWorldHint' => false],
            ],
            [
                'name' => 'newsman_read',
                'title' => 'Read from NewsMAN',
                'description' => 'Calls a NewsMAN API operation that only reads data (effect "read") and returns its answer as JSON.'
                    . ' A long list is cut to max_items and to about ' . (int) (self::MAX_RESULT_BYTES / 1000) . ',000 characters; a cut list comes as'
                    . ' {"items", "returned", "in_answer" or "more_available", "note"}, where in_answer is how many items NewsMAN'
                    . ' returned in all (to count, ask with "max_items": 1). For a paged operation, "all": true follows the pages.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'operation' => $operation,
                        'params' => $params,
                        'all' => ['type' => 'boolean', 'description' => 'For a paged operation: follow the pages until max_items items are read.'],
                        'max_items' => ['type' => 'integer', 'minimum' => 1, 'maximum' => self::MAX_MAX_ITEMS, 'description' => 'The most items of a list to return. Default ' . self::DEFAULT_MAX_ITEMS . '.'],
                    ],
                    'required' => ['operation'],
                    'additionalProperties' => false,
                ],
                'annotations' => ['readOnlyHint' => true, 'openWorldHint' => true],
            ],
        ];

        if ($this->allowWrites) {
            $tools[] = [
                'name' => 'newsman_write',
                'title' => 'Change data in NewsMAN',
                'description' => 'Calls a NewsMAN API operation that changes something. It acts on a real account and real people.'
                    . ' An operation with effect "send" (delivers messages) or "delete" (removes, unsubscribes, cancels) runs only'
                    . ' with "confirm": true: set it only when the user asked for exactly this action. "dry_run": true returns the'
                    . ' request that would be sent and sends nothing.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'operation' => $operation,
                        'params' => $params,
                        'confirm' => ['type' => 'boolean', 'description' => 'Required as true for an operation with effect "send" or "delete".'],
                        'dry_run' => ['type' => 'boolean', 'description' => 'Check the call and show the request; send nothing.'],
                    ],
                    'required' => ['operation'],
                    'additionalProperties' => false,
                ],
                'annotations' => ['readOnlyHint' => false, 'destructiveHint' => true, 'idempotentHint' => false, 'openWorldHint' => true],
            ];
        }

        return $tools;
    }

    /**
     * @param array<string, mixed> $arguments
     *
     * @return array<string, mixed>
     */
    private function callTool(string $name, array $arguments): array
    {
        try {
            switch ($name) {
                case 'newsman_list_operations':
                    return self::result($this->listOperations($arguments));
                case 'newsman_describe_operation':
                    return self::result($this->describeOperation($arguments));
                case 'newsman_read':
                    return self::result($this->read($arguments));
                case 'newsman_write':
                    if (!$this->allowWrites) {
                        break;
                    }

                    return self::result($this->write($arguments));
            }
        } catch (ToolError $error) {
            return self::result(['error' => $error->getMessage()], true);
        } catch (ApiException $error) {
            return self::result(['error' => $error->getMessage(), 'code' => $error->getErrorCode(), 'operation' => $error->getOperation()], true);
        } catch (NewsmanException $error) {
            return self::result(['error' => $error->getMessage()], true);
        }

        throw new RpcError('Unknown tool: ' . $name, -32602);
    }

    /**
     * @param array<string, mixed> $arguments
     *
     * @return array<string, mixed>
     */
    private function listOperations(array $arguments): array
    {
        $namespace = is_string($arguments['namespace'] ?? null) ? $arguments['namespace'] : '';
        $search = is_string($arguments['search'] ?? null) ? $arguments['search'] : '';
        $effect = is_string($arguments['effect'] ?? null) ? $arguments['effect'] : '';

        if ('' !== $namespace && !in_array($namespace, Operations::namespaces(), true)) {
            throw new ToolError(sprintf('Unknown namespace "%s". The namespaces: %s.', $namespace, implode(', ', Operations::namespaces())));
        }

        $operations = [];
        foreach (Operations::ids() as $id) {
            if (!$this->isOffered($id) || ('' !== $namespace && 0 !== strpos($id, $namespace . '.'))) {
                continue;
            }
            $risk = Operations::risk($id);
            if ('' !== $effect && $effect !== $risk) {
                continue;
            }
            $info = Operations::describe($id);
            $summary = null === $info ? '' : $info['summary'];
            if ('' !== $search && false === stripos($id . ' ' . $summary, $search)) {
                continue;
            }
            $operations[] = ['operation' => $id, 'effect' => $risk, 'summary' => $summary];
        }

        return ['count' => count($operations), 'operations' => $operations];
    }

    /**
     * @param array<string, mixed> $arguments
     *
     * @return array<string, mixed>
     */
    private function describeOperation(array $arguments): array
    {
        $operation = $this->operation($arguments);
        $info = Operations::describe($operation);
        if (null === $info) {
            throw new ToolError(sprintf('Unknown operation "%s".', $operation));
        }
        $risk = Operations::risk($operation);

        return [
            'operation' => $operation,
            'effect' => $risk,
            'call_with' => Operations::RISK_READ === $risk ? 'newsman_read' : ($this->allowWrites ? 'newsman_write' : 'not available: this server is read-only'),
            'needs_confirm' => in_array($risk, [Operations::RISK_SEND, Operations::RISK_DELETE], true),
            'summary' => $info['summary'],
            'description' => $info['description'],
            'notes' => $info['notes'],
            'params' => $info['params'],
            'returns' => $info['returns'],
            'errors' => $info['errors'],
            'rate_limit' => $info['rate_limit'],
            'paged' => Paging::supports($operation),
            'deprecated' => $info['deprecated'],
        ];
    }

    /**
     * @param array<string, mixed> $arguments
     *
     * @return mixed
     */
    private function read(array $arguments)
    {
        $operation = $this->operation($arguments);
        if (Operations::RISK_READ !== Operations::risk($operation)) {
            throw new ToolError(sprintf(
                '%s changes data (effect "%s"), so newsman_read does not run it.%s',
                $operation,
                Operations::risk($operation),
                $this->allowWrites ? ' Use newsman_write.' : ' This server is read-only.'
            ));
        }
        $params = $this->params($operation, $arguments);

        $maxItems = self::DEFAULT_MAX_ITEMS;
        if (isset($arguments['max_items']) && is_numeric($arguments['max_items'])) {
            $maxItems = max(1, min(self::MAX_MAX_ITEMS, (int) $arguments['max_items']));
        }

        if (true === ($arguments['all'] ?? false)) {
            if (!Paging::supports($operation)) {
                throw new ToolError(sprintf('%s is not a paged operation: call it without "all".', $operation));
            }
            // One item more than asked is requested per page, so a single call can tell whether there is more.
            $paging = Paging::describe($operation);
            $pageSize = null === $paging ? null : max($paging['min_size'], min($paging['max_size'], $maxItems + 1));
            $items = [];
            $more = false;
            foreach ($this->client->paginate($operation, $params, $pageSize) as $item) {
                if (count($items) >= $maxItems) {
                    $more = true;
                    break;
                }
                $items[] = $item;
            }

            $fitting = self::fitting($items);
            if (count($fitting) < count($items)) {
                return [
                    'items' => $fitting,
                    'returned' => count($fitting),
                    'more_available' => true,
                    'note' => self::sizeNote(),
                ];
            }

            return ['items' => $items, 'returned' => count($items), 'more_available' => $more];
        }

        $result = $this->client->call($operation, $params);
        if (!is_array($result) || [] === $result || array_keys($result) !== range(0, count($result) - 1)) {
            return $result;
        }

        $result = array_values($result);
        $items = count($result) > $maxItems ? array_slice($result, 0, $maxItems) : $result;
        $fitting = self::fitting($items);
        if (count($fitting) < count($items)) {
            return ['items' => $fitting, 'returned' => count($fitting), 'in_answer' => count($result), 'note' => self::sizeNote()];
        }
        if (count($items) < count($result)) {
            return [
                'items' => $items,
                'returned' => $maxItems,
                'in_answer' => count($result),
                'note' => 'The list was cut to max_items. Raise max_items (up to ' . self::MAX_MAX_ITEMS . ') or narrow the call.',
            ];
        }

        return $result;
    }

    /**
     * The first items of a list that fit the size an agent's client takes in one result; at least one.
     *
     * @param array<int, mixed> $items
     *
     * @return array<int, mixed>
     */
    private static function fitting(array $items): array
    {
        $size = 0;
        foreach ($items as $index => $item) {
            $encoded = json_encode($item, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
            $size += strlen(false === $encoded ? '' : $encoded) + 1;
            if ($size > self::MAX_RESULT_BYTES && $index > 0) {
                return array_slice($items, 0, $index);
            }
        }

        return $items;
    }

    private static function sizeNote(): string
    {
        return 'The list was cut to fit about ' . (int) (self::MAX_RESULT_BYTES / 1000) . ',000 characters in one result.'
            . ' Narrow the call (a filter, a date, a smaller page) or read the rest page by page with the paging parameters of the operation.';
    }

    /**
     * @param array<string, mixed> $arguments
     *
     * @return mixed
     */
    private function write(array $arguments)
    {
        $operation = $this->operation($arguments);
        $risk = Operations::risk($operation);
        if (Operations::RISK_READ === $risk) {
            throw new ToolError(sprintf('%s only reads: use newsman_read.', $operation));
        }
        // A flag that is not a real boolean ("true", 1) is refused: read loosely, a dry run would
        // be sent for real or a confirmation would be assumed.
        foreach (['dry_run', 'confirm'] as $flag) {
            if (array_key_exists($flag, $arguments) && !is_bool($arguments[$flag])) {
                throw new ToolError(sprintf('"%s" must be the JSON value true or false, not %s. Nothing was sent.', $flag, gettype($arguments[$flag])));
            }
        }
        $params = $this->params($operation, $arguments);
        $needsConfirm = in_array($risk, [Operations::RISK_SEND, Operations::RISK_DELETE], true);

        if (true === ($arguments['dry_run'] ?? false)) {
            return [
                'dry_run' => true,
                'sent' => false,
                'operation' => $operation,
                'effect' => $risk,
                'needs_confirm' => $needsConfirm,
                'params' => [] === $params ? new \stdClass() : $params,
            ];
        }

        if ($needsConfirm && true !== ($arguments['confirm'] ?? false)) {
            throw new ToolError(sprintf(
                'Not run: %s has the effect "%s" (%s). Call again with "confirm": true only if the user asked for exactly this.',
                $operation,
                $risk,
                Operations::RISK_SEND === $risk ? 'it makes NewsMAN send messages to people' : 'it removes data, unsubscribes or cancels'
            ));
        }

        return ['operation' => $operation, 'result' => $this->client->call($operation, $params)];
    }

    /**
     * @param array<string, mixed> $arguments
     */
    private function operation(array $arguments): string
    {
        $operation = $arguments['operation'] ?? null;
        if (!is_string($operation) || '' === $operation) {
            throw new ToolError('Give the operation, as "namespace.method".');
        }
        if (!Operations::has($operation)) {
            $closest = self::closest($operation);

            throw new ToolError(sprintf(
                'Unknown operation "%s".%s Find operations with newsman_list_operations.',
                $operation,
                null === $closest ? '' : sprintf(' Did you mean "%s"?', $closest)
            ));
        }
        if (!$this->isOffered($operation)) {
            throw new ToolError(sprintf('%s is not among the operations this server offers.', $operation));
        }

        return $operation;
    }

    /**
     * Checks the parameters against the operation and fills the required ones that may be null.
     *
     * @param array<string, mixed> $arguments
     *
     * @return array<string, mixed>
     */
    private function params(string $operation, array $arguments): array
    {
        $given = $arguments['params'] ?? [];
        if (!is_array($given)) {
            throw new ToolError('"params" must be an object: {"name": value, ...}.');
        }
        $types = Operations::paramTypes($operation);

        $params = [];
        foreach ($given as $name => $value) {
            $name = (string) $name;
            if (!isset($types[$name])) {
                throw new ToolError(sprintf(
                    '%s has no parameter "%s". Its parameters: %s.',
                    $operation,
                    $name,
                    [] === $types ? 'none' : implode(', ', array_keys($types))
                ));
            }
            $params[$name] = $value;
        }

        $missing = [];
        foreach (Operations::requiredParams($operation) as $name) {
            if (array_key_exists($name, $params)) {
                continue;
            }
            if (in_array('null', explode('|', $types[$name]), true)) {
                $params[$name] = null;
            } else {
                $missing[] = $name;
            }
        }
        if ([] !== $missing) {
            throw new ToolError(sprintf('%s needs: %s. See newsman_describe_operation.', $operation, implode(', ', $missing)));
        }

        return $params;
    }

    private function isOffered(string $operation): bool
    {
        if ([] === $this->allow) {
            return true;
        }
        foreach ($this->allow as $pattern) {
            if (self::patternMatches($pattern, $operation)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether an "allow" pattern (an operation id, "namespace.*" or "*") covers an operation.
     */
    public static function patternMatches(string $pattern, string $operation): bool
    {
        if ($pattern === $operation || '*' === $pattern) {
            return true;
        }

        return '.*' === substr($pattern, -2) && 0 === strpos($operation, substr($pattern, 0, -1));
    }

    private static function closest(string $operation): ?string
    {
        $best = null;
        $bestDistance = 4;
        foreach (Operations::ids() as $id) {
            if (strlen($operation) > 255) {
                break;
            }
            $distance = levenshtein(strtolower($operation), strtolower($id));
            if ($distance < $bestDistance) {
                $best = $id;
                $bestDistance = $distance;
            }
        }

        return $best;
    }

    /**
     * @param mixed $value
     *
     * @return array<string, mixed>
     */
    private static function result($value, bool $isError = false): array
    {
        $result = ['content' => [['type' => 'text', 'text' => self::encode($value)]]];
        if ($isError) {
            $result['isError'] = true;
        }

        return $result;
    }

    /**
     * @param mixed $value
     */
    private static function encode($value): string
    {
        $json = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_PARTIAL_OUTPUT_ON_ERROR);

        return false === $json ? 'null' : $json;
    }
}
