<?php

declare(strict_types=1);

namespace Newsman\Sdk;

use Newsman\Sdk\Exception\InvalidArgumentException;

/**
 * A client provider over clients you built yourself: one for every store that has its own
 * NewsMAN account, and one for the rest.
 *
 * For applications without a bridge package, and for tests of code that asks for a
 * ClientProviderInterface:
 *
 *     $provider = new ArrayClientProvider($defaultClient, ['ro' => $romanianClient]);
 *     $provider->get('ro')->subscriber()->saveSubscribe(...);
 */
final class ArrayClientProvider implements ClientProviderInterface
{
    private ?Client $default;

    /** @var array<string, Client> */
    private array $clients = [];

    /**
     * @param Client|null               $default The client of the current store, and of every store
     *                                           that is not in $clients; null when there is none
     * @param array<int|string, Client> $clients Clients by store id or code
     */
    public function __construct(?Client $default = null, array $clients = [])
    {
        $this->default = $default;
        foreach ($clients as $scope => $client) {
            if (!$client instanceof Client) {
                throw new InvalidArgumentException(sprintf('The value for store "%s" is not a NewsMAN client.', (string) $scope));
            }
            $this->clients[(string) $scope] = $client;
        }
    }

    /**
     * @param int|string|null $scope A store id or code; null for the current store
     *
     * @throws InvalidArgumentException When there is no client for the store
     */
    public function get($scope = null): Client
    {
        $client = $this->find($scope);
        if (null === $client) {
            throw new InvalidArgumentException('NewsMAN is not configured for this store.');
        }

        return $client;
    }

    /**
     * @param int|string|null $scope As for get()
     */
    public function isConfigured($scope = null): bool
    {
        return null !== $this->find($scope);
    }

    /**
     * @param mixed $scope
     */
    private function find($scope): ?Client
    {
        if (null === $scope) {
            return $this->default;
        }
        if (!is_int($scope) && !is_string($scope)) {
            throw new InvalidArgumentException('The store must be given as an id or a code, or null for the current store.');
        }

        return $this->clients[(string) $scope] ?? $this->default;
    }
}
