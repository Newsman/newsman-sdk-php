<?php

declare(strict_types=1);

namespace Newsman\Sdk\Exception;

/**
 * The SDK was called with a value it cannot use. Nothing was sent to NewsMAN.
 */
class InvalidArgumentException extends \InvalidArgumentException implements NewsmanException {}
