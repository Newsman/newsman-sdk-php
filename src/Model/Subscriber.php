<?php

declare(strict_types=1);

namespace Newsman\Sdk\Model;

/**
 * One subscriber. The API names the same fields differently from one method to the next
 * (subscriber_id / abonat_id, status / subscription_status, subscribe_date / subscription_date);
 * this class reads all of them.
 *
 *     $subscriber = Subscriber::fromArray($newsman->subscriber()->getByEmail(1000, 'john@example.org'));
 */
final class Subscriber extends Model
{
    public const STATUS_SUBSCRIBED = 'subscribed';
    public const STATUS_UNSUBSCRIBED = 'unsubscribed';
    public const STATUS_BOUNCED = 'bounced';
    public const STATUS_SPAM = 'spam';
    public const STATUS_INACTIVATED = 'inactivated';

    public function getId(): string
    {
        return $this->firstString(['subscriber_id', 'abonat_id', 'ID']);
    }

    public function getListId(): string
    {
        return $this->string('list_id');
    }

    public function getEmail(): string
    {
        return $this->string('email');
    }

    public function getFirstname(): string
    {
        return $this->string('firstname');
    }

    public function getLastname(): string
    {
        return $this->string('lastname');
    }

    /**
     * The status as text, for example "subscribed"; empty when the answer does not carry one.
     */
    public function getStatus(): string
    {
        foreach (['status', 'subscription_status'] as $field) {
            $value = $this->data[$field] ?? null;
            if (is_string($value) && '' !== $value && !is_numeric($value)) {
                return $value;
            }
        }

        return '';
    }

    public function isSubscribed(): bool
    {
        return self::STATUS_SUBSCRIBED === $this->getStatus();
    }

    /**
     * The date NewsMAN gives for the subscription, as it sends it ("YYYY-MM-DD HH:MM:SS").
     */
    public function getSubscribeDate(): string
    {
        return $this->firstString(['subscribe_date', 'subscription_date']);
    }

    public function getIp(): string
    {
        return $this->string('ip');
    }

    /**
     * @return array<string, mixed> The custom properties; empty when the answer does not carry them
     */
    public function getProps(): array
    {
        $props = [];
        $value = $this->data['props'] ?? null;
        if (is_array($value)) {
            foreach ($value as $name => $prop) {
                $props[(string) $name] = $prop;
            }
        }

        return $props;
    }

    /**
     * @param mixed $default
     *
     * @return mixed
     */
    public function getProp(string $name, $default = null)
    {
        $props = $this->getProps();

        return array_key_exists($name, $props) ? $props[$name] : $default;
    }

    /**
     * @return array<int, string>
     */
    public function getTags(): array
    {
        $tags = [];
        $value = $this->data['tags'] ?? null;
        if (is_array($value)) {
            foreach ($value as $tag) {
                if (is_scalar($tag)) {
                    $tags[] = (string) $tag;
                }
            }
        }

        return $tags;
    }
}
