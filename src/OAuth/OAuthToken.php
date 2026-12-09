<?php

declare(strict_types=1);

namespace Newsman\Sdk\OAuth;

use Newsman\Sdk\Config;

/**
 * What NewsMAN returns when an authorization code is exchanged: an API key for the customer's
 * account, the lists it may work with, and the API endpoint of the account.
 *
 * The key does not expire; it stops working when the customer or the application revokes it.
 */
final class OAuthToken
{
    private string $accessToken;

    private string $userId;

    private string $apiEndpoint;

    /** @var array<int, string> */
    private array $lists;

    /** @var array<string, array{list_id: string, name: string, type: string}> */
    private array $listsData;

    /** @var array<string, mixed> */
    private array $raw;

    /**
     * @param array<string, mixed> $data The decoded token answer
     */
    public function __construct(
        #[\SensitiveParameter]
        array $data
    ) {
        $this->raw = $data;
        $this->accessToken = is_scalar($data['access_token'] ?? null) ? (string) $data['access_token'] : '';
        $this->userId = is_scalar($data['user_id'] ?? null) ? (string) $data['user_id'] : '';
        $this->apiEndpoint = is_string($data['api_endpoint'] ?? null) ? $data['api_endpoint'] : '';

        $this->lists = [];
        foreach (is_array($data['lists'] ?? null) ? $data['lists'] : [] as $listId) {
            if (is_scalar($listId)) {
                $this->lists[] = (string) $listId;
            }
        }

        $this->listsData = [];
        foreach (is_array($data['lists_data'] ?? null) ? $data['lists_data'] : [] as $key => $list) {
            if (!is_array($list)) {
                continue;
            }
            $listId = is_scalar($list['list_id'] ?? null) ? (string) $list['list_id'] : (string) $key;
            $this->listsData[$listId] = [
                'list_id' => $listId,
                'name' => is_scalar($list['name'] ?? null) ? (string) $list['name'] : '',
                'type' => is_scalar($list['type'] ?? null) ? (string) $list['type'] : '',
            ];
        }
    }

    /**
     * The API key of the customer's account. Store it together with the user id.
     */
    public function getAccessToken(): string
    {
        return $this->accessToken;
    }

    public function getUserId(): string
    {
        return $this->userId;
    }

    /**
     * The API base URL of the account, for example "https://api.newsman.app/v2/". Store it: it
     * may differ from the default.
     */
    public function getApiEndpoint(): string
    {
        return $this->apiEndpoint;
    }

    /**
     * @return array<int, string> The ids of the lists the key may work with
     */
    public function getLists(): array
    {
        return $this->lists;
    }

    /**
     * @return array<string, array{list_id: string, name: string, type: string}> List id => id, name and
     *                                                                           type ("newsletter" or "sms");
     *                                                                           may be empty, rely on getLists()
     */
    public function getListsData(): array
    {
        return $this->listsData;
    }

    public function getUsername(): string
    {
        return is_scalar($this->raw['username'] ?? null) ? (string) $this->raw['username'] : '';
    }

    public function getFirstname(): string
    {
        return is_scalar($this->raw['firstname'] ?? null) ? (string) $this->raw['firstname'] : '';
    }

    public function getLastname(): string
    {
        return is_scalar($this->raw['lastname'] ?? null) ? (string) $this->raw['lastname'] : '';
    }

    /**
     * A client configuration for the customer's account: its key, its user id and its endpoint.
     */
    public function toConfig(): Config
    {
        $config = Config::fromCredentials($this->userId, $this->accessToken);

        return '' === $this->apiEndpoint ? $config : $config->withEndpoint($this->apiEndpoint);
    }

    /**
     * Keeps the key out of var_dump() and of debugging tools.
     *
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return [
            'accessToken' => '***',
            'userId' => $this->userId,
            'apiEndpoint' => $this->apiEndpoint,
            'lists' => $this->lists,
        ];
    }
}
