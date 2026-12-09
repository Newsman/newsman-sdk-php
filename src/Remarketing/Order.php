<?php

declare(strict_types=1);

namespace Newsman\Sdk\Remarketing;

use Newsman\Sdk\Exception\InvalidArgumentException;

/**
 * An order of the shop, built step by step and sent with Helper\OrderSync.
 *
 *     $order = Order::create(1042)
 *         ->customer('john@example.org', 'John', 'Doe', '0723123456')
 *         ->addProduct(23, 3, 24.99, 'ZX-90')
 *         ->shipping(15)
 *         ->total(89.97, 'EUR');
 */
final class Order
{
    /** @var int|string */
    private $orderNo;

    private ?string $email = null;

    private string $firstname = '';

    private string $lastname = '';

    private string $phone = '';

    /** @var int|float|string|null */
    private $total;

    private ?string $currency = null;

    /** @var int|float|string */
    private $shipping = 0;

    /** @var int|float|string */
    private $fees = 0;

    /** @var array<string, mixed> status, created_at, discount, discount_code, rebates */
    private array $optional = [];

    /** @var array<int, array{id: int|string, quantity: int|float, price: int|float|string, variation_code: string}> */
    private array $products = [];

    /**
     * @param int|string $orderNo The order id of the shop: a text, or a whole number above 0
     */
    public function __construct($orderNo)
    {
        if ((!is_int($orderNo) && !is_string($orderNo)) || '' === trim((string) $orderNo) || '0' === trim((string) $orderNo) || (is_int($orderNo) && $orderNo < 1)) {
            throw new InvalidArgumentException('The order number must be a text, or a whole number above 0.');
        }

        $this->orderNo = $orderNo;
    }

    /**
     * @param int|string $orderNo The order id of the shop: a text, or a whole number above 0
     */
    public static function create($orderNo): self
    {
        return new self($orderNo);
    }

    public function customer(string $email, string $firstname, string $lastname, string $phone = ''): self
    {
        $this->email = trim($email);
        $this->firstname = $firstname;
        $this->lastname = $lastname;
        $this->phone = $phone;

        return $this;
    }

    /**
     * @param int|string       $id            The product id of the shop
     * @param int|float        $quantity      The quantity ordered
     * @param int|float|string $price         The sale price of one unit
     * @param string           $variationCode The variation ordered; empty when the product has none
     */
    public function addProduct($id, $quantity, $price, string $variationCode = ''): self
    {
        $this->products[] = [
            'id' => $id,
            'quantity' => $quantity,
            'price' => $price,
            'variation_code' => $variationCode,
        ];

        return $this;
    }

    /**
     * @param int|float|string $total    What the buyer pays in the end, after discounts and with shipping
     * @param string           $currency The currency of the prices, for example "EUR"
     */
    public function total($total, string $currency): self
    {
        $this->total = $total;
        $this->currency = $currency;

        return $this;
    }

    /**
     * @param int|float|string $amount The shipping fee; 0 when there is none
     */
    public function shipping($amount): self
    {
        $this->shipping = $amount;

        return $this;
    }

    /**
     * @param int|float|string $amount The fees; 0 when there are none
     */
    public function fees($amount): self
    {
        $this->fees = $amount;

        return $this;
    }

    /**
     * @param int|float|string $amount The amount the total was reduced by
     * @param string|null      $code   The discount code used, when there was one
     */
    public function discount($amount, ?string $code = null): self
    {
        $this->optional['discount'] = $amount;
        if (null !== $code) {
            $this->optional['discount_code'] = $code;
        }

        return $this;
    }

    /**
     * @param int|float|string $amount
     */
    public function rebates($amount): self
    {
        $this->optional['rebates'] = $amount;

        return $this;
    }

    /**
     * The status of the order, in the words of the shop platform (for example "processing").
     */
    public function status(string $status): self
    {
        $this->optional['status'] = $status;

        return $this;
    }

    /**
     * @param \DateTimeInterface|string $createdAt When the order was placed. A date object is sent
     *                                             in its own time zone, as "YYYY-MM-DD HH:MM:SS"
     */
    public function createdAt($createdAt): self
    {
        $this->optional['created_at'] = $createdAt instanceof \DateTimeInterface
            ? $createdAt->format('Y-m-d H:i:s')
            : (string) $createdAt;

        return $this;
    }

    /**
     * @return int|string
     */
    public function getOrderNo()
    {
        return $this->orderNo;
    }

    /**
     * The order without its products: the "order_details" parameter of remarketing.saveOrder.
     *
     * @return array<string, mixed>
     *
     * @throws InvalidArgumentException When the customer, the total or the products are missing
     */
    public function toDetails(): array
    {
        $missing = [];
        if (null === $this->email || '' === $this->email) {
            $missing[] = 'the customer (customer())';
        }
        if (null === $this->total || null === $this->currency || '' === $this->currency) {
            $missing[] = 'the total and the currency (total())';
        }
        if ([] === $this->products) {
            $missing[] = 'at least one product (addProduct())';
        }
        if ([] !== $missing) {
            throw new InvalidArgumentException(sprintf('Order %s is missing %s.', (string) $this->orderNo, implode(', ', $missing)));
        }

        return [
            'order_no' => $this->orderNo,
            'email' => $this->email,
            'firstname' => $this->firstname,
            'lastname' => $this->lastname,
            'phone' => $this->phone,
        ] + $this->optional + [
            'shipping' => $this->shipping,
            'fees' => $this->fees,
            'total' => $this->total,
            'currency' => $this->currency,
        ];
    }

    /**
     * The "order_products" parameter of remarketing.saveOrder.
     *
     * @return array<int, array{id: int|string, quantity: int|float, price: int|float|string, variation_code: string}>
     */
    public function toProducts(): array
    {
        return $this->products;
    }

    /**
     * The order with its products: one item of the "orders" parameter of remarketing.saveOrders.
     *
     * @return array<string, mixed>
     *
     * @throws InvalidArgumentException When the customer, the total or the products are missing
     */
    public function toArray(): array
    {
        return $this->toDetails() + ['products' => $this->products];
    }
}
