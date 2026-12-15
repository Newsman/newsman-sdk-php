<?php

/*
 * This file is generated from the NewsMAN OpenAPI spec by tools/generate.php.
 * Do not edit it by hand: change the generator and run "composer generate".
 */

declare(strict_types=1);

namespace Newsman\Sdk\Api;

use Newsman\Sdk\Client;
use Newsman\Sdk\Exception\ApiException;
use Newsman\Sdk\Exception\NewsmanException;

/**
 * The "integration" namespace of the NewsMAN API: third-party integrations.
 *
 * Reached through $client->integration().
 */
final class IntegrationApi
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * Returns the mapping (allowed settings) for an integration.
     *
     * API operation: integration.getIntegrationMapping (GET)
     *
     * @param string $integration The integration for which to fetch the mapping: `merchantpro`, `wordpress`,
     *        `magento`, `opencart`, `prestashop`, `cscart`, `pynbooking` or `quicksell`
     *
     * @return array<string, mixed> The allowed settings of the integration
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 18001: Integration mapping not found
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getIntegrationMapping($integration)
    {
        return $this->client->call('integration.getIntegrationMapping', [
            'integration' => $integration,
        ]);
    }

    /**
     * Returns a key / value array with the integration settings.
     *
     * API operation: integration.getListIntegrationSetup (GET)
     *
     * @param int|string $listId The ID of the list on which the integration was added
     * @param string $integration The integration for which to fetch the settings: `merchantpro`, `wordpress`,
     *        `magento`, `opencart`, `prestashop`, `cscart`, `pynbooking` or `quicksell`
     *
     * @return mixed The saved settings, keyed by setting name; an empty list when nothing is saved.
     *         The possible keys are the settings that getIntegrationMapping returns for the
     *         integration, and a setting that was never saved is left out. The values are
     *         returned as they were saved (an optional setting saved as null is null); older
     *         ones may be numbers where text was sent. `metadata` comes back as the object
     *         that was saved; one saved empty comes back as an empty list.
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 18001: Invalid integration
     *        - 18005: Could not fetch integration settings.
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getListIntegrationSetup($listId, $integration)
    {
        return $this->client->call('integration.getListIntegrationSetup', [
            'list_id' => $listId,
            'integration' => $integration,
        ]);
    }

    /**
     * Updates settings of a list integration.
     *
     * API operation: integration.saveListIntegrationSetup (POST)
     *
     * @param int|string $listId The ID of the list on which the integration was added
     * @param string $integration The name of the integration to update: `merchantpro`, `wordpress`, `magento`,
     *        `opencart`, `prestashop`, `cscart`, `pynbooking` or `quicksell`
     * @param string|array<int|string, mixed> $payload Key / value array with the list integration settings which are to be updated.
     *        `api_url`, `api_key` and `plugin_version` are required on every call; an
     *        optional setting that is left out keeps its saved value. Send keys and versions
     *        as text, in quotes: a long number sent without quotes loses digits.
     *        getIntegrationMapping returns the settings of each integration. Allowed keys
     *        are: - `api_url` - The URL at which NewsMAN can call the plugin API. It must be
     *        a public https URL, and redirects are not followed. - `api_key` - the key
     *        required for API access - `plugin_version` - the plugin version (eg: 2.0) -
     *        `platform_version` - the platform version (eg: 6.9.1) - `platform_server_ip` -
     *        the server ip - `platform_language` - eg: PHP - `platform_language_version` -
     *        eg: 8.0 - `platform_has_products` - whether the website has products (only for
     *        `wordpress`): 1 or any other non-zero number, true, "yes" or "on" for yes; 0,
     *        false, "no" or "off" for no. It is saved as 1 or 0 - `metadata` - optional,
     *        every integration: a JSON object with any data the plugin needs to keep, for
     *        example `{"endpoints": ["/reservation/list/", "/invoice/list/"]}`. Values may be
     *        text, numbers, booleans, null, lists and objects, at most 5 levels deep and 32
     *        KB as JSON; keys must not be empty, contain a dot or start with `$`. Each call
     *        that sends it replaces the whole saved object; null clears it. `pynbooking` and
     *        `quicksell` accept only the three required settings and `metadata`.
     *
     * @return bool Always true; a call that fails returns an error
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 18001: Invalid integration
     *        - 18002: Unknown integration setting %s
     *        - 18003: Invalid integration setting value %s for %s
     *        - 18004: Could not save integration settings
     *        - 18006: Invalid payload
     *        - 18007: Missing required setting %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function saveListIntegrationSetup($listId, $integration, $payload)
    {
        return $this->client->call('integration.saveListIntegrationSetup', [
            'list_id' => $listId,
            'integration' => $integration,
            'payload' => $payload,
        ]);
    }
}
