<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Unit;

use Newsman\Sdk\Client;
use Newsman\Sdk\Mcp\Server;
use Newsman\Sdk\Operations;
use Newsman\Sdk\Testing\MockTransport;
use Newsman\Sdk\Tests\TestCase;

final class McpServerTest extends TestCase
{
    /** @var Client */
    private $client;

    /** @var MockTransport */
    private $transport;

    /** @var Server */
    private $readOnly;

    /** @var Server */
    private $writable;

    protected function setUp(): void
    {
        [$this->client, $this->transport] = $this->mockClient();
        $this->readOnly = new Server($this->client);
        $this->writable = new Server($this->client, true);
    }

    public function testInitializeAnswersWithTheRequestedProtocolVersionAndServerInfo(): void
    {
        $answer = $this->rpc($this->readOnly, 'initialize', ['protocolVersion' => '2025-03-26', 'capabilities' => (object) [], 'clientInfo' => ['name' => 't', 'version' => '1']]);

        $this->assertSame('2.0', $answer['jsonrpc']);
        $this->assertSame(1, $answer['id']);
        $this->assertSame('2025-03-26', $answer['result']['protocolVersion']);
        $this->assertSame('newsman', $answer['result']['serverInfo']['name']);
        $this->assertArrayHasKey('tools', $answer['result']['capabilities']);
    }

    public function testInitializeOfAReadOnlyServerSaysSo(): void
    {
        $answer = $this->rpc($this->readOnly, 'initialize', ['protocolVersion' => '2025-03-26']);

        $this->assertStringContainsString('read-only', $answer['result']['instructions']);
    }

    public function testInitializeOfAWritableServerAsksForConfirmationAndFallsBackToAKnownVersion(): void
    {
        $answer = $this->rpc($this->writable, 'initialize', ['protocolVersion' => '1999-01-01']);

        $this->assertSame(Server::PROTOCOL_VERSIONS[0], $answer['result']['protocolVersion']);
        $this->assertStringContainsString('confirm', $answer['result']['instructions']);
    }

    public function testANotificationGetsNoAnswer(): void
    {
        $this->assertNull($this->readOnly->handle('{"jsonrpc":"2.0","method":"notifications/initialized"}'));
    }

    public function testAPingIsAnsweredWithAnEmptyResultAndTheSameId(): void
    {
        $this->assertSame('{"jsonrpc":"2.0","id":"a","result":{}}', $this->readOnly->handle('{"jsonrpc":"2.0","id":"a","method":"ping"}'));
    }

    public function testInvalidJsonIsAParseError(): void
    {
        $this->assertSame(-32700, json_decode((string) $this->readOnly->handle('not json'), true)['error']['code']);
    }

    public function testAnUnknownMethodIsMethodNotFound(): void
    {
        $this->assertSame(-32601, $this->rpc($this->readOnly, 'nope')['error']['code']);
    }

    public function testARequestWithoutAMethodIsAnInvalidRequest(): void
    {
        $this->assertSame(-32600, json_decode((string) $this->readOnly->handle('{"id":1}'), true)['error']['code']);
    }

    public function testAnUnknownNotificationGetsNoAnswer(): void
    {
        $this->assertNull($this->readOnly->handle('{"jsonrpc":"2.0","method":"nope"}'));
    }

    public function testCallingAnUnknownToolIsInvalidParams(): void
    {
        $this->assertSame(-32602, $this->rpc($this->readOnly, 'tools/call', ['name' => 'nope'])['error']['code']);
    }

    public function testAReadOnlyServerOffersThreeTools(): void
    {
        $tools = $this->rpc($this->readOnly, 'tools/list')['result']['tools'];

        $this->assertSame(['newsman_list_operations', 'newsman_describe_operation', 'newsman_read'], array_column($tools, 'name'));
    }

    public function testAWritableServerOffersTheWriteToolToo(): void
    {
        $tools = $this->rpc($this->writable, 'tools/list')['result']['tools'];

        $this->assertSame(['newsman_list_operations', 'newsman_describe_operation', 'newsman_read', 'newsman_write'], array_column($tools, 'name'));
    }

    public function testTheToolsAreAnnotatedAndHaveInputSchemas(): void
    {
        $readOnlyTools = $this->rpc($this->readOnly, 'tools/list')['result']['tools'];
        $writableTools = $this->rpc($this->writable, 'tools/list')['result']['tools'];

        $this->assertTrue($readOnlyTools[2]['annotations']['readOnlyHint']);
        $this->assertTrue($writableTools[3]['annotations']['destructiveHint']);
        $this->assertSame(['operation'], $readOnlyTools[2]['inputSchema']['required']);
        $this->assertSame('object', $readOnlyTools[0]['inputSchema']['type']);
    }

    public function testAToolWithoutPropertiesHasAnObjectInTheJsonNotAnArray(): void
    {
        $this->assertStringContainsString('"params":{"type":"object"', (string) $this->readOnly->handle('{"jsonrpc":"2.0","id":1,"method":"tools/list"}'));
    }

    public function testListOperationsCanListANamespace(): void
    {
        [$isError, $list] = $this->tool($this->readOnly, 'newsman_list_operations', ['namespace' => 'webhook']);

        $this->assertFalse($isError);
        $this->assertSame(3, $list['count']);
        $this->assertSame(['operation' => 'webhook.getListWebhook', 'effect' => 'read', 'summary' => 'Returns a hash array with the webhook settings of a list'], $list['operations'][0]);
    }

    public function testListOperationsCanFilterByEffectAndSearchText(): void
    {
        [$isError, $list] = $this->tool($this->readOnly, 'newsman_list_operations', ['effect' => 'send', 'search' => 'sms']);

        $this->assertFalse($isError);
        $this->assertContains('sms.sendone', array_column($list['operations'], 'operation'));
    }

    public function testListOperationsOfAnUnknownNamespaceIsAToolError(): void
    {
        [$isError] = $this->tool($this->readOnly, 'newsman_list_operations', ['namespace' => 'nope']);

        $this->assertTrue($isError);
    }

    public function testDescribeOperationOfADeleteOperationSaysItNeedsConfirmation(): void
    {
        [$isError, $description] = $this->tool($this->readOnly, 'newsman_describe_operation', ['operation' => 'subscriber.saveUnsubscribe']);

        $this->assertFalse($isError);
        $this->assertSame('delete', $description['effect']);
        $this->assertTrue($description['needs_confirm']);
        $this->assertStringContainsString('read-only', $description['call_with']);
        $this->assertTrue($description['params']['ip']['required']);
    }

    public function testDescribeOperationOfAPagedReadOperationPointsToTheReadTool(): void
    {
        [, $description] = $this->tool($this->writable, 'newsman_describe_operation', ['operation' => 'subscriber.search']);

        $this->assertSame('newsman_read', $description['call_with']);
        $this->assertTrue($description['paged']);
    }

    public function testDescribeOperationOfAMistypedOperationGetsASuggestion(): void
    {
        [$isError, $description] = $this->tool($this->readOnly, 'newsman_describe_operation', ['operation' => 'subscriber.saveUnsubscrib']);

        $this->assertTrue($isError);
        $this->assertStringContainsString('Did you mean "subscriber.saveUnsubscribe"', $description['error']);
    }

    public function testReadCallsAReadOperationAndReturnsTheResult(): void
    {
        $this->transport->queueResult(['email' => 'a@x.ro']);

        [$isError, $result] = $this->tool($this->readOnly, 'newsman_read', ['operation' => 'subscriber.getByEmail', 'params' => ['list_id' => 5, 'email' => 'a@x.ro']]);

        $this->assertFalse($isError);
        $this->assertSame(['email' => 'a@x.ro'], $result);
        $this->assertSame('GET', $this->transport->getLastRequest()->getMethod());
        $this->assertStringContainsString('list_id=5', $this->transport->getLastRequest()->getUrl());
    }

    public function testReadRefusesAWriteOperationWithoutCallingTheApi(): void
    {
        [$isError, $result] = $this->tool($this->readOnly, 'newsman_read', ['operation' => 'subscriber.saveSubscribe', 'params' => []]);

        $this->assertTrue($isError);
        $this->assertStringContainsString('read-only', $result['error']);
        $this->assertCount(0, $this->transport->getRequests());
    }

    public function testReadRefusesMissingRequiredParameters(): void
    {
        [$isError] = $this->tool($this->readOnly, 'newsman_read', ['operation' => 'subscriber.getByEmail', 'params' => ['list_id' => 5]]);

        $this->assertTrue($isError);
        $this->assertCount(0, $this->transport->getRequests());
    }

    public function testReadRefusesUnknownParametersAndNamesTheValidOnes(): void
    {
        [$isError, $result] = $this->tool($this->readOnly, 'newsman_read', ['operation' => 'subscriber.getByEmail', 'params' => ['list_id' => 5, 'emial' => 'x']]);

        $this->assertTrue($isError);
        $this->assertStringContainsString('list_id, email', $result['error']);
        $this->assertCount(0, $this->transport->getRequests());
    }

    public function testReadRefusesTheAllOptionOnAnOperationThatIsNotPaged(): void
    {
        [$isError] = $this->tool($this->readOnly, 'newsman_read', ['operation' => 'list.all', 'all' => true]);

        $this->assertTrue($isError);
        $this->assertCount(0, $this->transport->getRequests());
    }

    public function testReadRefusesParametersThatAreNotAnObject(): void
    {
        [$isError] = $this->tool($this->readOnly, 'newsman_read', ['operation' => 'list.all', 'params' => 'x']);

        $this->assertTrue($isError);
        $this->assertCount(0, $this->transport->getRequests());
    }

    public function testReadRefusesACallWithoutAnOperation(): void
    {
        [$isError] = $this->tool($this->readOnly, 'newsman_read', []);

        $this->assertTrue($isError);
        $this->assertCount(0, $this->transport->getRequests());
    }

    public function testTheWriteToolDoesNotExistOnAReadOnlyServer(): void
    {
        $answer = $this->rpc($this->readOnly, 'tools/call', ['name' => 'newsman_write', 'arguments' => ['operation' => 'segment.delete', 'params' => ['segment_id' => 1], 'confirm' => true]]);

        $this->assertSame(-32602, $answer['error']['code']);
        $this->assertCount(0, $this->transport->getRequests());
    }

    public function testALongResultListIsCutAndSaysHowManyItemsItHad(): void
    {
        $this->transport->queueResult(range(1, 150));

        [$isError, $result] = $this->tool($this->readOnly, 'newsman_read', ['operation' => 'list.all', 'max_items' => 3]);

        $this->assertFalse($isError);
        $this->assertSame([1, 2, 3], $result['items']);
        $this->assertSame(150, $result['in_answer']);
    }

    public function testAListTooLargeForOneResultIsCutBySizeAndStillSaysHowManyItemsItHad(): void
    {
        $rows = [];
        for ($index = 0; $index < 900; ++$index) {
            $rows[] = ['abonat_id' => $index, 'email' => str_repeat('a', 180) . '@example.org'];
        }
        $this->transport->queueResult($rows);

        [$isError, $result] = $this->tool($this->readOnly, 'newsman_read', ['operation' => 'list.all', 'max_items' => 1000]);

        $this->assertFalse($isError);
        $this->assertSame(900, $result['in_answer']);
        $this->assertSame(count($result['items']), $result['returned']);
        $this->assertGreaterThan(100, $result['returned']);
        $this->assertLessThan(900, $result['returned']);
        $this->assertLessThanOrEqual(60000, strlen((string) json_encode($result['items'])));
        $this->assertStringContainsString('cut to fit', $result['note']);
        $this->assertSame(0, $result['items'][0]['abonat_id']);
    }

    public function testOneHugeItemIsStillReturned(): void
    {
        $this->transport->queueResult([['html' => str_repeat('x', 70000)], ['html' => 'small']]);

        [$isError, $result] = $this->tool($this->readOnly, 'newsman_read', ['operation' => 'list.all']);

        $this->assertFalse($isError);
        $this->assertSame(1, $result['returned']);
        $this->assertSame(2, $result['in_answer']);
    }

    public function testAShortListIsReturnedAsItIs(): void
    {
        $this->transport->queueResult([['list_id' => 1], ['list_id' => 2]]);

        [$isError, $result] = $this->tool($this->readOnly, 'newsman_read', ['operation' => 'list.all']);

        $this->assertFalse($isError);
        $this->assertSame([['list_id' => 1], ['list_id' => 2]], $result);
    }

    public function testAPagedReadTooLargeForOneResultIsCutBySizeAndSaysMoreIsAvailable(): void
    {
        $rows = [];
        for ($index = 0; $index < 500; ++$index) {
            $rows[] = ['abonat_id' => $index, 'email' => str_repeat('a', 180) . '@example.org'];
        }
        $this->transport->queueResult($rows);

        [$isError, $result] = $this->tool($this->readOnly, 'newsman_read', ['operation' => 'subscriber.search', 'params' => ['list_id' => 5, 'keywords' => 'x', 'status' => 'subscribed'], 'all' => true, 'max_items' => 500]);

        $this->assertFalse($isError);
        $this->assertLessThan(500, $result['returned']);
        $this->assertTrue($result['more_available']);
        $this->assertStringContainsString('cut to fit', $result['note']);
    }

    public function testAPagedReadStopsAtTheItemLimitAndSaysMoreIsAvailable(): void
    {
        $this->transport->queueResult([['abonat_id' => 1], ['abonat_id' => 2], ['abonat_id' => 3]]);

        [$isError, $result] = $this->tool($this->readOnly, 'newsman_read', ['operation' => 'subscriber.search', 'params' => ['list_id' => 5, 'keywords' => 'x', 'status' => 'subscribed'], 'all' => true, 'max_items' => 2]);

        $this->assertFalse($isError);
        $this->assertCount(2, $result['items']);
        $this->assertTrue($result['more_available']);
    }

    public function testAPagedReadAsksForOneItemMoreThanTheLimit(): void
    {
        $this->transport->queueResult([['abonat_id' => 1], ['abonat_id' => 2], ['abonat_id' => 3]]);

        $this->tool($this->readOnly, 'newsman_read', ['operation' => 'subscriber.search', 'params' => ['list_id' => 5, 'keywords' => 'x', 'status' => 'subscribed'], 'all' => true, 'max_items' => 2]);

        $this->assertStringContainsString('limit=3', $this->transport->getLastRequest()->getUrl());
    }

    public function testAnApiErrorIsReportedAsAToolError(): void
    {
        $this->transport->queueError(121, 'Could not load subscriber');

        [$isError, $result] = $this->tool($this->readOnly, 'newsman_read', ['operation' => 'subscriber.getByEmail', 'params' => ['list_id' => 5, 'email' => 'a@x.ro']]);

        $this->assertTrue($isError);
        $this->assertSame(['error' => 'Could not load subscriber', 'code' => 121, 'operation' => 'subscriber.getByEmail'], $result);
    }

    public function testWriteWithoutConfirmIsRefusedAndExplainsHowToConfirm(): void
    {
        [$isError, $result] = $this->tool($this->writable, 'newsman_write', ['operation' => 'subscriber.saveUnsubscribe', 'params' => ['list_id' => 5, 'email' => 'a@x.ro', 'ip' => '1.2.3.4']]);

        $this->assertTrue($isError);
        $this->assertStringContainsString('"confirm": true', $result['error']);
        $this->assertCount(0, $this->transport->getRequests());
    }

    public function testAWriteDryRunSendsNothingAndShowsWhatWouldBeSent(): void
    {
        [$isError, $result] = $this->tool($this->writable, 'newsman_write', ['operation' => 'subscriber.saveUnsubscribe', 'params' => ['list_id' => 5, 'email' => 'a@x.ro', 'ip' => '1.2.3.4'], 'dry_run' => true]);

        $this->assertFalse($isError);
        $this->assertTrue($result['dry_run']);
        $this->assertFalse($result['sent']);
        $this->assertTrue($result['needs_confirm']);
        $this->assertSame('a@x.ro', $result['params']['email']);
        $this->assertCount(0, $this->transport->getRequests());
    }

    public function testWriteRefusesAReadOperation(): void
    {
        [$isError] = $this->tool($this->writable, 'newsman_write', ['operation' => 'list.all']);

        $this->assertTrue($isError);
        $this->assertCount(0, $this->transport->getRequests());
    }

    public function testWriteRefusesAConfirmThatIsNotTheBooleanTrue(): void
    {
        [$isError] = $this->tool($this->writable, 'newsman_write', ['operation' => 'sms.sendone', 'params' => ['list_id' => 5, 'text' => 'Hi', 'to' => '0723'], 'confirm' => 'yes']);

        $this->assertTrue($isError);
        $this->assertCount(0, $this->transport->getRequests());
    }

    public function testAConfirmedDeleteOperationIsSent(): void
    {
        $this->transport->queueResult(true);

        [$isError, $result] = $this->tool($this->writable, 'newsman_write', ['operation' => 'subscriber.saveUnsubscribe', 'params' => ['list_id' => 5, 'email' => 'a@x.ro', 'ip' => '1.2.3.4'], 'confirm' => true]);

        $this->assertFalse($isError);
        $this->assertSame(['operation' => 'subscriber.saveUnsubscribe', 'result' => true], $result);
        $this->assertCount(1, $this->transport->getRequests());
    }

    public function testAWriteOperationNeedsNoConfirmationAndFillsInTheOptionalParameters(): void
    {
        $this->transport->queueResult(65002);

        [$isError, $result] = $this->tool($this->writable, 'newsman_write', ['operation' => 'subscriber.saveSubscribe', 'params' => ['list_id' => 5, 'email' => 'a@x.ro', 'ip' => '1.2.3.4']]);

        $this->assertFalse($isError);
        $this->assertSame(65002, $result['result']);
        $this->assertSame(['list_id' => 5, 'email' => 'a@x.ro', 'ip' => '1.2.3.4', 'firstname' => null, 'lastname' => null, 'props' => null], $this->transport->getLastParams());
        $this->assertCount(1, $this->transport->getRequests());
    }

    public function testAnAllowlistHidesOtherOperationsFromTheList(): void
    {
        $server = new Server($this->client, true, ['subscriber.*', 'list.all', ' ']);

        [, $list] = $this->tool($server, 'newsman_list_operations', []);

        $expected = array_filter(Operations::ids(), function ($id) {
            return 0 === strpos($id, 'subscriber.') || 'list.all' === $id;
        });
        $this->assertSame(count($expected), $list['count']);
    }

    public function testAnAllowlistRefusesAWriteOutsideIt(): void
    {
        $server = new Server($this->client, true, ['subscriber.*', 'list.all', ' ']);

        [$isError] = $this->tool($server, 'newsman_write', ['operation' => 'segment.delete', 'params' => ['segment_id' => 1], 'confirm' => true]);

        $this->assertTrue($isError);
        $this->assertCount(0, $this->transport->getRequests());
    }

    public function testAnAllowlistRefusesAReadOutsideIt(): void
    {
        $server = new Server($this->client, true, ['subscriber.*', 'list.all', ' ']);

        [$isError] = $this->tool($server, 'newsman_read', ['operation' => 'list.count', 'params' => ['list_id' => 1]]);

        $this->assertTrue($isError);
        $this->assertCount(0, $this->transport->getRequests());
    }

    public function testTheServerServesAStreamOfMessagesLineByLine(): void
    {
        $in = fopen('php://memory', 'w+');
        $out = fopen('php://memory', 'w+');
        fwrite($in, "{\"jsonrpc\":\"2.0\",\"id\":1,\"method\":\"ping\"}\n\n{\"jsonrpc\":\"2.0\",\"method\":\"notifications/initialized\"}\n{\"jsonrpc\":\"2.0\",\"id\":2,\"method\":\"tools/list\"}\n");
        rewind($in);

        $this->assertTrue($this->readOnly->run($in, $out));

        rewind($out);
        $lines = explode("\n", trim((string) stream_get_contents($out)));
        $this->assertCount(2, $lines);
        $this->assertSame(2, json_decode($lines[1], true)['id']);
    }

    /**
     * @param array<string, mixed> $params
     * @param mixed                $id
     *
     * @return array<string, mixed>|null
     */
    private function rpc(Server $server, string $method, array $params = [], $id = 1): ?array
    {
        $answer = $server->handle((string) json_encode(['jsonrpc' => '2.0', 'id' => $id, 'method' => $method, 'params' => (object) $params]));

        return null === $answer ? null : json_decode($answer, true);
    }

    /**
     * @param array<string, mixed> $arguments
     *
     * @return array{0: bool, 1: mixed} whether the answer is a tool error, and the decoded answer
     */
    private function tool(Server $server, string $name, array $arguments): array
    {
        $answer = $this->rpc($server, 'tools/call', ['name' => $name, 'arguments' => (object) $arguments]);
        $this->assertArrayHasKey('result', (array) $answer, 'The tool call got a protocol error.');
        $result = $answer['result'];

        return [!empty($result['isError']), json_decode($result['content'][0]['text'], true)];
    }

    public function testDescribingAnOperationGivesTheNotesFromPractice(): void
    {
        [$isError, $result] = $this->tool($this->readOnly, 'newsman_describe_operation', ['operation' => 'subscriber.saveSubscribe']);

        $this->assertFalse($isError);
        $this->assertStringContainsString('0.0.0.0', implode(' ', $result['notes']));

        [, $plain] = $this->tool($this->readOnly, 'newsman_describe_operation', ['operation' => 'list.all']);
        $this->assertSame([], $plain['notes']);
    }

    public function testTheInstructionsPointAtListAllOnlyWhenItIsOffered(): void
    {
        $all = $this->rpc($this->readOnly, 'initialize', ['protocolVersion' => '2025-06-18']);
        $this->assertStringContainsString('"list.all"}', $all['result']['instructions']);
        $this->assertStringNotContainsString('only a part of the API', $all['result']['instructions']);

        $narrow = new Server($this->client, false, ['subscriber.*']);
        $some = $this->rpc($narrow, 'initialize', ['protocolVersion' => '2025-06-18']);
        $this->assertStringContainsString('ask the user for it', $some['result']['instructions']);
        $this->assertStringContainsString('only a part of the API', $some['result']['instructions']);
    }

    /**
     * @dataProvider flagsThatAreNotBooleans
     *
     * @param mixed $value
     */
    public function testAWriteWithAFlagThatIsNotABooleanSendsNothing(string $flag, $value): void
    {
        [$isError, $result] = $this->tool($this->writable, 'newsman_write', [
            'operation' => 'subscriber.saveSubscribe',
            'params' => ['list_id' => 5, 'email' => 'a@x.ro', 'firstname' => null, 'lastname' => null, 'ip' => '1.2.3.4', 'props' => null],
            $flag => $value,
        ]);

        $this->assertTrue($isError);
        $this->assertStringContainsString('"' . $flag . '" must be the JSON value true or false', $result['error']);
        $this->assertCount(0, $this->transport->getRequests());
    }

    /**
     * @return array<string, array{0: string, 1: mixed}>
     */
    public static function flagsThatAreNotBooleans(): array
    {
        return [
            'dry_run as text' => ['dry_run', 'true'],
            'dry_run as a number' => ['dry_run', 1],
            'dry_run as null' => ['dry_run', null],
            'confirm as text' => ['confirm', 'true'],
            'confirm as a number' => ['confirm', 1],
        ];
    }

    public function testAPagedReadNeverAsksForLessThanTheSmallestPageTheOperationTakes(): void
    {
        $this->transport->queueResult([['timestamp' => 30], ['timestamp' => 20], ['timestamp' => 10]]);

        [$isError, $result] = $this->tool($this->readOnly, 'newsman_read', ['operation' => 'transactional.accountHistory', 'params' => ['list_id' => 5], 'all' => true, 'max_items' => 2]);

        $this->assertFalse($isError);
        $this->assertCount(2, $result['items']);
        $this->assertTrue($result['more_available']);
        $this->assertStringContainsString('count=50', $this->transport->getLastRequest()->getUrl());
    }
}
