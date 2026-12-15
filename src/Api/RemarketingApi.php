<?php

/*
 * This file is generated from the NewsMAN OpenAPI spec by tools/generate.php.
 * Do not edit it by hand: change the generator and run "composer generate".
 */

declare(strict_types=1);

namespace Newsman\Sdk\Api;

use Newsman\Sdk\Client;
use Newsman\Sdk\Exception\ApiException;
use Newsman\Sdk\Exception\NewsmanException;

/**
 * The "remarketing" namespace of the NewsMAN API: remarketing sites, events and orders.
 *
 * Reached through $client->remarketing().
 */
final class RemarketingApi
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * Clears the cart for the list that is linked to the website and the user with the email address.
     *
     * Clears the cart for the list that is linked to the website and the user with the email address.
     * Returns false on any failure, including a list_id the account cannot access; no error is raised
     *
     * **Rate limit:** calls to this method are not counted against any limit.
     *
     * API operation: remarketing.clearCart (POST)
     * Rate limit: not counted against the account limit.
     *
     * @param string $email The email address of the user for which is
     * @param int|string $listId The ID of the list linked to the website for which to clear the shopping cart
     *
     * @return bool True when the cart was cleared; false when the list is not accessible to this
     *         API key or the clearing failed (no error is returned)
     *
     * @throws ApiException When NewsMAN refuses the call
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function clearCart($email, $listId)
    {
        return $this->client->call('remarketing.clearCart', [
            'email' => $email,
            'list_id' => $listId,
        ]);
    }

    /**
     * Returns a hash array with the remarketing properties of a list.
     *
     * Returns a hash array with the remarketing properties of a list
     *
     * **Rate limit:** calls to this method are not counted against any limit.
     *
     * API operation: remarketing.getSettings (GET)
     * Rate limit: not counted against the account limit.
     *
     * @param int|string $listId The ID of the list for which to get the remarketing properties
     *
     * @return array<string, mixed> The remarketing settings and the integration code of the list
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 1701: List deleted
     *        - 1702: Could not fetch remarketing code
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getSettings($listId)
    {
        return $this->client->call('remarketing.getSettings', [
            'list_id' => $listId,
        ]);
    }

    /**
     * Saves an order for the list that is linked to the website.
     *
     * Saves an order for the list that is linked to the website
     *
     * **Rate limit:** calls to this method are not counted against any limit.
     *
     * API operation: remarketing.saveOrder (POST)
     * Rate limit: not counted against the account limit.
     *
     * @param int|string $listId The ID of the list linked to the website for which to save the order
     * @param array<int|string, mixed> $orderDetails Hash array with order details. Allowed keys are: - `order_no` - the order id
     *        from the website. required - `lastname` - the buyer's last name. required -
     *        `firstname` - the buyer's first name. required - `email` - the buyer's email
     *        address. required - `phone` - the buyer's phone number. required - `status` -
     *        the status of the order. optional - `created_at` - the date at which the order
     *        was created (YYYY-mm-dd HH:ii:ss). optional - `discount_code` - the discount
     *        code used when placing the order, if any. optional - `discount` - the amount /
     *        value by which the total amount was reduced, if any. optional - `shipping` -
     *        value / amount paid for the shipping (shipping fee). If there is no shipping
     *        charge, send value 0. required - `rebates` - value/amount paid for the rebates.
     *        optional - `fees` - value/amount paid for the fees. If there is no fees charge,
     *        send value 0. required - `total` - amount / total amount of payment for the
     *        order sent. Note that this the total amount the buyer actually pays, the amount
     *        obtained after applying any discount and/or shipping fee. required - `currency`
     *        - the currency in which the sales prices of products are denominated. required
     * @param array<int|string, mixed> $orderProducts Indexed array with associative arrays containing ordered products' details.
     *        Allowed keys are: - `id` - the product id from the website. required -
     *        `quantity` - the quantity ordered for the product. required - `price` - the sale
     *        price of the product. required - `variation_code` - variation code of the
     *        ordered product. If the product does not have variation will send a empty string
     *        (no character string ""). required
     *
     * @return string|bool The NewsMAN id of the saved purchase, or of the existing order when it was saved
     *         before; "already_saved" when the same order was received in the last hour; false
     *         when the purchase could not be queued
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 1503: Invalid order details email / Missing order details param %s / Missing order
     *          details param list_id
     *        - 1504: Missing order product param %s for product number [%s]
     *        - 1506: Could not save order: %s
     *        - 1508: List does not have remarketing enabled
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function saveOrder($listId, $orderDetails, $orderProducts)
    {
        return $this->client->call('remarketing.saveOrder', [
            'list_id' => $listId,
            'order_details' => $orderDetails,
            'order_products' => $orderProducts,
        ]);
    }

    /**
     * Schedules the saving of multiple orders (up to 5000) for the list that are linked to the website.
     *
     * Schedules the saving of multiple orders (up to 5000) for the list that are linked to the website.
     * Only purchases with validated data will be saved. Saving the purchases will be done in the
     * background.
     *
     * **Rate limit:** 30 calls per minute, counted together with `remarketing.saveOrdersFromXML`.
     *
     * API operation: remarketing.saveOrders (POST)
     * Rate limit: 30 calls per minute, shared with remarketing.saveOrdersFromXML.
     *
     * @param int|string $listId The ID of the list linked to the website for which to save the orders
     * @param array<int, mixed> $orders Array containing the orders. Each element should be an array containing the
     *        order data. Allowed keys are: - `order_no` - the order id from the website, a
     *        text or a whole number above 0; 0, "0", negative or fractional numbers, true and
     *        false are not accepted. required - `lastname` - the buyer's last name. required
     *        - `firstname` - the buyer's first name. required - `email` - the buyer's email
     *        address. required - `phone` - the buyer's phone number. required - `status` -
     *        the status of the order. optional - `created_at` - the date at which the order
     *        was created (YYYY-mm-dd HH:ii:ss). optional - `discount_code` - the discount
     *        code used when placing the order, if any. optional - `discount` - the amount /
     *        value by which the total amount was reduced, if any. optional - `shipping` -
     *        value / amount paid for the shipping (shipping fee). If there is no shipping
     *        charge, send value 0. required - `rebates` - value/amount paid for the rebates.
     *        optional - `fees` - value/amount paid for the fees. If there is no fees charge,
     *        send value 0. required - `total` - amount / total amount of payment for the
     *        order sent. Note that this the total amount the buyer actually pays, the amount
     *        obtained after applying any discount and/or shipping fee. required - `currency`
     *        - the currency in which the sales prices of products are denominated. required -
     *        `products` - Array containing the products of the order. Each element should be
     *        an associative array with product props. Allowed keys for each product are: -
     *        `id` - the product id from the website. required - `quantity` - the quantity
     *        ordered for the product. required - `price` - the sale price of the product.
     *        required - `variation_code` - variation code of the ordered product. If the
     *        product does not have variation will send a empty string (no character string
     *        ""). required
     *
     * @return array<string, mixed> One result per order, keyed by order_no. An invalid order without an order_no,
     *         or with an order_no that is not accepted (0, "0", a negative or fractional
     *         number, true or false), is left out
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 1507: No valid purchases sent
     *        - 1508: List does not have remarketing enabled
     *        - 1509: Please send a maximum of 5000 purchases at a time
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function saveOrders($listId, $orders)
    {
        return $this->client->call('remarketing.saveOrders', [
            'list_id' => $listId,
            'orders' => $orders,
        ]);
    }

    /**
     * Schedules the saving, from the XML-formatted string, of multiple orders (up to 5000) for the list
     * that are linked to the website.
     *
     * Schedules the saving, from the XML-formatted string, of multiple orders (up to 5000) for the list
     * that are linked to the website. Only purchases with validated data will be saved. Saving the
     * purchases will be done in the background.
     *
     * **Rate limit:** 30 calls per minute, counted together with `remarketing.saveOrders`.
     *
     * API operation: remarketing.saveOrdersFromXML (POST)
     * Rate limit: 30 calls per minute, shared with remarketing.saveOrders.
     *
     * @param int|string $listId The ID of the list linked to the website for which to save the orders
     * @param string $ordersXml An XML-formatted string containing one or more customer orders to be imported in
     *        bulk. The XML must contain a single root element `<orders>`, and each individual
     *        `<order>` element must be a direct child of `<orders>`. Allowed nodes for each
     *        `<order>` are: - `order_no` or `id_order` - the order id from the website; 0 is
     *        not accepted. required - `date_add` or `created_at` - the date the order was
     *        placed in YYYY-MM-DD HH:MM:SS format. optional - `lastname` - the buyer's last
     *        name. required - `firstname` - the buyer's first name. required - `email` - the
     *        buyer's email address. required - `phone` - the buyer's phone number. required -
     *        `status` - the status of the order. optional - `discount_code` - the discount
     *        code used when placing the order, if any. optional - `discount` - the amount /
     *        value by which the total amount was reduced, if any. optional - `shipping` -
     *        value / amount paid for the shipping (shipping fee). If there is no shipping
     *        charge, send value 0. required - `rebates` - value/amount paid for the rebates.
     *        optional - `fees` - value/amount paid for the fees. If there is no fees charge,
     *        send value 0. required - `total` or `total_paid` - amount / total amount of
     *        payment for the order sent. Note that this the total amount the buyer actually
     *        pays, the amount obtained after applying any discount and/or shipping fee.
     *        required - `currency` - the currency in which the sales prices of products are
     *        denominated. required - `products` - All products should be under a `<product>`
     *        child node of `<products>`. Allowed nodes for each product are: - `id` - the
     *        product id from the website. required - `quantity` - the quantity ordered for
     *        the product. required - `price` - the sale price of the product. required -
     *        `variation_code` - variation code of the ordered product. If the product does
     *        not have variation will send a empty string (no character string ""). required
     *
     * @return array<string, mixed> One result per order, keyed by its order number (order_no or id_order). An
     *         invalid order without an order number, or with order number 0, is left out
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 1507: No valid purchases sent
     *        - 1508: List does not have remarketing enabled
     *        - 1509: Please send a maximum of 5000 purchases at a time
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function saveOrdersFromXML($listId, $ordersXml)
    {
        return $this->client->call('remarketing.saveOrdersFromXML', [
            'list_id' => $listId,
            'orders_xml' => $ordersXml,
        ]);
    }

    /**
     * Saves a new status for one order, from a list of predefined statuses.
     *
     * Saves a new status for one order, from a list of predefined statuses
     *
     * **Rate limit:** calls to this method are not counted against any limit.
     *
     * API operation: remarketing.setPurchaseStatus (POST)
     * Rate limit: not counted against the account limit.
     *
     * @param int|string $listId The ID of the list that is linked to the website
     * @param string $orderId The ID of the order from the website
     * @param string $status The new status of the order from the website. Status is platform dependent: -
     *        Wordpress: pending, processing, on-hold, completed, canceled, refunded, failed -
     *        Magento: processing, fraud, pending_payment, payment_review, pending, holded,
     *        STATE_OPEN, complete, closed, canceled - Prestashop: cheque, payment,
     *        preparation, shipped, order_canceled, refund, payment_error
     * @param array{email?: string} $optionalParams Optional parameters:
     *        - email: Specify an email if you wish to clear the cart of the customer associated
     *          with the purchase (optional)
     *
     * @return bool Always true; a failure is returned as an error. When the order is not found yet,
     *         setting its status is retried in the background
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 1502: Empty status not allowed for purchase.
     *        - 1505: No site_id for list_id: %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function setPurchaseStatus($listId, $orderId, $status, array $optionalParams = [])
    {
        return $this->client->call('remarketing.setPurchaseStatus', [
            'list_id' => $listId,
            'order_id' => $orderId,
            'status' => $status,
        ] + $optionalParams);
    }
}
