<?php

declare(strict_types=1);

namespace Newsman\Sdk\Model;

/**
 * Base of the small read-only objects that wrap an API answer.
 *
 * The API returns plain arrays and the SDK methods hand them over unchanged. A model is an
 * optional, typed view over such an array: build it with fromArray(), and reach any field the
 * model has no method for with get() or toArray().
 */
abstract class Model
{
    /** @var array<string, mixed> */
    protected array $data;

    /**
     * @param array<string, mixed> $data
     */
    final protected function __construct(array $data)
    {
        $this->data = $data;
    }

    /**
     * @param mixed $data One item of an API answer
     *
     * @return static
     */
    public static function fromArray($data): self
    {
        $clean = [];
        if (is_array($data)) {
            foreach ($data as $key => $value) {
                $clean[(string) $key] = $value;
            }
        }

        return new static($clean);
    }

    /**
     * @param mixed $items An API answer that is a list of items
     *
     * @return array<int, static>
     */
    public static function listFromArray($items): array
    {
        $models = [];
        if (is_array($items)) {
            foreach ($items as $item) {
                $models[] = static::fromArray($item);
            }
        }

        return $models;
    }

    /**
     * @param mixed $default
     *
     * @return mixed The raw value of a field, or the default when the answer does not have it
     */
    public function get(string $field, $default = null)
    {
        return array_key_exists($field, $this->data) ? $this->data[$field] : $default;
    }

    /**
     * @return array<string, mixed> The answer as NewsMAN returned it
     */
    public function toArray(): array
    {
        return $this->data;
    }

    protected function string(string $field): string
    {
        $value = $this->data[$field] ?? '';

        return is_scalar($value) ? (string) $value : '';
    }

    protected function int(string $field): int
    {
        $value = $this->data[$field] ?? 0;

        return is_numeric($value) ? (int) $value : 0;
    }

    /**
     * A field that is a list or a map; an empty array when the answer has something else.
     *
     * @return array<int|string, mixed>
     */
    protected function arr(string $field): array
    {
        $value = $this->data[$field] ?? [];

        return is_array($value) ? $value : [];
    }

    /**
     * The first of the fields that the answer has, as text.
     *
     * @param array<int, string> $fields
     */
    protected function firstString(array $fields): string
    {
        foreach ($fields as $field) {
            if (isset($this->data[$field]) && is_scalar($this->data[$field]) && '' !== (string) $this->data[$field]) {
                return (string) $this->data[$field];
            }
        }

        return '';
    }
}
