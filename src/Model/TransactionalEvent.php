<?php

declare(strict_types=1);

namespace Newsman\Sdk\Model;

/**
 * One entry of the history of transactional emails, as transactional.accountHistory and
 * transactional.emailHistory return it: what happened to a message, and when.
 *
 *     $events = TransactionalEvent::listFromArray(
 *         $newsman->transactional()->emailHistory($listId, 'john@example.org', ['account_id' => $accountId])
 *     );
 */
final class TransactionalEvent extends Model
{
    /** NewsMAN handed the message to the recipient's mail server. */
    public const ACTION_SEND = 'send';

    /** The recipient opened the message. */
    public const ACTION_VIEW = 'view';

    /** The recipient clicked a link. The name follows the other actions. */
    public const ACTION_CLICK = 'click';

    /** The recipient's mail server gave the message back. */
    public const ACTION_BOUNCE = 'bounce';

    /** NewsMAN did not send the message, for example a sender on a domain the SMTP account may not use. */
    public const ACTION_REJECT = 'reject';

    /**
     * "send", "view", "bounce", "reject", or another action NewsMAN records.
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
     * When it happened, in seconds since 1970.
     */
    public function getTimestamp(): int
    {
        return $this->int('timestamp');
    }

    public function getEmail(): string
    {
        $email = $this->arr('data')['email'] ?? '';

        return is_scalar($email) ? (string) $email : '';
    }

    /**
     * The id the send answered with. Empty for a "reject": NewsMAN records those without it.
     */
    public function getSendId(): string
    {
        $sendId = $this->arr('data')['send_id'] ?? '';

        return is_scalar($sendId) ? (string) $sendId : '';
    }

    /**
     * The subject of the message, with the template values filled in.
     */
    public function getSubject(): string
    {
        return $this->metaString('subject');
    }

    /**
     * Why a message was rejected or given back: the reject reason ("notallowed_from_domain
     * example.org") or the answer of the recipient's mail server. Empty for other actions.
     */
    public function getReason(): string
    {
        $reason = $this->metaString('reason');

        return '' !== $reason ? $reason : $this->metaString('bounce_error_message');
    }

    /**
     * The details NewsMAN keeps with the entry; they differ by action (a view has ip and
     * useragent, a bounce has bounce_error_message, bounce_smtp_status, is_no_user_found).
     *
     * @return array<int|string, mixed>
     */
    public function getMeta(): array
    {
        $meta = $this->arr('data')['meta'] ?? [];

        return is_array($meta) ? $meta : [];
    }

    private function metaString(string $key): string
    {
        $value = $this->getMeta()[$key] ?? '';

        return is_scalar($value) ? (string) $value : '';
    }
}
