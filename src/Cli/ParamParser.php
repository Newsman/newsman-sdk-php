<?php

declare(strict_types=1);

namespace Newsman\Sdk\Cli;

use Newsman\Sdk\Operations;

/**
 * Turns the values typed on the command line into the parameters of an API operation, using the
 * parameter types of the operation registry.
 *
 * A value is given as "name=value". Two suffixes on the name say how to read the value:
 * "name:json=VALUE" takes it as JSON, exactly (the way to send null, a number as text or a
 * nested structure), and "name:file=PATH" takes the content of a file as text.
 */
final class ParamParser
{
    private function __construct() {}

    /**
     * @param array<int, array{0: string, 1: string}> $pairs Name (with an optional suffix) and value, as typed
     * @param array<string, mixed>                    $base  Parameters given as a whole (--data); the pairs win
     * @param array<int, string>                      $notNeeded Required parameters that may be left out here (the paging ones, with --all)
     *
     * @return array<string, mixed>
     *
     * @throws UsageException When a parameter is unknown, missing or has a value of the wrong kind
     */
    public static function build(string $operation, array $pairs, array $base = [], array $notNeeded = []): array
    {
        $known = Operations::has($operation);
        $types = Operations::paramTypes($operation);
        $params = $base;

        foreach ($pairs as $pair) {
            [$name, $mode] = self::splitName($pair[0]);
            if ($known && !isset($types[$name])) {
                $underscored = str_replace('-', '_', $name);
                if (!isset($types[$underscored])) {
                    throw new UsageException(self::unknownParameter($operation, $name, array_keys($types)));
                }
                $name = $underscored;
            }

            if ('json' === $mode) {
                $params[$name] = self::json($pair[1], $name);
            } elseif ('file' === $mode) {
                $params[$name] = self::file($pair[1], $name);
            } else {
                $params[$name] = isset($types[$name]) ? self::convert($pair[1], $types[$name], $name) : $pair[1];
            }
        }

        if (!$known) {
            return $params;
        }

        foreach (array_keys($params) as $name) {
            if (!isset($types[$name])) {
                throw new UsageException(self::unknownParameter($operation, (string) $name, array_keys($types)));
            }
        }

        // A required parameter that may be null is sent as null when it is not given.
        $missing = [];
        foreach (Operations::requiredParams($operation) as $name) {
            if (array_key_exists($name, $params) || in_array($name, $notNeeded, true)) {
                continue;
            }
            if (in_array('null', explode('|', $types[$name]), true)) {
                $params[$name] = null;
            } else {
                $missing[] = '--' . $name;
            }
        }
        if ([] !== $missing) {
            throw new UsageException(sprintf(
                '%s needs %s. Run "newsman describe %s".',
                $operation,
                implode(', ', $missing),
                $operation
            ));
        }

        return $params;
    }

    /**
     * Reads the value of --data: a JSON object, "@path" for a file that holds one, or "-" for the
     * standard input.
     *
     * @param resource $stdin
     *
     * @return array<string, mixed>
     */
    public static function data(string $value, $stdin): array
    {
        if ('-' === $value) {
            $json = stream_get_contents($stdin);
        } elseif ('' !== $value && '@' === $value[0]) {
            $json = self::file(substr($value, 1), 'data');
        } else {
            $json = $value;
        }

        $decoded = json_decode(false === $json ? '' : $json, true);
        if (!is_array($decoded) || ([] !== $decoded && array_keys($decoded) === range(0, count($decoded) - 1))) {
            throw new UsageException('--data must be a JSON object: {"name": value, ...}.');
        }

        $params = [];
        foreach ($decoded as $name => $item) {
            $params[(string) $name] = $item;
        }

        return $params;
    }

    /**
     * @return mixed
     */
    private static function convert(string $value, string $typeList, string $name)
    {
        $types = explode('|', $typeList);

        if (in_array('integer', $types, true) && 1 === preg_match('/^-?(0|[1-9]\d{0,17})$/D', $value)) {
            return (int) $value;
        }
        if (in_array('number', $types, true) && is_numeric($value)) {
            return (float) $value;
        }
        if (in_array('boolean', $types, true) && in_array(strtolower($value), ['true', 'false'], true)) {
            return 'true' === strtolower($value);
        }
        if ((in_array('array', $types, true) || in_array('object', $types, true)) && '' !== $value && ('[' === $value[0] || '{' === $value[0])) {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                return $decoded;
            }
            if (!in_array('string', $types, true)) {
                throw new UsageException(sprintf('--%s is not valid JSON: %s.', $name, json_last_error_msg()));
            }
        }
        if (in_array('string', $types, true)) {
            return $value;
        }
        if (in_array('null', $types, true) && ('' === $value || 'null' === strtolower($value))) {
            return null;
        }

        throw new UsageException(sprintf(
            '--%s takes %s; "%s" is not one. A list or an object is written as JSON, for example --%s=\'[1, 2]\'.',
            $name,
            str_replace('|', ' or ', $typeList),
            strlen($value) > 40 ? substr($value, 0, 40) . '...' : $value,
            $name
        ));
    }

    /**
     * @return array{0: string, 1: string} The parameter name and the mode: "", "json" or "file"
     */
    private static function splitName(string $name): array
    {
        if (1 === preg_match('/^(.+):(json|file)$/D', $name, $match)) {
            return [$match[1], $match[2]];
        }

        return [$name, ''];
    }

    /**
     * @return mixed
     */
    private static function json(string $value, string $name)
    {
        $decoded = json_decode($value, true);
        if (null === $decoded && JSON_ERROR_NONE !== json_last_error()) {
            throw new UsageException(sprintf('--%s:json is not valid JSON: %s.', $name, json_last_error_msg()));
        }

        return $decoded;
    }

    private static function file(string $path, string $name): string
    {
        $content = is_file($path) && is_readable($path) ? file_get_contents($path) : false;
        if (false === $content) {
            throw new UsageException(sprintf('The file %s given for %s cannot be read.', $path, $name));
        }

        return $content;
    }

    /**
     * @param array<int, string> $names
     */
    private static function unknownParameter(string $operation, string $name, array $names): string
    {
        $closest = self::closest($name, $names);

        return sprintf(
            '%s has no parameter "%s".%s Its parameters: %s.',
            $operation,
            $name,
            null === $closest ? '' : sprintf(' Did you mean "%s"?', $closest),
            [] === $names ? 'none' : implode(', ', $names)
        );
    }

    /**
     * The candidate closest to a mistyped word, when one is close enough.
     *
     * @param array<int, string> $candidates
     */
    public static function closest(string $word, array $candidates): ?string
    {
        $best = null;
        $bestDistance = max(2, (int) floor(strlen($word) / 3)) + 1;
        foreach ($candidates as $candidate) {
            if (strlen($candidate) > 255 || strlen($word) > 255) {
                continue;
            }
            $distance = levenshtein(strtolower($word), strtolower($candidate));
            if ($distance < $bestDistance) {
                $best = $candidate;
                $bestDistance = $distance;
            }
        }

        return $best;
    }
}
