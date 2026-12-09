<?php

declare(strict_types=1);

namespace Newsman\Sdk\Mcp;

/**
 * A JSON-RPC protocol error: the request itself is wrong. Its code is the JSON-RPC error code.
 *
 * @internal
 */
final class RpcError extends \RuntimeException {}
