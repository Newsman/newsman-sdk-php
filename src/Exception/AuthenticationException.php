<?php

declare(strict_types=1);

namespace Newsman\Sdk\Exception;

/**
 * The credentials were refused: a malformed Authorization header (code 21), a key that does not
 * match the account (code 403) or a user id that does not exist (code 501).
 *
 * A key that worked before and now fails was revoked: connect the account again, do not retry.
 */
class AuthenticationException extends ApiException {}
