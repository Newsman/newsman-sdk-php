<?php

declare(strict_types=1);

namespace Newsman\Sdk\Webhook;

/**
 * One event NewsMAN sent to a webhook: its type, the time it happened and its data.
 *
 * The payloads are not part of the published API reference. The fields with a method here are
 * the ones NewsMAN's own plugins and other integrations read, and the ones of the view, click
 * and newsletter_status events as NewsMAN describes them; get() and
 * getData() reach the rest.
 */
final class WebhookEvent
{
    public const TYPE_SUBSCRIBE = 'subscribe';
    public const TYPE_SUBSCRIBE_CONFIRM = 'subscribe_confirm';
    public const TYPE_UNSUBSCRIBE = 'unsub';
    public const TYPE_IMPORT = 'import';
    public const TYPE_BOUNCE = 'bounce';
    public const TYPE_SPAM = 'spam';
    public const TYPE_VIEW = 'view';
    public const TYPE_CLICK = 'click';
    public const TYPE_NEWSLETTER_STATUS = 'newsletter_status';
    public const TYPE_WHATSAPP = 'whatsapp';

    /** Transactional mail: the message was refused before it was sent. */
    public const TYPE_REJECT = 'reject';

    /**
     * The event names webhook.setListWebhook accepts.
     */
    public const LIST_EVENTS = [
        self::TYPE_IMPORT,
        self::TYPE_SUBSCRIBE,
        self::TYPE_NEWSLETTER_STATUS,
        self::TYPE_UNSUBSCRIBE,
        self::TYPE_SPAM,
        self::TYPE_BOUNCE,
        self::TYPE_VIEW,
        self::TYPE_CLICK,
        self::TYPE_WHATSAPP,
    ];

    private string $type;

    /** @var array<string, mixed> */
    private array $data;

    /** @var array<string, mixed> */
    private array $raw;

    /**
     * @param array<string, mixed> $data The "data" part of the event
     * @param array<string, mixed> $raw  The whole event as it was received
     */
    public function __construct(string $type, array $data, array $raw = [])
    {
        $this->type = $type;
        $this->data = $data;
        $this->raw = [] === $raw ? ['type' => $type, 'data' => $data] : $raw;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function is(string $type): bool
    {
        return $this->type === $type;
    }

    /**
     * True for both kinds of subscription event: a direct subscribe and a confirmed opt-in.
     */
    public function isSubscribe(): bool
    {
        return self::TYPE_SUBSCRIBE === $this->type || self::TYPE_SUBSCRIBE_CONFIRM === $this->type;
    }

    public function isUnsubscribe(): bool
    {
        return self::TYPE_UNSUBSCRIBE === $this->type;
    }

    /**
     * True when the address should not be written to again: an unsubscribe, a spam complaint or
     * a hard bounce.
     */
    public function shouldStopSending(): bool
    {
        return self::TYPE_UNSUBSCRIBE === $this->type
            || self::TYPE_SPAM === $this->type
            || (self::TYPE_BOUNCE === $this->type && $this->isHardBounce());
    }

    /**
     * The email address the event is about; empty when the event carries none.
     */
    public function getEmail(): string
    {
        return is_string($this->data['email'] ?? null) ? trim($this->data['email']) : '';
    }

    /**
     * For a bounce: true when NewsMAN marks it as a hard bounce, or gives a reason that is not "soft".
     */
    public function isHardBounce(): bool
    {
        if (self::TYPE_BOUNCE !== $this->type) {
            return false;
        }
        if (array_key_exists('hard_bounce', $this->data)) {
            return true === $this->data['hard_bounce'] || 1 === $this->data['hard_bounce'] || '1' === $this->data['hard_bounce'] || 'true' === $this->data['hard_bounce'];
        }
        $reason = $this->getMeta('reason');

        return is_string($reason) && '' !== $reason && false === stripos($reason, 'soft');
    }

    /**
     * On transactional mail: the id of the send, the one SendResult::getSendId() returned.
     */
    public function getSendId(): string
    {
        return is_scalar($this->data['send_id'] ?? null) ? (string) $this->data['send_id'] : '';
    }

    /**
     * When it happened, in seconds since 1970 (the "timestamp" beside "type"); null when the
     * event carries none.
     */
    public function getTimestamp(): ?int
    {
        $timestamp = $this->raw['timestamp'] ?? null;
        if (is_string($timestamp)) {
            $timestamp = trim($timestamp);
        }

        return is_numeric($timestamp) ? (int) $timestamp : null;
    }

    /**
     * When it happened, in UTC; null when the event carries no timestamp.
     */
    public function getDate(): ?\DateTimeImmutable
    {
        $timestamp = $this->getTimestamp();

        return null === $timestamp ? null : (new \DateTimeImmutable('@' . $timestamp))->setTimezone(new \DateTimeZone('UTC'));
    }

    /**
     * On view, click and newsletter_status: the id of the newsletter; empty when the event carries none.
     */
    public function getNewsletterId(): string
    {
        return $this->text('newsletter_id');
    }

    /**
     * On view and click: the id of the subscriber; empty when the event carries none.
     */
    public function getSubscriberId(): string
    {
        return $this->text('subscriber_id');
    }

    /**
     * The subject of the newsletter (view, click) or of the transactional message; empty when
     * the event carries none.
     */
    public function getSubject(): string
    {
        $subject = $this->text('subject');
        $fromMeta = $this->getMeta('subject');

        return '' !== $subject ? $subject : (is_string($fromMeta) ? $fromMeta : '');
    }

    /**
     * On click: the link that was clicked; empty on the other events.
     */
    public function getLink(): string
    {
        return $this->text('link');
    }

    /**
     * On view and click: the address of the newsletter's "view online" page; empty when the
     * event carries none.
     */
    public function getViewOnlineUrl(): string
    {
        return $this->text('view_online_url');
    }

    /**
     * The first name of the subscriber, where the event carries it (view, click).
     */
    public function getFirstname(): string
    {
        return $this->text('firstname');
    }

    /**
     * The last name of the subscriber, where the event carries it (view, click).
     */
    public function getLastname(): string
    {
        return $this->text('lastname');
    }

    /**
     * On newsletter_status: the new status of the newsletter, a number as newsletter.all gives
     * it (5 is sent); null on the other events.
     */
    public function getNewsletterStatus(): ?int
    {
        if (self::TYPE_NEWSLETTER_STATUS !== $this->type) {
            return null;
        }
        $status = $this->data['status'] ?? null;
        if (is_string($status)) {
            $status = trim($status);
        }

        return is_numeric($status) ? (int) $status : null;
    }

    /**
     * A text or number of the data, as text; empty when it is not there.
     */
    private function text(string $name): string
    {
        $value = $this->data[$name] ?? null;

        return is_string($value) ? trim($value) : (is_int($value) || is_float($value) ? (string) $value : '');
    }

    /**
     * One value of the "meta" part of the data (for example "subject", "reason", "ip").
     *
     * @param mixed $default
     *
     * @return mixed
     */
    public function getMeta(string $name, $default = null)
    {
        $meta = $this->data['meta'] ?? null;

        return is_array($meta) && array_key_exists($name, $meta) ? $meta[$name] : $default;
    }

    /**
     * One value of the data.
     *
     * @param mixed $default
     *
     * @return mixed
     */
    public function get(string $name, $default = null)
    {
        return array_key_exists($name, $this->data) ? $this->data[$name] : $default;
    }

    /**
     * @return array<string, mixed>
     */
    public function getData(): array
    {
        return $this->data;
    }

    /**
     * @return array<string, mixed> The whole event as it was received
     */
    public function toArray(): array
    {
        return $this->raw;
    }
}
