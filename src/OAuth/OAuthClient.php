<?php

declare(strict_types=1);

namespace Newsman\Sdk\OAuth;

use Newsman\Sdk\Exception\InvalidArgumentException;
use Newsman\Sdk\Exception\OAuthException;
use Newsman\Sdk\Exception\TransportException;
use Newsman\Sdk\Http\CurlTransport;
use Newsman\Sdk\Http\Request;
use Newsman\Sdk\Http\TransportInterface;
use Newsman\Sdk\Version;

/**
 * Connects an application to a customer's NewsMAN account without asking for an API key:
 * the customer approves the application at NewsMAN and the application receives a key.
 *
 *     $oauth = new OAuthClient('myapp', 'client-secret', 'https://myapp.example/newsman/callback');
 *
 *     // 1. Send the customer to NewsMAN.
 *     $state = OAuthClient::generateState();              // keep it in the session
 *     header('Location: ' . $oauth->getAuthorizationUrl($state));
 *
 *     // 2. In the callback: check the answer and exchange the code for a key.
 *     $code = $oauth->getCodeFromCallback($_GET, $stateFromSession);
 *     $token = $oauth->exchangeCode($code);
 *     $newsman = new Client($token->toConfig());
 *
 *     // 3. When the customer disconnects the application.
 *     $oauth->revoke($token->getAccessToken());
 *
 * The client id and the client secret are issued by NewsMAN, by hand, for each application.
 */
final class OAuthClient
{
    public const DEFAULT_BASE_URL = 'https://newsman.app/admin/oauth/';

    private string $clientId;

    private ?string $clientSecret;

    private string $redirectUri;

    private TransportInterface $transport;

    private string $baseUrl;

    /**
     * @param string|null $clientSecret The secret issued with the client id; null for a client registered without one
     * @param string      $redirectUri  The callback URL registered for the application. The same value is
     *                                  used to start the flow and to exchange the code.
     */
    public function __construct(
        string $clientId,
        #[\SensitiveParameter]
        ?string $clientSecret,
        string $redirectUri,
        ?TransportInterface $transport = null,
        string $baseUrl = self::DEFAULT_BASE_URL
    ) {
        if ('' === trim($clientId)) {
            throw new InvalidArgumentException('The OAuth client id is empty.');
        }
        $parts = parse_url($redirectUri);
        if (!is_array($parts) || !isset($parts['scheme'], $parts['host']) || !in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            throw new InvalidArgumentException('The OAuth callback URL must be an absolute http or https URL.');
        }
        if (1 !== preg_match('#^https://[^\s/?\#]+(/[^\s?\#]*)?$#D', $baseUrl)) {
            throw new InvalidArgumentException('The OAuth base URL must be an https URL without a query string.');
        }

        $this->clientId = $clientId;
        $this->clientSecret = null === $clientSecret || '' === $clientSecret ? null : $clientSecret;
        $this->redirectUri = $redirectUri;
        $this->transport = $transport ?? new CurlTransport();
        $this->baseUrl = rtrim($baseUrl, '/') . '/';
    }

    /**
     * A random value to send as "state" and to keep in the customer's session until the callback.
     */
    public static function generateState(): string
    {
        return bin2hex(random_bytes(16));
    }

    /**
     * The URL to send the customer's browser to.
     *
     * @param string                $state       The value of generateState(), kept in the session
     * @param array<string, string> $extraParams More query parameters, when NewsMAN asked for some
     *
     * @throws InvalidArgumentException When the state is empty: without it the callback cannot be
     *                                  told from one an attacker made up
     */
    public function getAuthorizationUrl(string $state, array $extraParams = []): string
    {
        if ('' === $state) {
            throw new InvalidArgumentException('The OAuth state is empty. Use OAuthClient::generateState() and keep the value in the session.');
        }
        $params = [
            'response_type' => 'code',
            'client_id' => $this->clientId,
            'scope' => 'api',
            'redirect_uri' => $this->redirectUri,
        ] + $extraParams;
        $params['state'] = $state;

        return $this->baseUrl . 'authorize?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * Reads the callback NewsMAN sent the customer's browser to and returns the authorization code.
     *
     * @param array<string, mixed> $query         The query parameters of the callback request ($_GET)
     * @param string               $expectedState The state the flow was started with. An empty one (the
     *                                            session expired, the flow was never started here) is
     *                                            refused like a wrong one
     *
     * @throws OAuthException When the state is not the expected one (possible forgery), when the customer
     *                        did not approve (see isDeclinedByUser()), or when no code came back
     */
    public function getCodeFromCallback(array $query, string $expectedState): string
    {
        $state = is_string($query['state'] ?? null) ? $query['state'] : '';
        if ('' === $expectedState || !hash_equals($expectedState, $state)) {
            throw new OAuthException(OAuthException::ERROR_STATE_MISMATCH, 'the callback does not belong to this authorization request');
        }

        if (isset($query['error'])) {
            throw new OAuthException(
                is_string($query['error']) ? substr($query['error'], 0, 100) : OAuthException::ERROR_INVALID_REQUEST,
                is_string($query['error_description'] ?? null) ? substr($query['error_description'], 0, 300) : ''
            );
        }

        $code = $query['code'] ?? null;
        if (!is_string($code) || '' === $code) {
            throw new OAuthException(OAuthException::ERROR_INVALID_REQUEST, 'the callback carries no authorization code');
        }

        return $code;
    }

    /**
     * Exchanges the authorization code for an API key. Do it as soon as the code arrives: a code
     * lives five hours.
     *
     * @throws OAuthException     When NewsMAN refuses the exchange (see getError())
     * @throws TransportException When no HTTP response was received
     */
    public function exchangeCode(
        #[\SensitiveParameter]
        string $code
    ): OAuthToken {
        $params = [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'client_id' => $this->clientId,
            'redirect_uri' => $this->redirectUri,
        ];
        if (null !== $this->clientSecret) {
            $params['client_secret'] = $this->clientSecret;
        }

        [$status, $data] = $this->post('token', $params);

        if (200 !== $status || !isset($data['access_token'], $data['user_id'])) {
            throw $this->errorFrom($status, $data);
        }

        return new OAuthToken($data);
    }

    /**
     * Gives a key back, for example when the customer uninstalls the application.
     *
     * @return bool True when the key was revoked now, false when it was already revoked or unknown
     *
     * @throws OAuthException     When the key cannot be revoked here (see getError())
     * @throws TransportException When no HTTP response was received
     */
    public function revoke(
        #[\SensitiveParameter]
        string $accessToken
    ): bool {
        [$status, $data] = $this->post('revoke', ['token' => $accessToken]);

        if (200 === $status) {
            return true;
        }
        if (OAuthException::ERROR_INVALID_TOKEN === ($data['error'] ?? null)) {
            return false;
        }

        throw $this->errorFrom($status, $data);
    }

    /**
     * Keeps the client secret out of var_dump() and of debugging tools.
     *
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return [
            'clientId' => $this->clientId,
            'clientSecret' => null === $this->clientSecret ? null : '***',
            'redirectUri' => $this->redirectUri,
            'baseUrl' => $this->baseUrl,
        ];
    }

    /**
     * @param array<string, string> $params
     *
     * @return array{0: int, 1: array<string, mixed>}
     */
    private function post(string $path, array $params): array
    {
        $response = $this->transport->send(new Request(
            'POST',
            $this->baseUrl . $path,
            [
                'Content-Type' => 'application/x-www-form-urlencoded',
                'Accept' => 'application/json',
                'User-Agent' => 'newsman-sdk-php/' . Version::VERSION,
            ],
            http_build_query($params, '', '&'),
            30.0,
            10.0
        ));

        $decoded = json_decode($response->getBody(), true);
        $data = [];
        if (is_array($decoded)) {
            foreach ($decoded as $key => $value) {
                $data[(string) $key] = $value;
            }
        }

        return [$response->getStatusCode(), $data];
    }

    /**
     * @param array<string, mixed> $data
     */
    private function errorFrom(int $status, array $data): OAuthException
    {
        if (is_string($data['error'] ?? null) && '' !== $data['error']) {
            return new OAuthException(
                $data['error'],
                is_string($data['error_description'] ?? null) ? $data['error_description'] : ''
            );
        }

        return new OAuthException(
            OAuthException::ERROR_INVALID_RESPONSE,
            sprintf('NewsMAN answered HTTP %d with a body that is not an OAuth answer', $status)
        );
    }
}
