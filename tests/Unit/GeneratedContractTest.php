<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Unit;

use Newsman\Sdk\Client;
use Newsman\Sdk\Config;
use Newsman\Sdk\Operations;
use Newsman\Sdk\Testing\MockTransport;
use Newsman\Sdk\Tests\TestCase;

/**
 * Calls every generated method once and compares what goes on the wire with the registry:
 * the HTTP method, the URL, the parameter names and their order.
 */
final class GeneratedContractTest extends TestCase
{
    /** @var array<string, array{0: string, 1: string}>|null operation => [accessor, method] */
    private static ?array $methods = null;

    /** @var array<int, array{0: string, 1: string, 2: string}>|null [accessor, method, operation] of the CSV variants */
    private static ?array $csvMethods = null;

    public function testEveryOperationHasExactlyOneGeneratedMethod(): void
    {
        self::scan();
        $operations = Operations::ids();
        $generated = array_keys((array) self::$methods);
        sort($operations);
        sort($generated);

        self::assertSame($operations, $generated);
        self::assertCount(212, $generated);
    }

    public function testEveryNamespaceHasAnAccessorOnTheClient(): void
    {
        [$client] = $this->mockClient();
        foreach (Operations::namespaces() as $namespace) {
            self::assertTrue(method_exists($client, self::accessor($namespace)), 'No accessor for the namespace ' . $namespace);
        }
    }

    /**
     * @dataProvider operations
     */
    public function testTheGeneratedMethodSendsWhatTheRegistryDescribes(string $operation): void
    {
        self::scan();
        self::assertArrayHasKey($operation, (array) self::$methods);
        [$accessor, $method] = ((array) self::$methods)[$operation];
        [$client, $transport] = $this->mockClient();
        $transport->queueResult(['ok' => true]);

        $required = Operations::requiredParams($operation);
        $optional = array_values(array_diff(array_keys(Operations::paramTypes($operation)), $required));
        $reflection = new \ReflectionMethod($client->{$accessor}(), $method);

        $arguments = [];
        $expected = [];
        foreach ($reflection->getParameters() as $position => $parameter) {
            if ('optionalParams' === $parameter->getName()) {
                self::assertNotSame([], $optional, $operation . ' takes optional parameters the registry does not list.');
                $arguments[] = [$optional[0] => 'optional-value'];
                $expected[$optional[0]] = 'optional-value';

                continue;
            }
            self::assertArrayHasKey($position, $required, $operation . ' has more positional parameters than the registry has required ones.');
            self::assertSame(self::camel($required[$position]), $parameter->getName());
            self::assertFalse($parameter->isOptional(), $operation . ': a required parameter has a default value.');
            $arguments[] = 'value-' . $position;
            $expected[$required[$position]] = 'value-' . $position;
        }
        if ([] !== $optional) {
            self::assertTrue($reflection->getNumberOfParameters() === count($required) + 1, $operation . ' has optional parameters but no $optionalParams argument.');
        } else {
            self::assertSame(count($required), $reflection->getNumberOfParameters());
        }

        $result = $reflection->invokeArgs($client->{$accessor}(), $arguments);

        self::assertSame(['ok' => true], $result);
        self::assertCount(1, $transport->getRequests());
        $request = $transport->getLastRequest();
        self::assertNotNull($request);
        self::assertSame(Operations::httpMethod($operation), $request->getMethod());
        [$namespace, $name] = explode('.', $operation, 2);
        self::assertSame('https://api.newsman.app/v2/' . $namespace . '/' . $name, strtok($request->getUrl(), '?'));
        self::assertSame($expected, self::sentParams($request->getMethod(), $request->getUrl(), $request->getBody()));
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function operations(): iterable
    {
        foreach (Operations::ids() as $operation) {
            yield $operation => [$operation];
        }
    }

    public function testTheCsvVariantsAskForCsv(): void
    {
        self::scan();
        self::assertNotSame([], self::$csvMethods);

        foreach ((array) self::$csvMethods as [$accessor, $method, $operation]) {
            [$client, $transport] = $this->mockClient();
            $transport->queueResponse(new \Newsman\Sdk\Http\Response(200, ['content-type' => 'text/csv'], "a,b\n1,2\n"));
            $reflection = new \ReflectionMethod($client->{$accessor}(), $method);
            $arguments = [];
            foreach ($reflection->getParameters() as $position => $parameter) {
                $arguments[] = 'optionalParams' === $parameter->getName() ? [] : 'value-' . $position;
            }

            $csv = $reflection->invokeArgs($client->{$accessor}(), $arguments);

            self::assertSame("a,b\n1,2\n", $csv, $accessor . '()->' . $method . '()');
            $request = $transport->getLastRequest();
            self::assertNotNull($request);
            [$namespace, $name] = explode('.', $operation, 2);
            self::assertStringStartsWith('https://api.newsman.app/v2/' . $namespace . '/' . $name . '.csv', $request->getUrl(), $accessor . '()->' . $method . '()');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function sentParams(string $method, string $url, string $body): array
    {
        if ('GET' === $method) {
            $params = [];
            parse_str((string) parse_url($url, PHP_URL_QUERY), $params);

            /** @var array<string, mixed> */
            return $params;
        }
        $params = json_decode($body, true);

        /** @var array<string, mixed> */
        return is_array($params) ? $params : [];
    }

    private static function scan(): void
    {
        if (null !== self::$methods) {
            return;
        }
        self::$methods = [];
        self::$csvMethods = [];
        $client = new Client(Config::fromToken(self::TOKEN), new MockTransport());
        foreach (Operations::namespaces() as $namespace) {
            $accessor = self::accessor($namespace);
            $class = new \ReflectionClass($client->{$accessor}());
            $source = (array) file((string) $class->getFileName());
            foreach ($class->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
                if ($method->isConstructor() || $method->getDeclaringClass()->getName() !== $class->getName()) {
                    continue;
                }
                $body = implode('', array_slice($source, $method->getStartLine() - 1, $method->getEndLine() - $method->getStartLine() + 1));
                self::assertSame(1, preg_match('/->(call|callCsv)\(\s*\'([A-Za-z0-9_]+\.[A-Za-z0-9_]+)\'/', $body, $match), $class->getShortName() . '::' . $method->getName() . ' calls no operation.');
                if ('callCsv' === $match[1]) {
                    self::$csvMethods[] = [$accessor, $method->getName(), $match[2]];

                    continue;
                }
                self::assertArrayNotHasKey($match[2], self::$methods, 'Two methods call ' . $match[2]);
                self::assertSame($namespace, explode('.', $match[2])[0], $class->getShortName() . '::' . $method->getName() . ' calls another namespace.');
                self::$methods[$match[2]] = [$accessor, $method->getName()];
            }
        }
    }

    private static function accessor(string $namespace): string
    {
        return self::camel($namespace);
    }

    private static function camel(string $name): string
    {
        $parts = preg_split('/[_\-\s]+/', $name) ?: [$name];
        $out = (string) array_shift($parts);
        foreach ($parts as $part) {
            $out .= ucfirst($part);
        }

        return $out;
    }
}
