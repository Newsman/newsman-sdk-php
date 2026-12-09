<?php

declare(strict_types=1);

namespace Newsman\Sdk\Webhook;

use Newsman\Sdk\Exception\InvalidArgumentException;

/**
 * Reads the events NewsMAN posts to a webhook.
 *
 * NewsMAN sends a form POST with one field, "newsman_events", holding a JSON array of events.
 *
 *     foreach (WebhookParser::fromPost($_POST) as $event) {
 *         if ($event->shouldStopSending()) {
 *             // mark $event->getEmail() as unsubscribed in the shop
 *         }
 *     }
 *
 * NewsMAN does not sign these calls. Give the webhook a URL that carries a long random secret
 * and check it with isSecretValid() before trusting the events.
 */
final class WebhookParser
{
    public const FIELD = 'newsman_events';

    private function __construct() {}

    /**
     * @param array<string, mixed> $post The form fields of the request ($_POST)
     *
     * @return array<int, WebhookEvent> Empty when the request is not a NewsMAN webhook call
     *
     * @throws InvalidArgumentException When the field is there but does not hold a list of events
     */
    public static function fromPost(array $post): array
    {
        if (!isset($post[self::FIELD]) || '' === $post[self::FIELD]) {
            return [];
        }

        return self::parse($post[self::FIELD]);
    }

    /**
     * @param mixed $events The value of the "newsman_events" field: JSON text, or the decoded list
     *
     * @return array<int, WebhookEvent> The items that are not events (no type) are left out
     *
     * @throws InvalidArgumentException When the value does not hold a list of events
     */
    public static function parse($events): array
    {
        if (is_string($events)) {
            $events = json_decode($events, true);
        }
        if (!is_array($events)) {
            throw new InvalidArgumentException('The NewsMAN webhook events are not a JSON list.');
        }
        // One event sent on its own, not wrapped in a list.
        if (isset($events['type'])) {
            $events = [$events];
        }

        $parsed = [];
        foreach ($events as $event) {
            if (!is_array($event) || !is_string($event['type'] ?? null) || '' === $event['type']) {
                continue;
            }
            $raw = [];
            foreach ($event as $key => $value) {
                $raw[(string) $key] = $value;
            }
            $data = [];
            foreach (is_array($event['data'] ?? null) ? $event['data'] : [] as $key => $value) {
                $data[(string) $key] = $value;
            }
            $parsed[] = new WebhookEvent($event['type'], $data, $raw);
        }

        return $parsed;
    }

    /**
     * Compares the secret the webhook URL carries with the expected one, in constant time.
     *
     * @param string $expected The secret the webhook URL was registered with
     * @param mixed  $given    What the request carries (for example $_GET['secret'])
     */
    public static function isSecretValid(string $expected, $given): bool
    {
        return '' !== $expected && is_string($given) && hash_equals($expected, $given);
    }
}
