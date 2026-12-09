<?php

declare(strict_types=1);

namespace Newsman\Sdk\Model;

/**
 * One entry of the history of a subscriber, as subscriber.history returns it (the last 100
 * actions, newest first).
 *
 *     $events = SubscriberEvent::listFromArray($newsman->subscriber()->history($subscriberId));
 */
final class SubscriberEvent extends Model
{
    /** A newsletter was sent to the subscriber. */
    public const ACTION_SEND = 'send';

    public const ACTION_SUBSCRIBE = 'subscribe';

    /**
     * "send", "subscribe", or another action NewsMAN records.
     */
    public function getAction(): string
    {
        return $this->string('action');
    }

    public function is(string $action): bool
    {
        return $action === $this->getAction();
    }

    /**
     * When it happened, in seconds since 1970. NewsMAN rounds it to the minute.
     */
    public function getTimestamp(): int
    {
        return $this->int('timestamp');
    }

    /**
     * The same moment as text ("2026-12-05 22:01"), in the time zone of the NewsMAN account.
     */
    public function getDate(): string
    {
        return $this->string('date');
    }

    /**
     * The newsletter the entry is about; empty when it is about none (a subscribe, for example).
     */
    public function getNewsletterId(): string
    {
        return $this->metaString('newsletter_id');
    }

    /**
     * The subject of that newsletter; empty when the entry is about none.
     */
    public function getSubject(): string
    {
        return $this->metaString('subject');
    }

    /**
     * The details NewsMAN keeps with the entry; they differ by action (a subscribe has
     * sub_type, a send has newsletter_id and subject).
     *
     * @return array<int|string, mixed>
     */
    public function getMeta(): array
    {
        return $this->arr('meta');
    }

    private function metaString(string $key): string
    {
        $value = $this->getMeta()[$key] ?? ($this->data[$key] ?? '');

        return is_scalar($value) ? (string) $value : '';
    }
}
