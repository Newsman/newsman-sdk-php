<?php

declare(strict_types=1);

namespace Newsman\Sdk\Pagination;

use Newsman\Sdk\Client;
use Newsman\Sdk\Exception\InvalidArgumentException;
use Newsman\Sdk\Operations;

/**
 * How each paged operation of the API pages, and the loop that walks its pages.
 *
 * NewsMAN pages in four ways: by page number (starting at 0 or at 1), by offset, and by a
 * "before this time" cursor. The table below is kept by hand from the parameter descriptions
 * of the spec.
 */
final class Paging
{
    /** The position parameter is a page number. */
    public const STYLE_PAGE = 'page';

    /** The position parameter is the number of items to skip. */
    public const STYLE_OFFSET = 'offset';

    /** The position parameter is the time of the oldest item already seen. */
    public const STYLE_BEFORE = 'before';

    /**
     * operation id => [style, position parameter, size parameter, first position, default page
     * size, largest page size, key of the items in the answer or null when the answer is the list].
     *
     * @var array<string, array{0: string, 1: string, 2: string, 3: int, 4: int, 5: int, 6: string|null}>
     */
    private const OPERATIONS = [
        'coupons.getCouponCodes' => [self::STYLE_PAGE, 'start', 'limit', 1, 1000, 20000, null],
        'feeds.getFeedProducts' => [self::STYLE_OFFSET, 'start', 'limit', 0, 1000, 5000, null],
        'list.getSubscribers' => [self::STYLE_PAGE, 'start_page', 'limit', 0, 1000, 1000, null],
        'list.subscribersHistory' => [self::STYLE_BEFORE, 'before_timestamp', 'count', 0, 1000, 5000, null],
        'newsletter.all' => [self::STYLE_PAGE, 'start', 'limit', 0, 100, 1000, null],
        'newsletter.subscribersHistory' => [self::STYLE_BEFORE, 'before_timestamp', 'count', 0, 1000, 5000, null],
        'segment.getSubscribers' => [self::STYLE_PAGE, 'start', 'limit', 0, 1000, 1000, null],
        'sms.allCampaigns' => [self::STYLE_PAGE, 'start', 'limit', 0, 100, 1000, null],
        'sms.campaignSubscribersHistory' => [self::STYLE_BEFORE, 'before_timestamp', 'count', 0, 1000, 5000, null],
        'subscriber.search' => [self::STYLE_PAGE, 'start', 'limit', 0, 1000, 1000, null],
        'transactional.accountHistory' => [self::STYLE_BEFORE, 'before_timestamp', 'count', 0, 1000, 10000, null],
        'transactional.emailHistory' => [self::STYLE_BEFORE, 'before_timestamp', 'count', 0, 1000, 10000, null],
        'whatsapp.listCatalogProducts' => [self::STYLE_OFFSET, 'offset', 'limit', 0, 50, 1000, 'records'],
    ];

    /**
     * The smallest page size an operation takes, where it is not 1 (the API answers
     * "count must be between 50 and 10000").
     */
    private const MIN_SIZES = [
        'transactional.accountHistory' => 50,
        'transactional.emailHistory' => 50,
    ];

    private function __construct() {}

    /**
     * @return array<int, string> The ids of the paged operations
     */
    public static function operations(): array
    {
        return array_keys(self::OPERATIONS);
    }

    public static function supports(string $operation): bool
    {
        return isset(self::OPERATIONS[$operation]);
    }

    /**
     * How one operation pages, or null when it does not.
     *
     * @return array{style: string, position_param: string, size_param: string, first: int, default_size: int, min_size: int, max_size: int, items_key: string|null}|null
     */
    public static function describe(string $operation): ?array
    {
        $entry = self::OPERATIONS[$operation] ?? null;
        if (null === $entry) {
            return null;
        }

        return [
            'style' => $entry[0],
            'position_param' => $entry[1],
            'size_param' => $entry[2],
            'first' => $entry[3],
            'default_size' => $entry[4],
            'min_size' => self::MIN_SIZES[$operation] ?? 1,
            'max_size' => $entry[5],
            'items_key' => $entry[6],
        ];
    }

    /**
     * @param array<string, mixed> $params The parameters of the operation, without the paging ones
     *
     * @return \Generator<int, mixed>
     */
    public static function iterate(Client $client, string $operation, array $params = [], ?int $pageSize = null): \Generator
    {
        $entry = self::OPERATIONS[$operation] ?? null;
        if (null === $entry) {
            throw new InvalidArgumentException(sprintf(
                '%s is not a paged operation. The paged operations are: %s.',
                $operation,
                implode(', ', array_keys(self::OPERATIONS))
            ));
        }
        [$style, $positionParam, $sizeParam, $first, $defaultSize, $maxSize, $itemsKey] = $entry;

        $pageSize = $pageSize ?? $defaultSize;
        $minSize = self::MIN_SIZES[$operation] ?? 1;
        if ($pageSize < $minSize || $pageSize > $maxSize) {
            throw new InvalidArgumentException(sprintf(
                'The page size of %s must be between %d and %d.',
                $operation,
                $minSize,
                $maxSize
            ));
        }

        if (self::STYLE_BEFORE === $style) {
            return self::walkBefore($client, $operation, $params, $pageSize, $positionParam, $sizeParam, $first, $maxSize);
        }

        return self::walk($client, $operation, $params, $pageSize, $style, $positionParam, $sizeParam, $first, $itemsKey);
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return \Generator<int, mixed>
     */
    private static function walk(
        Client $client,
        string $operation,
        array $params,
        int $pageSize,
        string $style,
        string $positionParam,
        string $sizeParam,
        int $first,
        ?string $itemsKey
    ): \Generator {
        // A caller may start further on by passing the position parameter.
        $start = $params[$positionParam] ?? null;
        /** @var int|float $position */
        $position = is_int($start) || is_float($start) ? $start : (is_numeric($start) ? (float) $start : $first);
        $params[$sizeParam] = $pageSize;
        $index = 0;

        while (true) {
            $params[$positionParam] = $position;
            $page = $client->call($operation, $params);

            if (null !== $itemsKey) {
                $page = is_array($page) ? ($page[$itemsKey] ?? []) : [];
            }
            if (!is_array($page) || [] === $page) {
                return;
            }

            foreach ($page as $item) {
                yield $index++ => $item;
            }

            if (count($page) < $pageSize) {
                return;
            }

            $position = self::STYLE_PAGE === $style ? (int) $position + 1 : (int) $position + count($page);
        }
    }

    /**
     * Pages newest first with "give me what is before this timestamp".
     *
     * Several entries can carry the timestamp a page ends on (a campaign writes many in the same
     * instant, and NewsMAN may compare with more digits than it returns). Asking for "before the
     * last timestamp" would then skip the ones that did not fit the page. So the next page is
     * asked from just after the last timestamp, and the entries already handed over are left out.
     * Should NewsMAN include the timestamp itself in "before", the same page comes back; the
     * walk notices and asks from the last timestamp from then on.
     *
     * More entries with one timestamp than a page holds cannot be told apart by any cursor: the
     * walk moves on past them. Use a larger page size where that can happen. (With a microtime
     * the walk does that itself: it asks for twice as many, up to the largest page, before it
     * moves on.)
     *
     * The histories of a list, a newsletter and an SMS campaign carry a microtime (four
     * decimals). Such a cursor behaves in its own way on the API, and the walk
     * follows it:
     * - a page holds one entry less than the count asked for, so only a page two short ends
     *   the walk;
     * - a whole number other than 0 is answered with nothing;
     * - the decimals are read as a number of 1/10000 s, so "5.777" is taken as 5.0777: a cursor
     *   whose fourth decimal is 0 cannot be said, and the walk never sends one;
     * - the cut is about 1/10000 s earlier than the cursor: "before T + 0.0001" gives the entry
     *   at T only some of the time, "before T + 0.0002" always. So the walk asks from 0.0002
     *   after the last entry.
     *
     * @param array<string, mixed> $params
     *
     * @return \Generator<int, mixed>
     */
    private static function walkBefore(
        Client $client,
        string $operation,
        array $params,
        int $pageSize,
        string $positionParam,
        string $sizeParam,
        int $first,
        int $maxSize
    ): \Generator {
        $params[$sizeParam] = $pageSize;
        $start = $params[$positionParam] ?? null;
        if (is_numeric($start)) {
            $params[$positionParam] = $start + 0;
        } elseif (in_array($positionParam, Operations::requiredParams($operation), true)) {
            $params[$positionParam] = $first;
        } else {
            // Optional: left out, NewsMAN starts from now. A zero might be read as a real moment.
            unset($params[$positionParam]);
        }

        /** @var array<int, array{0: float, 1: string}> $window timestamp and fingerprint of the entries handed over around the cursor */
        $window = [];
        $inclusive = false;
        $steppedPast = false;
        $index = 0;
        // True once an entry carried a microtime: the cursor is then a microtime too.
        $fractional = false;
        // In microtime mode: the timestamp the last page ended on.
        $anchor = null;
        // In microtime mode: how many of MICRO_STEPS were tried while the pages ended on one timestamp.
        $rung = 0;
        // The count asked for: larger than the page size while the pages end on one timestamp.
        $count = $pageSize;

        while (true) {
            $page = $client->call($operation, $params);
            if (!is_array($page) || [] === $page) {
                return;
            }

            // An entry newer than the cursor means the cursor was not honoured: going on would
            // hand the same entries over again, without end.
            $cursor = $params[$positionParam] ?? 0;
            $newest = is_array($page[0] ?? null) ? ($page[0]['timestamp'] ?? null) : null;
            if ($index > 0 && is_numeric($cursor) && $cursor > 0 && is_numeric($newest) && (float) $newest > (float) $cursor + 0.00001) {
                return;
            }

            $seen = [];
            foreach ($window as $entry) {
                $seen[$entry[1]] = ($seen[$entry[1]] ?? 0) + 1;
            }

            $new = 0;
            $last = null;
            foreach ($page as $item) {
                $last = $item;
                $fingerprint = md5(serialize($item));
                if (($seen[$fingerprint] ?? 0) > 0) {
                    --$seen[$fingerprint];

                    continue;
                }
                $timestamp = is_array($item) ? ($item['timestamp'] ?? null) : null;
                if (is_numeric($timestamp)) {
                    $window[] = [(float) $timestamp, $fingerprint];
                    $fractional = $fractional || self::isMicrotime($timestamp);
                }
                ++$new;
                yield $index++ => $item;
            }

            // A full page can come one entry short (see above), so only a page two short is the end.
            if (count($page) < $count - 1) {
                return;
            }
            $lastTimestamp = is_array($last) ? ($last['timestamp'] ?? null) : null;
            if (!is_numeric($lastTimestamp)) {
                return;
            }

            if ($fractional || self::isMicrotime($lastTimestamp)) {
                $fractional = true;
                $value = (float) $lastTimestamp;
                if ($value !== $anchor) {
                    // The walk moved on.
                    $anchor = $value;
                    $rung = 0;
                    $count = $pageSize;
                } elseif ($count < $maxSize) {
                    // The entries around one moment fill the page: ask for more of them at once.
                    $count = min($maxSize, $count * 2);
                } else {
                    // More of them than the largest page holds: go past, a step at a time.
                    ++$rung;
                }
                $cursor = self::microCursor($value, $rung);
                if (null === $cursor) {
                    return;
                }
                $params[$positionParam] = $cursor;
                $params[$sizeParam] = $count;
                $window = array_values(array_filter($window, static function (array $entry) use ($value): bool {
                    return $entry[0] >= $value - 0.00025 && $entry[0] <= $value + 0.00045;
                }));

                continue;
            }

            // Whole seconds: "before" leaves out the entries of the second itself.
            $step = 1;

            if ($new > 0) {
                $steppedPast = false;
                $params[$positionParam] = $inclusive ? $lastTimestamp + 0 : $lastTimestamp + $step;
            } elseif (!$inclusive) {
                // The page came back as it was: "before" includes the moment itself.
                $inclusive = true;
                $params[$positionParam] = $lastTimestamp + 0;
            } elseif (!$steppedPast) {
                // A page full of entries with one timestamp, all handed over: go past that moment.
                $steppedPast = true;
                $params[$positionParam] = $lastTimestamp - $step;
            } else {
                return;
            }

            $from = (float) $lastTimestamp - 0.00001;
            $to = (float) $lastTimestamp + $step + 0.00001;
            $window = array_values(array_filter($window, static function (array $entry) use ($from, $to): bool {
                return $entry[0] >= $from && $entry[0] <= $to;
            }));
        }
    }

    /**
     * How far from the last entry a microtime cursor is put, in 1/10000 s, tried in this order:
     * the first is the normal one, each next one is used when a page brought nothing new.
     */
    private const MICRO_STEPS = [2, 1, 0, -1];

    /**
     * The cursor for the entries around and before a microtime, or null when every step was
     * tried. A cursor whose fourth decimal is 0 is never given (NewsMAN would read "5.777" as
     * 5.0777). It is a number, not text: a text of digits would travel in quotes.
     */
    private static function microCursor(float $last, int $rung): ?float
    {
        $units = (int) round($last * 10000);
        $used = -1;
        foreach (self::MICRO_STEPS as $offset) {
            // The normal step moves one further when it would end in a zero; the others are left out.
            $candidates = 2 === $offset ? [$units + 2, $units + 3] : [$units + $offset];
            foreach ($candidates as $candidate) {
                if (0 === $candidate % 10) {
                    continue;
                }
                if (++$used === $rung) {
                    return $candidate / 10000;
                }

                break;
            }
        }

        return null;
    }

    /**
     * @param mixed $timestamp
     */
    private static function isMicrotime($timestamp): bool
    {
        return is_float($timestamp) || (is_string($timestamp) && false !== strpos($timestamp, '.'));
    }
}
