<?php

declare(strict_types=1);

namespace Newsman\Sdk;

use Newsman\Sdk\Exception\NewsmanException;

/**
 * Gives the API client of a store, where one installation serves several stores that may use
 * different NewsMAN accounts (the shops of a PrestaShop multistore, the sales channels of
 * Shopware, the store views of Magento...).
 *
 * The bridge of each platform has an implementation that reads the credentials from the
 * settings of that platform. Code that asks for this interface, in place of one of those
 * classes, runs on every platform and takes a stand-in in tests.
 *
 *     public function __construct(ClientProviderInterface $newsman) { ... }
 *
 *     $newsman->get()->subscriber()->saveSubscribe($listId, $email, ...);
 */
interface ClientProviderInterface
{
    /**
     * @param mixed $scope Which store: null for the store of the current request; otherwise what
     *                     the platform identifies a store by (an id, a code, a store object).
     *                     Each implementation says what it accepts.
     *
     * @throws NewsmanException When the store has no NewsMAN credentials, or they are malformed
     */
    public function get($scope = null): Client;

    /**
     * Whether the store has NewsMAN credentials, without a call to NewsMAN.
     *
     * @param mixed $scope As for get()
     */
    public function isConfigured($scope = null): bool;
}
