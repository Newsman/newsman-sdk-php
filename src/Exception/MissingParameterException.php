<?php

declare(strict_types=1);

namespace Newsman\Sdk\Exception;

/**
 * Error code 407: a required parameter was not sent.
 *
 * NewsMAN requires some parameters even when their value is null: send the null.
 */
class MissingParameterException extends ApiException
{
    /**
     * The name of the missing parameter, or null when the message does not name it.
     */
    public function getParameter(): ?string
    {
        if (1 === preg_match('/^Missing required param\s+(\S+)/i', $this->getMessage(), $matches)) {
            return $matches[1];
        }

        return null;
    }
}
