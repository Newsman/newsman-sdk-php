<?php

declare(strict_types=1);

namespace Newsman\Sdk\Model;

/**
 * One list of the account, as list.all returns it.
 *
 *     $lists = MailingList::listFromArray($newsman->list()->all());
 */
final class MailingList extends Model
{
    public const TYPE_NEWSLETTER = 'newsletter';
    public const TYPE_SMS = 'sms';

    public function getId(): string
    {
        return $this->string('list_id');
    }

    public function getName(): string
    {
        return $this->firstString(['list_name', 'name']);
    }

    /**
     * "newsletter" for an email list, "sms" for an SMS list.
     */
    public function getType(): string
    {
        return $this->firstString(['list_type', 'type']);
    }

    public function isSms(): bool
    {
        return self::TYPE_SMS === $this->getType();
    }
}
