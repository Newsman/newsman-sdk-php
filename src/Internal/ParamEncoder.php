<?php

declare(strict_types=1);

namespace Newsman\Sdk\Internal;

use Newsman\Sdk\Exception\InvalidArgumentException;

/**
 * Turns the parameters of a call into what goes on the wire.
 *
 * NewsMAN passes every top-level scalar parameter through a JSON decode step, whatever the
 * channel: the text "1e3" arrives as the number 1000 and the text "null" as null. For a parameter
 * the API types as text only, a value that would be changed that way is sent JSON-encoded once
 * more, so that the decode step gives back the original text.
 *
 * @internal
 */
final class ParamEncoder
{
    /** Parameters NewsMAN does not pass through the JSON decode step. */
    private const EXEMPT = ['ip', 'telephone', 'phone'];

    private const JSON_FLAGS = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR;

    private function __construct() {}

    /**
     * @param array<string, mixed>  $params
     * @param array<string, string> $types  Parameter name => JSON types joined by "|", from the registry
     *
     * @return array<string, mixed>
     */
    public static function protect(array $params, array $types): array
    {
        foreach ($params as $name => $value) {
            if (!is_string($value) || '' === $value) {
                continue;
            }
            $type = $types[$name] ?? '';
            if ('string' !== $type && 'null|string' !== $type) {
                continue;
            }
            if (in_array($name, self::EXEMPT, true)) {
                continue;
            }
            if ('prop_value' === $name && in_array($params['prop_name'] ?? null, self::EXEMPT, true)) {
                continue;
            }
            if (self::isJsonText($value)) {
                $params[$name] = self::json($value);
            }
        }

        return $params;
    }

    /**
     * @param array<string, mixed> $params
     */
    public static function toJsonBody(array $params): string
    {
        return self::json([] === $params ? new \stdClass() : $params);
    }

    /**
     * @param array<string, mixed> $params
     */
    public static function toQueryString(array $params): string
    {
        $pairs = [];
        foreach ($params as $name => $value) {
            if (null === $value) {
                $text = 'null';
            } elseif (is_bool($value)) {
                $text = $value ? 'true' : 'false';
            } elseif (is_string($value)) {
                if (1 !== preg_match('//u', $value)) {
                    throw new InvalidArgumentException(
                        sprintf('The parameter %s cannot be sent: it is not valid UTF-8.', $name)
                    );
                }
                $text = $value;
            } else {
                // Numbers, and the structured values NewsMAN wants JSON-encoded in the query string.
                $text = self::json($value);
            }
            $pairs[] = rawurlencode($name) . '=' . rawurlencode($text);
        }

        return implode('&', $pairs);
    }

    private static function isJsonText(string $value): bool
    {
        json_decode($value);

        return JSON_ERROR_NONE === json_last_error();
    }

    /**
     * @param mixed $value
     */
    private static function json($value): string
    {
        try {
            return json_encode($value, self::JSON_FLAGS);
        } catch (\JsonException $exception) {
            throw new InvalidArgumentException(
                sprintf('The parameters cannot be encoded as JSON: %s.', $exception->getMessage()),
                0,
                $exception
            );
        }
    }
}
