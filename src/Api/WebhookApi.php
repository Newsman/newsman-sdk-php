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
     * Sets the webhook of a list: its URL and the events it receives.
     *
     * Sets the webhook of a list: its URL and the events it receives. WhatsApp messages can go to a
     * separate HTTPS URL with its own Bearer secret (webhook_whatsapp_url and webhook_whatsapp_secret).
     *
     * API operation: webhook.setListWebhook (POST)
     *
     * @param int|string $listId The ID of the list for which to activate webhook settings
     * @param string $webhookUrl The URL of the webhook where data will be sent. Required in every call, also
     *        when only the WhatsApp settings change
     * @param array<int|string, mixed> $events The events for which to send data. Each value is one of: "import", "subscribe",
     *        "newsletter_status", "unsub", "spam", "bounce", "view", "click" or "whatsapp".
     *        When the list has a webhook_whatsapp_url, "whatsapp" sends it the messages
     *        received and those sent from the NewsMAN manager or the WhatsApp Business app,
     *        near-instantly, as JSON with the Bearer secret. Otherwise only the messages
     *        received are sent, to webhook_url together with the other events.
     *        "whatsapp_echo" is an older name for "whatsapp", used only with a
     *        webhook_whatsapp_url; "whatsapp_status" is accepted, but nothing is sent for it
     * @param array{webhook_secret?: string, webhook_whatsapp_url?: string, webhook_whatsapp_secret?: string} $optionalParams Optional parameters:
     *        - webhook_secret: (Deprecated) Use webhook_whatsapp_url and webhook_whatsapp_secret.
     *          While the list has no webhook_whatsapp_url, setting this secret makes an https
     *          webhook_url receive the WhatsApp messages as webhook_whatsapp_url would. If missing or
     *          empty, the stored secret is kept; removeListWebhook removes it
     *        - webhook_whatsapp_url: (Optional) Separate HTTPS URL that receives the list's
     *          WhatsApp messages of type text, image, document, audio, video and sticker. Messages of
     *          other types (such as locations, buttons, interactive replies, contacts and reactions)
     *          are not sent. If missing, the stored URL is kept; an empty string removes the stored
     *          URL and its secret
     *        - webhook_whatsapp_secret: (Optional) Bearer secret sent to webhook_whatsapp_url.
     *          Required when that URL is new or changed. If missing or empty, the stored secret is
     *          kept; sent without the URL, it replaces the secret of the stored URL
     *
     * @return bool Always true; a failure is returned as an error
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such list
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 206: Invalid webhook_whatsapp_secret: must not contain spaces or control characters
     *        - 1901: Missing webhook url or events / Missing webhook_whatsapp_secret for WhatsApp
     *          omnichannel / Missing webhook_whatsapp_url for WhatsApp omnichannel
     *        - 1902: Invalid webhook url
     *        - 1903: Invalid webhook event
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function setListWebhook($listId, $webhookUrl, $events, array $optionalParams = [])
    {
        return $this->client->call('webhook.setListWebhook', [
            'list_id' => $listId,
            'webhook_url' => $webhookUrl,
            'events' => $events,
        ] + $optionalParams);
    }
}
