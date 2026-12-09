<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Live;

use Newsman\Sdk\Client;
use PHPUnit\Framework\TestCase;

/**
 * Base of the tests that call the real API. They are skipped unless NEWSMAN_API_TOKEN is set.
 */
abstract class LiveTestCase extends TestCase
{
    /** @var string */
    protected $token = '';

    /** @var Client */
    protected $live;

    protected function setUp(): void
    {
        $token = getenv('NEWSMAN_API_TOKEN');
        if (false === $token || '' === $token) {
            self::markTestSkipped('NEWSMAN_API_TOKEN is not set.');
        }
        $this->token = $token;
        $this->live = Client::create($token);
    }

    /**
     * The test list: live tests that use it are skipped without NEWSMAN_TEST_LIST_ID.
     */
    protected function testListId(): int
    {
        $listId = getenv('NEWSMAN_TEST_LIST_ID');
        if (false === $listId || '' === $listId) {
            self::markTestSkipped('NEWSMAN_TEST_LIST_ID is not set.');
        }

        return (int) $listId;
    }

    /**
     * The test address: live tests that use it are skipped without NEWSMAN_TEST_EMAIL.
     */
    protected function testEmail(): string
    {
        $email = getenv('NEWSMAN_TEST_EMAIL');
        if (false === $email || '' === $email) {
            self::markTestSkipped('NEWSMAN_TEST_EMAIL is not set.');
        }

        return $email;
    }

    /**
     * The SMTP account of the test list: live tests that use it are skipped without
     * NEWSMAN_SMTP_ACCOUNT_ID.
     */
    protected function smtpAccountId(): string
    {
        $accountId = getenv('NEWSMAN_SMTP_ACCOUNT_ID');
        if (false === $accountId || '' === $accountId) {
            self::markTestSkipped('NEWSMAN_SMTP_ACCOUNT_ID is not set.');
        }

        return $accountId;
    }
}
