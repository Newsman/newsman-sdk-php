<?php

declare(strict_types=1);

namespace Newsman\Sdk\Helper;

use Newsman\Sdk\Client;
use Newsman\Sdk\Exception\ImportInterruptedException;
use Newsman\Sdk\Exception\InvalidArgumentException;
use Newsman\Sdk\Exception\NewsmanException;

/**
 * Imports any number of subscribers into a list, in as few API calls as possible, and follows
 * the background imports NewsMAN creates until they are done.
 *
 *     $importer = new SubscriberImporter($newsman);
 *     $importIds = $importer->import(1000, $rows);          // $rows: any iterable of arrays
 *     $statuses = $importer->waitUntilDone($importIds);
 *
 * NewsMAN accepts at most 100000 lines and 20 MB per call, and 30 import calls per hour.
 */
final class SubscriberImporter
{
    public const MAX_LINES_PER_CALL = 100000;
    public const MAX_BYTES_PER_CALL = 20000000;

    private const STATUS_DONE = ['finished', 'error'];

    /** Bytes kept free in a call for what surrounds the lines in the request body (list, segments, delay). */
    private const BODY_OVERHEAD = 1024;

    private Client $client;

    private int $linesPerCall;

    private int $bytesPerCall;

    /** @var (\Closure(float): void)|null */
    private ?\Closure $sleeper = null;

    /**
     * @param int $linesPerCall The most subscribers sent in one API call
     * @param int $bytesPerCall The most bytes of one API call, counted as the request body is sent
     */
    public function __construct(Client $client, int $linesPerCall = 50000, int $bytesPerCall = 15000000)
    {
        if ($linesPerCall < 1 || $linesPerCall > self::MAX_LINES_PER_CALL) {
            throw new InvalidArgumentException(sprintf('Lines per call must be between 1 and %d.', self::MAX_LINES_PER_CALL));
        }
        if ($bytesPerCall < 1024 || $bytesPerCall > self::MAX_BYTES_PER_CALL) {
            throw new InvalidArgumentException(sprintf('Bytes per call must be between 1024 and %d.', self::MAX_BYTES_PER_CALL));
        }

        $this->client = $client;
        $this->linesPerCall = $linesPerCall;
        $this->bytesPerCall = $bytesPerCall;
    }

    /**
     * Sends the subscribers to NewsMAN, which imports them in the background.
     *
     * @param int|string                      $listId      The list to import into
     * @param iterable<array<string, mixed>>  $subscribers One array per subscriber. "email" is required;
     *                                                     "firstname", "lastname", "ip" are the usual others,
     *                                                     any other key is saved as a subscriber property
     * @param array<int, int|string>          $segments    Segment ids to add the subscribers to; a tag is
     *                                                     set with the "tag_" prefix, for example "tag_vip"
     * @param int                             $delay       Start the imports after this many seconds; 0 for now
     *
     * @return array<int, string> The ids of the imports NewsMAN queued, for waitUntilDone() or import.status
     *
     * @throws InvalidArgumentException    When a subscriber has no email or cannot be encoded, and nothing was sent yet
     * @throws NewsmanException            When the first call fails
     * @throws ImportInterruptedException When anything fails after earlier calls went through: it carries
     *                                     the ids of the imports already queued and the cause
     */
    public function import($listId, iterable $subscribers, array $segments = [], int $delay = 0): array
    {
        if ($delay < 0) {
            throw new InvalidArgumentException('The delay cannot be negative.');
        }

        $importIds = [];
        $lines = [];
        $bytes = self::BODY_OVERHEAD;
        $row = 0;
        $sent = 0;

        try {
            foreach ($subscribers as $subscriber) {
                ++$row;
                $line = $this->encodeLine($subscriber, $row);
                $length = self::lengthInBody($line);

                if ([] !== $lines && (count($lines) >= $this->linesPerCall || $bytes + $length > $this->bytesPerCall)) {
                    $importIds = array_merge($importIds, $this->send($listId, $lines, $segments, $delay));
                    $sent += count($lines);
                    $lines = [];
                    $bytes = self::BODY_OVERHEAD;
                }

                $lines[] = $line;
                $bytes += $length;
            }

            if ([] !== $lines) {
                $importIds = array_merge($importIds, $this->send($listId, $lines, $segments, $delay));
            }
        } catch (\Throwable $exception) {
            // Whatever stopped it (a bad row, a failed call, the source of the rows): the imports
            // already queued must not be lost with it.
            if (0 === $sent) {
                throw $exception;
            }

            throw new ImportInterruptedException(array_values(array_unique($importIds)), $sent, $exception);
        }

        return array_values(array_unique($importIds));
    }

    /**
     * Asks NewsMAN for the status of the imports until all of them are finished or failed, or
     * until the time is up.
     *
     * @param array<int, string> $importIds The ids import() returned
     * @param float              $timeout   Seconds to wait at most
     * @param float              $interval  Seconds between two rounds of status calls
     *
     * @return array<string, array<string, mixed>> Import id => the last status NewsMAN reported:
     *                                             "status" is new, running, finished or error;
     *                                             "data" holds the counters. Check "status" yourself
     *                                             when the time may have run out.
     */
    public function waitUntilDone(array $importIds, float $timeout = 600.0, float $interval = 5.0): array
    {
        $statuses = [];
        $pending = array_values(array_unique($importIds));
        $deadline = microtime(true) + $timeout;
        $waited = 0.0;

        while (true) {
            foreach ($pending as $index => $importId) {
                $status = $this->client->call('import.status', ['import_id' => $importId]);
                /** @var array<string, mixed> $status */
                $status = is_array($status) ? $status : ['status' => $status];
                $statuses[$importId] = $status;
                if (in_array($status['status'] ?? null, self::STATUS_DONE, true)) {
                    unset($pending[$index]);
                }
            }

            if ([] === $pending) {
                break;
            }
            if (null === $this->sleeper ? microtime(true) + $interval > $deadline : $waited + $interval > $timeout) {
                break;
            }

            $this->sleep($interval);
            $waited += $interval;
        }

        return $statuses;
    }

    /**
     * True when every status of waitUntilDone() says the import finished without failing.
     *
     * @param array<string, array<string, mixed>> $statuses
     */
    public static function allFinished(array $statuses): bool
    {
        foreach ($statuses as $status) {
            if ('finished' !== ($status['status'] ?? null)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Replaces the function that waits between status calls. For tests.
     *
     * @internal
     *
     * @param callable(float): void $sleeper
     */
    public function setSleeper(callable $sleeper): void
    {
        $this->sleeper = \Closure::fromCallable($sleeper);
    }

    /**
     * @param mixed $subscriber
     */
    private function encodeLine($subscriber, int $row): string
    {
        if (!is_array($subscriber)) {
            throw new InvalidArgumentException(sprintf('Subscriber %d must be an array.', $row));
        }
        $email = $subscriber['email'] ?? null;
        if (!is_string($email) || '' === trim($email)) {
            throw new InvalidArgumentException(sprintf('Subscriber %d has no email.', $row));
        }

        try {
            return json_encode($subscriber, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new InvalidArgumentException(
                sprintf('Subscriber %d cannot be encoded as JSON: %s.', $row, $exception->getMessage()),
                0,
                $exception
            );
        }
    }

    /**
     * The bytes a line takes in the request body: the lines travel inside one JSON text, where
     * every quote and backslash of a line is escaped, and so is the line break after it.
     */
    private static function lengthInBody(string $line): int
    {
        $escaped = json_encode($line, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return (false === $escaped ? 2 * strlen($line) : strlen($escaped) - 2) + 2;
    }

    /**
     * @param int|string             $listId
     * @param array<int, string>     $lines
     * @param array<int, int|string> $segments
     *
     * @return array<int, string>
     */
    private function send($listId, array $lines, array $segments, int $delay): array
    {
        $params = [
            'list_id' => $listId,
            'segments' => [] === $segments ? null : array_values($segments),
            'json_lines' => implode("\n", $lines),
        ];

        $result = $delay > 0
            ? $this->client->call('import.schedulejsonl', $params + ['delay' => $delay])
            : $this->client->call('import.jsonl', $params);

        $importIds = [];
        foreach (is_array($result) ? $result : [$result] as $importId) {
            if (is_string($importId) && '' !== $importId) {
                $importIds[] = $importId;
            }
        }

        return $importIds;
    }

    private function sleep(float $seconds): void
    {
        if (null !== $this->sleeper) {
            ($this->sleeper)($seconds);

            return;
        }

        usleep((int) round($seconds * 1000000));
    }
}
