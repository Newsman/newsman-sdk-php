<?php

declare(strict_types=1);

namespace Newsman\Sdk\Cli;

use Newsman\Sdk\Http\Request;
use Newsman\Sdk\Http\Response;
use Newsman\Sdk\Http\TransportInterface;

/**
 * Sends nothing: keeps the request so it can be shown.
 */
final class DryRunTransport implements TransportInterface
{
    private ?Request $request = null;

    public function send(Request $request): Response
    {
        $this->request = $request;

        return new Response(200, [], 'null');
    }

    public function getRequest(): ?Request
    {
        return $this->request;
    }
}
