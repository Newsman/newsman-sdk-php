<?php

declare(strict_types=1);

namespace Newsman\Sdk\Exception;

/**
 * Error code 403: the key is a limited-access key and the called method is outside its allowlist.
 */
class AccessDeniedException extends ApiException {}
