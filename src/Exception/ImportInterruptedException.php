<?php

declare(strict_types=1);

namespace Newsman\Sdk\Exception;

/**
 * An import in several calls stopped part-way: the first calls went through and NewsMAN is
 * importing their subscribers, then a row could not be sent or a call failed.
 *
 * getPrevious() is what stopped it (an InvalidArgumentException for a bad row, or the exception
 * of the failed call). getImportIds() are the imports already queued: follow them as usual, and
 * send again only the subscribers after getSubscribersSent().
 */
class ImportInterruptedException extends \RuntimeException implements NewsmanException
{
    /** @var array<int, string> */
    private array $importIds;

    private int $subscribersSent;

    /**
     * @param array<int, string> $importIds       The ids of the imports NewsMAN already queued
     * @param int                $subscribersSent How many subscribers, from the start of the input, were sent
     */
    public function __construct(array $importIds, int $subscribersSent, \Throwable $cause)
    {
        parent::__construct(
            sprintf(
                'The import stopped after %d subscriber(s) were sent in %d import(s): %s',
                $subscribersSent,
                count($importIds),
                $cause->getMessage()
            ),
            0,
            $cause
        );
        $this->importIds = array_values($importIds);
        $this->subscribersSent = $subscribersSent;
    }

    /**
     * @return array<int, string> For SubscriberImporter::waitUntilDone() or import.status
     */
    public function getImportIds(): array
    {
        return $this->importIds;
    }

    public function getSubscribersSent(): int
    {
        return $this->subscribersSent;
    }
}
