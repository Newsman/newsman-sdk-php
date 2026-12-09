<?php

declare(strict_types=1);

namespace Newsman\Sdk\Exception;

/**
 * Error code 500: an internal error inside NewsMAN. Worth reporting to NewsMAN when it persists.
 */
class ServerException extends ApiException {}
