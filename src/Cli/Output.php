<?php

declare(strict_types=1);

namespace Newsman\Sdk\Cli;

/**
 * Writes the results to the standard output and the messages to the standard error.
 */
final class Output
{
    /** @var resource */
    private $stdout;

    /** @var resource */
    private $stderr;

    private bool $quiet = false;

    /**
     * @param resource $stdout
     * @param resource $stderr
     */
    public function __construct($stdout, $stderr)
    {
        $this->stdout = $stdout;
        $this->stderr = $stderr;
    }

    /**
     * @return resource
     */
    public function getStdout()
    {
        return $this->stdout;
    }

    public function setQuiet(bool $quiet): void
    {
        $this->quiet = $quiet;
    }

    /**
     * Writes a result.
     */
    public function write(string $text): void
    {
        @fwrite($this->stdout, $text);
    }

    public function line(string $text = ''): void
    {
        @fwrite($this->stdout, $text . "\n");
    }

    /**
     * Writes a note for the person at the keyboard. Left out with --quiet.
     */
    public function note(string $text): void
    {
        if (!$this->quiet) {
            @fwrite($this->stderr, $text . "\n");
        }
    }

    public function error(string $text): void
    {
        @fwrite($this->stderr, $text . "\n");
    }

    /**
     * @param mixed $value
     */
    public function json($value, bool $compact = false): void
    {
        $this->line(self::encode($value, $compact));
    }

    /**
     * @param mixed $value
     */
    public static function encode($value, bool $compact = false): string
    {
        $flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_PARTIAL_OUTPUT_ON_ERROR;
        $json = json_encode($value, $compact ? $flags : $flags | JSON_PRETTY_PRINT);

        return false === $json ? 'null' : $json;
    }

    /**
     * Writes rows as an aligned table.
     *
     * @param array<int, string>             $headers
     * @param array<int, array<int, string>> $rows
     */
    public function table(array $headers, array $rows): void
    {
        $widths = [];
        foreach (array_merge([$headers], $rows) as $row) {
            foreach (array_values($row) as $column => $cell) {
                $widths[$column] = max($widths[$column] ?? 0, self::width($cell));
            }
        }
        $last = count($headers) - 1;
        foreach (array_merge([$headers], $rows) as $row) {
            $line = '';
            foreach (array_values($row) as $column => $cell) {
                $line .= $column === $last ? $cell : $cell . str_repeat(' ', $widths[$column] - self::width($cell) + 2);
            }
            $this->line(rtrim($line));
        }
    }

    /**
     * Makes a value of an API answer safe to print on a terminal, on one line.
     *
     * @param mixed $value
     */
    public static function cell($value): string
    {
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        if (null === $value) {
            return '';
        }
        $text = is_scalar($value) ? (string) $value : self::encode($value, true);

        return (string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', $text);
    }

    private static function width(string $text): int
    {
        return function_exists('mb_strwidth') ? mb_strwidth($text, 'UTF-8') : strlen($text);
    }
}
