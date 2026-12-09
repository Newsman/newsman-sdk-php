<?php

declare(strict_types=1);

namespace Newsman\Sdk\Helper;

use Newsman\Sdk\Client;
use Newsman\Sdk\Exception\InvalidArgumentException;
use Newsman\Sdk\Exception\NewsmanException;
use Newsman\Sdk\Remarketing\Order;

/**
 * Sends any number of orders to NewsMAN remarketing, in calls of a bounded size.
 *
 *     $sync = new OrderSync($newsman);
 *     $sync->saveOrder(1000, $order);                 // one order, now
 *     $results = $sync->saveOrders(1000, $orders);    // any iterable of orders
 *
 * NewsMAN accepts up to 5000 orders per call and saves them in the background.
 */
final class OrderSync
{
    public const MAX_ORDERS_PER_CALL = 5000;

    private Client $client;

    private int $ordersPerCall;

    /**
     * @param int $ordersPerCall The most orders sent in one API call
     */
    public function __construct(Client $client, int $ordersPerCall = 1000)
    {
        if ($ordersPerCall < 1 || $ordersPerCall > self::MAX_ORDERS_PER_CALL) {
            throw new InvalidArgumentException(sprintf('Orders per call must be between 1 and %d.', self::MAX_ORDERS_PER_CALL));
        }

        $this->client = $client;
        $this->ordersPerCall = $ordersPerCall;
    }

    /**
     * Saves one order right away.
     *
     * @param int|string                 $listId The list linked to the website
     * @param Order|array<string, mixed> $order  An Order, or an array in the shape of one item of
     *                                           remarketing.saveOrders (the order fields plus "products")
     *
     * @return string|bool The NewsMAN id of the saved purchase; "already_saved" when the same order
     *                     was received in the last hour; false when it could not be queued
     *
     * @throws InvalidArgumentException When the order is incomplete; nothing is sent
     * @throws NewsmanException         When the call fails
     */
    public function saveOrder($listId, $order)
    {
        $data = $order instanceof Order ? $order->toArray() : $order;
        if (!is_array($data)) {
            throw new InvalidArgumentException('The order must be an Order or an array.');
        }
        $products = $data['products'] ?? [];
        unset($data['products']);

        $result = $this->client->call('remarketing.saveOrder', [
            'list_id' => $listId,
            'order_details' => $data,
            'order_products' => $products,
        ]);

        return is_string($result) ? $result : (bool) $result;
    }

    /**
     * Saves any number of orders, in the background on NewsMAN's side.
     *
     * @param int|string                           $listId The list linked to the website
     * @param iterable<Order|array<string, mixed>> $orders Order objects, or arrays in the shape remarketing.saveOrders
     *                                                     documents (order_no, email, firstname, lastname, products, ...)
     *
     * @return array<int|string, array<string, mixed>> order_no => ["saved" => bool, "errors" => string[]].
     *                                                 NewsMAN leaves out an order whose order_no it does not accept.
     *
     * @throws InvalidArgumentException When an Order is incomplete; the orders of earlier calls are already queued
     * @throws NewsmanException         When a call fails; the orders of earlier calls are already queued
     */
    public function saveOrders($listId, iterable $orders): array
    {
        $results = [];
        $batch = [];

        foreach ($orders as $order) {
            $batch[] = $order instanceof Order ? $order->toArray() : $order;
            if (count($batch) >= $this->ordersPerCall) {
                $results = $this->send($listId, $batch, $results);
                $batch = [];
            }
        }

        if ([] !== $batch) {
            $results = $this->send($listId, $batch, $results);
        }

        return $results;
    }

    /**
     * @param int|string                              $listId
     * @param array<int, array<string, mixed>>        $batch
     * @param array<int|string, array<string, mixed>> $results
     *
     * @return array<int|string, array<string, mixed>>
     */
    private function send($listId, array $batch, array $results): array
    {
        $answer = $this->client->call('remarketing.saveOrders', ['list_id' => $listId, 'orders' => $batch]);

        if (is_array($answer)) {
            foreach ($answer as $orderNo => $result) {
                // Not array_merge(): order numbers are often integers and must stay the keys.
                $entry = ['saved' => (bool) $result, 'errors' => []];
                if (is_array($result)) {
                    $entry = [];
                    foreach ($result as $key => $value) {
                        $entry[(string) $key] = $value;
                    }
                }
                $results[$orderNo] = $entry;
            }
        }

        return $results;
    }
}
