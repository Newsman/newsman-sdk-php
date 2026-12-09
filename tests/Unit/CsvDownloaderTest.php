<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Unit;

use Newsman\Sdk\Exception as E;
use Newsman\Sdk\Helper\CsvDownloader;
use Newsman\Sdk\Tests\TestCase;

final class CsvDownloaderTest extends TestCase
{
    private const URL = 'https://api.newsman.app/files/x/list.csv';

    /** @var string */
    private $file = '';

    protected function setUp(): void
    {
        $this->file = sys_get_temp_dir() . '/newsman-csv-test-' . getmypid() . '.csv';
    }

    protected function tearDown(): void
    {
        if (is_file($this->file)) {
            unlink($this->file);
        }
    }

    private function downloader(): CsvDownloader
    {
        return new CsvDownloader(10, function (string $url, $stream): int {
            fwrite($stream, "\xEF\xBB\xBF\"email\",\"firstname\",\"x\"\n\"a@x.ro\",\"Ion \"\"Nelu\"\"\",\"1,2\"\n\nb@x.ro,\"multi\nline\"\n");

            return 200;
        });
    }

    public function testRowsAreReadAsRecordsKeyedByTheHeader(): void
    {
        $rows = iterator_to_array($this->downloader()->rows(self::URL));

        self::assertSame([
            ['email' => 'a@x.ro', 'firstname' => 'Ion "Nelu"', 'x' => '1,2'],
            ['email' => 'b@x.ro', 'firstname' => "multi\nline", 'x' => ''],
        ], $rows);
    }

    public function testSaveWritesTheFileAndGivesBackItsSize(): void
    {
        $size = $this->downloader()->save(self::URL, $this->file);

        self::assertSame(filesize($this->file), $size);
        self::assertGreaterThan(20, filesize($this->file));
    }

    public function testASaveThatGetsA404ThrowsAndLeavesNoFile(): void
    {
        $downloader = new CsvDownloader(10, function (string $url, $stream): int {
            fwrite($stream, 'Not Found');

            return 404;
        });

        $error = $this->thrownBy(function () use ($downloader): void {
            $downloader->save(self::URL, $this->file);
        });

        self::assertInstanceOf(E\InvalidResponseException::class, $error);
        self::assertSame(404, $error->getHttpStatus());
        self::assertSame('Not Found', $error->getBodyExcerpt());
        self::assertFileDoesNotExist($this->file);
    }

    public function testRowsRefusesAnAddressThatIsNotHttps(): void
    {
        $downloader = $this->downloader();

        $error = $this->thrownBy(function () use ($downloader): void {
            $downloader->rows('http://evil.example/x.csv');
        });

        self::assertInstanceOf(E\InvalidArgumentException::class, $error);
    }

    public function testSaveRefusesAFileAddress(): void
    {
        $downloader = $this->downloader();

        $error = $this->thrownBy(function () use ($downloader): void {
            $downloader->save('file:///etc/passwd', $this->file);
        });

        self::assertInstanceOf(E\InvalidArgumentException::class, $error);
    }

    public function testAFailedDownloadLeavesTheFileThatWasAlreadyThere(): void
    {
        file_put_contents($this->file, 'the export of yesterday');
        $expired = new CsvDownloader(10, static function (string $url, $stream): int {
            fwrite($stream, 'Not found');

            return 404;
        });
        $broken = new CsvDownloader(10, static function (string $url, $stream): int {
            fwrite($stream, 'half a fi');

            throw new E\TransportException('Connection reset');
        });

        self::assertInstanceOf(E\InvalidResponseException::class, $this->thrownBy(function () use ($expired): void {
            $expired->save(self::URL, $this->file);
        }));
        self::assertInstanceOf(E\TransportException::class, $this->thrownBy(function () use ($broken): void {
            $broken->save(self::URL, $this->file);
        }));

        self::assertSame('the export of yesterday', file_get_contents($this->file));
        self::assertSame([], glob($this->file . '.*') ?: [], 'no partial download is left behind');
    }

    public function testASuccessfulDownloadReplacesTheFileThatWasAlreadyThere(): void
    {
        file_put_contents($this->file, 'the export of yesterday');

        $size = $this->downloader()->save(self::URL, $this->file);

        self::assertSame($size, filesize($this->file));
        self::assertStringContainsString('a@x.ro', (string) file_get_contents($this->file));
        self::assertSame([], glob($this->file . '.*') ?: []);
    }
}
