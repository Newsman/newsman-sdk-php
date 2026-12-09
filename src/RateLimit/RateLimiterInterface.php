<?php

declare(strict_types=1);

namespace Newsman\Sdk\RateLimit;

use Newsman\Sdk\Exception\RateLimitException;

/**
 * Paces the API calls on the client side, so that NewsMAN's limits are not hit.
 */
interface RateLimiterInterface
{
    /**
     * Called before every API call, retries included. Returns when the call may be sent; it may
     * wait first.
     *
     * @param string $operation The operation id, for example "import.jsonl"
     *
     * @throws RateLimitException When the call would have to wait longer than the limiter accepts
     */
    public function acquire(string $operation): void;
}
