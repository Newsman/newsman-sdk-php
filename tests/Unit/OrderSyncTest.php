<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Unit;

use Newsman\Sdk\Exception as E;
use Newsman\Sdk\Helper\OrderSync;
use Newsman\Sdk\Remarketing\Order;
use Newsman\Sdk\Tests\TestCase;

final class OrderSyncTest extends TestCase
{
    private function threeOrderResults(): array
    {
        return [
            ['125811' => ['saved' => true, 'errors' => []], '125812' => ['saved' => false, 'errors' => ['missing products']]],
            ['7' => ['saved' => true, 'errors' => []]],
        ];
    }

    public function testOrdersAreSavedInChunksAndTheResultsAreMerged(): void
    {
        [$client, $transport] = $this->mockClient();
        [$first, $second] = $this->threeOrderResults();
        $transport->queueResult($first)->queueResult($second);

        $result = (new OrderSync($client, 2))->saveOrders(9, [['order_no' => 125811], ['order_no' => 125812], ['order_no' => 7]]);

        self::assertSame([125811, 125812, 7], array_keys($result));
        self::assertSame(['missing products'], $result[125812]['errors']);
        self::assertCount(2, $transport->getRequests());
        self::assertCount(2, $this->bodyOf($transport, 0)['orders']);
    }

    public function testAChunkSizeAboveTheMaximumIsRefused(): void
    {
        [$client] = $this->mockClient();

        $error = $this->thrownBy(function () use ($client): void {
            new OrderSync($client, 5001);
        });

        self::assertInstanceOf(E\InvalidArgumentException::class, $error);
    }

    private function order(): Order
    {
        return Order::create(1042)->customer('john@x.ro', 'John', 'Doe', '0723')->addProduct(23, 3, 24.99, 'ZX-90')->addProduct('sku-2', 1, '10.00')->shipping(15)->discount(5, 'SAVE5')->status('processing')->createdAt(new \DateTimeImmutable('2026-12-05 10:11:12', new \DateTimeZone('Europe/Bucharest')))->total(94.97, 'EUR');
    }

    public function testSavingOneOrderGivesBackTheIdOfTheApi(): void
    {
        [$client, $transport] = $this->mockClient();
        $transport->queueResult('1111-2222');

        self::assertSame('1111-2222', (new OrderSync($client))->saveOrder(9, $this->order()));
    }

    public function testSavingOneOrderSplitsTheDetailsFromTheProducts(): void
    {
        [$client, $transport] = $this->mockClient();
        $transport->queueResult('1111-2222');
        (new OrderSync($client))->saveOrder(9, $this->order());
        $body = $this->bodyOf($transport);

        self::assertSame('/remarketing/saveOrder', substr($transport->getLastRequest()->getUrl(), -22));
        self::assertSame(1042, $body['order_details']['order_no']);
        self::assertArrayNotHasKey('products', $body['order_details']);
        self::assertCount(2, $body['order_products']);
        self::assertSame(94.97, $body['order_details']['total']);
    }

    public function testSavingOrdersAcceptsObjectsAndArrays(): void
    {
        [$client, $transport] = $this->mockClient();
        $transport->queueResult(['1042' => ['saved' => true, 'errors' => []], 'A-7' => ['saved' => true, 'errors' => []]]);

        $result = (new OrderSync($client))->saveOrders(9, [$this->order(), ['order_no' => 'A-7', 'products' => []]]);
        $body = $this->bodyOf($transport);

        self::assertCount(2, $body['orders']);
        self::assertSame(23, $body['orders'][0]['products'][0]['id']);
        self::assertSame('A-7', $body['orders'][1]['order_no']);
        self::assertTrue($result[1042]['saved']);
    }
}
