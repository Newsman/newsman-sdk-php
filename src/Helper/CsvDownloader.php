<?php

declare(strict_types=1);

namespace Newsman\Sdk\Helper;

use Newsman\Sdk\Exception\InvalidArgumentException;
use Newsman\Sdk\Exception\InvalidResponseException;
use Newsman\Sdk\Exception\TransportException;

/**
 * Fetches the CSV files behind the links the "download" operations return.
 *
 *     $link = $newsman->download()->subscribed(1000);
 *     $downloader = new CsvDownloader();
 *     foreach ($downloader->rows($link) as $row) {    // ['email' => ..., 'firstname' => ...]
 *     }
 *     $downloader->save($link, '/path/subscribed.csv');
 *
 * A link works only from the IP address that asked for it (or the addresses given to
 * download.search), for a limited time and at most 100 times. NewsMAN builds the file when the
 * link is opened, so a large list takes a while. The file is streamed to disk, never held in memory.
 */
final class CsvDownloader
{
    private float $timeout;

    /** @var (\Closure(string, resource): int)|null */
    private ?\Closure $fetcher = null;

    /**
     * @param float                                   $timeout Seconds one download may take
     * @param (callable(string, resource): int)|null  $fetcher Writes the content of a URL to a stream and
     *                                                         returns the HTTP status (for tests)
     */
    public function __construct(float $timeout = 600.0, ?callable $fetcher = null)
    {
        if ($timeout <= 0) {
            throw new InvalidArgumentException('The timeout must be greater than zero.');
        }

        $this->timeout = $timeout;
        $this->fetcher = null === $fetcher ? null : \Closure::fromCallable($fetcher);
    }

    /**
     * Saves the file behind a download link. A file already at the path is replaced only when
     * the download succeeded.
     *
     * @return int The size of the saved file, in bytes
     *
     * @throws InvalidArgumentException When the link is not an https URL or the path cannot be written
     * @throws TransportException       When the download fails on the network
     * @throws InvalidResponseException When the link answers anything but the file (404 once it expired)
     */
    public function save(string $url, string $path): int
    {
        $this->assertDownloadUrl($url);

        // Downloaded next to the target and moved over it only when complete: a link that
        // expired or a network failure must not cost the file that was already there.
        $partial = $path . '.' . bin2hex(random_bytes(4)) . '.part';
        $stream = @fopen($partial, 'xb');
        if (false === $stream) {
            throw new InvalidArgumentException(sprintf('The file %s cannot be written.', $path));
        }

        try {
            $status = null !== $this->fetcher ? ($this->fetcher)($url, $stream) : $this->fetch($url, $stream);
        } catch (\Throwable $exception) {
            fclose($stream);
            @unlink($partial);

            throw $exception;
        }
        fclose($stream);

        if (200 !== $status) {
            $excerpt = (string) @file_get_contents($partial, false, null, 0, 500);
            @unlink($partial);

            throw new InvalidResponseException(
                sprintf('The download link answered HTTP %d%s.', $status, 404 === $status ? ' (it expired, or is used from another IP address)' : ''),
                'download',
                $status,
                $excerpt
            );
        }

        if (!@rename($partial, $path)) {
            @unlink($partial);

            throw new InvalidArgumentException(sprintf('The file %s cannot be written.', $path));
        }

        clearstatcache(true, $path);

        return (int) filesize($path);
    }

    /**
     * Reads the file behind a download link row by row. The first row of the file names the
     * columns; every row comes back as column name => value.
     *
     * @return \Generator<int, array<string, string>>
     *
     * @throws InvalidArgumentException When the link is not an https URL
     * @throws TransportException       When the download fails on the network, while iterating
     * @throws InvalidResponseException When the link answers anything but the file, while iterating
     */
    public function rows(string $url): \Generator
    {
        $this->assertDownloadUrl($url);

        return $this->readRows($url);
    }

    /**
     * @return \Generator<int, array<string, string>>
     */
    private function readRows(string $url): \Generator
    {
        $path = tempnam(sys_get_temp_dir(), 'newsman-csv-');
        if (false === $path) {
            throw new TransportException('A temporary file for the download could not be created.');
        }

        try {
            $this->save($url, $path);
            $stream = fopen($path, 'rb');
            if (false === $stream) {
                throw new TransportException('The downloaded file could not be read.');
            }

            try {
                // Step over the UTF-8 byte order mark, when the file starts with one: left in place,
                // it would hide the quote that opens the first column name.
                if ("\xEF\xBB\xBF" !== fread($stream, 3)) {
                    rewind($stream);
                }

                $header = null;
                while (true) {
                    $line = fgetcsv($stream, 0, ',', '"', '');
                    if (!is_array($line)) {
                        break;
                    }
                    if ([null] === $line) {
                        continue;
                    }
                    $fields = [];
                    foreach ($line as $field) {
                        $fields[] = (string) $field;
                    }
                    if (null === $header) {
                        $header = $fields;

                        continue;
                    }
                    $row = [];
                    foreach ($header as $index => $name) {
                        $row[$name] = $fields[$index] ?? '';
                    }
                    yield $row;
                }
            } finally {
                fclose($stream);
            }
        } finally {
            @unlink($path);
        }
    }

    /**
     * @param resource $stream
     */
    private function fetch(string $url, $stream): int
    {
        $handle = curl_init();
        if (false === $handle || '' === $url) {
            throw new TransportException('The cURL session could not be started.');
        }

        curl_setopt_array($handle, [
            CURLOPT_URL => $url,
            CURLOPT_FILE => $stream,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT_MS => (int) ceil($this->timeout * 1000),
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_ENCODING => '',
            CURLOPT_USERAGENT => 'newsman-sdk-php',
        ]);

        $ok = curl_exec($handle);
        $errorNumber = curl_errno($handle);
        $errorMessage = curl_error($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);

        if (\PHP_VERSION_ID < 80000) {
            curl_close($handle);
        }

        if (false === $ok || 0 !== $errorNumber) {
            throw new TransportException(
                sprintf('The download failed: %s (cURL error %d).', '' !== $errorMessage ? $errorMessage : 'no response', $errorNumber),
                $errorNumber
            );
        }

        return $status;
    }

    private function assertDownloadUrl(string $url): void
    {
        $parts = parse_url($url);
        $scheme = is_array($parts) && isset($parts['scheme']) ? strtolower($parts['scheme']) : '';
        $host = is_array($parts) && isset($parts['host']) ? strtolower($parts['host']) : '';

        if ('' === $host || ('https' !== $scheme && !('http' === $scheme && in_array($host, ['localhost', '127.0.0.1', '[::1]'], true)))) {
            throw new InvalidArgumentException('The download link must be an https URL.');
        }
    }
}
