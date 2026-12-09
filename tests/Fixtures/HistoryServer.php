<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Fixtures;

use Newsman\Sdk\Http\Request;
use Newsman\Sdk\Http\Response;
use Newsman\Sdk\Http\TransportInterface;

/**
 * Stands in for a NewsMAN history operation that pages with "before_timestamp": it holds entries,
 * newest first, and answers a request with the first "count" entries before the cursor.
 */
final class HistoryServer implements TransportInterface
{
    /** @var array<int, array{stored: float, entry: array<string, mixed>}> */
    private array $entries = [];

    private bool $inclusive;

    private bool $ignoresTheCursor;

    /** @var array<int, array<string, string>> the query of every request */
    public array $queries = [];

    /**
     * @param bool $inclusive        "before" also returns the entries at the cursor itself
     * @param bool $ignoresTheCursor A broken server: always the newest entries
     */
    public function __construct(bool $inclusive = false, bool $ignoresTheCursor = false)
    {
        $this->inclusive = $inclusive;
        $this->ignoresTheCursor = $ignoresTheCursor;
    }

    /**
     * @param int|float|string $shown  The timestamp the entry carries in the answer
     * @param float|null       $stored The moment the server compares with, when it has more digits
     */
    public function add(string $name, $shown, ?float $stored = null): void
    {
        $this->entries[] = ['stored' => $stored ?? (float) $shown, 'entry' => ['email' => $name, 'timestamp' => $shown]];
        usort($this->entries, static function (array $a, array $b): int {
            return $b['stored'] <=> $a['stored'];
        });
    }

    public function send(Request $request): Response
    {
        parse_str((string) parse_url($request->getUrl(), PHP_URL_QUERY), $query);
        /** @var array<string, string> $query */
        $this->queries[] = $query;

        $count = (int) ($query['count'] ?? 100);
        $before = isset($query['before_timestamp']) ? (float) $query['before_timestamp'] : 0.0;

        $page = [];
        foreach ($this->entries as $row) {
            if (!$this->ignoresTheCursor && $before > 0) {
                if ($this->inclusive ? $row['stored'] > $before : $row['stored'] >= $before) {
                    continue;
                }
            }
            $page[] = $row['entry'];
            if (count($page) >= $count) {
                break;
            }
        }

        return new Response(200, ['Content-Type' => 'application/json'], (string) json_encode($page));
    }
}
