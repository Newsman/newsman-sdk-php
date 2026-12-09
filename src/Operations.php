<?php

declare(strict_types=1);

namespace Newsman\Sdk;

/**
 * The catalogue of API operations, read from the registry generated from the NewsMAN spec.
 *
 * An operation id is "namespace.method", for example "subscriber.saveSubscribe".
 */
final class Operations
{
    /** @var array<string, array{0: string, 1: array<string, string>, 2: int}>|null */
    private static ?array $runtime = null;

    /** @var array<string, array<string, mixed>>|null */
    private static ?array $docs = null;

    /** @var array<string, array<int, string>>|null */
    private static ?array $notes = null;

    /** @var array{account: array{0: int, 1: int}, methods: array<string, array{0: string, 1: int, 2: int}>, exempt: array<int, string>}|null */
    private static ?array $rateLimits = null;

    private function __construct() {}

    public static function has(string $operation): bool
    {
        return isset(self::runtime()[$operation]);
    }

    /**
     * @return array<int, string> Every operation id, sorted
     */
    public static function ids(): array
    {
        return array_keys(self::runtime());
    }

    /**
     * @return array<int, string> Every API namespace, sorted
     */
    public static function namespaces(): array
    {
        $namespaces = [];
        foreach (array_keys(self::runtime()) as $id) {
            $namespaces[substr($id, 0, (int) strpos($id, '.'))] = true;
        }

        return array_keys($namespaces);
    }

    /**
     * The HTTP verb the operation is documented with: "GET" or "POST". Null for an unknown operation.
     */
    public static function httpMethod(string $operation): ?string
    {
        return self::runtime()[$operation][0] ?? null;
    }

    /**
     * True when the operation only reads data (it is documented as GET).
     */
    public static function isRead(string $operation): bool
    {
        return 'GET' === self::httpMethod($operation);
    }

    /** The operation only reads data. */
    public const RISK_READ = 'read';

    /** The operation creates or changes data. */
    public const RISK_WRITE = 'write';

    /** The operation makes NewsMAN send messages to people (email, SMS, WhatsApp). */
    public const RISK_SEND = 'send';

    /** The operation removes data, unsubscribes or anonymises people, or cancels a send. */
    public const RISK_DELETE = 'delete';

    /** The operation is not in the registry: what it does is not known. */
    public const RISK_UNKNOWN = 'unknown';

    /**
     * Operations whose name does not tell what they do.
     */
    private const RISK_BY_HAND = [
        // Picking the winner sends it to the rest of the audience.
        'abtest.setWinner' => self::RISK_SEND,
        // Switching a workflow on makes it send.
        'automation.setWorkflowStatus' => self::RISK_SEND,
        // Replaces the webhook the list has.
        'webhook.setListWebhook' => self::RISK_DELETE,
    ];

    /**
     * What kind of effect the operation has: one of the RISK_* values.
     *
     * The command line tool and the MCP server use it to refuse writes in read-only mode and to
     * ask before an operation that sends or deletes. It is worked out from the documented HTTP
     * verb and from the name of the method, so treat it as a guide, not as a guarantee.
     */
    public static function risk(string $operation): string
    {
        $verb = self::httpMethod($operation);
        if (null === $verb) {
            return self::RISK_UNKNOWN;
        }

        if (isset(self::RISK_BY_HAND[$operation])) {
            return self::RISK_BY_HAND[$operation];
        }

        $namespace = substr($operation, 0, (int) strpos($operation, '.'));
        $method = substr($operation, (int) strpos($operation, '.') + 1);

        if ('GET' === $verb || 0 === strpos($method, 'get')) {
            return self::RISK_READ;
        }
        if (
            1 === preg_match('/^(delete|remove|clear|cancel|replace|mass|anonymi[sz]e)/', $method)
            || 1 === preg_match('/(Delete|Remove|Unsubscribe|Anonymi[sz]e)/', $method)
        ) {
            return self::RISK_DELETE;
        }
        if (
            'import' !== $namespace
            && 1 === preg_match('/^(send|messageSend|confirm|schedule|resume|restart|initSubscribe)/', $method)
        ) {
            return self::RISK_SEND;
        }

        return self::RISK_WRITE;
    }

    /**
     * @return array<string, string> Parameter name => JSON types joined by "|", required parameters first
     */
    public static function paramTypes(string $operation): array
    {
        return self::runtime()[$operation][1] ?? [];
    }

    /**
     * @return array<int, string> The names of the required parameters, in the order of the API
     */
    public static function requiredParams(string $operation): array
    {
        $entry = self::runtime()[$operation] ?? null;

        return null === $entry ? [] : array_slice(array_keys($entry[1]), 0, $entry[2]);
    }

    /**
     * The rate limit a call to the operation counts against, or null when it counts against none.
     *
     * Operations that share a limit return the same bucket name. An operation without its own
     * limit, known or not, counts against the account limit (bucket "account").
     *
     * @return array{bucket: string, calls: int, seconds: int}|null
     */
    public static function rateLimit(string $operation): ?array
    {
        if (null === self::$rateLimits) {
            /** @var array{account: array{0: int, 1: int}, methods: array<string, array{0: string, 1: int, 2: int}>, exempt: array<int, string>} $rateLimits */
            $rateLimits = require dirname(__DIR__) . '/resources/rate-limits.php';
            self::$rateLimits = $rateLimits;
        }

        if (in_array($operation, self::$rateLimits['exempt'], true)) {
            return null;
        }
        if (isset(self::$rateLimits['methods'][$operation])) {
            $limit = self::$rateLimits['methods'][$operation];

            return ['bucket' => $limit[0], 'calls' => $limit[1], 'seconds' => $limit[2]];
        }

        return [
            'bucket' => 'account',
            'calls' => self::$rateLimits['account'][0],
            'seconds' => self::$rateLimits['account'][1],
        ];
    }

    /**
     * Everything known about one operation, or null when it is unknown.
     *
     * @return array{
     *     id: string,
     *     http: string,
     *     summary: string,
     *     description: string,
     *     params: array<string, array{types: string, required: bool, description: string, example?: mixed}>,
     *     returns: array<string, mixed>,
     *     errors: array<int, array{code: int, message: string, description: string}>,
     *     rate_limit: array<string, mixed>|null,
     *     csv: bool,
     *     deprecated: bool,
     *     notes: array<int, string>
     * }|null
     */
    public static function describe(string $operation): ?array
    {
        $entry = self::runtime()[$operation] ?? null;
        if (null === $entry) {
            return null;
        }

        if (null === self::$docs) {
            /** @var array<string, array<string, mixed>> $docs */
            $docs = require dirname(__DIR__) . '/resources/operations-docs.php';
            self::$docs = $docs;
        }
        $doc = self::$docs[$operation] ?? [];
        /** @var array<string, array<string, mixed>> $paramDocs */
        $paramDocs = is_array($doc['params'] ?? null) ? $doc['params'] : [];

        $params = [];
        $position = 0;
        foreach ($entry[1] as $name => $types) {
            $paramDoc = $paramDocs[$name] ?? [];
            $param = [
                'types' => $types,
                'required' => $position < $entry[2],
                'description' => is_string($paramDoc['description'] ?? null) ? $paramDoc['description'] : '',
            ];
            if (array_key_exists('example', $paramDoc)) {
                $param['example'] = $paramDoc['example'];
            }
            $params[$name] = $param;
            ++$position;
        }

        /** @var array<int, array{code: int, message: string, description: string}> $errors */
        $errors = is_array($doc['errors'] ?? null) ? $doc['errors'] : [];
        /** @var array<string, mixed> $returns */
        $returns = is_array($doc['returns'] ?? null) ? $doc['returns'] : [];
        /** @var array<string, mixed>|null $rateLimit */
        $rateLimit = is_array($doc['rate_limit'] ?? null) ? $doc['rate_limit'] : null;

        return [
            'id' => $operation,
            'http' => $entry[0],
            'summary' => is_string($doc['summary'] ?? null) ? $doc['summary'] : '',
            'description' => is_string($doc['description'] ?? null) ? $doc['description'] : '',
            'params' => $params,
            'returns' => $returns,
            'errors' => $errors,
            'rate_limit' => $rateLimit,
            'csv' => !empty($doc['csv']),
            'deprecated' => !empty($doc['deprecated']),
            'notes' => self::notes($operation),
        ];
    }

    /**
     * How the API behaves in this operation where NewsMAN's reference does not say
     * (kept by hand in resources/operation-notes.php). Empty for most operations.
     *
     * @return array<int, string>
     */
    public static function notes(string $operation): array
    {
        if (null === self::$notes) {
            /** @var array<string, array<int, string>> $notes */
            $notes = require dirname(__DIR__) . '/resources/operation-notes.php';
            self::$notes = $notes;
        }

        return self::$notes[$operation] ?? [];
    }

    /**
     * @return array<string, array{0: string, 1: array<string, string>, 2: int}>
     */
    private static function runtime(): array
    {
        if (null === self::$runtime) {
            /** @var array<string, array{0: string, 1: array<string, string>, 2: int}> $runtime */
            $runtime = require dirname(__DIR__) . '/resources/operations.php';
            self::$runtime = $runtime;
        }

        return self::$runtime;
    }
}
