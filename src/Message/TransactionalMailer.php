<?php

declare(strict_types=1);

namespace Newsman\Sdk\Message;

use Newsman\Sdk\Client;
use Newsman\Sdk\Exception\InvalidArgumentException;
use Newsman\Sdk\Exception\NewsmanException;
use Newsman\Sdk\Model\SendResult;
use Newsman\Sdk\Model\SendStatus;
use Newsman\Sdk\Model\TransactionalEvent;

/**
 * Sends transactional emails through the NewsMAN HTTP API.
 *
 *     $mailer = new TransactionalMailer($newsman, 1000);     // the list that owns the SMTP account
 *     $results = $mailer->send($email);                      // one SendResult per recipient
 */
final class TransactionalMailer
{
    /**
     * How many history entries of a recipient status() reads at most.
     */
    private const STATUS_HISTORY_LIMIT = 1000;

    private const STATUS_PAGE_SIZE = 100;

    /**
     * A reject is recorded without the send id, about a second after the send. It is taken as
     * this send's when it falls between these seconds before and after the time of the send.
     */
    private const REJECT_BEFORE = 2;
    private const REJECT_AFTER = 30;

    private Client $client;

    /** @var int|string */
    private $listId;

    private ?string $accountId;

    /**
     * @param int|string  $listId    The list from which NewsMAN identifies the SMTP account
     * @param string|null $accountId A specific SMTP account to send through, when the list has several
     */
    public function __construct(Client $client, $listId, ?string $accountId = null)
    {
        $this->client = $client;
        $this->listId = $listId;
        $this->accountId = $accountId;
    }

    /**
     * @return array<int, SendResult> One result per recipient
     *
     * @throws InvalidArgumentException When the email is incomplete; nothing is sent
     * @throws NewsmanException         When the call fails
     */
    public function send(Email $email): array
    {
        $params = [
            'list_id' => $this->listId,
            'message' => $email->toMessage(),
            'recipients' => $email->toRecipients(),
            'params' => $email->toParams(),
        ];
        if (null !== $this->accountId) {
            $params['account_id'] = $this->accountId;
        }

        $operation = $email->usesStoredTemplate() ? 'transactional.messageSendTemplate' : 'transactional.messageSend';

        return SendResult::listFromArray($this->client->call($operation, $params));
    }

    /**
     * Sends a message that is already MIME encoded (headers and body).
     *
     * NewsMAN takes the recipients of a MIME message as plain addresses. With the {email, name}
     * form of the other send operations it answers "queued" and delivers nothing, so arrays given here are reduced to their address.
     *
     * @param array<int, string|array{email: string, name?: string}> $recipients Addresses (an array with "email" is taken too)
     *
     * @return array<int, SendResult> One result per recipient
     *
     * @throws NewsmanException When the call fails
     */
    public function sendRaw(string $mimeMessage, array $recipients): array
    {
        $list = [];
        foreach ($recipients as $recipient) {
            $address = is_array($recipient) ? ($recipient['email'] ?? '') : $recipient;
            if (!is_string($address) || '' === trim($address)) {
                throw new InvalidArgumentException('A recipient of the message has no email address.');
            }
            $list[] = trim($address);
        }
        if ([] === $list) {
            throw new InvalidArgumentException('The message has no recipient.');
        }

        $params = ['list_id' => $this->listId, 'mime_message' => $mimeMessage, 'recipients' => $list];
        if (null !== $this->accountId) {
            $params['account_id'] = $this->accountId;
        }

        return SendResult::listFromArray($this->client->call('transactional.messageSendRaw', $params));
    }

    /**
     * What became of a message for one recipient: sent, viewed, bounced, rejected, or nothing
     * known yet. The answer to a send says only "queued"; this reads the history.
     *
     *     foreach ($mailer->send($email) as $result) {
     *         $status = $mailer->statusOf($result);
     *     }
     *
     * NewsMAN writes the history a moment after the send (about a second), so
     * a status asked at once is usually "pending".
     *
     * @throws InvalidArgumentException When the result has no send id (the recipient was refused) or no address
     * @throws NewsmanException         When the history cannot be read
     */
    public function statusOf(SendResult $result): SendStatus
    {
        return $this->status($result->getSendId(), $result->getEmail());
    }

    /**
     * The same from a send id and the recipient's address, for a send made earlier.
     *
     * A message NewsMAN rejected is recorded without its send id. Such an entry is taken as
     * this send's when it is for the same recipient and from the moment of the send, which is
     * read from the send id (NewsMAN's ids carry their time). Two messages to one recipient
     * within half a minute, both rejected, cannot be told apart.
     *
     * @throws InvalidArgumentException When the send id or the address is empty
     * @throws NewsmanException         When the history cannot be read
     */
    public function status(string $sendId, string $email): SendStatus
    {
        $sendId = trim($sendId);
        $email = trim($email);
        if ('' === $sendId) {
            throw new InvalidArgumentException('The status needs the send id NewsMAN answered the send with.');
        }
        if ('' === $email) {
            throw new InvalidArgumentException('The status needs the email address of the recipient.');
        }

        $params = ['list_id' => $this->listId, 'email' => $email];
        if (null !== $this->accountId) {
            $params['account_id'] = $this->accountId;
        }

        $sentAt = self::timeOfSendId($sendId);
        $own = [];
        $rejects = [];
        $read = 0;
        foreach ($this->client->paginate('transactional.emailHistory', $params, self::STATUS_PAGE_SIZE) as $entry) {
            $event = TransactionalEvent::fromArray($entry);
            if (null !== $sentAt && $event->getTimestamp() < $sentAt - self::REJECT_BEFORE) {
                break;
            }
            if (0 === strcasecmp($event->getSendId(), $sendId)) {
                $own[] = $event;
            } elseif (
                null !== $sentAt
                && '' === $event->getSendId()
                && $event->is(TransactionalEvent::ACTION_REJECT)
                && $event->getTimestamp() <= $sentAt + self::REJECT_AFTER
            ) {
                $rejects[] = $event;
            }
            if (++$read >= self::STATUS_HISTORY_LIMIT) {
                break;
            }
        }

        // An entry that carries the send id is certain; a reject matched by time is not, so it
        // counts only when the message left no entry of its own.
        return new SendStatus($sendId, $email, [] === $own ? $rejects : $own);
    }

    /**
     * The moment a send id was made, in seconds since 1970, or null when the id does not carry
     * one. NewsMAN's send ids are time-based UUIDs (version 1).
     */
    private static function timeOfSendId(string $sendId): ?int
    {
        if (1 !== preg_match('/^([0-9a-f]{8})-([0-9a-f]{4})-1([0-9a-f]{3})-[0-9a-f]{4}-[0-9a-f]{12}$/Di', $sendId, $part)) {
            return null;
        }

        // 100-nanosecond steps since 1582-10-15; 122192928000000000 of them lead to 1970.
        $steps = (float) hexdec($part[3] . $part[2] . $part[1]);

        return (int) floor(($steps - 122192928000000000.0) / 10000000.0);
    }
}
