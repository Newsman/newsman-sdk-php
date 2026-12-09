<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Unit;

use Newsman\Sdk\ArrayClientProvider;
use Newsman\Sdk\Client;
use Newsman\Sdk\ClientProviderInterface;
use Newsman\Sdk\Config;
use Newsman\Sdk\Exception\InvalidArgumentException;
use Newsman\Sdk\Exception\NewsmanException;
use Newsman\Sdk\Testing\MockTransport;
use PHPUnit\Framework\TestCase;

final class ArrayClientProviderTest extends TestCase
{
    private function client(string $token): Client
    {
        return new Client(Config::fromToken($token), new MockTransport());
    }

    public function testAStoreWithItsOwnAccountGetsItsClientTheOthersTheDefaultOne(): void
    {
        $default = $this->client('7-abc');
        $romanian = $this->client('9-xyz');
        $provider = new ArrayClientProvider($default, ['ro' => $romanian, 3 => $romanian]);

        self::assertInstanceOf(ClientProviderInterface::class, $provider);
        self::assertSame($default, $provider->get());
        self::assertSame($romanian, $provider->get('ro'));
        self::assertSame($romanian, $provider->get(3));
        self::assertSame($romanian, $provider->get('3'));
        self::assertSame($default, $provider->get('de'));
        self::assertTrue($provider->isConfigured());
        self::assertTrue($provider->isConfigured('de'));
    }

    public function testWithoutADefaultClientOnlyTheListedStoresAreConfigured(): void
    {
        $provider = new ArrayClientProvider(null, ['ro' => $this->client('9-xyz')]);

        self::assertTrue($provider->isConfigured('ro'));
        self::assertFalse($provider->isConfigured());
        self::assertFalse($provider->isConfigured('de'));

        // One catch covers a store that is not configured and the API errors.
        $this->expectException(NewsmanException::class);
        $this->expectExceptionMessage('NewsMAN is not configured for this store.');
        $provider->get('de');
    }

    public function testAStoreOfAnotherKindIsRefused(): void
    {
        $provider = new ArrayClientProvider($this->client('7-abc'));

        $this->expectException(InvalidArgumentException::class);
        $provider->get(new \stdClass());
    }

    public function testOnlyClientsAreAccepted(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('store "ro"');
        new ArrayClientProvider(null, ['ro' => 'not a client']);
    }
}
