<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Unit;

use Newsman\Sdk\Config;
use Newsman\Sdk\Exception\InvalidArgumentException;
use Newsman\Sdk\Tests\TestCase;

final class ConfigTest extends TestCase
{
    /**
     * @return array<string, array{0: string}>
     */
    public static function badTokens(): array
    {
        $tokens = ['', 'abc', '123', '123-', '-abc', '12 3-abc', 'abc-123-x y'];

        return array_combine($tokens, array_map(static function (string $token): array {
            return [$token];
        }, $tokens));
    }

    /**
     * @dataProvider badTokens
     */
    public function testABadTokenIsRefused(string $token): void
    {
        $error = $this->thrownBy(static function () use ($token) {
            new Config($token);
        });

        $this->assertInstanceOf(InvalidArgumentException::class, $error);
    }

    public function testTheTokenIsTrimmed(): void
    {
        $this->assertSame('99-KEYkey123', (new Config(" 99-KEYkey123 \n"))->getToken());
    }

    public function testTheUserIdIsTakenFromTheToken(): void
    {
        $this->assertSame('99', (new Config(" 99-KEYkey123 \n"))->getUserId());
    }

    public function testTheEndpointGetsATrailingSlash(): void
    {
        $config = (new Config('99-KEYkey123'))->withEndpoint('https://api.example.com/v2');

        $this->assertSame('https://api.example.com/v2/', $config->getEndpoint());
    }

    public function testChangingTheEndpointLeavesTheOriginalConfigUntouched(): void
    {
        $config = new Config('99-KEYkey123');
        $config->withEndpoint('https://api.example.com/v2');

        $this->assertSame(Config::DEFAULT_ENDPOINT, $config->getEndpoint());
    }

    public function testAnHttpEndpointIsAllowedOnLocalhost(): void
    {
        $config = (new Config('99-KEYkey123'))->withEndpoint('http://localhost:8080/v2/');

        $this->assertSame('http://localhost:8080/v2/', $config->getEndpoint());
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function badEndpoints(): array
    {
        $endpoints = ['http://api.example.com/v2/', 'ftp://x/', 'api.newsman.app/v2', 'https://u:p@x.ro/v2/', 'https://x.ro/v2/?a=1'];

        return array_combine($endpoints, array_map(static function (string $endpoint): array {
            return [$endpoint];
        }, $endpoints));
    }

    /**
     * @dataProvider badEndpoints
     */
    public function testABadEndpointIsRefused(string $endpoint): void
    {
        $config = new Config('99-KEYkey123');

        $error = $this->thrownBy(static function () use ($config, $endpoint) {
            $config->withEndpoint($endpoint);
        });

        $this->assertInstanceOf(InvalidArgumentException::class, $error);
    }
}
