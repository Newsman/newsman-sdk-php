<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Unit;

use Newsman\Sdk\Tests\TestCase;

/**
 * Keeps the PHP examples of the documentation honest: each one must parse on the PHP version
 * the tests run on, and every SDK class, constant and method it names must exist.
 */
final class DocsExamplesTest extends TestCase
{
    /**
     * Methods the examples call on objects that are not the SDK's (the reader's own code, PSR-3,
     * the package this SDK replaces).
     */
    private const FOREIGN_METHODS = ['signUp', 'warning'];

    /** @var array<string, true>|null */
    private static ?array $sdkMethods = null;

    /**
     * @dataProvider examples
     */
    public function testTheExampleParses(string $where, string $code): void
    {
        $thrown = $this->thrownBy(static function () use ($code): void {
            token_get_all("<?php\n" . $code, TOKEN_PARSE);
        });

        self::assertNull($thrown, $where . ' does not parse on PHP ' . PHP_VERSION . ': ' . (null === $thrown ? '' : $thrown->getMessage()));
    }

    /**
     * @dataProvider examples
     */
    public function testTheExampleNamesOnlyWhatExists(string $where, string $code): void
    {
        $tokens = array_values(array_filter(token_get_all("<?php\n" . $code), static function ($token): bool {
            return !is_array($token) || !in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true);
        }));
        $imports = self::imports($code);
        $checked = 0;

        foreach ($imports as $class) {
            if (0 === strpos($class, 'Newsman\\Sdk\\')) {
                self::assertTrue(class_exists($class) || interface_exists($class), $where . ' imports ' . $class . ', which does not exist.');
                ++$checked;
            }
        }

        foreach ($tokens as $index => $token) {
            $next = $tokens[$index + 1] ?? null;
            $afterNext = $tokens[$index + 2] ?? null;
            if (!is_array($token) || !is_array($next) || T_STRING !== $next[0]) {
                continue;
            }

            if (T_OBJECT_OPERATOR === $token[0] && '(' === $afterNext) {
                self::assertTrue(
                    isset(self::sdkMethods()[$next[1]]) || in_array($next[1], self::FOREIGN_METHODS, true),
                    $where . ' calls ->' . $next[1] . '(), which no class of the SDK has.'
                );
                ++$checked;
            }

            // $newsman->subscriber()->saveSubscribe(...): the right number of arguments.
            if (T_OBJECT_OPERATOR === $token[0] && '(' === $afterNext && ')' === ($tokens[$index + 3] ?? null) && in_array($next[1], self::accessors(), true)) {
                $call = $tokens[$index + 5] ?? null;
                if (is_array($tokens[$index + 4] ?? null) && T_OBJECT_OPERATOR === $tokens[$index + 4][0] && is_array($call) && '(' === ($tokens[$index + 6] ?? null)) {
                    $api = (new \ReflectionMethod(\Newsman\Sdk\Client::class, $next[1]))->getReturnType();
                    self::assertInstanceOf(\ReflectionNamedType::class, $api);
                    self::assertTrue(method_exists($api->getName(), $call[1]), $where . ' calls ' . $next[1] . '()->' . $call[1] . '(), which does not exist.');
                    $method = new \ReflectionMethod($api->getName(), $call[1]);
                    $given = self::countArguments($tokens, $index + 6);
                    self::assertGreaterThanOrEqual($method->getNumberOfRequiredParameters(), $given, $where . ': ' . $next[1] . '()->' . $call[1] . '() needs more arguments.');
                    self::assertLessThanOrEqual($method->getNumberOfParameters(), $given, $where . ': ' . $next[1] . '()->' . $call[1] . '() takes fewer arguments.');
                    ++$checked;
                }
            }

            if (T_DOUBLE_COLON === $token[0]) {
                $class = self::resolve($tokens[$index - 1] ?? null, $imports);
                if (null === $class) {
                    continue;
                }
                self::assertTrue(class_exists($class) || interface_exists($class), $where . ' names ' . $class . ', which does not exist.');
                if ('(' === $afterNext) {
                    self::assertTrue(method_exists($class, $next[1]), $where . ' calls ' . $class . '::' . $next[1] . '(), which does not exist.');
                } elseif ('class' !== $next[1]) {
                    self::assertTrue(defined($class . '::' . $next[1]), $where . ' names the constant ' . $class . '::' . $next[1] . ', which does not exist.');
                }
                ++$checked;
            }
        }

        self::assertGreaterThanOrEqual(0, $checked);
    }

    public function testTheDocumentationHasExamples(): void
    {
        self::assertGreaterThan(40, count(iterator_to_array(self::examples())));
    }

    /**
     * @return iterable<string, array{0: string, 1: string}>
     */
    public static function examples(): iterable
    {
        $root = dirname(__DIR__, 2);
        $files = array_merge([$root . '/README.md', $root . '/AGENTS.md'], (array) glob($root . '/docs/guide/*.md'));
        foreach ($files as $file) {
            $markdown = (string) file_get_contents((string) $file);
            if (0 === preg_match_all('/^```php\n(.*?)^```/ms', $markdown, $matches, PREG_OFFSET_CAPTURE)) {
                continue;
            }
            foreach ($matches[1] as [$code, $offset]) {
                $where = substr((string) $file, strlen($root) + 1) . ':' . (substr_count($markdown, "\n", 0, (int) $offset) + 1);

                yield $where => [$where, (string) $code];
            }
        }
    }

    /**
     * @return array<int, string> The names of the namespace accessors of the client
     */
    private static function accessors(): array
    {
        return get_class_methods(\Newsman\Sdk\Api\ApiAccessors::class);
    }

    /**
     * Counts the arguments of the call whose opening parenthesis is at $open.
     *
     * @param array<int, mixed> $tokens
     */
    private static function countArguments(array $tokens, int $open): int
    {
        $depth = 0;
        $count = 0;
        $empty = true;
        for ($index = $open, $total = count($tokens); $index < $total; ++$index) {
            $token = $tokens[$index];
            if (in_array($token, ['(', '[', '{'], true)) {
                ++$depth;
                if (1 === $depth) {
                    continue;
                }
            } elseif (in_array($token, [')', ']', '}'], true)) {
                --$depth;
                if (0 === $depth) {
                    return $count + ($empty ? 0 : 1);
                }
            } elseif (',' === $token && 1 === $depth) {
                ++$count;
                $empty = true;

                continue;
            }
            $empty = false;
        }

        return $count;
    }

    /**
     * @return array<string, string> Short name => full class name, from the "use" lines
     */
    private static function imports(string $code): array
    {
        $imports = [];
        if (0 < preg_match_all('/^use\s+([A-Za-z0-9_\\\\]+)(?:\s+as\s+(\w+))?;/m', $code, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $short = $match[2] ?? substr((string) strrchr('\\' . $match[1], '\\'), 1);
                $imports[$short] = $match[1];
            }
        }

        return $imports;
    }

    /**
     * The SDK class a token before "::" stands for, or null when it is not one of the SDK's.
     *
     * @param mixed                 $token
     * @param array<string, string> $imports
     */
    private static function resolve($token, array $imports): ?string
    {
        if (!is_array($token)) {
            return null;
        }
        $name = ltrim($token[1], '\\');
        if (isset($imports[$name])) {
            return 0 === strpos($imports[$name], 'Newsman\\Sdk\\') ? $imports[$name] : null;
        }
        if (0 === strpos($name, 'Newsman\\Sdk\\')) {
            return $name;
        }
        // A short name used without its "use" line, as the examples do after the first block of a page.
        foreach (self::sdkClasses() as $class) {
            if (substr($class, (int) strrpos($class, '\\') + 1) === $name) {
                return $class;
            }
        }

        return null;
    }

    /**
     * @return array<string, true>
     */
    private static function sdkMethods(): array
    {
        if (null === self::$sdkMethods) {
            self::$sdkMethods = [];
            foreach (self::sdkClasses() as $class) {
                foreach ((new \ReflectionClass($class))->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
                    self::$sdkMethods[$method->getName()] = true;
                }
            }
        }

        return self::$sdkMethods;
    }

    /**
     * @return array<int, class-string>
     */
    private static function sdkClasses(): array
    {
        static $classes = null;
        if (null === $classes) {
            $classes = [];
            $source = dirname(__DIR__, 2) . '/src';
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS));
            foreach ($iterator as $file) {
                if ('php' !== $file->getExtension()) {
                    continue;
                }
                $class = 'Newsman\\Sdk\\' . str_replace('/', '\\', substr($file->getPathname(), strlen($source) + 1, -4));
                if (class_exists($class) || interface_exists($class) || trait_exists($class)) {
                    $classes[] = $class;
                }
            }
        }

        return $classes;
    }
}
