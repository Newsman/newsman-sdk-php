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
 * The "webhook" namespace of the NewsMAN API: list webhooks (NewsMAN to your endpoint).
 *
 * Reached through $client->webhook().
 */
final class WebhookApi
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * Returns a hash array with the webhook settings of a list.
     *
     * API operation: webhook.getListWebhook (GET)
     *
     * @param int|string $listId The ID of the list for which to get the settings
     *
     * @return array<string, mixed> The list's webhook settings
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such list with ID: %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getListWebhook($listId)
    {
        return $this->client->call('webhook.getListWebhook', [
            'list_id' => $listId,
        ]);
    }

    /**
     * Removes webhook settings from a list.
     *
     * API operation: webhook.removeListWebhook (POST)
     *
     * @param int|string $listId The ID of the list for which to remove the webhook settings
     *
     * @return bool Always true; a failure is returned as an error
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such list
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function removeListWebhook($listId)
    {
        return $this->client->call('webhook.removeListWebhook', [
            'list_id' => $listId,
        ]);
    }

    /**
     * Sets webhook settings on a list.
     *
     * API operation: webhook.setListWebhook (POST)
     *
     * @param int|string $listId The ID of the list for which to activate webhook settings
     * @param string $webhookUrl The URL of the webhook where data will be sent
     * @param array<int|string, mixed> $events The events for which to send data. The value can be one of: "import",
     *        "subscribe", "newsletter_status", "unsub", "spam", "bounce", "view", "click",
     *        "whatsapp"
     *
     * @return bool Always true; a failure is returned as an error
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such list
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 1901: Missing webhook url or events
     *        - 1902: Invalid webhook url
     *        - 1903: Invalid webhook event
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function setListWebhook($listId, $webhookUrl, $events)
    {
        return $this->client->call('webhook.setListWebhook', [
            'list_id' => $listId,
            'webhook_url' => $webhookUrl,
            'events' => $events,
        ]);
    }
}
