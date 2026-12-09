<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Unit;

use Newsman\Sdk\Cli\ExitCode;
use Newsman\Sdk\Testing\MockTransport;

final class CliApiCommandTest extends CliTestCase
{
    public function testAReadOperationPrintsTheResult(): void
    {
        $transport = (new MockTransport())->queueResult(['email' => 'a@x.ro', 'status' => 'subscribed']);

        [$exit, $out] = $this->cli(['api', 'subscriber.getByEmail', '--list-id=5', '--email', 'a@x.ro', '--compact'], $transport);

        $this->assertSame(0, $exit);
        $this->assertSame('{"email":"a@x.ro","status":"subscribed"}', trim($out));
    }

    public function testAReadOperationIsSentAsAGetRequestWithTheParametersInTheUrl(): void
    {
        $transport = (new MockTransport())->queueResult([]);

        $this->cli(['api', 'subscriber.getByEmail', '--list-id=5', '--email', 'a@x.ro', '--compact'], $transport);

        $this->assertSame('GET', $transport->getLastRequest()->getMethod());
        $this->assertSame('/subscriber/getByEmail?list_id=5&email=a%40x.ro', substr($transport->getLastRequest()->getUrl(), -47));
    }

    public function testTheRequestCarriesTheTokenAndAnAgentNamingTheCommandLineTool(): void
    {
        $transport = (new MockTransport())->queueResult([]);

        $this->cli(['api', 'list.all'], $transport);

        $this->assertSame('Bearer 7-abc', $transport->getLastRequest()->getHeader('Authorization'));
        $this->assertStringContainsString('cli', (string) $transport->getLastRequest()->getHeader('User-Agent'));
    }

    public function testAWriteOperationTakesTypedValuesAndFiles(): void
    {
        $transport = (new MockTransport())->queueResult(65002);
        file_put_contents($this->dir . '/name.txt', "From a file\n");

        [$exit, $out] = $this->cli(['api', 'subscriber.saveSubscribe', '--list_id=abc', '--email=a@x.ro', '--ip=1.2.3.4', '--props={"city":"Cluj","n":"1e3"}', '--lastname:file=' . $this->dir . '/name.txt', '-p', 'firstname:json=null'], $transport);

        $this->assertSame(0, $exit);
        $this->assertSame('65002', trim($out));
        $this->assertSame(
            ['firstname' => null, 'list_id' => 'abc', 'email' => 'a@x.ro', 'ip' => '1.2.3.4', 'props' => ['city' => 'Cluj', 'n' => '1e3'], 'lastname' => "From a file\n"],
            $transport->getLastParams()
        );
    }

    public function testParametersCanComeFromTheStandardInputAndOptionsOverrideThem(): void
    {
        $transport = (new MockTransport())->queueResult(true);

        [$exit] = $this->cli(['api', 'subscriber.update', '--data=-', '--firstname=Ana'], $transport, '{"subscriber_id": 9, "email": "a@x.ro", "firstname": "X", "lastname": "1e3"}');

        $this->assertSame(0, $exit);
        $this->assertSame(9, $transport->getLastParams()['subscriber_id']);
        $this->assertSame('Ana', $transport->getLastParams()['firstname']);
        $this->assertSame('"1e3"', $transport->getLastParams()['lastname']);
    }

    /**
     * @dataProvider usageErrors
     *
     * @param array<int, string> $argv
     */
    public function testBadArgumentsAreAUsageErrorAndNothingIsSent(string $name, array $argv): void
    {
        [$exit, , , $transport] = $this->cli($argv);

        $this->assertSame(ExitCode::USAGE, $exit, $name);
        $this->assertCount(0, $transport->getRequests(), $name);
    }

    /**
     * @return array<string, array{0: string, 1: array<int, string>}>
     */
    public static function usageErrors(): array
    {
        return [
            'missing required' => ['missing required', ['api', 'subscriber.getByEmail', '--list_id=5']],
            'unknown parameter' => ['unknown parameter', ['api', 'subscriber.getByEmail', '--list_id=5', '--emial=a@x.ro']],
            'wrong kind of value' => ['wrong kind of value', ['api', 'subscriber.saveSubscribe', '--list_id=5', '--email=a@x.ro', '--ip=1.2.3.4', '--props=notjson']],
            'bad json' => ['bad json', ['api', 'subscriber.getByEmail', '--list_id=5', '--email:json={oops']],
            'data not an object' => ['data not an object', ['api', 'list.all', '--data=[1,2]']],
            'not paged' => ['not paged', ['api', 'list.all', '--all']],
            'extra argument' => ['extra argument', ['api', 'list.all', 'extra']],
            'bad number' => ['bad number', ['api', 'subscriber.search', '--page-size=0']],
        ];
    }

    public function testAllPagesAreFollowedUpToTheItemLimitAndPrintedAsJsonLines(): void
    {
        $transport = (new MockTransport())
            ->queueResult([['abonat_id' => 1], ['abonat_id' => 2]])
            ->queueResult([['abonat_id' => 3], ['abonat_id' => 4]])
            ->queueResult([['abonat_id' => 5]]);

        [$exit, $out] = $this->cli(['api', 'subscriber.search', '--list_id=5', '--keywords=x', '--status=subscribed', '--all', '--jsonl', '--page-size=2', '--max-items=3'], $transport);

        $this->assertSame(0, $exit);
        $this->assertSame("{\"abonat_id\":1}\n{\"abonat_id\":2}\n{\"abonat_id\":3}\n", $out);
    }

    public function testThePagingParametersAreNotAskedForWithAllAlsoWhereTheApiRequiresThem(): void
    {
        $transport = (new MockTransport())->queueResult([['code' => 'A']]);

        [$exit, $out] = $this->cli(['api', 'coupons.getCouponCodes', '--list_id=1', '--coupon_id=c1', '--filter:json=[]', '--all', '--compact'], $transport);

        $this->assertSame(0, $exit);
        $this->assertSame("[{\"code\":\"A\"}]\n", $out);

        [$exit, , $err] = $this->cli(['api', 'coupons.getCouponCodes', '--list_id=1', '--coupon_id=c1', '--filter:json=[]']);

        $this->assertSame(ExitCode::USAGE, $exit);
        $this->assertStringContainsString('coupons.getCouponCodes needs --start, --limit.', $err);
    }

    public function testPagingStopsAfterTheRequestedItemsAreRead(): void
    {
        $transport = (new MockTransport())
            ->queueResult([['abonat_id' => 1], ['abonat_id' => 2]])
            ->queueResult([['abonat_id' => 3], ['abonat_id' => 4]])
            ->queueResult([['abonat_id' => 5]]);

        $this->cli(['api', 'subscriber.search', '--list_id=5', '--keywords=x', '--status=subscribed', '--all', '--jsonl', '--page-size=2', '--max-items=3'], $transport);

        $requests = $transport->getRequests();
        $this->assertCount(2, $requests);
        $this->assertStringContainsString('start=1', $requests[1]->getUrl());
        $this->assertStringContainsString('limit=2', $requests[1]->getUrl());
    }

    public function testTheCsvOptionPrintsTheCsvAnswerAsItIs(): void
    {
        $transport = (new MockTransport())->queueResponse(new \Newsman\Sdk\Http\Response(200, ['Content-Type' => 'text/csv'], "\"a\",\"b\"\n\"1\",\"2\"\n"));

        [$exit, $out] = $this->cli(['api', 'newsletter.all', '--list_id=5', '--csv'], $transport);

        $this->assertSame(0, $exit);
        $this->assertSame("\"a\",\"b\"\n\"1\",\"2\"\n", $out);
    }

    public function testTheCsvOptionCallsTheCsvVariantOfTheOperation(): void
    {
        $transport = (new MockTransport())->queueResponse(new \Newsman\Sdk\Http\Response(200, ['Content-Type' => 'text/csv'], "\"a\"\n"));

        $this->cli(['api', 'newsletter.all', '--list_id=5', '--csv'], $transport);

        $this->assertStringContainsString('/newsletter/all.csv?', $transport->getLastRequest()->getUrl());
    }
}
