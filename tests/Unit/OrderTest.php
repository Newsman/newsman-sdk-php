<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Unit;

use Newsman\Sdk\Exception as E;
use Newsman\Sdk\Remarketing\Order;
use Newsman\Sdk\Tests\TestCase;

final class OrderTest extends TestCase
{
    public function testTheOrderBecomesAnArray(): void
    {
        $order = Order::create(1042)->customer('john@x.ro', 'John', 'Doe', '0723')->addProduct(23, 3, 24.99, 'ZX-90')->addProduct('sku-2', 1, '10.00')->shipping(15)->discount(5, 'SAVE5')->status('processing')->createdAt(new \DateTimeImmutable('2026-12-05 10:11:12', new \DateTimeZone('Europe/Bucharest')))->total(94.97, 'EUR');

        self::assertSame([
            'order_no' => 1042,
            'email' => 'john@x.ro',
            'firstname' => 'John',
            'lastname' => 'Doe',
            'phone' => '0723',
            'discount' => 5,
            'discount_code' => 'SAVE5',
            'status' => 'processing',
            'created_at' => '2026-12-05 10:11:12',
            'shipping' => 15,
            'fees' => 0,
            'total' => 94.97,
            'currency' => 'EUR',
            'products' => [
                ['id' => 23, 'quantity' => 3, 'price' => 24.99, 'variation_code' => 'ZX-90'],
                ['id' => 'sku-2', 'quantity' => 1, 'price' => '10.00', 'variation_code' => ''],
            ],
        ], $order->toArray());
    }

    /**
     * @return array<string, array{0: callable}>
     */
    public static function invalidOrders(): array
    {
        return [
            'order number 0' => [static function (): void {
                Order::create(0);
            }],
            'order number "0"' => [static function (): void {
                Order::create('0');
            }],
            'empty order number' => [static function (): void {
                Order::create('');
            }],
            'no customer and no products' => [static function (): void {
                Order::create(5)->toArray();
            }],
            'no products' => [static function (): void {
                Order::create(5)->customer('a@x.ro', 'A', 'B')->total(1, 'EUR')->toArray();
            }],
        ];
    }

    /**
     * @dataProvider invalidOrders
     */
    public function testAnInvalidOrderIsRefused(callable $build): void
    {
        $error = $this->thrownBy($build);

        self::assertInstanceOf(E\InvalidArgumentException::class, $error);
    }
}
