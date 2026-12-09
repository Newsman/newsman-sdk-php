<?php

declare(strict_types=1);

namespace Newsman\Sdk\Cli;

/**
 * The tool will not run the operation: read-only mode, or a confirmation that was not given.
 */
final class RefusedException extends \RuntimeException {}
