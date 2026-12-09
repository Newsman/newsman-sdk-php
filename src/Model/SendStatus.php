<?php

declare(strict_types=1);

namespace Newsman\Sdk\Model;

/**
 * What became of one transactional email for one recipient, read from the history.
 *
 * The answer to a send says only "queued". This says what happened after:
 *
 *     $status = $mailer->statusOf($result);          // $result is one SendResult of send()
 *     if ($status->isFailed()) {
 *         // $status->getState() is "rejected" or "bounced", $status->getReason() says why
 *     }
 *
 * The state is the furthest point the message reached: a message that was sent and then opened
 * is "viewed".
 */
final class SendStatus
{
    /** The history has nothing about the message (yet): ask again a little later. */
    public const STATE_PENDING = 'pending';

    /** NewsMAN handed the message to the recipient's mail server. */
    public const STATE_SENT = 'sent';

    /** The recipient opened the message. */
    public const STATE_VIEWED = 'viewed';

    /** The recipient clicked a link in the message. */
    public const STATE_CLICKED = 'clicked';

    /** The recipient's mail server gave the message back. */
    public const STATE_BOUNCED = 'bounced';

    /** NewsMAN did not send the message. */
    public const STATE_REJECTED = 'rejected';

    private string $sendId;

    private string $email;

    /** @var array<int, TransactionalEvent> */
    private array $events;

    /**
     * @param array<int, TransactionalEvent> $events The history entries of this message, newest first
     */
    public function __construct(string $sendId, string $email, array $events)
    {
        $this->sendId = $sendId;
        $this->email = $email;
        $this->events = array_values($events);
    }

    public function getSendId(): string
    {
        return $this->sendId;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    /**
     * One of the STATE_ constants.
     */
    public function getState(): string
    {
        $states = [
            TransactionalEvent::ACTION_REJECT => self::STATE_REJECTED,
            TransactionalEvent::ACTION_BOUNCE => self::STATE_BOUNCED,
            TransactionalEvent::ACTION_CLICK => self::STATE_CLICKED,
            TransactionalEvent::ACTION_VIEW => self::STATE_VIEWED,
            TransactionalEvent::ACTION_SEND => self::STATE_SENT,
        ];
        foreach ($states as $action => $state) {
            if ($this->has($action)) {
                return $state;
            }
        }

        return self::STATE_PENDING;
    }

    /**
     * True when the history has nothing about the message (yet).
     */
    public function isPending(): bool
    {
        return self::STATE_PENDING === $this->getState();
    }

    /**
     * True when NewsMAN handed the message to the recipient's mail server, whatever came after.
     */
    public function isSent(): bool
    {
        return $this->has(TransactionalEvent::ACTION_SEND);
    }

    /**
     * True when the recipient opened the message.
     */
    public function isViewed(): bool
    {
        return $this->has(TransactionalEvent::ACTION_VIEW);
    }

    public function isBounced(): bool
    {
        return $this->has(TransactionalEvent::ACTION_BOUNCE);
    }

    public function isRejected(): bool
    {
        return $this->has(TransactionalEvent::ACTION_REJECT);
    }

    /**
     * True when the message did not reach the recipient: rejected by NewsMAN or given back.
     */
    public function isFailed(): bool
    {
        return $this->isRejected() || $this->isBounced();
    }

    /**
     * Why the message was rejected or given back; empty when it was not.
     */
    public function getReason(): string
    {
        foreach ([TransactionalEvent::ACTION_REJECT, TransactionalEvent::ACTION_BOUNCE] as $action) {
            foreach ($this->events as $event) {
                if ($event->is($action)) {
                    return $event->getReason();
                }
            }
        }

        return '';
    }

    /**
     * True when the history has an entry with this action ("send", "view", "bounce", ...).
     */
    public function has(string $action): bool
    {
        foreach ($this->events as $event) {
            if ($event->is($action)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The history entries of the message, newest first.
     *
     * @return array<int, TransactionalEvent>
     */
    public function getEvents(): array
    {
        return $this->events;
    }
}
