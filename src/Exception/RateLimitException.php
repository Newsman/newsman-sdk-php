<?php

declare(strict_types=1);

namespace Newsman\Sdk\Exception;

/**
 * Error code 15: the account-wide limit or the limit of the called method was exceeded.
 *
 * After the account-wide limit is hit, NewsMAN refuses the account for the next 60 seconds.
 */
class RateLimitException extends ApiException
{
    /**
     * True when the limit of the called method was hit, false when it was the account-wide limit.
     */
    public function isMethodLimit(): bool
    {
        return false !== stripos($this->getMessage(), 'For method');
    }

    /**
     * True when the SDK's own rate limiter refused the call before it was sent.
     */
    public function isClientSide(): bool
    {
        return 0 === $this->getHttpStatus();
    }
}
