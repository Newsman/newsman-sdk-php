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
 * The "segment" namespace of the NewsMAN API: subscriber segments within a list.
 *
 * Reached through $client->segment().
 */
final class SegmentApi
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * Adds a subscriber to the segment.
     *
     * API operation: segment.addSubscriber (POST)
     *
     * @param int|string $segmentId The ID of the segment for which to add the subscriber
     * @param int|string $subscriberId The ID of the subscriber to be added
     *
     * @return bool Always true; a failure is returned as an error
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 141: No such segment with ID: %s. / Segment %s has been deleted.
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 129: Not allowed for subscriber with ID: %s
     *        - 201: Internal ERROR. / Internal Database Error.
     *        - 144: Cannot add subscriber to this segment / Subscriber and segment do not match
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function addSubscriber($segmentId, $subscriberId)
    {
        return $this->client->call('segment.addSubscriber', [
            'segment_id' => $segmentId,
            'subscriber_id' => $subscriberId,
        ]);
    }

    /**
     * Returns a hash array with all available segments for a list.
     *
     * Returns a hash array with all available segments for a list
     *
     * **Rate limit:** 20 calls per minute.
     *
     * API operation: segment.all (GET)
     * Rate limit: 20 calls per minute.
     *
     * @param int|string $listId The ID of the list for which to get the segments; a comma-separated list of IDs,
     *        or all for every list this API key may access
     *
     * @return array<int, mixed> The segments of the list, or of every list list_id names, newest first
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / List not found
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function all($listId)
    {
        return $this->client->call('segment.all', [
            'list_id' => $listId,
        ]);
    }

    /**
     * Removes all subscribers from this segment.
     *
     * API operation: segment.clear (POST)
     *
     * @param int|string $segmentId The ID of the segment from which to remove the subscribers
     *
     * @return bool Always true; a failure is returned as an error
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 141: No such segment with ID: %s. / Segment %s has been deleted.
     *        - 201: Internal ERROR. / Internal Database Error.
     *        - 144: Cannot clear this segment
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function clear($segmentId)
    {
        return $this->client->call('segment.clear', [
            'segment_id' => $segmentId,
        ]);
    }

    /**
     * Returns the number of active subscribers from a segment.
     *
     * API operation: segment.count (GET)
     *
     * @param int|string $segmentId The ID of the list for which to get the subscriber count
     *
     * @return int The number of active subscribers in the segment, as last counted; 0 when it has
     *         not been counted
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 141: No such segment with ID: %s. / Segment %s has been deleted.
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function count($segmentId)
    {
        return $this->client->call('segment.count', [
            'segment_id' => $segmentId,
        ]);
    }

    /**
     * Creates a new segment for a list.
     *
     * API operation: segment.create (POST)
     *
     * @param int|string $listId The ID of the list in which to create the segment
     * @param string $segmentName The name of the segment
     *
     * @return int The ID of the new segment
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 201: Internal ERROR. / Internal Database Error.
     *        - 142: Segment name cannot be empty
     *        - 143: There is already another segment with this name
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function create($listId, $segmentName)
    {
        return $this->client->call('segment.create', [
            'list_id' => $listId,
            'segment_name' => $segmentName,
        ]);
    }

    /**
     * Removes a segment from the database.
     *
     * API operation: segment.delete (POST)
     *
     * @param int|string $segmentId The ID of the segment to be deleted
     *
     * @return bool Always true; a failure is returned as an error
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 141: No such segment with ID: %s. / Segment %s has been deleted.
     *        - 201: Internal ERROR. / Internal Database Error.
     *        - 144: Cannot delete this segment
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function delete($segmentId)
    {
        return $this->client->call('segment.delete', [
            'segment_id' => $segmentId,
        ]);
    }

    /**
     * Returns the subscribers for a segment.
     *
     * API operation: segment.getSubscribers (GET)
     *
     * @param int|string $segmentId The ID of the segment for which to get the subscribers
     * @param int|null $start Optional, for large lists. The page number to start. Defaults to first page
     *        (page = 0).
     * @param int|null $limit Optional, for large lists. The number of results to return per page. Defaults to
     *        100. Upper limit is 1000.
     *
     * @return array<int, mixed> One page of the segment's subscribers that are subscribed, active and not
     *         bounced, ordered by subscriber ID
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 141: No such segment with ID: %s. / Segment %s has been deleted.
     *        - 11: No user found for list: %s
     *        - 101: List not found for segment: %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getSubscribers($segmentId, $start, $limit)
    {
        return $this->client->call('segment.getSubscribers', [
            'segment_id' => $segmentId,
            'start' => $start,
            'limit' => $limit,
        ]);
    }

    /**
     * Anonymises all subscribers in a segment.
     *
     * API operation: segment.massAnonymise (POST)
     *
     * @param int|string $segmentId The ID of the segment from which to anonymise the subscribers
     *
     * @return bool Always true: the anonymisation is queued and runs in the background; a failure
     *         is returned as an error
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such list
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 141: No such segment with ID: %s. / Segment %s has been deleted. / No such segment
     *        - 144: Cannot anonymise from this segment
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function massAnonymise($segmentId)
    {
        return $this->client->call('segment.massAnonymise', [
            'segment_id' => $segmentId,
        ]);
    }

    /**
     * Deactivates all subscribers in a segment.
     *
     * API operation: segment.massDeactivate (POST)
     *
     * @param int|string $segmentId The ID of the segment from which to deactivate the subscribers
     *
     * @return bool Always true: the deactivation is queued and runs in the background; a failure is
     *         returned as an error
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such list
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 141: No such segment with ID: %s. / Segment %s has been deleted. / No such segment
     *        - 144: Cannot deactivate from this segment
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function massDeactivate($segmentId)
    {
        return $this->client->call('segment.massDeactivate', [
            'segment_id' => $segmentId,
        ]);
    }

    /**
     * Unsubscribes all subscribers in a segment.
     *
     * API operation: segment.massUnsubscribe (POST)
     *
     * @param int|string $segmentId The ID of the segment from which to unsubscribe the subscribers
     *
     * @return bool Always true: the unsubscription is queued and runs in the background; a failure
     *         is returned as an error
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such list
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 141: No such segment with ID: %s. / Segment %s has been deleted. / No such segment
     *        - 144: Cannot unsubscribe from this segment
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function massUnsubscribe($segmentId)
    {
        return $this->client->call('segment.massUnsubscribe', [
            'segment_id' => $segmentId,
        ]);
    }

    /**
     * Triggers a refresh of the segment.
     *
     * API operation: segment.refresh (POST)
     *
     * @param int|string $segmentId The ID of the segment to be refreshed
     *
     * @return bool Always true: the refresh is queued and runs in the background; a failure is
     *         returned as an error
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 141: No such segment with ID: %s. / Segment %s has been deleted.
     *        - 144: Already running segment %s / Cannot refresh this segment / There are no
     *          conditions defined in the segment / ...
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function refresh($segmentId)
    {
        return $this->client->call('segment.refresh', [
            'segment_id' => $segmentId,
        ]);
    }

    /**
     * Removes a subscriber from the segment.
     *
     * API operation: segment.removeSubscriber (POST)
     *
     * @param int|string $segmentId The ID of the segment from which to remove the subscriber
     * @param int|string $subscriberId The ID of the subscriber to be removed
     *
     * @return bool Always true; a failure is returned as an error
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 141: No such segment with ID: %s. / Segment %s has been deleted.
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 129: Not allowed for subscriber with ID: %s
     *        - 201: Internal ERROR. / Internal Database Error.
     *        - 144: Cannot remove subscriber from this segment / Subscriber and segment do not match
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function removeSubscriber($segmentId, $subscriberId)
    {
        return $this->client->call('segment.removeSubscriber', [
            'segment_id' => $segmentId,
            'subscriber_id' => $subscriberId,
        ]);
    }

    /**
     * Returns a hash array with all available segments for a list found for the search regex.
     *
     * API operation: segment.search (GET)
     *
     * @param int|string $listId The ID of the list for which to get the segments
     * @param string $regex The regex to search by
     *
     * @return array<int, mixed> The segments of the list whose name matches regex (all of them when regex is
     *         empty), newest first
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function search($listId, $regex)
    {
        return $this->client->call('segment.search', [
            'list_id' => $listId,
            'regex' => $regex,
        ]);
    }

    /**
     * Updates a segment name.
     *
     * API operation: segment.updateName (POST)
     *
     * @param int|string $segmentId The ID of the segment for which to update the name
     * @param string $segmentName The new name of the segment
     *
     * @return bool Always true; a failure is returned as an error
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 141: No such segment with ID: %s. / Segment %s has been deleted.
     *        - 201: Internal ERROR. / Internal Database Error.
     *        - 142: Segment name cannot be empty
     *        - 143: There is already another segment with this name
     *        - 144: Cannot change name of this segment
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function updateName($segmentId, $segmentName)
    {
        return $this->client->call('segment.updateName', [
            'segment_id' => $segmentId,
            'segment_name' => $segmentName,
        ]);
    }
}
