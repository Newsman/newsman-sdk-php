<?php

declare(strict_types=1);

namespace Newsman\Sdk\Model;

/**
 * What NewsMAN answers for one recipient of a transactional message, or for one SMS.
 */
final class SendResult extends Model
{
    public const STATUS_QUEUED = 'queued';

    public function getEmail(): string
    {
        return $this->string('email');
    }

    /**
     * "queued" when NewsMAN accepted the message for this recipient.
     */
    public function getStatus(): string
    {
        return $this->string('status');
    }

    public function isQueued(): bool
    {
        return self::STATUS_QUEUED === $this->getStatus();
    }

    /**
     * Why the message was not accepted; empty when it was.
     */
    public function getReason(): string
    {
        return $this->string('reason');
    }

    /**
     * The id of the send, the one the history and the webhook events carry.
     */
    public function getSendId(): string
    {
        return $this->string('send_id');
    }
}
