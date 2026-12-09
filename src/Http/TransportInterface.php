<?php

declare(strict_types=1);

namespace Newsman\Sdk\Http;

use Newsman\Sdk\Exception\TransportException;

/**
 * Sends one HTTP request and returns the response, whatever its status.
 */
interface TransportInterface
{
    /**
     * @throws TransportException When no HTTP response was received (DNS, connection, TLS, timeout)
     */
    public function send(Request $request): Response;
}
