<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Unit;

use Newsman\Sdk\Cli\ExitCode;
use Newsman\Sdk\Cli\ProfileStore;
use Newsman\Sdk\Testing\MockTransport;

final class CliProfilesTest extends CliTestCase
{
    /** @var array<string, string> */
    private $profileEnv;

    protected function setUp(): void
    {
        parent::setUp();
        $this->profileEnv = ['NEWSMAN_CONFIG' => $this->dir . '/profiles/config.json', 'HOME' => $this->dir];
    }

    public function testAnOptionBeatsTheEnvironment(): void
    {
        $transport = (new MockTransport())->queueResult([]);

        [$exit] = $this->cli(['lists', '--token=9-zzz', '--endpoint=https://api.example.org/v2/', '--timeout=7'], $transport);

        $this->assertSame(0, $exit);
        $this->assertSame('Bearer 9-zzz', $transport->getLastRequest()->getHeader('Authorization'));
        $this->assertSame(0, strpos($transport->getLastRequest()->getUrl(), 'https://api.example.org/v2/list/all'));
        $this->assertSame(7.0, $transport->getLastRequest()->getTimeout());
    }

    public function testTheTokenCanBeBuiltFromAUserIdAndAnApiKeyInTheEnvironment(): void
    {
        $transport = (new MockTransport())->queueResult([]);

        [$exit] = $this->cli(['lists'], $transport, '', ['NEWSMAN_USER_ID' => '12', 'NEWSMAN_API_KEY' => 'k9', 'HOME' => $this->dir]);

        $this->assertSame(0, $exit);
        $this->assertSame('Bearer 12-k9', $transport->getLastRequest()->getHeader('Authorization'));
    }

    public function testLoginChecksTheTokenAndSavesTheDefaultProfile(): void
    {
        $transport = (new MockTransport())->queueResult([['list_id' => 1], ['list_id' => 2]]);

        [$exit, $out] = $this->cli(['login'], $transport, "44-secretkey9\n", $this->profileEnv);

        $this->assertSame(0, $exit);
        $this->assertStringContainsString('2 lists', $out);
        $this->assertSame('Bearer 44-secretkey9', $transport->getLastRequest()->getHeader('Authorization'));
        $this->assertSame('default', (new ProfileStore($this->profileEnv['NEWSMAN_CONFIG']))->getDefaultName());
    }

    public function testLoginCanSaveANamedProfileWithAnEndpointAndReadOnly(): void
    {
        [$exit] = $this->cli(['login', '--profile=shop', '--token=55-otherkey', '--read-only', '--endpoint=https://api.example.org/v2/'], (new MockTransport())->queueResult([]), '', $this->profileEnv);

        $this->assertSame(0, $exit);
        $this->assertSame(
            ['token' => '55-otherkey', 'endpoint' => 'https://api.example.org/v2/', 'read_only' => true],
            (new ProfileStore($this->profileEnv['NEWSMAN_CONFIG']))->get('shop')
        );
    }

    public function testLoginCanMakeAProfileTheDefaultOne(): void
    {
        $this->loginDefaultAndShop();
        $store = new ProfileStore($this->profileEnv['NEWSMAN_CONFIG']);
        $this->assertSame('default', $store->getDefaultName());

        [$exit] = $this->cli(['login', '--profile=shop', '--token=55-otherkey', '--make-default'], (new MockTransport())->queueResult([]), '', $this->profileEnv);

        $this->assertSame(0, $exit);
        $this->assertSame('shop', $store->getDefaultName());
    }

    public function testProfilesPrintsATableWithoutTokens(): void
    {
        $this->loginDefaultAndShop();

        [$exit, $out] = $this->cli(['profiles'], null, '', $this->profileEnv);

        $this->assertSame(0, $exit);
        $this->assertStringContainsString('read-only', $out);
        $this->assertStringNotContainsString('secretkey9', $out);
        $this->assertStringNotContainsString('otherkey', $out);
    }

    public function testProfilesAsJsonListsThemWithoutTokens(): void
    {
        $this->loginDefaultAndShop();

        [$exit, $out] = $this->cli(['profiles', '--json'], null, '', $this->profileEnv);

        $this->assertSame(0, $exit);
        $this->assertSame(['name' => 'default', 'default' => true, 'user_id' => '44', 'read_only' => false, 'endpoint' => 'https://api.newsman.app/v2/'], json_decode($out, true)['profiles'][0]);
        $this->assertStringNotContainsString('secretkey9', $out);
        $this->assertStringNotContainsString('otherkey', $out);
    }

    public function testTheProfileFileIsPrivate(): void
    {
        if ('\\' === DIRECTORY_SEPARATOR) {
            $this->markTestSkipped('File modes are not used on Windows.');
        }
        $this->loginDefaultAndShop();

        $this->assertSame(0600, fileperms($this->profileEnv['NEWSMAN_CONFIG']) & 0777);
    }

    public function testTheDefaultProfileIsUsedWhenThereIsNoTokenInTheEnvironment(): void
    {
        $this->loginDefaultAndShop();
        $transport = (new MockTransport())->queueResult([]);

        [$exit] = $this->cli(['lists'], $transport, '', $this->profileEnv);

        $this->assertSame(0, $exit);
        $this->assertSame('Bearer 44-secretkey9', $transport->getLastRequest()->getHeader('Authorization'));
    }

    public function testAProfileOptionBeatsTheTokenInTheEnvironmentAndUsesTheProfileEndpoint(): void
    {
        $this->loginDefaultAndShop();
        $transport = (new MockTransport())->queueResult([]);

        [$exit] = $this->cli(['lists', '--profile=shop'], $transport, '', $this->profileEnv + ['NEWSMAN_API_TOKEN' => '7-abc']);

        $this->assertSame(0, $exit);
        $this->assertSame('Bearer 55-otherkey', $transport->getLastRequest()->getHeader('Authorization'));
        $this->assertSame(0, strpos($transport->getLastRequest()->getUrl(), 'https://api.example.org/v2/'));
    }

    public function testAReadOnlyProfileRefusesAWriteCommand(): void
    {
        $this->loginDefaultAndShop();

        [$exit, , , $transport] = $this->cli(['subscribe', '5', 'a@x.ro', '--profile=shop'], null, '', $this->profileEnv);

        $this->assertSame(ExitCode::REFUSED, $exit);
        $this->assertCount(0, $transport->getRequests());
    }

    public function testAnUnknownProfileIsAnAuthenticationError(): void
    {
        $this->loginDefaultAndShop();

        [$exit] = $this->cli(['lists', '--profile=none'], null, '', $this->profileEnv);

        $this->assertSame(ExitCode::AUTH, $exit);
    }

    public function testLoginWithATokenTheApiRejectsSavesNothing(): void
    {
        $transport = (new MockTransport())->queueError(21, 'Invalid Authorization header');

        [$exit] = $this->cli(['login', '--profile=bad', '--token=1-abc'], $transport, '', $this->profileEnv);

        $this->assertSame(ExitCode::AUTH, $exit);
        $this->assertNull((new ProfileStore($this->profileEnv['NEWSMAN_CONFIG']))->get('bad'));
    }

    public function testLoginWithAnInvalidProfileNameIsAUsageError(): void
    {
        [$exit] = $this->cli(['login', '--profile=../x', '--token=1-abc'], null, '', $this->profileEnv);

        $this->assertSame(ExitCode::USAGE, $exit);
    }

    public function testLoginWithoutATokenAndWithoutInputIsAUsageError(): void
    {
        [$exit] = $this->cli(['login'], null, '', $this->profileEnv);

        $this->assertSame(ExitCode::USAGE, $exit);
    }

    public function testLogoutRemovesTheDefaultProfileAndSaysTheTokenIsStillValid(): void
    {
        $this->loginDefaultAndShop();

        [$exit, $out] = $this->cli(['logout'], null, '', $this->profileEnv);
        $store = new ProfileStore($this->profileEnv['NEWSMAN_CONFIG']);

        $this->assertSame(0, $exit);
        $this->assertStringContainsString('still valid', $out);
        $this->assertNull($store->get('default'));
        $this->assertSame('shop', $store->getDefaultName());
    }

    public function testLogoutOfAProfileThatIsGoneIsAUsageError(): void
    {
        $this->loginDefaultAndShop();
        $this->cli(['logout'], null, '', $this->profileEnv);

        [$exit] = $this->cli(['logout', '--profile=default'], null, '', $this->profileEnv);

        $this->assertSame(ExitCode::USAGE, $exit);
    }

    public function testDoctorReportsEveryCheckAsJsonWithoutTheToken(): void
    {
        $transport = (new MockTransport())->queueResult([['list_id' => 1]]);

        [$exit, $out] = $this->cli(['doctor', '--json'], $transport);
        $report = json_decode($out, true);

        $this->assertSame(0, $exit);
        $this->assertTrue($report['ok']);
        $this->assertCount(8, $report['checks']);
        $this->assertStringNotContainsString('7-abc', $out);
    }

    public function testDoctorFailsWhenNewsmanRejectsTheToken(): void
    {
        $transport = (new MockTransport())->queueError(21, 'Invalid Authorization header');

        [$exit, $out] = $this->cli(['doctor'], $transport);

        $this->assertSame(ExitCode::AUTH, $exit);
        $this->assertStringContainsString('FAIL  NewsMAN', $out);
    }

    public function testDoctorFailsWhenThereIsNoToken(): void
    {
        [$exit, $out] = $this->cli(['doctor'], null, '', ['HOME' => $this->dir, 'NEWSMAN_CONFIG' => $this->dir . '/none.json']);

        $this->assertSame(ExitCode::AUTH, $exit);
        $this->assertStringContainsString('FAIL  Token', $out);
    }

    private function loginDefaultAndShop(): void
    {
        $this->cli(['login'], (new MockTransport())->queueResult([['list_id' => 1], ['list_id' => 2]]), "44-secretkey9\n", $this->profileEnv);
        $this->cli(['login', '--profile=shop', '--token=55-otherkey', '--read-only', '--endpoint=https://api.example.org/v2/'], (new MockTransport())->queueResult([]), '', $this->profileEnv);
    }
}
