<?php

declare(strict_types=1);

namespace Newsman\Sdk\Model;

/**
 * The state of a background import, as import.status returns it.
 *
 *     $status = ImportStatus::fromArray($newsman->import()->status($importId));
 */
final class ImportStatus extends Model
{
    public const STATUS_NEW = 'new';
    public const STATUS_RUNNING = 'running';
    public const STATUS_FINISHED = 'finished';
    public const STATUS_ERROR = 'error';

    /**
     * new (queued or started), running, finished, or error (failed or cancelled).
     */
    public function getStatus(): string
    {
        return $this->string('status');
    }

    /**
     * True when NewsMAN will not work on the import any more: it finished or it failed.
     */
    public function isDone(): bool
    {
        return in_array($this->getStatus(), [self::STATUS_FINISHED, self::STATUS_ERROR], true);
    }

    public function isFinished(): bool
    {
        return self::STATUS_FINISHED === $this->getStatus();
    }

    public function isFailed(): bool
    {
        return self::STATUS_ERROR === $this->getStatus();
    }

    public function getTotalRows(): int
    {
        return $this->int('total_rows');
    }

    /**
     * One counter of the import: new, updated, duplicate, invalid, optout, progress, error_b2b,
     * error_hardbounce or error_bad.
     */
    public function getCount(string $counter): int
    {
        $data = $this->data['data'] ?? null;
        $value = is_array($data) ? ($data[$counter] ?? 0) : 0;

        return is_numeric($value) ? (int) $value : 0;
    }

    public function getNewCount(): int
    {
        return $this->getCount('new');
    }

    public function getUpdatedCount(): int
    {
        return $this->getCount('updated');
    }

    public function getInvalidCount(): int
    {
        return $this->getCount('invalid');
    }
}
