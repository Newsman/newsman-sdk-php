<?php

declare(strict_types=1);

namespace Newsman\Sdk\Cli;

/**
 * The parsed command line: the command, its arguments and its options.
 *
 * An option is "--name=value" or "--name value". The options listed in FLAGS take no value.
 * In option names "-" and "_" are the same, so "--list-id" and "--list_id" both work.
 */
final class Input
{
    /**
     * Options that never take a value.
     */
    public const FLAGS = [
        'help', 'version', 'json', 'compact', 'jsonl', 'csv', 'all', 'yes', 'read-only', 'dry-run',
        'quiet', 'force', 'no-retry', 'wait', 'double-opt-in', 'names', 'read', 'write', 'allow-writes',
        'make-default',
    ];

    private const SHORT = ['h' => 'help', 'V' => 'version', 'y' => 'yes', 'q' => 'quiet', 'p' => 'param'];

    /** @var array<int, string> */
    private array $arguments = [];

    /** @var array<int, array{0: string, 1: string|null, 2: string}> key (dashes), value (null for a flag), name as typed */
    private array $options = [];

    /** @var array<int, bool> */
    private array $used = [];

    /**
     * @param array<int, string> $argv The command line without the program name
     *
     * @throws UsageException When an option that needs a value has none
     */
    public function __construct(array $argv)
    {
        $argv = array_values($argv);
        $count = count($argv);
        for ($i = 0; $i < $count; ++$i) {
            $arg = $argv[$i];

            if ('--' === $arg) {
                foreach (array_slice($argv, $i + 1) as $rest) {
                    $this->arguments[] = $rest;
                }
                break;
            }

            if (0 === strpos($arg, '--') && strlen($arg) > 2) {
                $name = (string) substr($arg, 2);
                $value = null;
                $equals = strpos($name, '=');
                if (false !== $equals) {
                    $value = (string) substr($name, $equals + 1);
                    $name = (string) substr($name, 0, $equals);
                }
            } elseif (1 === preg_match('/^-([A-Za-z])(=(.*))?$/Ds', $arg, $match) && isset(self::SHORT[$match[1]])) {
                $name = self::SHORT[$match[1]];
                $value = isset($match[2]) ? ($match[3] ?? '') : null;
            } else {
                $this->arguments[] = $arg;
                continue;
            }

            $key = str_replace('_', '-', $name);
            if (in_array($key, self::FLAGS, true)) {
                if (null !== $value && !in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true)) {
                    if (in_array(strtolower($value), ['0', 'false', 'no', 'off', ''], true)) {
                        continue;
                    }

                    throw new UsageException(sprintf('The option --%s takes no value.', $name));
                }
                $this->options[] = [$key, null, $name];
                continue;
            }

            if (null === $value) {
                if ($i + 1 >= $count) {
                    throw new UsageException(sprintf('The option --%s needs a value: --%s=VALUE.', $name, $name));
                }
                $next = $argv[$i + 1];
                // "--firstname --dry-run": the value was forgotten. Taking the next option as the
                // value would drop a safety flag (--dry-run, --read-only) without a word.
                if (0 === strpos($next, '--') || (1 === preg_match('/^-([A-Za-z])(=.*)?$/Ds', $next, $short) && isset(self::SHORT[$short[1]]))) {
                    throw new UsageException(sprintf(
                        'The option --%s needs a value, and "%s" follows it. Write --%s=VALUE (this form also takes a value that starts with a dash).',
                        $name,
                        $next,
                        $name
                    ));
                }
                $value = $argv[++$i];
            }
            $this->options[] = [$key, $value, $name];
        }
    }

    public function getCommand(): ?string
    {
        return $this->arguments[0] ?? null;
    }

    /**
     * The argument at a position after the command: 0 is the first one.
     */
    public function argument(int $position): ?string
    {
        return $this->arguments[$position + 1] ?? null;
    }

    public function countArguments(): int
    {
        return max(0, count($this->arguments) - 1);
    }

    public function flag(string $name): bool
    {
        $found = false;
        foreach ($this->options as $index => $option) {
            if ($option[0] === $name && null === $option[1]) {
                $this->used[$index] = true;
                $found = true;
            }
        }

        return $found;
    }

    /**
     * The value of an option; the last one when it was given several times.
     */
    public function value(string $name): ?string
    {
        $values = $this->values($name);

        return [] === $values ? null : $values[count($values) - 1];
    }

    /**
     * @return array<int, string> Every value of an option that may be repeated
     */
    public function values(string $name): array
    {
        $values = [];
        foreach ($this->options as $index => $option) {
            if ($option[0] === $name && null !== $option[1]) {
                $this->used[$index] = true;
                $values[] = $option[1];
            }
        }

        return $values;
    }

    /**
     * The options no command asked about so far: name as typed => value.
     *
     * @return array<int, array{0: string, 1: string}>
     */
    public function remaining(): array
    {
        $rest = [];
        foreach ($this->options as $index => $option) {
            if (!isset($this->used[$index])) {
                $rest[] = [$option[2], $option[1] ?? 'true'];
            }
        }

        return $rest;
    }

    /**
     * @throws UsageException When an option was given that the command does not know
     */
    public function rejectRemaining(): void
    {
        $rest = $this->remaining();
        if ([] !== $rest) {
            throw new UsageException(sprintf('Unknown option --%s. Run "newsman help %s".', $rest[0][0], (string) $this->getCommand()));
        }
    }
}
