<?php

declare(strict_types=1);

namespace Newsman\Sdk\Exception;

/**
 * NewsMAN refused the call and returned its error envelope: {"err": true, "message": ..., "code": ...}.
 *
 * The error code is an API code, not an HTTP status: NewsMAN answers HTTP 400 for every error.
 * The same number can mean different things on different methods, so read the code together
 * with the operation.
 */
class ApiException extends \RuntimeException implements NewsmanException
{
    public const CODE_RATE_LIMIT = 15;
    public const CODE_INVALID_AUTHORIZATION_HEADER = 21;
    public const CODE_FORBIDDEN = 403;
    public const CODE_NOT_FOUND = 404;
    public const CODE_MISSING_PARAM = 407;
    public const CODE_INTERNAL_ERROR = 500;
    public const CODE_NO_SUCH_USER = 501;

    private string $operation;

    private int $httpStatus;

    final public function __construct(string $message, int $errorCode, string $operation, int $httpStatus = 400)
    {
        parent::__construct($message, $errorCode);

        $this->operation = $operation;
        $this->httpStatus = $httpStatus;
    }

    /**
     * Builds the most specific exception for an error envelope.
     *
     * The account-level errors are told apart by code and message, because methods reuse some of
     * their codes (403, 404, 501) with other meanings.
     */
    public static function fromEnvelope(string $message, int $errorCode, string $operation, int $httpStatus = 400): self
    {
        switch ($errorCode) {
            case self::CODE_RATE_LIMIT:
                return new RateLimitException($message, $errorCode, $operation, $httpStatus);

            case self::CODE_INVALID_AUTHORIZATION_HEADER:
                return new AuthenticationException($message, $errorCode, $operation, $httpStatus);

            case self::CODE_FORBIDDEN:
                if (0 === stripos($message, 'Invalid API Key')) {
                    return new AuthenticationException($message, $errorCode, $operation, $httpStatus);
                }
                if (1 === preg_match('/^API method .+ not allowed for this key/i', $message)) {
                    return new AccessDeniedException($message, $errorCode, $operation, $httpStatus);
                }
                break;

            case self::CODE_NOT_FOUND:
                if (1 === preg_match('/^Unknown (namespace|method)\b/i', $message)) {
                    return new UnknownOperationException($message, $errorCode, $operation, $httpStatus);
                }
                break;

            case self::CODE_MISSING_PARAM:
                if (0 === stripos($message, 'Missing required param')) {
                    return new MissingParameterException($message, $errorCode, $operation, $httpStatus);
                }
                break;

            case self::CODE_INTERNAL_ERROR:
                return new ServerException($message, $errorCode, $operation, $httpStatus);

            case self::CODE_NO_SUCH_USER:
                if (0 === stripos($message, 'No such user found')) {
                    return new AuthenticationException($message, $errorCode, $operation, $httpStatus);
                }
                break;
        }

        return new self($message, $errorCode, $operation, $httpStatus);
    }

    /**
     * The API error code of the envelope. Same value as getCode().
     */
    public function getErrorCode(): int
    {
        return (int) $this->getCode();
    }

    /**
     * The operation that failed, for example "subscriber.saveSubscribe".
     */
    public function getOperation(): string
    {
        return $this->operation;
    }

    public function getHttpStatus(): int
    {
        return $this->httpStatus;
    }
}
