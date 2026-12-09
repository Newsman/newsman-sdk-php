<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Unit;

use Newsman\Sdk\Cli\ExitCode;
use Newsman\Sdk\Tests\TestCase;

final class ExitCodeTest extends TestCase
{
    /**
     * Scripts branch on these numbers, so they are part of the public contract of the tool.
     */
    public function testTheExitCodesKeepTheirDocumentedValues(): void
    {
        self::assertSame(0, ExitCode::OK);
        self::assertSame(1, ExitCode::FAILURE);
        self::assertSame(2, ExitCode::USAGE);
        self::assertSame(3, ExitCode::AUTH);
        self::assertSame(4, ExitCode::API);
        self::assertSame(5, ExitCode::RATE_LIMIT);
        self::assertSame(6, ExitCode::NETWORK);
        self::assertSame(7, ExitCode::REFUSED);
    }
}
