<?php

declare(strict_types=1);

namespace Newsman\Sdk\Exception;

/**
 * NewsMAN (or something between it and us) answered with a response the API does not document:
 * a body that is not JSON, or a status other than 200 without the error envelope.
 */
class InvalidResponseException extends \RuntimeException implements NewsmanException
{
    private string $operation;

    private int $httpStatus;

    private string $bodyExcerpt;

    public function __construct(string $message, string $operation, int $httpStatus, string $body)
    {
        parent::__construct($message);

        $this->operation = $operation;
        $this->httpStatus = $httpStatus;
        $this->bodyExcerpt = substr($body, 0, 500);
    }

    public function getOperation(): string
    {
        return $this->operation;
    }

    public function getHttpStatus(): int
    {
        return $this->httpStatus;
    }

    /**
     * The first 500 bytes of the response body.
     */
    public function getBodyExcerpt(): string
    {
        return $this->bodyExcerpt;
    }
}
