<?php

declare(strict_types=1);

namespace Newsman\Sdk\Exception;

/**
 * No HTTP response was received: DNS, connection, TLS or timeout failure.
 *
 * The call may or may not have reached NewsMAN.
 */
class TransportException extends \RuntimeException implements NewsmanException {}
