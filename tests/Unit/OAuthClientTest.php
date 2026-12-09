<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Unit;

use Newsman\Sdk\Exception as E;
use Newsman\Sdk\Http\Response;
use Newsman\Sdk\OAuth\OAuthClient;
use Newsman\Sdk\Testing\MockTransport;
use Newsman\Sdk\Tests\TestCase;

final class OAuthClientTest extends TestCase
{
    /** @var MockTransport */
    private $transport;

    /** @var OAuthClient */
    private $oauth;

    protected function setUp(): void
    {
        $this->transport = new MockTransport();
        $this->oauth = new OAuthClient('myapp', 'sec ret&1', 'https://myapp.example/cb?x=1', $this->transport);
    }

    private function queueToken(): void
    {
        $this->transport->queueResponse(new Response(200, [], json_encode(['access_token' => '9f00aa', 'token_type' => 'bearer', 'scope' => 'api', 'expires_in' => 1804204800, 'user_id' => 58000032, 'username' => 'client@example.com', 'firstname' => 'John', 'lastname' => 'Doe', 'lists' => [5130, 5131], 'api_endpoint' => 'https://api.newsman.app/v2/', 'lists_data' => ['5130' => ['list_id' => '5130', 'name' => 'Newsletter', 'type' => 'newsletter'], '5131' => ['list_id' => '5131', 'name' => 'SMS alerts', 'type' => 'sms']]])));
    }

    public function testAStateIsRandomHex(): void
    {
        self::assertSame(1, preg_match('/^[0-9a-f]{32}$/', OAuthClient::generateState()));
    }

    public function testTwoStatesDiffer(): void
    {
        self::assertNotSame(OAuthClient::generateState(), OAuthClient::generateState());
    }

    public function testTheAuthorizationUrlIsBuilt(): void
    {
        self::assertSame('https://newsman.app/admin/oauth/authorize?response_type=code&client_id=myapp&scope=api&redirect_uri=https%3A%2F%2Fmyapp.example%2Fcb%3Fx%3D1&state=6f1a', $this->oauth->getAuthorizationUrl('6f1a'));
    }

    public function testExtraParametersComeBeforeTheState(): void
    {
        $public = new OAuthClient('nzmplugin', null, 'https://shop.example/cb', $this->transport);

        self::assertStringContainsString('&nzmplugin=Wordpress&state=s', $public->getAuthorizationUrl('s', ['nzmplugin' => 'Wordpress']));
    }

    public function testTheCodeIsReadFromTheCallback(): void
    {
        self::assertSame('abc', $this->oauth->getCodeFromCallback(['code' => 'abc', 'state' => 'S1'], 'S1'));
    }

    public function testACallbackWithAnotherStateIsRefused(): void
    {
        $error = $this->thrownBy(function (): void {
            $this->oauth->getCodeFromCallback(['code' => 'abc', 'state' => 'other'], 'S1');
        });

        self::assertInstanceOf(E\OAuthException::class, $error);
        self::assertSame('state_mismatch', $error->getError());
        self::assertInstanceOf(E\NewsmanException::class, $error);
    }

    public function testACallbackDeclinedByTheUserIsRecognised(): void
    {
        $error = $this->thrownBy(function (): void {
            $this->oauth->getCodeFromCallback(['error' => 'access_denied', 'error_description' => 'end-user denied authorization', 'state' => 'S1'], 'S1');
        });

        self::assertInstanceOf(E\OAuthException::class, $error);
        self::assertTrue($error->isDeclinedByUser());
        self::assertSame('access_denied', $error->getError());
    }

    public function testAnotherCallbackErrorIsNotADecline(): void
    {
        $error = $this->thrownBy(function (): void {
            $this->oauth->getCodeFromCallback(['error' => 'missing_lists', 'error_description' => 'no-lists found authorization', 'state' => 'S1'], 'S1');
        });

        self::assertInstanceOf(E\OAuthException::class, $error);
        self::assertFalse($error->isDeclinedByUser());
        self::assertSame('missing_lists', $error->getError());
    }

    public function testACallbackWithoutACodeIsRefused(): void
    {
        $error = $this->thrownBy(function (): void {
            $this->oauth->getCodeFromCallback(['state' => 'S1'], 'S1');
        });

        self::assertInstanceOf(E\OAuthException::class, $error);
    }

    public function testExchangingACodeSendsAFormWithTheSecret(): void
    {
        $this->queueToken();
        $this->oauth->exchangeCode('thecode');
        $request = $this->transport->getLastRequest();
        parse_str($request->getBody(), $form);

        self::assertSame('POST', $request->getMethod());
        self::assertSame('https://newsman.app/admin/oauth/token', $request->getUrl());
        self::assertSame('application/x-www-form-urlencoded', $request->getHeader('Content-Type'));
        self::assertSame(['grant_type' => 'authorization_code', 'code' => 'thecode', 'client_id' => 'myapp', 'redirect_uri' => 'https://myapp.example/cb?x=1', 'client_secret' => 'sec ret&1'], $form);
        self::assertNull($request->getHeader('Authorization'));
    }

    public function testTheTokenHasTheUserAndTheLists(): void
    {
        $this->queueToken();
        $token = $this->oauth->exchangeCode('thecode');

        self::assertSame('9f00aa', $token->getAccessToken());
        self::assertSame('58000032', $token->getUserId());
        self::assertSame(['5130', '5131'], $token->getLists());
        self::assertSame('sms', $token->getListsData()['5131']['type']);
        self::assertSame('https://api.newsman.app/v2/', $token->getApiEndpoint());
        self::assertSame('client@example.com', $token->getUsername());
    }

    public function testTheTokenBecomesAConfig(): void
    {
        $this->queueToken();
        $config = $this->oauth->exchangeCode('thecode')->toConfig();

        self::assertSame('58000032-9f00aa', $config->getToken());
        self::assertSame('https://api.newsman.app/v2/', $config->getEndpoint());
    }

    public function testTheKeyAndTheSecretAreNotInAVarDump(): void
    {
        $this->queueToken();
        $token = $this->oauth->exchangeCode('thecode');
        ob_start();
        var_dump($token, $this->oauth);
        $dump = (string) ob_get_clean();

        self::assertStringNotContainsString('9f00aa', $dump);
        self::assertStringNotContainsString('sec ret', $dump);
        self::assertStringContainsString('myapp', $dump);
    }

    public function testAnErrorAnswerOfTheExchangeIsReported(): void
    {
        $this->transport->queueResponse(new Response(400, [], '{"error":"invalid_grant","error_description":"Authorization code doesn\'t exist or is invalid for the client"}'));

        $error = $this->thrownBy(function (): void {
            $this->oauth->exchangeCode('old');
        });

        self::assertInstanceOf(E\OAuthException::class, $error);
        self::assertSame('invalid_grant', $error->getError());
        self::assertStringContainsString("doesn't exist", $error->getErrorDescription());
    }

    public function testAnUnreadableAnswerOfTheExchangeIsReported(): void
    {
        $this->transport->queueResponse(new Response(500, [], '<html>oops</html>'));

        $error = $this->thrownBy(function (): void {
            $this->oauth->exchangeCode('x');
        });

        self::assertInstanceOf(E\OAuthException::class, $error);
        self::assertSame('invalid_response', $error->getError());
    }

    public function testAClientWithoutASecretSendsNoSecret(): void
    {
        $public = new OAuthClient('nzmplugin', null, 'https://shop.example/cb', $this->transport);
        $this->transport->queueResponse(new Response(200, [], '{"access_token":"k","user_id":1}'));
        $public->exchangeCode('c');
        parse_str($this->transport->getLastRequest()->getBody(), $form);

        self::assertArrayNotHasKey('client_secret', $form);
        self::assertSame('nzmplugin', $form['client_id']);
    }

    public function testRevokingATokenGivesTrue(): void
    {
        $this->transport->queueResponse(new Response(200, [], '{"access_token":"9f00aa"}'));

        self::assertTrue($this->oauth->revoke('9f00aa'));
    }

    public function testRevokingATokenSendsTheTokenToTheRevokeUrl(): void
    {
        $this->transport->queueResponse(new Response(200, [], '{"access_token":"9f00aa"}'));
        $this->oauth->revoke('9f00aa');
        parse_str($this->transport->getLastRequest()->getBody(), $form);

        self::assertSame(['token' => '9f00aa'], $form);
        self::assertSame('https://newsman.app/admin/oauth/revoke', $this->transport->getLastRequest()->getUrl());
    }

    public function testRevokingAnInvalidTokenGivesFalse(): void
    {
        $this->transport->queueResponse(new Response(400, [], '{"error":"invalid_token"}'));

        self::assertFalse($this->oauth->revoke('9f00aa'));
    }

    public function testRevokingAnUnsupportedTokenTypeThrows(): void
    {
        $this->transport->queueResponse(new Response(400, [], '{"error":"unsupported_token_type"}'));

        $error = $this->thrownBy(function (): void {
            $this->oauth->revoke('mobile');
        });

        self::assertInstanceOf(E\OAuthException::class, $error);
        self::assertSame('unsupported_token_type', $error->getError());
    }

    public function testAnEmptyClientIdIsRefused(): void
    {
        $error = $this->thrownBy(function (): void {
            new OAuthClient('', null, 'https://a.ro/cb', $this->transport);
        });

        self::assertInstanceOf(E\InvalidArgumentException::class, $error);
    }

    public function testARelativeRedirectUriIsRefused(): void
    {
        $error = $this->thrownBy(function (): void {
            new OAuthClient('a', null, '/cb', $this->transport);
        });

        self::assertInstanceOf(E\InvalidArgumentException::class, $error);
    }

    public function testAnInsecureBaseUrlIsRefused(): void
    {
        $error = $this->thrownBy(function (): void {
            new OAuthClient('a', null, 'https://a.ro/cb', $this->transport, 'http://evil.example/');
        });

        self::assertInstanceOf(E\InvalidArgumentException::class, $error);
    }

    public function testAnEmptyExpectedStateIsRefusedLikeAWrongOne(): void
    {
        foreach ([['code' => 'ATTACKER'], ['code' => 'ATTACKER', 'state' => '']] as $query) {
            $thrown = $this->thrownBy(function () use ($query): void {
                $this->oauth->getCodeFromCallback($query, '');
            });

            self::assertInstanceOf(E\OAuthException::class, $thrown);
            self::assertSame(E\OAuthException::ERROR_STATE_MISMATCH, $thrown->getError());
        }
    }

    public function testTheAuthorizationUrlIsNotBuiltWithoutAState(): void
    {
        $thrown = $this->thrownBy(function (): void {
            $this->oauth->getAuthorizationUrl('');
        });

        self::assertInstanceOf(E\InvalidArgumentException::class, $thrown);
    }

    public function testAnExtraParameterCannotReplaceTheState(): void
    {
        self::assertStringEndsWith('state=mine', $this->oauth->getAuthorizationUrl('mine', ['state' => 'theirs']));
    }
}
