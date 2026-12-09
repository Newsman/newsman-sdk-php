<?php

declare(strict_types=1);

namespace Newsman\Sdk\Mcp;

/**
 * A tool call that cannot be run as asked. The message is returned to the agent so it can
 * correct the call.
 *
 * @internal
 */
final class ToolError extends \RuntimeException {}
