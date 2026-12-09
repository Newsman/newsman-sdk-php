<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Fixtures;

use Newsman\Sdk\Http\Request;
use Newsman\Sdk\Http\Response;
use Newsman\Sdk\Http\TransportInterface;

/**
 * Stands in for list.subscribersHistory as the real API answers:
 * - a page holds one entry less than the count asked for;
 * - a whole number other than 0 as cursor is answered with nothing;
 * - the decimals of the cursor are read as a number of 1/10000 s ("5.777" is taken as 5.0777);
 * - the cut is 1/10000 s earlier than the cursor, on a time with more digits than the entry shows.
 */
final class ListHistoryServer implements TransportInterface
{
    /** @var array<int, array{stored: float, entry: array<string, mixed>}> */
    private array $entries = [];

    /** @var array<int, array<string, string>> the query of every request */
    public array $queries = [];

    /**
     * @param float $stored The moment the server keeps, in microseconds; the entry shows four decimals
     */
    public function add(string $name, float $stored): void
    {
        $this->entries[] = ['stored' => $stored, 'entry' => ['email' => $name, 'timestamp' => round($stored, 4)]];
        usort($this->entries, static function (array $a, array $b): int {
            return $b['stored'] <=> $a['stored'];
        });
    }

    /**
     * @return array<int, string>
     */
    public function emails(): array
    {
        return array_map(static function (array $row): string {
            return (string) $row['entry']['email'];
        }, $this->entries);
    }

    public function send(Request $request): Response
    {
        parse_str((string) parse_url($request->getUrl(), PHP_URL_QUERY), $query);
        /** @var array<string, string> $query */
        $this->queries[] = $query;

        $count = (int) $query['count'];
        // As a program that reads the cursor as a number first: "5.7770" becomes "5.777".
        $text = (string) json_encode((float) ($query['before_timestamp'] ?? '0'));
        $parts = explode('.', $text);

        $rows = $this->entries;
        if (0.0 !== (float) $text) {
            $cut = isset($parts[1]) && '0' !== $parts[1] ? (float) $parts[0] + ((int) $parts[1]) / 10000 - 0.0001 : -INF;
            $rows = array_values(array_filter($rows, static function (array $row) use ($cut): bool {
                return $row['stored'] < $cut;
            }));
        }
        $page = array_column(array_slice($rows, 0, max(0, $count - 1)), 'entry');

        return new Response(200, ['Content-Type' => 'application/json'], (string) json_encode($page));
    }
}
