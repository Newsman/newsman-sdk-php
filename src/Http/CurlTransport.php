<?php

declare(strict_types=1);

namespace Newsman\Sdk\Http;

use Newsman\Sdk\Exception\TransportException;

/**
 * The default transport: PHP's cURL extension, no other dependency.
 */
final class CurlTransport implements TransportInterface
{
    /** @var array<int, mixed> */
    private array $curlOptions;

    /**
     * @param array<int, mixed> $curlOptions Extra CURLOPT_* options, for example a proxy:
     *                                       [CURLOPT_PROXY => 'http://proxy.example:3128'].
     *                                       They cannot switch off the TLS certificate checks.
     */
    public function __construct(array $curlOptions = [])
    {
        unset($curlOptions[CURLOPT_SSL_VERIFYPEER], $curlOptions[CURLOPT_SSL_VERIFYHOST]);
        $this->curlOptions = $curlOptions;
    }

    public function send(Request $request): Response
    {
        $handle = curl_init();
        if (false === $handle) {
            throw new TransportException('The cURL session could not be started.');
        }

        $headerLines = [];
        foreach ($request->getHeaders() as $name => $value) {
            $headerLines[] = $name . ': ' . $value;
        }

        /** @var array<string, string> $responseHeaders */
        $responseHeaders = [];

        $options = $this->curlOptions + [
            CURLOPT_URL => $request->getUrl(),
            CURLOPT_CUSTOMREQUEST => $request->getMethod(),
            CURLOPT_HTTPHEADER => $headerLines,
            CURLOPT_TIMEOUT_MS => (int) ceil($request->getTimeout() * 1000),
            CURLOPT_CONNECTTIMEOUT_MS => (int) ceil($request->getConnectTimeout() * 1000),
            CURLOPT_ENCODING => '',
        ];
        // Never overridable: the body must come back as a string, a redirect must not carry the
        // token to another host, and the TLS certificate is always checked.
        $options[CURLOPT_RETURNTRANSFER] = true;
        $options[CURLOPT_FOLLOWLOCATION] = false;
        $options[CURLOPT_SSL_VERIFYPEER] = true;
        $options[CURLOPT_SSL_VERIFYHOST] = 2;
        $options[CURLOPT_HEADERFUNCTION] = static function ($curl, string $line) use (&$responseHeaders): int {
            $colon = strpos($line, ':');
            if (false !== $colon) {
                $responseHeaders[strtolower(trim(substr($line, 0, $colon)))] = trim(substr($line, $colon + 1));
            }

            return strlen($line);
        };
        if ('GET' !== $request->getMethod() && 'HEAD' !== $request->getMethod()) {
            $options[CURLOPT_POSTFIELDS] = $request->getBody();
        }

        curl_setopt_array($handle, $options);

        $body = curl_exec($handle);
        $errorNumber = curl_errno($handle);
        $errorMessage = curl_error($handle);
        $statusCode = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);

        if (\PHP_VERSION_ID < 80000) {
            curl_close($handle);
        }

        if (!is_string($body) || 0 !== $errorNumber) {
            throw new TransportException(
                sprintf(
                    'The request to %s failed: %s (cURL error %d).',
                    (string) parse_url($request->getUrl(), PHP_URL_HOST),
                    '' !== $errorMessage ? $errorMessage : 'no response',
                    $errorNumber
                ),
                $errorNumber
            );
        }

        return new Response($statusCode, $responseHeaders, $body);
    }
}
