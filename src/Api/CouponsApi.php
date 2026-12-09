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
 * The "coupons" namespace of the NewsMAN API: coupon sets and codes.
 *
 * Reached through $client->coupons().
 */
final class CouponsApi
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * Returns an array containing the data of the inserted coupon.
     *
     * API operation: coupons.addCoupon (POST)
     *
     * @param int|string $listId The ID of the list to which the coupon will be added
     * @param string $name The name of the coupon which will be added
     * @param int|string $status The status of the coupon (1 for active, 0 for inactive)
     * @param string $type The type of the coupon. It can be import or api
     * @param array<int|string, mixed> $typeData Array containing parameters related to the coupon type. If the type is import,
     *        the allowed keys are: notify_drops_below (int, when the number of codes drops
     *        below this limit, a notification will be sent), notify_drops_email (when there
     *        aren't enough codes available, the notification will be sent to these emails. It
     *        can be array or string - comma separated emails). If the type is api, the
     *        allowed keys are: api_url (the webhook url), api_prefix (the prefix for the
     *        codes, may be empty), discount_type (percent, fixed or free_shipping),
     *        discount_percent (the discount percentage value if the discount type is
     *        percent), discount_fixed (the value of the fixed discount if the type is fixed),
     *        minimum_purchase_amount (the minimum purchase amount for which the codes may be
     *        applied), regen_min_count_below (when the number of codes drops below this
     *        limit, new codes will be generated), regen_codes_count (the number of codes to
     *        be generated when there are not enough available codes), regen_codes_batch_size
     *        (how many codes should be generated per call), api_currency (RON or EUR or empty
     *        / null)
     * @param string|bool|array<int|string, mixed> $expire When should the codes of this coupon expire (after import or API generate). You
     *        may send an empty string, or null, or false for no expiration. If the codes
     *        should expire, send an array with the following keys: expire_type (days, hours
     *        or date) and expire_value (int or string). If expire_type is days or hours,
     *        expire_value should be the number of days or hours at which the code expires
     *        after generation (int). If expire_type is date, expire_value should be a date in
     *        YYYY-MM-DD format.
     *
     * @return array<string, mixed> struct Array containing the data of the inserted coupon
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such coupon with ID: %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 15007: free_shipping discount_type is not supported for gomag coupons / invalid api
     *          discount_type / invalid api_currency / ...
     *        - 15008: another coupon exists with this name
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function addCoupon($listId, $name, $status, $type, $typeData, $expire)
    {
        return $this->client->call('coupons.addCoupon', [
            'list_id' => $listId,
            'name' => $name,
            'status' => $status,
            'type' => $type,
            'type_data' => $typeData,
            'expire' => $expire,
        ]);
    }

    /**
     * Schedules the clearing of codes for a coupon.
     *
     * API operation: coupons.clearCouponCodes (POST)
     *
     * @param int|string $listId The ID of the list to which the coupon belongs
     * @param string $couponId The ID of the coupon for which to clear codes
     *
     * @return bool boolean True if the codes clearing process was scheduled, False otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such coupon with ID: %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 15004: There is already an operation running for this coupon: %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function clearCouponCodes($listId, $couponId)
    {
        return $this->client->call('coupons.clearCouponCodes', [
            'list_id' => $listId,
            'coupon_id' => $couponId,
        ]);
    }

    /**
     * Schedules the deletion of a coupon.
     *
     * API operation: coupons.deleteCoupon (POST)
     *
     * @param int|string $listId The ID of the list to which the coupon belongs
     * @param string $couponId The ID of the coupon which will de deleted
     *
     * @return bool boolean True if the delete process was scheduled, False otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such coupon with ID: %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 15004: There is already an operation running for this coupon: %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function deleteCoupon($listId, $couponId)
    {
        return $this->client->call('coupons.deleteCoupon', [
            'list_id' => $listId,
            'coupon_id' => $couponId,
        ]);
    }

    /**
     * Schedules the generation of codes for a coupon.
     *
     * API operation: coupons.generateCouponCodes (POST)
     *
     * @param int|string $listId The ID of the list to which the coupon belongs
     * @param string $couponId The ID of the coupon for which to generate codes
     * @param int|string|bool $totalToGenerate The number of codes to generate. You may set 0 or false to use the default
     *        settings of the coupon.
     *
     * @return bool boolean True if the codes generation process was scheduled, False otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such coupon with ID: %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 15003: The coupon is not of type: %s
     *        - 15004: There is already an operation running for this coupon: %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function generateCouponCodes($listId, $couponId, $totalToGenerate)
    {
        return $this->client->call('coupons.generateCouponCodes', [
            'list_id' => $listId,
            'coupon_id' => $couponId,
            'total_to_generate' => $totalToGenerate,
        ]);
    }

    /**
     * Returns an array containing the data of a coupon, by name, from the list.
     *
     * API operation: coupons.getByName (GET)
     *
     * @param int|string $listId The ID of the list to which the coupon belongs
     * @param string $name The ID of the coupon for which to fetch the data by name
     *
     * @return array<string, mixed> struct Array with data of a cupon, by name
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such coupon with name: %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getByName($listId, $name)
    {
        return $this->client->call('coupons.getByName', [
            'list_id' => $listId,
            'name' => $name,
        ]);
    }

    /**
     * Returns an array containing the data of a coupon from the list.
     *
     * API operation: coupons.getCoupon (GET)
     *
     * @param int|string $listId The ID of the list to which the coupon belongs
     * @param string $couponId The ID of the coupon for which to fetch the data
     *
     * @return array<string, mixed> struct Array with data of a cupon
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such coupon with ID: %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getCoupon($listId, $couponId)
    {
        return $this->client->call('coupons.getCoupon', [
            'list_id' => $listId,
            'coupon_id' => $couponId,
        ]);
    }

    /**
     * Returns an Array containing the codes of the coupon.
     *
     * Returns an Array containing the codes of the coupon. Each array item is a hash with keys: code,
     * created_at, expires_at, sent, subscriber_id, email, newsletter_id, form_id
     *
     * API operation: coupons.getCouponCodes (GET)
     *
     * @param int|string $listId The ID of the list to which the coupon belongs
     * @param string $couponId The ID of the coupon for which to return the codes
     * @param bool|array<int|string, mixed> $filter Key / value array through which the codes can be filtered. The available keys
     *        are: code, status (any, available, sent, expired), sent_to (string email). You
     *        may set this parameter to false or an empty array if you do not wish to filter
     *        codes
     * @param int|string $start The page number to start. Defaults to first page (start = 1).
     * @param int|string $limit The number of results to return per page. Defaults to 100. Upper limit is 20000.
     *
     * @return array<int, mixed> Array containing the codes of the coupon. Each array item is a hash with keys:
     *         code, created_at, expires_at, sent, subscriber_id, email, newsletter_id, form_id
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such coupon with ID: %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 15001: start or limit param invalid
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getCouponCodes($listId, $couponId, $filter, $start, $limit)
    {
        return $this->client->call('coupons.getCouponCodes', [
            'list_id' => $listId,
            'coupon_id' => $couponId,
            'filter' => $filter,
            'start' => $start,
            'limit' => $limit,
        ]);
    }

    /**
     * Returns coupons for a list.
     *
     * API operation: coupons.getCoupons (GET)
     *
     * @param int|string $listId The ID of the list for which to get the coupons
     *
     * @return array<int, mixed> array Array with coupons
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getCoupons($listId)
    {
        return $this->client->call('coupons.getCoupons', [
            'list_id' => $listId,
        ]);
    }

    /**
     * Schedules the import of codes for a coupon.
     *
     * API operation: coupons.importCouponCodes (POST)
     *
     * @param int|string $listId The ID of the list to which the coupon belongs
     * @param string $couponId The ID of the coupon for which to import codes
     * @param array<int|string, mixed> $codes The number of codes to generate. You may send up to 20000 codes per call.
     *
     * @return bool boolean True if the codes import process was scheduled, False otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such coupon with ID: %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 15003: The coupon is not of type: %s
     *        - 15004: There is already an operation running for this coupon: %s
     *        - 15005: No codes were sent
     *        - 15006: At most 20000 codes can be sent per call
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function importCouponCodes($listId, $couponId, $codes)
    {
        return $this->client->call('coupons.importCouponCodes', [
            'list_id' => $listId,
            'coupon_id' => $couponId,
            'codes' => $codes,
        ]);
    }

    /**
     * Returns an array containing the data of the updated coupon.
     *
     * API operation: coupons.updateCoupon (POST)
     *
     * @param int|string $listId The ID of the list to which the coupon belongs
     * @param string $couponId The ID of the coupon which is to be updated
     * @param int|string $status The status of the coupon (1 for active, 0 for inactive). You may send null or
     *        false to keep the current status.
     * @param bool|array<int|string, mixed> $typeData Array containing parameters related to the coupon type. If the type is import,
     *        the allowed keys are: notify_drops_below (int, when the number of codes drops
     *        below this limit, a notification will be sent), notify_drops_email (when there
     *        aren't enough codes available, the notification will be sent to these emails. It
     *        can be array or string - comma separated emails). If the type is api, the
     *        allowed keys are: api_url (the webhook url), api_prefix (the prefix for the
     *        codes, may be empty), discount_type (percent, fixed or free_shipping),
     *        discount_percent (the discount percentage value if the discount type is
     *        percent), discount_fixed (the value of the fixed discount if the type is fixed),
     *        minimum_purchase_amount (the minimum purchase amount for which the codes may be
     *        applied), regen_min_count_below (when the number of codes drops below this
     *        limit, new codes will be generated), regen_codes_count (the number of codes to
     *        be generated when there are not enough available codes), regen_codes_batch_size
     *        (how many codes should be generated per call), api_currency (RON or EUR or empty
     *        / null). You may send null or false to keep the current data.
     * @param string|bool|array<int|string, mixed> $expire When should the codes of this coupon expire (after import or API generate). You
     *        may send an empty string, or null, or false for no expiration. If the codes
     *        should expire, send an array with the following keys: expire_type (days, hours
     *        or date) and expire_value (int or string). If expire_type is days or hours,
     *        expire_value should be the number of days or hours at which the code expires
     *        after generation (int). If expire_type is date, expire_value should be a date in
     *        YYYY-MM-DD format. You may send null or false to keep the current data.
     *
     * @return array<string, mixed> struct Array containing the data of the updated coupon
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such coupon with ID: %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 15007: free_shipping discount_type is not supported for gomag coupons / invalid api
     *          discount_type / invalid api_currency / ...
     *        - 15008: another coupon exists with this name
     *        - 15002: this coupon is no longer available
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function updateCoupon($listId, $couponId, $status, $typeData, $expire)
    {
        return $this->client->call('coupons.updateCoupon', [
            'list_id' => $listId,
            'coupon_id' => $couponId,
            'status' => $status,
            'type_data' => $typeData,
            'expire' => $expire,
        ]);
    }
}
