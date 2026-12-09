<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Unit;

use Newsman\Sdk\Exception as E;
use Newsman\Sdk\Http\Response;
use Newsman\Sdk\Tests\TestCase;

final class ClientErrorsTest extends TestCase
{
    /**
     * @return array<string, array{0: int, 1: string, 2: class-string}>
     */
    public static function errorEnvelopes(): array
    {
        $cases = [
            [15, 'Api usage limit exceeded. Max 100 calls / minute allowed.', E\RateLimitException::class],
            [21, 'Invalid Authorization header. Use: ...', E\AuthenticationException::class],
            [403, 'Invalid API Key', E\AuthenticationException::class],
            [403, 'API method list.all not allowed for this key', E\AccessDeniedException::class],
            [403, 'No headers provided in csv data', E\ApiException::class],
            [404, 'Unknown namespace', E\UnknownOperationException::class],
            [404, 'Unknown method', E\UnknownOperationException::class],
            [404, 'No email header provided in csv data', E\ApiException::class],
            [407, 'Missing required param list_id', E\MissingParameterException::class],
            [500, 'Internal ERROR', E\ServerException::class],
            [501, 'No such user found.', E\AuthenticationException::class],
            [501, 'Subject key present in props but value is empty', E\ApiException::class],
            [122, 'Invalid IP received acme', E\ApiException::class],
        ];
        $named = [];
        foreach ($cases as $case) {
            $named["$case[0] $case[1]"] = $case;
        }

        return $named;
    }

    /**
     * @dataProvider errorEnvelopes
     */
    public function testAnErrorEnvelopeBecomesTheMatchingException(int $code, string $message, string $class): void
    {
        [$client, $transport] = $this->mockClient();
        $transport->queueError($code, $message);

        $error = $this->thrownBy(function () use ($client) {
            $client->call('list.count', ['list_id' => 1]);
        });

        $this->assertNotNull($error);
        $this->assertSame($class, get_class($error));
        $this->assertSame($code, $error->getErrorCode());
        $this->assertSame($message, $error->getMessage());
        $this->assertSame('list.count', $error->getOperation());
        $this->assertSame(400, $error->getHttpStatus());
        $this->assertInstanceOf(E\NewsmanException::class, $error);
    }

    public function testAMissingParameterExceptionNamesTheParameter(): void
    {
        [$client, $transport] = $this->mockClient();
        $transport->queueError(407, 'Missing required param list_id');

        $error = $this->thrownBy(function () use ($client) {
            $client->call('list.count');
        });

        $this->assertInstanceOf(E\MissingParameterException::class, $error);
        $this->assertSame('list_id', $error->getParameter());
    }

    public function testAPlainNotFoundPageIsAnInvalidResponse(): void
    {
        [$client, $transport] = $this->mockClient();
        $transport->queueResponse(new Response(404, [], '<html>Not Found</html>'));

        $error = $this->thrownBy(function () use ($client) {
            $client->call('list.count');
        });

        $this->assertInstanceOf(E\InvalidResponseException::class, $error);
        $this->assertSame(404, $error->getHttpStatus());
        $this->assertSame('<html>Not Found</html>', $error->getBodyExcerpt());
    }

    public function testAJsonAnswerWithANon200StatusIsAnInvalidResponse(): void
    {
        [$client, $transport] = $this->mockClient();
        $transport->queueResponse(new Response(502, [], '{"x":1}'));

        $error = $this->thrownBy(function () use ($client) {
            $client->call('list.count');
        });

        $this->assertInstanceOf(E\InvalidResponseException::class, $error);
    }

    public function testATransportFailureIsATransportException(): void
    {
        [$client, $transport] = $this->mockClient();
        $transport->queueTransportFailure('timeout');

        $error = $this->thrownBy(function () use ($client) {
            $client->call('list.all');
        });

        $this->assertInstanceOf(E\TransportException::class, $error);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function badOperations(): array
    {
        $operations = ['list', 'list.', '.all', 'list/all', 'List.all', 'list.all.json', '../x.y', 'list.al l', "list.all\n"];

        return array_combine($operations, array_map(static function (string $operation): array {
            return [$operation];
        }, $operations));
    }

    /**
     * @dataProvider badOperations
     */
    public function testABadOperationNameIsRefusedAndNothingIsSent(string $operation): void
    {
        [$client, $transport] = $this->mockClient();

        $error = $this->thrownBy(function () use ($client, $operation) {
            $client->call($operation);
        });

        $this->assertInstanceOf(E\InvalidArgumentException::class, $error);
        $this->assertCount(0, $transport->getRequests());
    }

    public function testAListOfParametersIsRefusedAndNothingIsSent(): void
    {
        [$client, $transport] = $this->mockClient();

        $error = $this->thrownBy(function () use ($client) {
            $client->call('list.all', ['a', 'b']);
        });

        $this->assertInstanceOf(E\InvalidArgumentException::class, $error);
        $this->assertCount(0, $transport->getRequests());
    }

    public function testInvalidUtf8IsRefusedInAGetRequestAndNothingIsSent(): void
    {
        [$client, $transport] = $this->mockClient();

        $error = $this->thrownBy(function () use ($client) {
            $client->call('list.all', ['a' => "\xB1\x31"]);
        });

        $this->assertInstanceOf(E\InvalidArgumentException::class, $error);
        $this->assertCount(0, $transport->getRequests());
    }

    public function testInvalidUtf8IsRefusedInAPostRequestAndNothingIsSent(): void
    {
        [$client, $transport] = $this->mockClient();

        $error = $this->thrownBy(function () use ($client) {
            $client->call('subscriber.saveSubscribe', ['a' => "\xB1\x31"]);
        });

        $this->assertInstanceOf(E\InvalidArgumentException::class, $error);
        $this->assertCount(0, $transport->getRequests());
    }
}
