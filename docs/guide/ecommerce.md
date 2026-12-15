# Ecommerce: orders and the tracking script

NewsMAN Remarketing needs two things from a shop: the orders, and what visitors do on the
site. The orders are sent from the server; the visits are reported by a script in the page.

## Orders

```php
use Newsman\Sdk\Helper\OrderSync;
use Newsman\Sdk\Remarketing\Order;

$order = Order::create(1042)
    ->customer('john@example.org', 'John', 'Doe', '0723123456')
    ->addProduct(23, 3, 24.99, 'ZX-90')        // id, quantity, unit price, variation
    ->addProduct('sku-2', 1, 10.00)
    ->shipping(15)
    ->discount(5, 'SAVE5')
    ->status('processing')
    ->createdAt(new DateTimeImmutable())
    ->total(94.97, 'EUR');

$sync = new OrderSync($newsman);
$sync->saveOrder($listId, $order);                     // one order, when it is placed
```

For the order history of a shop, send any number of orders; the SDK groups them into calls and
NewsMAN saves them in the background:

```php
$results = $sync->saveOrders($listId, $orders);        // any iterable of Order objects or arrays
```

`$listId` is the list linked to the website in NewsMAN.

A call carries up to 5000 orders, and NewsMAN takes 30 such calls a minute (together with
`remarketing.saveOrdersFromXML`). For a very long history, give the client a rate limiter (see
[Rate limits](configuration.md#rate-limits)) so the calls are paced instead of refused.

- `total()` is what the buyer pays in the end: after discounts and with shipping.
- `createdAt()` takes a date object or text. A date object is sent as `YYYY-MM-DD HH:MM:SS` in
  the time zone the object has, without the offset; text is sent as it is.
- In WooCommerce, Magento 2, OpenCart, PrestaShop, CS-Cart, Shopware and Sylius you do not
  build the order by hand: the bridge package of the platform has an `OrderMapper` that
  makes it from the shop's own order (`$order = $mapper->toOrder($shopOrder)`), and a
  `SubscriberMapper` for customers. See the [bridges](../../bridges/README.md).

## Order status

When the status of an order changes in the shop:

```php
$newsman->remarketing()->setPurchaseStatus($listId, 1042, 'completed');
```

The status is the shop platform's own word for it (WooCommerce: pending, processing, on-hold,
completed...; Magento: processing, complete, canceled...).

## The tracking script

```php
use Newsman\Sdk\Remarketing\TrackingScript;

$script = TrackingScript::fromSettings($newsman->remarketing()->getSettings($listId))
    ->currency('EUR')
    ->nonce($cspNonce);                                 // when the site has a Content Security Policy

// On a product page:
$script->viewProduct(['id' => 'S-003', 'name' => 'Elkton Jacket', 'category' => 'Jackets', 'price' => '249']);

// Once the visitor is known (logged in, or gave an email):
$script->identify('john@example.org', 'John', 'Doe');

echo $script->render();                                 // a <script> element, before </body>
```

`getSettings()` is an API call: read the remarketing id once, keep it in your configuration, and
build the script with `new TrackingScript($remarketingId)` on every page.

| Page or action            | Method                                           |
|---------------------------|--------------------------------------------------|
| Any page                  | nothing more: a page view is always sent         |
| Category, search results  | `viewList($products)`                            |
| Product page              | `viewProduct($product)`                          |
| Add to cart               | `addToCart($product)`                            |
| Remove from cart          | `removeFromCart($product)`                       |
| Order placed              | `purchase($order, $products)`, once              |
| Anything else             | `track($event, $properties)`, `run(...)`         |

Names, search terms and product titles can be passed as they are: every value is encoded so it
cannot break out of the script. `renderJs()` gives the JavaScript without the `<script>` element,
for platforms that print scripts through their own mechanism.

`purchase()` reports the order from the visitor's browser, where an ad blocker or a closed tab
can lose it. `saveOrder()` from the server does not depend on the browser, so send the order
that way too.
