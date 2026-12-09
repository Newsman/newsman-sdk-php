<?php

declare(strict_types=1);

namespace Newsman\Sdk\Exception;

/**
 * The OAuth flow failed: the customer did not approve, the callback does not belong to the
 * request, or NewsMAN refused the code or the token.
 */
class OAuthException extends \RuntimeException implements NewsmanException
{
    /** The customer did not approve, or cannot approve yet. */
    public const ERROR_ACCESS_DENIED = 'access_denied';

    /** There is no list the customer can grant access to. */
    public const ERROR_MISSING_LISTS = 'missing_lists';

    /** NewsMAN could not complete the step; nothing was stored and the step can be tried again. */
    public const ERROR_SERVER_ERROR = 'server_error';

    /** The code is unknown, older than five hours, or its grant is gone: run the flow again. */
    public const ERROR_INVALID_GRANT = 'invalid_grant';

    /** The client secret is missing or wrong, or the code belongs to another client. */
    public const ERROR_INVALID_CLIENT = 'invalid_client';

    public const ERROR_INVALID_REQUEST = 'invalid_request';
    public const ERROR_UNSUPPORTED_GRANT_TYPE = 'unsupported_grant_type';
    public const ERROR_REDIRECT_URI_MISMATCH = 'redirect_uri_mismatch';

    /** The key is already revoked or unknown. */
    public const ERROR_INVALID_TOKEN = 'invalid_token';

    /** The key belongs to the NewsMAN mobile app and cannot be revoked through OAuth. */
    public const ERROR_UNSUPPORTED_TOKEN_TYPE = 'unsupported_token_type';

    /** Set by the SDK: the "state" of the callback is not the one the flow started with. */
    public const ERROR_STATE_MISMATCH = 'state_mismatch';

    /** Set by the SDK: the answer of NewsMAN could not be read. */
    public const ERROR_INVALID_RESPONSE = 'invalid_response';

    private string $error;

    private string $errorDescription;

    public function __construct(string $error, string $errorDescription = '')
    {
        parent::__construct('' === $errorDescription ? $error : $error . ': ' . $errorDescription);

        $this->error = $error;
        $this->errorDescription = $errorDescription;
    }

    /**
     * The OAuth error value, for example "access_denied". See the ERROR_* constants.
     */
    public function getError(): string
    {
        return $this->error;
    }

    public function getErrorDescription(): string
    {
        return $this->errorDescription;
    }

    /**
     * True when the customer pressed the decline button: a normal outcome, not a failure.
     */
    public function isDeclinedByUser(): bool
    {
        return self::ERROR_ACCESS_DENIED === $this->error && 'end-user denied authorization' === $this->errorDescription;
    }
}
