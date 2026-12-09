<?php

declare(strict_types=1);

namespace Newsman\Sdk\Cli;

/**
 * The exit codes of the command line tool. They are part of its contract: scripts and agents
 * may rely on them.
 */
final class ExitCode
{
    public const OK = 0;

    /** An error the tool did not expect. */
    public const FAILURE = 1;

    /** The command line is wrong: unknown command, operation or option, a missing or malformed value. */
    public const USAGE = 2;

    /** No token is configured, NewsMAN refused the token, or the key may not call the method. */
    public const AUTH = 3;

    /** NewsMAN answered with an error (see the code and the message). */
    public const API = 4;

    /** A rate limit was reached. */
    public const RATE_LIMIT = 5;

    /** NewsMAN could not be reached, or its answer could not be read. */
    public const NETWORK = 6;

    /** The tool refused to run the operation: read-only mode, or a confirmation that was not given. */
    public const REFUSED = 7;

    private function __construct() {}
}
