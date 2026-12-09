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
 * The "feeds" namespace of the NewsMAN API: product feeds and product groups.
 *
 * Reached through $client->feeds().
 */
final class FeedsApi
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * Adds products to a fixed type feed.
     *
     * API operation: feeds.addFeedProducts (POST)
     *
     * @param int|string $listId The ID of the list to which the feed belongs
     * @param string $feedId The ID of the fixed type feed in which the products are to be added
     * @param array<int|string, mixed> $productIds Array containing the ids of the products to be added to the feed. The products
     *        must also exist in a dymamic type feed. Fixed feeds are selections of products.
     * @param int|string $ignoreMissing If you specify ids of products which do not exist in other feeds, an error will
     *        be returned. Set the value 1 for this parameter to ignore missing products.
     *
     * @return int int The new count of products in the feed
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 1808: No such feed with ID: %s
     *        - 1810: The feed is not of the type fixed
     *        - 1811: No valid product ids were sent
     *        - 1812: Please send max 5000 products at once
     *        - 1815: Could not add products: %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function addFeedProducts($listId, $feedId, $productIds, $ignoreMissing)
    {
        return $this->client->call('feeds.addFeedProducts', [
            'list_id' => $listId,
            'feed_id' => $feedId,
            'product_ids' => $productIds,
            'ignore_missing' => $ignoreMissing,
        ]);
    }

    /**
     * Adds a product group to a list.
     *
     * API operation: feeds.addProductGroupToList (POST)
     *
     * @param int|string $listId The ID of the list for which to add the product group
     * @param string $name The name of the product group
     * @param int|string $status The status of the product group. 1 for active, 0 for inactive
     * @param array<int|string, mixed> $feedsIds Array containing the ids of the feeds from which the product group fetches data
     * @param string $sortBy The method by which the product group will sort the products (which products
     *        will be displayed first), Allowed values are: - `newest` - the newest products
     *        in the feed - `random` - in random order - `top_sell_value` - The most sold
     *        products from the website by value - `top_sell_qty` - The most sold products
     *        from the website by quantity - `top_viewed_site` - The most viewed products from
     *        the website - `most_viewed_user` - The most viewed products for each specific
     *        user - `most_purchased_user` - The most purchased products for each specific
     *        user
     * @param array<int|string, mixed> $filters Hash array with filters that the product group can apply to products. Allowed
     *        keys are: - `product` - filters related to the product attributes - hash / array
     *        with the following keys allowed: name, url, price (array with keys start and
     *        stop), categories (array), in_stock (true or false) - `e-commerce` - e-commerce
     *        related filters - hash / array with the following keys allowed: no_purchases
     *        (hash / array with keys: start, stop), qty_purchased (hash / array with keys:
     *        start, stop), value_purchased (hash / array with keys: start / stop),
     *        action_date (the date that the action refers to - can either be an array with
     *        keys start and stop (interval) or a string from the following values: today,
     *        yesterday, last_7_days, current_month, last_month, last_30_days, last_3_months,
     *        last_6_months, last_year, last_24_months, current_year, previous_year)
     *
     * @return string string The id of the newly added group
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 1819: Invalid product group sort_by value: %s
     *        - 1820: Another product group with this name already exists
     *        - 1821: Could not save product group
     *        - 1830: Invalid value for param name / Missing feeds
     *        - 1831: One of the specified feeds was not found or is not active / One of the specified
     *          feeds was not found or is not active: %s / Please choose feeds belonging to a single
     *          website
     *        - 1832: May not add an active status product group in an inactive list
     *        - 1833: If specifying a price filter, both (start and stop) values must be sent / If
     *          using an action_date interval, please send both dates / If using an action_date
     *          interval, please send valid YYYY-MM-DD dates / ...
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function addProductGroupToList($listId, $name, $status, $feedsIds, $sortBy, $filters)
    {
        return $this->client->call('feeds.addProductGroupToList', [
            'list_id' => $listId,
            'name' => $name,
            'status' => $status,
            'feeds_ids' => $feedsIds,
            'sort_by' => $sortBy,
            'filters' => $filters,
        ]);
    }

    /**
     * Deletes a feed from a list.
     *
     * API operation: feeds.deleteFeed (POST)
     *
     * @param int|string $listId The ID of the list to which the feed belongs
     * @param string $feedId The ID of the feed which is to be deleted
     *
     * @return bool boolean True if deleting was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 1808: No such feed with ID: %s
     *        - 1817: Could not delete feed
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function deleteFeed($listId, $feedId)
    {
        return $this->client->call('feeds.deleteFeed', [
            'list_id' => $listId,
            'feed_id' => $feedId,
        ]);
    }

    /**
     * Deletes a product group from a list.
     *
     * API operation: feeds.deleteProductGroup (POST)
     *
     * @param int|string $listId The ID of the list to which the product group belongs
     * @param string $productGroupId The ID of the product group which is to be deleted
     *
     * @return bool boolean True if deleting was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 1823: No such group with ID: %s
     *        - 1828: Could not delete product group
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function deleteProductGroup($listId, $productGroupId)
    {
        return $this->client->call('feeds.deleteProductGroup', [
            'list_id' => $listId,
            'product_group_id' => $productGroupId,
        ]);
    }

    /**
     * Returns an array containing the data of a feed from the list.
     *
     * API operation: feeds.getFeed (GET)
     *
     * @param int|string $listId The ID of the list to which the feed belongs
     * @param string $feedId The ID of the feed for which to fetch the data
     *
     * @return array<string, mixed> struct Array with data of a feed
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 1808: No such feed with ID: %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getFeed($listId, $feedId)
    {
        return $this->client->call('feeds.getFeed', [
            'list_id' => $listId,
            'feed_id' => $feedId,
        ]);
    }

    /**
     * Returns the products of a feed (max 5000 at once).
     *
     * API operation: feeds.getFeedProducts (GET)
     *
     * @param int|string $listId The ID of the list to which the feed belongs
     * @param string $feedId The Feed from which to return the products
     * @param int|string|array<int|string, mixed> $options Options array, the following keys are allowed: fetch_description (0 or 1). For
     *        no options send an empty array or null or empty string
     * @param int|string $start From where to start the pagination (0 for first product)
     * @param int|string $limit The number of products to return (max 5000 at once)
     *
     * @return array<int, mixed> array Array with products of a feed (max 5000 at once)
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 1801: Invalid start or limit param / Limit must be between 1 and 5000
     *        - 1808: No such feed with ID: %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getFeedProducts($listId, $feedId, $options, $start, $limit)
    {
        return $this->client->call('feeds.getFeedProducts', [
            'list_id' => $listId,
            'feed_id' => $feedId,
            'options' => $options,
            'start' => $start,
            'limit' => $limit,
        ]);
    }

    /**
     * Returns feeds for a list.
     *
     * API operation: feeds.getFeeds (GET)
     *
     * @param int|string $listId The ID of the list for which to get the feeds
     *
     * @return array<int, mixed> array Array with feeds
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getFeeds($listId)
    {
        return $this->client->call('feeds.getFeeds', [
            'list_id' => $listId,
        ]);
    }

    /**
     * Returns an array containing the data of a product group from the list.
     *
     * API operation: feeds.getProductGroup (GET)
     *
     * @param int|string $listId The ID of the list to which the product group belongs
     * @param string $productGroupId The ID of the product group for which to fetch the data
     *
     * @return array<string, mixed> struct Array with data of a product group
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 1823: No such product group with ID: %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getProductGroup($listId, $productGroupId)
    {
        return $this->client->call('feeds.getProductGroup', [
            'list_id' => $listId,
            'product_group_id' => $productGroupId,
        ]);
    }

    /**
     * Returns the products of a product group (a product group may contain a maximum of 100 products).
     *
     * API operation: feeds.getProductGroupProducts (GET)
     *
     * @param int|string $listId The ID of the list to which the feed belongs
     * @param string $productGroupId The product group from which to return the products
     * @param int|string|array<int|string, mixed> $options Options array, the following keys are allowed: fetch_description (0 or 1). For
     *        no options send an empty array or null or empty string
     *
     * @return array<int, mixed> array Array with products of a product group (a product group may contain a
     *         maximum of 100 products)
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 1823: No such group with ID: %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getProductGroupProducts($listId, $productGroupId, $options)
    {
        return $this->client->call('feeds.getProductGroupProducts', [
            'list_id' => $listId,
            'product_group_id' => $productGroupId,
            'options' => $options,
        ]);
    }

    /**
     * Returns product groups for a list.
     *
     * API operation: feeds.getProductGroups (GET)
     *
     * @param int|string $listId The ID of the list for which to get the product groups
     *
     * @return array<int, mixed> array Array with product groups
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getProductGroups($listId)
    {
        return $this->client->call('feeds.getProductGroups', [
            'list_id' => $listId,
        ]);
    }

    /**
     * Initiates a refresh process for a feed from a list.
     *
     * API operation: feeds.initFeedRefresh (POST)
     *
     * @param int|string $listId The ID of the list to which the feed belongs
     * @param string $feedId The ID of the feed for which to initiate the refresh process
     *
     * @return bool boolean True if the refresh init succeeded, False otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 1808: No such feed with ID: %s
     *        - 1809: Feed is not active
     *        - 1810: The refresh process may not be initiated on fixed type feeds
     *        - 1813: Could not start feed refresh
     *        - 1814: A refresh process is already running for this feed
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function initFeedRefresh($listId, $feedId)
    {
        return $this->client->call('feeds.initFeedRefresh', [
            'list_id' => $listId,
            'feed_id' => $feedId,
        ]);
    }

    /**
     * Initiates a refresh process for a product group from a list.
     *
     * API operation: feeds.initProductGroupRefresh (POST)
     *
     * @param int|string $listId The ID of the list to which the feed belongs
     * @param string $productGroupId The ID of the product group for which to initiate the refresh process
     *
     * @return bool boolean True if the refresh init succeeded, False otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 1819: The refresh process may not be initiated on user sortby productgroups
     *        - 1823: No such group with ID: %s
     *        - 1824: Product group is not active
     *        - 1825: Could not start product group refresh
     *        - 1827: A refresh process is already running for this product group
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function initProductGroupRefresh($listId, $productGroupId)
    {
        return $this->client->call('feeds.initProductGroupRefresh', [
            'list_id' => $listId,
            'product_group_id' => $productGroupId,
        ]);
    }

    /**
     * Removes products from a fixed type feed.
     *
     * API operation: feeds.removeFeedProducts (POST)
     *
     * @param int|string $listId The ID of the list to which the feed belongs
     * @param string $feedId The ID of the fixed type feed from which the products are to be deleted
     * @param array<int|string, mixed> $productIds Array containing the ids of the products to be removed from the feed.
     *
     * @return int int The new count of products in the feed
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 1808: No such feed with ID: %s
     *        - 1810: The feed is not of the type fixed
     *        - 1811: No valid product ids were sent
     *        - 1812: Please send max 5000 products at once
     *        - 1815: Could not remove products: %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function removeFeedProducts($listId, $feedId, $productIds)
    {
        return $this->client->call('feeds.removeFeedProducts', [
            'list_id' => $listId,
            'feed_id' => $feedId,
            'product_ids' => $productIds,
        ]);
    }

    /**
     * Replaces products in a fixed type feed.
     *
     * API operation: feeds.replaceFeedProducts (POST)
     *
     * @param int|string $listId The ID of the list to which the feed belongs
     * @param string $feedId The ID of the fixed type feed in which all the products are to be replaced
     * @param array<int|string, mixed> $productIds Array containing the ids of the products which will replace those existing in
     *        the feed. The products must also exist in a dymamic type feed. Fixed feeds are
     *        selections of products.
     * @param int|string $ignoreMissing If you specify ids of products which do not exist in other feeds, an error will
     *        be returned. Set the value 1 for this parameter to ignore missing products.
     *
     * @return int int The new count of products in the feed
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 1808: No such feed with ID: %s
     *        - 1810: The feed is not of the type fixed
     *        - 1811: No valid product ids were sent
     *        - 1812: Please send max 5000 products at once
     *        - 1815: Could not replace products: %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function replaceFeedProducts($listId, $feedId, $productIds, $ignoreMissing)
    {
        return $this->client->call('feeds.replaceFeedProducts', [
            'list_id' => $listId,
            'feed_id' => $feedId,
            'product_ids' => $productIds,
            'ignore_missing' => $ignoreMissing,
        ]);
    }

    /**
     * Sets a feed on a list.
     *
     * API operation: feeds.setFeedOnList (POST)
     *
     * @param int|string $listId The ID of the list for which to add the feed
     * @param string $url The URL of the feed, which must be public and outside the NewsMAN domains. For
     *        the type "fixed", send the name of the feed
     * @param string $website The website for which the feed is being set. Could also be set to auto for the
     *        list website.
     * @param string $type The type of the feed. The value can be one of: "SearchNode",,"Criteo","Google
     *        Remarketing","Bizoo.ro","Club
     *        Afaceri","Facebook","Compari.ro","Price.ro","AdWords
     *        Remarketing","2Performant","Shopmania.ro","Okazii.ro","Retargeting","Glami","TeamDeals","Google
     *        Shopping Ads","Summercart","fixed"
     * @param array{return_id?: int|string|bool} $optionalParams Optional parameters:
     *        - return_id: (Opțional) If is true an Array containing the key feed_id (the id of the
     *          feed) will be returned
     *
     * @return bool|array<string, mixed> True when the feed was set; with return_id true, an object with the key feed_id
     *         (the id of the feed)
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such list
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 1801: Missing feed website, url, or type
     *        - 1802: Invalid feed type
     *        - 1803: Invalid feed url
     *        - 1804: Invalid feed website / Website not allowed for feeds in this list
     *        - 1806: Could not save feed
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function setFeedOnList($listId, $url, $website, $type, array $optionalParams = [])
    {
        return $this->client->call('feeds.setFeedOnList', [
            'list_id' => $listId,
            'url' => $url,
            'website' => $website,
            'type' => $type,
        ] + $optionalParams);
    }

    /**
     * Updates the properties of a feed.
     *
     * API operation: feeds.updateFeed (POST)
     *
     * @param int|string $listId The ID of the list to which the feed belongs
     * @param string $feedId The ID of the feed for which to update the props
     * @param array<int|string, mixed> $props Hash array with the updated properties. Allowed keys are: - `name` - the feed
     *        name - `type` - the feed type - `site_url` - The website to which the feed
     *        refers - `add_products_vat` - Whether to automatically apply VAT to product
     *        prices - `add_products_vat_percent` - The VAT percent to be applied -
     *        `default_currency` - Whether to apply a default currency to product prices -
     *        `refresh_interval_units` - Number of units for the refresh interval (eg: 1) -
     *        `refresh_interval_type` - days or hours (eg: refresh_interval_units 6 and
     *        refresh_interval_type hours will refresh the feed every 6 hours)
     *
     * @return bool boolean True if update was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 1805: Another feed already exists with this name
     *        - 1806: Could not update feed
     *        - 1808: No such feed with ID: %s
     *        - 1818: %s is not a valid URL / Can not set type %s to this feed / Invalid feed type %s
     *          / ...
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function updateFeed($listId, $feedId, $props)
    {
        return $this->client->call('feeds.updateFeed', [
            'list_id' => $listId,
            'feed_id' => $feedId,
            'props' => $props,
        ]);
    }

    /**
     * Updates the status of a feed from a list.
     *
     * API operation: feeds.updateFeedStatus (POST)
     *
     * @param int|string $listId The ID of the list to which the feed belongs
     * @param string $feedId The ID of the feed for which to update the status
     * @param int|string $status The new status of the feed: 0 for inactive, 1 for active
     *
     * @return bool boolean True if update was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 1806: Could not update feed status
     *        - 1808: No such feed with ID: %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function updateFeedStatus($listId, $feedId, $status)
    {
        return $this->client->call('feeds.updateFeedStatus', [
            'list_id' => $listId,
            'feed_id' => $feedId,
            'status' => $status,
        ]);
    }

    /**
     * Updates the properties of a product group.
     *
     * API operation: feeds.updateProductGroup (POST)
     *
     * @param int|string $listId The ID of the list to which the product group belongs
     * @param string $productGroupId The ID of the product group for which to update the props
     * @param array<int|string, mixed> $props Hash array with the updated properties. Allowed keys are: - `name` - name of the
     *        group - `feeds_ids` - the ids of the feeds of the group - `sort_by` - The method
     *        through which the group will sort the products(which products will be displayed
     *        first), Allowed values are: newest - The newest products from the feeds, random
     *        - in a random order, top_sell_value - Top sold by value, top_sell_qty - Top sold
     *        by quantity, top_viewed_site - Top viewed by website, most_viewed_user - Top
     *        viewed by a specific user, most_purchased_user - Top purchased by a specific
     *        user - `filters` - Hash array with filters that the product group can apply to
     *        products. Allowed keys are: product - filters related to the product attributes
     *        - hash / array with the following keys allowed: name, url, price (array with
     *        keys start and stop), categories (array), in_stock (true or false), e-commerce -
     *        e-commerce related filters - hash / array with the following keys allowed:
     *        no_purchases (hash / array with keys: start, stop), qty_purchased (hash / array
     *        with keys: start, stop), value_purchased (hash / array with keys: start / stop),
     *        action_date (the date that the action refers to - can either be an array with
     *        keys start and stop (interval) or a string from the following values: today,
     *        yesterday, last_7_days, current_month, last_month, last_30_days, last_3_months,
     *        last_6_months, last_year, last_24_months, current_year, previous_year)
     *
     * @return bool boolean True if update was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 1819: Invalid product group sort_by value: %s
     *        - 1820: Another product group with this name already exists
     *        - 1821: Could not save product group
     *        - 1823: No such group with ID: %s
     *        - 1829: No update properties were sent / Property is not in list of allowed keys: %s
     *        - 1830: For a user type subfeed, cannot change to a website type subfeed / For a website
     *          type subfeed, cannot change to a user type subfeed
     *        - 1831: One of the specified feeds was not found or is not active / One of the specified
     *          feeds was not found or is not active: %s / Please choose feeds belonging to a single
     *          website
     *        - 1833: If specifying a price filter, both (start and stop) values must be sent / If
     *          specifying a price filter, numeric values must be sent / If using an action_date
     *          interval, please send both dates / ...
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function updateProductGroup($listId, $productGroupId, $props)
    {
        return $this->client->call('feeds.updateProductGroup', [
            'list_id' => $listId,
            'product_group_id' => $productGroupId,
            'props' => $props,
        ]);
    }

    /**
     * Updates the status of a product group from a list.
     *
     * API operation: feeds.updateProductGroupStatus (POST)
     *
     * @param int|string $listId The ID of the list to which the product group belongs
     * @param string $productGroupId The ID of the product group for which to update the status
     * @param int|string $status The new status of the product group: 0 for inactive, 1 for active
     *
     * @return bool boolean True if update was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 1821: Could not update product group status
     *        - 1823: No such group with ID: %s
     *        - 1831: Group does not have feeds / One of the feeds of the group is no longer active
     *        - 1832: Cannot activate product group in inactive list
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function updateProductGroupStatus($listId, $productGroupId, $status)
    {
        return $this->client->call('feeds.updateProductGroupStatus', [
            'list_id' => $listId,
            'product_group_id' => $productGroupId,
            'status' => $status,
        ]);
    }
}
