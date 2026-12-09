<?php

/**
 * Generates the endpoint classes and the operation registry from the OpenAPI spec snapshot.
 *
 *     php tools/generate.php            writes the files
 *     php tools/generate.php --check    writes nothing, exits 1 when a file would change
 *
 * Input:  resources/openapi/newsman-v2.en.json
 * Output: src/Api/<Namespace>Api.php     one class per API namespace
 *         src/Api/ApiAccessors.php       trait with $client->subscriber() and the like
 *         resources/operations.php       what the client needs at run time (verb, parameter types)
 *         resources/operations-docs.php  what the CLI and the AI tools show (texts, errors, examples)
 *         resources/rate-limits.php      the account limit and the per-method limits
 *
 * The generated files are excluded from php-cs-fixer, so the output of this script is final.
 */

declare(strict_types=1);

$root = dirname(__DIR__);
$check = in_array('--check', $argv, true);

$spec = json_decode((string) file_get_contents($root . '/resources/openapi/newsman-v2.en.json'), true);
if (!is_array($spec) || !isset($spec['paths'])) {
    fwrite(STDERR, "The spec snapshot could not be read.\n");
    exit(2);
}

// ---------------------------------------------------------------------------------------------
// Read the spec into a flat list of operations.
// ---------------------------------------------------------------------------------------------

/**
 * @param array<string, mixed> $schema
 *
 * @return array<int, string> Sorted JSON type names
 */
function schemaTypes(array $schema): array
{
    $types = [];
    if (isset($schema['anyOf']) && is_array($schema['anyOf'])) {
        foreach ($schema['anyOf'] as $sub) {
            $types = array_merge($types, schemaTypes((array) $sub));
        }
    }
    if (isset($schema['type'])) {
        $types = array_merge($types, (array) $schema['type']);
    }
    $types = array_values(array_unique(array_map('strval', $types)));
    sort($types);

    return $types;
}

/**
 * @param array<int, string> $types JSON type names
 */
function phpDocType(array $types): string
{
    if ([] === $types) {
        return 'mixed';
    }
    $map = [
        'string' => 'string',
        'integer' => 'int',
        'number' => 'float',
        'boolean' => 'bool',
        'array' => 'array<int, mixed>',
        'object' => 'array<string, mixed>',
        'null' => 'null',
    ];
    $order = ['integer', 'number', 'string', 'boolean', 'array', 'object', 'null'];
    $out = [];
    foreach ($order as $type) {
        if (in_array($type, $types, true)) {
            $out[] = $map[$type];
        }
    }
    if (in_array('array', $types, true) && in_array('object', $types, true)) {
        $out = array_values(array_diff($out, ['array<int, mixed>', 'array<string, mixed>']));
        $nullAt = array_search('null', $out, true);
        if (false === $nullAt) {
            $out[] = 'array<int|string, mixed>';
        } else {
            array_splice($out, (int) $nullAt, 0, ['array<int|string, mixed>']);
        }
    }

    return [] === $out ? 'mixed' : implode('|', $out);
}

function camel(string $name): string
{
    $parts = preg_split('/[_\-\s]+/', $name) ?: [$name];
    $out = (string) array_shift($parts);
    foreach ($parts as $part) {
        $out .= ucfirst($part);
    }

    return $out;
}

function cleanText(string $text): string
{
    $text = str_replace(["\r\n", "\r"], "\n", $text);
    $text = str_replace('*/', '* /', $text);

    return trim($text);
}

function oneLine(string $text): string
{
    return trim((string) preg_replace('/\s+/', ' ', cleanText($text)));
}

$operations = [];
foreach ($spec['paths'] as $path => $item) {
    foreach ($item as $verb => $op) {
        if (!is_array($op) || !isset($op['operationId'])) {
            continue;
        }
        $id = (string) $op['operationId'];
        if (1 !== preg_match('/^([a-z][a-z0-9]*)\.([A-Za-z][A-Za-z0-9_]*)$/', $id, $m)) {
            fwrite(STDERR, "Unexpected operation id: $id\n");
            exit(2);
        }
        if ('/v2/' . $m[1] . '/' . $m[2] !== $path) {
            fwrite(STDERR, "Path $path does not match operation id $id\n");
            exit(2);
        }

        $accepted = array_map('strtoupper', (array) ($op['x-newsman-accepted-http'] ?? [strtoupper((string) $verb)]));
        $http = in_array('GET', $accepted, true) ? 'GET' : 'POST';

        $params = [];
        foreach ((array) ($op['parameters'] ?? []) as $param) {
            $schema = $param['schema'] ?? ($param['content']['application/json']['schema'] ?? []);
            $example = $param['example'] ?? ($param['content']['application/json']['example'] ?? null);
            $params[(string) $param['name']] = [
                'required' => !empty($param['required']),
                'types' => schemaTypes((array) $schema),
                'description' => oneLine((string) ($param['description'] ?? '')),
                'example' => $example,
                'hasExample' => array_key_exists('example', $param) || isset($param['content']['application/json']['example']),
            ];
        }
        $bodyExample = null;
        if (isset($op['requestBody']['content']['application/json'])) {
            $body = $op['requestBody']['content']['application/json'];
            $bodyExample = $body['example'] ?? null;
            $required = (array) ($body['schema']['required'] ?? []);
            foreach ((array) ($body['schema']['properties'] ?? []) as $name => $schema) {
                $params[(string) $name] = [
                    'required' => in_array($name, $required, true),
                    'types' => schemaTypes((array) $schema),
                    'description' => oneLine((string) ($schema['description'] ?? '')),
                    'example' => is_array($bodyExample) ? ($bodyExample[$name] ?? null) : null,
                    'hasExample' => is_array($bodyExample) && array_key_exists($name, $bodyExample),
                ];
            }
        }

        // Required parameters first, in spec order: they become the positional arguments.
        $requiredParams = array_filter($params, static function (array $p): bool {
            return $p['required'];
        });
        $optionalParams = array_filter($params, static function (array $p): bool {
            return !$p['required'];
        });
        $params = $requiredParams + $optionalParams;

        $ok = $op['responses']['200'] ?? [];
        $okJson = $ok['content']['application/json'] ?? [];

        $errors = [];
        foreach ((array) ($op['x-newsman-errors'] ?? []) as $error) {
            $errors[] = [
                'code' => (int) $error['code'],
                'message' => oneLine((string) $error['message']),
                'description' => oneLine((string) ($error['description'] ?? '')),
            ];
        }

        $rate = $op['x-newsman-rate-limit'] ?? null;
        $rateOut = null;
        if (is_array($rate)) {
            $rateOut = !empty($rate['exempt'])
                ? ['exempt' => true]
                : ['count' => (int) $rate['count'], 'per' => (string) $rate['per'], 'shared_with' => array_values((array) ($rate['shared_with'] ?? []))];
        }

        $summary = oneLine((string) ($op['summary'] ?? ''));
        $description = cleanText((string) ($op['description'] ?? ''));

        $operations[$id] = [
            'id' => $id,
            'namespace' => $m[1],
            'method' => $m[2],
            'http' => $http,
            'summary' => $summary,
            'description' => $description,
            'params' => $params,
            'returnTypes' => schemaTypes((array) ($okJson['schema'] ?? [])),
            'returnDescription' => oneLine((string) ($ok['description'] ?? '')),
            'responseExample' => $okJson['example'] ?? null,
            'hasResponseExample' => array_key_exists('example', $okJson),
            'requestExample' => $bodyExample,
            'errors' => $errors,
            'rate' => $rateOut,
            'csv' => in_array('csv', (array) ($op['x-newsman-output-formats'] ?? []), true),
            'deprecated' => !empty($op['deprecated']),
        ];
    }
}
ksort($operations);

$tagDescriptions = [];
foreach ((array) ($spec['tags'] ?? []) as $tag) {
    $tagDescriptions[(string) $tag['name']] = oneLine((string) ($tag['description'] ?? ''));
}

// ---------------------------------------------------------------------------------------------
// Render.
// ---------------------------------------------------------------------------------------------

/**
 * @param mixed $value
 */
function export($value, int $indent = 0): string
{
    $pad = str_repeat('    ', $indent);
    if (is_array($value)) {
        if ([] === $value) {
            return '[]';
        }
        $isList = array_keys($value) === range(0, count($value) - 1);
        $lines = [];
        foreach ($value as $key => $item) {
            $lines[] = $pad . '    ' . ($isList ? '' : var_export($key, true) . ' => ') . export($item, $indent + 1) . ',';
        }

        return "[\n" . implode("\n", $lines) . "\n" . $pad . ']';
    }
    if (null === $value) {
        return 'null';
    }
    if (is_bool($value)) {
        return $value ? 'true' : 'false';
    }

    return var_export($value, true);
}

/**
 * @return array<int, string>
 */
function wrapComment(string $text, int $width = 100): array
{
    $lines = [];
    foreach (explode("\n", $text) as $paragraph) {
        $paragraph = rtrim($paragraph);
        if ('' === $paragraph) {
            $lines[] = '';

            continue;
        }
        foreach (explode("\n", wordwrap($paragraph, $width, "\n", false)) as $line) {
            $lines[] = $line;
        }
    }

    return $lines;
}

$header = "/*\n * This file is generated from the NewsMAN OpenAPI spec by tools/generate.php.\n * Do not edit it by hand: change the generator and run \"composer generate\".\n */";

$files = [];

// --- resources/operations.php (run time) -------------------------------------------------------
$runtime = [];
foreach ($operations as $id => $op) {
    $types = [];
    $requiredCount = 0;
    foreach ($op['params'] as $name => $param) {
        $types[$name] = implode('|', $param['types']);
        if ($param['required']) {
            ++$requiredCount;
        }
    }
    $runtime[$id] = [$op['http'], $types, $requiredCount];
}
$files['resources/operations.php'] = "<?php\n\n" . $header . "\n\n"
    . "// operation id => [HTTP verb, [parameter => JSON types], number of required parameters (they come first)]\n"
    . 'return ' . export($runtime) . ";\n";

// --- resources/operations-docs.php (CLI, AI tools) ---------------------------------------------
$docs = [];
foreach ($operations as $id => $op) {
    $paramDocs = [];
    foreach ($op['params'] as $name => $param) {
        $entry = ['description' => $param['description']];
        if ($param['hasExample']) {
            $entry['example'] = $param['example'];
        }
        $paramDocs[$name] = $entry;
    }
    $entry = [
        'summary' => $op['summary'],
        'description' => $op['description'] === $op['summary'] ? '' : $op['description'],
        'params' => $paramDocs,
        'returns' => ['types' => implode('|', $op['returnTypes']), 'description' => $op['returnDescription']],
        'errors' => $op['errors'],
    ];
    if ($op['hasResponseExample']) {
        $entry['returns']['example'] = $op['responseExample'];
    }
    if (null !== $op['rate']) {
        $entry['rate_limit'] = $op['rate'];
    }
    if ($op['csv']) {
        $entry['csv'] = true;
    }
    if ($op['deprecated']) {
        $entry['deprecated'] = true;
    }
    $docs[$id] = $entry;
}
$files['resources/operations-docs.php'] = "<?php\n\n" . $header . "\n\n"
    . "// operation id => texts, examples, errors and limits, for the CLI and the AI tools\n"
    . 'return ' . export($docs) . ";\n";

// --- resources/rate-limits.php (client-side rate limiter) --------------------------------------
$seconds = ['second' => 1, 'minute' => 60, 'hour' => 3600, 'day' => 86400];
$defaultRate = $spec['x-newsman-rate-limits']['default'] ?? ['count' => 1000, 'per' => 'minute'];
if (!isset($seconds[(string) $defaultRate['per']])) {
    fwrite(STDERR, "Unknown rate limit period: {$defaultRate['per']}\n");
    exit(2);
}
$rateLimits = [
    'account' => [(int) $defaultRate['count'], $seconds[(string) $defaultRate['per']]],
    'methods' => [],
    'exempt' => [],
];
foreach ($operations as $id => $op) {
    if (null === $op['rate']) {
        continue;
    }
    if (!empty($op['rate']['exempt'])) {
        $rateLimits['exempt'][] = $id;

        continue;
    }
    if (!isset($seconds[$op['rate']['per']])) {
        fwrite(STDERR, "Unknown rate limit period in $id: {$op['rate']['per']}\n");
        exit(2);
    }
    $group = array_values(array_unique(array_merge([$id], array_map('strval', $op['rate']['shared_with']))));
    sort($group);
    $rateLimits['methods'][$id] = [implode(',', $group), $op['rate']['count'], $seconds[$op['rate']['per']]];
}
$files['resources/rate-limits.php'] = "<?php\n\n" . $header . "\n\n"
    . "// 'account' => [calls, seconds] for all methods together;\n"
    . "// 'methods' => operation id => [bucket shared by the listed methods, calls, seconds] (replaces the account limit);\n"
    . "// 'exempt'  => operations that count against no limit\n"
    . 'return ' . export($rateLimits) . ";\n";

// --- src/Api/<Namespace>Api.php ----------------------------------------------------------------
$byNamespace = [];
foreach ($operations as $op) {
    $byNamespace[$op['namespace']][] = $op;
}
ksort($byNamespace);

$reservedParamNames = ['this', 'optionalParams'];

foreach ($byNamespace as $namespace => $ops) {
    $class = ucfirst($namespace) . 'Api';
    $methods = [];
    $methodNames = [];

    foreach ($ops as $op) {
        $variants = [['name' => camel($op['method']), 'csv' => false]];
        if ($op['csv']) {
            $variants[] = ['name' => camel($op['method']) . 'Csv', 'csv' => true];
        }

        foreach ($variants as $variant) {
            $methodName = $variant['name'];
            if (isset($methodNames[strtolower($methodName)]) || 0 === strpos($methodName, '__')) {
                fwrite(STDERR, "Method name clash in $class: $methodName\n");
                exit(2);
            }
            $methodNames[strtolower($methodName)] = true;

            $doc = [];
            $summary = rtrim($op['summary'], '.');
            foreach (wrapComment($summary . ($variant['csv'] ? ', as CSV text.' : '.')) as $line) {
                $doc[] = $line;
            }
            if ('' !== $op['description'] && $op['description'] !== $op['summary']) {
                $doc[] = '';
                foreach (wrapComment($op['description']) as $line) {
                    $doc[] = $line;
                }
            }
            $doc[] = '';
            $doc[] = 'API operation: ' . $op['id'] . ' (' . $op['http'] . ')' . ($variant['csv'] ? ', CSV output' : '');
            if (null !== $op['rate']) {
                if (!empty($op['rate']['exempt'])) {
                    $doc[] = 'Rate limit: not counted against the account limit.';
                } else {
                    $shared = $op['rate']['shared_with'];
                    $doc[] = 'Rate limit: ' . $op['rate']['count'] . ' calls per ' . $op['rate']['per']
                        . ([] === $shared ? '.' : ', shared with ' . implode(', ', $shared) . '.');
                }
            }
            $doc[] = '';

            $args = [];
            $assign = [];
            $optional = [];
            $seenNames = [];
            foreach ($op['params'] as $name => $param) {
                if (!$param['required']) {
                    $optional[$name] = $param;

                    continue;
                }
                $var = camel($name);
                if (1 !== preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $var) || in_array($var, $reservedParamNames, true) || isset($seenNames[$var])) {
                    fwrite(STDERR, "Bad parameter name in {$op['id']}: $name\n");
                    exit(2);
                }
                $seenNames[$var] = true;
                $args[] = '$' . $var;
                $assign[] = '            ' . var_export($name, true) . ' => $' . $var . ',';
                $lines = wrapComment($param['description'], 80);
                $doc[] = '@param ' . phpDocType($param['types']) . ' $' . $var . ('' !== ($lines[0] ?? '') ? ' ' . $lines[0] : '');
                foreach (array_slice($lines, 1) as $line) {
                    $doc[] = '       ' . $line;
                }
            }
            if ([] !== $optional) {
                $shape = [];
                foreach ($optional as $name => $param) {
                    $key = 1 === preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $name) ? $name : var_export($name, true);
                    $shape[] = $key . '?: ' . phpDocType($param['types']);
                }
                $args[] = 'array $optionalParams = []';
                $doc[] = '@param array{' . implode(', ', $shape) . '} $optionalParams Optional parameters:';
                foreach ($optional as $name => $param) {
                    $lines = wrapComment('- ' . $name . ': ' . $param['description'], 86);
                    foreach ($lines as $index => $line) {
                        $doc[] = '       ' . (0 === $index ? '' : '  ') . $line;
                    }
                }
            }
            $doc[] = '';
            if ($variant['csv']) {
                $doc[] = '@return string The CSV text';
            } else {
                $lines = wrapComment($op['returnDescription'], 80);
                $doc[] = '@return ' . phpDocType($op['returnTypes']) . ('' !== ($lines[0] ?? '') ? ' ' . $lines[0] : '');
                foreach (array_slice($lines, 1) as $line) {
                    $doc[] = '        ' . $line;
                }
            }
            $doc[] = '';

            $codes = [];
            foreach ($op['errors'] as $error) {
                if (407 === $error['code']) {
                    continue;
                }
                $codes[$error['code']][] = $error['message'];
            }
            if ([] === $codes) {
                $doc[] = '@throws ApiException When NewsMAN refuses the call';
            } else {
                $doc[] = '@throws ApiException When NewsMAN refuses the call. Codes of this method:';
                foreach ($codes as $code => $messages) {
                    $messages = array_values(array_unique($messages));
                    $text = $code . ': ' . implode(' / ', array_slice($messages, 0, 3)) . (count($messages) > 3 ? ' / ...' : '');
                    foreach (wrapComment($text, 86) as $index => $line) {
                        $doc[] = '       ' . (0 === $index ? '- ' : '  ') . $line;
                    }
                }
            }
            $doc[] = '@throws NewsmanException For every other failure (network, unexpected response, bad input)';
            if ($op['deprecated']) {
                $doc[] = '';
                $doc[] = '@deprecated Marked as deprecated by NewsMAN';
            }

            $code = "    /**\n";
            foreach ($doc as $line) {
                $code .= rtrim('     * ' . $line) . "\n";
            }
            $code .= "     */\n";
            $code .= '    public function ' . $methodName . '(' . implode(', ', $args) . ")\n    {\n";
            $call = $variant['csv'] ? 'callCsv' : 'call';
            if ([] === $assign && [] === $optional) {
                $code .= '        return $this->client->' . $call . '(' . var_export($op['id'], true) . ");\n";
            } elseif ([] === $assign) {
                $code .= '        return $this->client->' . $call . '(' . var_export($op['id'], true) . ", \$optionalParams);\n";
            } else {
                $code .= '        return $this->client->' . $call . '(' . var_export($op['id'], true) . ", [\n"
                    . implode("\n", $assign) . "\n        ]" . ([] === $optional ? '' : ' + $optionalParams') . ");\n";
            }
            $code .= "    }\n";
            $methods[] = $code;
        }
    }

    $classDoc = $tagDescriptions[$namespace] ?? '';
    $files['src/Api/' . $class . '.php'] = "<?php\n\n" . $header . "\n\ndeclare(strict_types=1);\n\nnamespace Newsman\\Sdk\\Api;\n\n"
        . "use Newsman\\Sdk\\Client;\nuse Newsman\\Sdk\\Exception\\ApiException;\nuse Newsman\\Sdk\\Exception\\NewsmanException;\n\n"
        . "/**\n * The \"$namespace\" namespace of the NewsMAN API" . ('' !== $classDoc ? ': ' . lcfirst(rtrim($classDoc, '.')) : '') . ".\n"
        . " *\n * Reached through \$client->$namespace().\n */\n"
        . "final class $class\n{\n    private Client \$client;\n\n    public function __construct(Client \$client)\n    {\n        \$this->client = \$client;\n    }\n\n"
        . implode("\n", $methods) . "}\n";
}

// --- src/Api/ApiAccessors.php ------------------------------------------------------------------
$accessors = '';
foreach (array_keys($byNamespace) as $namespace) {
    $class = ucfirst($namespace) . 'Api';
    $classDoc = $tagDescriptions[$namespace] ?? '';
    $accessors .= "    /**\n     * " . ('' !== $classDoc ? $classDoc : "The \"$namespace\" namespace.") . "\n     */\n"
        . "    public function $namespace(): $class\n    {\n"
        . "        \$api = \$this->apis['$namespace'] ?? null;\n"
        . "        if (!\$api instanceof $class) {\n"
        . "            \$api = new $class(\$this);\n"
        . "            \$this->apis['$namespace'] = \$api;\n"
        . "        }\n\n"
        . "        return \$api;\n    }\n\n";
}
$files['src/Api/ApiAccessors.php'] = "<?php\n\n" . $header . "\n\ndeclare(strict_types=1);\n\nnamespace Newsman\\Sdk\\Api;\n\n"
    . "/**\n * One accessor per API namespace. Used by Newsman\\Sdk\\Client.\n */\ntrait ApiAccessors\n{\n"
    . "    /** @var array<string, object> */\n    private array \$apis = [];\n\n"
    . rtrim($accessors) . "\n}\n";

// ---------------------------------------------------------------------------------------------
// Report signature changes against the registry already on disk, then write.
// ---------------------------------------------------------------------------------------------

$previousFile = $root . '/resources/operations.php';
if (is_file($previousFile)) {
    $previous = require $previousFile;
    if (is_array($previous)) {
        foreach ($previous as $id => $old) {
            if (!isset($runtime[$id])) {
                echo "REMOVED    $id\n";

                continue;
            }
            $oldRequired = array_slice(array_keys($old[1]), 0, $old[2]);
            $newRequired = array_slice(array_keys($runtime[$id][1]), 0, $runtime[$id][2]);
            if ($oldRequired !== $newRequired) {
                echo "SIGNATURE  $id: (" . implode(', ', $oldRequired) . ') -> (' . implode(', ', $newRequired) . ")\n";
            }
            if ($old[0] !== $runtime[$id][0]) {
                echo "VERB       $id: {$old[0]} -> {$runtime[$id][0]}\n";
            }
        }
        foreach (array_keys($runtime) as $id) {
            if (!isset($previous[$id])) {
                echo "ADDED      $id\n";
            }
        }
    }
}

$changed = 0;
if (!$check) {
    foreach (glob($root . '/src/Api/*Api.php') ?: [] as $existing) {
        $relative = 'src/Api/' . basename($existing);
        if (!isset($files[$relative])) {
            unlink($existing);
            echo "deleted    $relative\n";
            ++$changed;
        }
    }
}
foreach ($files as $relative => $content) {
    $target = $root . '/' . $relative;
    $current = is_file($target) ? (string) file_get_contents($target) : null;
    if ($check) {
        if ($current !== $content) {
            echo "would change $relative\n";
            ++$changed;
        }

        continue;
    }
    if (!is_dir(dirname($target))) {
        mkdir(dirname($target), 0775, true);
    }
    if ($current !== $content) {
        file_put_contents($target, $content);
        ++$changed;
    }
}

echo count($operations) . ' operations in ' . count($byNamespace) . ' namespaces; '
    . $changed . ($check ? ' file(s) would change' : ' file(s) written') . "\n";

exit($check && $changed > 0 ? 1 : 0);
