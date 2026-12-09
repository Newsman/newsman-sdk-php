<?php

declare(strict_types=1);

namespace Newsman\Sdk\Exception;

/**
 * Implemented by every exception the SDK throws: catch it to catch them all.
 */
interface NewsmanException extends \Throwable {}
