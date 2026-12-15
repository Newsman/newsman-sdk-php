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
 * The "subscriber" namespace of the NewsMAN API: individual subscribers within a list.
 *
 * Reached through $client->subscriber().
 */
final class SubscriberApi
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * Adds a tag to a subscriber.
     *
     * API operation: subscriber.addTag (POST)
     *
     * @param int|string $subscriberId The ID of the subscriber for which to set the tag
     * @param string $tag String representing the tag name. It cannot start with `tag_`.
     *
     * @return bool boolean True if update was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 129: Not allowed for subscriber with ID: %s
     *        - 121: Could not load subscriber
     *        - 124: INTERNAL ERROR / Could not update props / No tag specified / Tag names cannot
     *          start with tag_
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function addTag($subscriberId, $tag)
    {
        return $this->client->call('subscriber.addTag', [
            'subscriber_id' => $subscriberId,
            'tag' => $tag,
        ]);
    }

    /**
     * Adds tags to a subscriber.
     *
     * API operation: subscriber.addTags (POST)
     *
     * @param int|string $subscriberId The ID of the subscriber for which to set the tags
     * @param array<int, mixed> $tags Array with tags. A tag name cannot start with `tag_`.
     *
     * @return bool boolean True if update was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 129: Not allowed for subscriber with ID: %s
     *        - 121: Could not load subscriber
     *        - 124: INTERNAL ERROR / Could not update props / No tags specified / Tag names cannot
     *          start with tag_
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function addTags($subscriberId, $tags)
    {
        return $this->client->call('subscriber.addTags', [
            'subscriber_id' => $subscriberId,
            'tags' => $tags,
        ]);
    }

    /**
     * Adds a subscriber to the segment.
     *
     * API operation: subscriber.addToSegment (POST)
     *
     * @param int|string $subscriberId The ID of the subscriber to be added
     * @param int|string $segmentId The ID of the segment for which to add the subscriber
     *
     * @return bool boolean True if update was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 141: No such segment with ID: %s. / Segment %s has been deleted.
     *        - 129: Not allowed for subscriber with ID: %s
     *        - 201: Internal ERROR. / Internal Database Error.
     *        - 121: Could not load subscriber
     *        - 125: Subscriber and segment do not match
     *        - 144: Could not add the subscriber to the segment
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function addToSegment($subscriberId, $segmentId)
    {
        return $this->client->call('subscriber.addToSegment', [
            'subscriber_id' => $subscriberId,
            'segment_id' => $segmentId,
        ]);
    }

    /**
     * Anonymises a subscriber (by email) from a list.
     *
     * API operation: subscriber.anonymiseEmail (POST)
     *
     * @param int|string $listId The ID of the list from which to anonymise
     * @param string $email The email of the subscriber
     *
     * @return bool boolean True if anonymisation was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 201: Internal ERROR. / Internal Database Error.
     *        - 121: No such subscriber for email %s and list_id %s
     *        - 123: Invalid email address '%s'.
     *        - 203: Could not anonymise subscriber: %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function anonymiseEmail($listId, $email)
    {
        return $this->client->call('subscriber.anonymiseEmail', [
            'list_id' => $listId,
            'email' => $email,
        ]);
    }

    /**
     * Anonymises a subscriber (by id) from a list.
     *
     * API operation: subscriber.anonymiseId (POST)
     *
     * @param int|string $listId The ID of the list from which to anonymise
     * @param string $subscriberId The id of the subscriber
     *
     * @return bool boolean True if anonymisation was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 201: Internal ERROR. / Internal Database Error.
     *        - 121: No such subscriber for subscriber_id %s and list_id %s
     *        - 203: Could not anonymise subscriber: %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function anonymiseId($listId, $subscriberId)
    {
        return $this->client->call('subscriber.anonymiseId', [
            'list_id' => $listId,
            'subscriber_id' => $subscriberId,
        ]);
    }

    /**
     * Returns subscriber data as hash (struct) array.
     *
     * API operation: subscriber.get (GET)
     *
     * @param int|string $subscriberId The ID of the subscriber for which to get the data
     *
     * @return array<string, mixed> struct Hash array with subscriber details: - `subscriber_id` - `email` -
     *         `status`: any of subscribed, unsubscribed, bounced, spam, inactivated -
     *         `subscribe_date`: present if subscribed - `unsubscribe_date`: present if
     *         unsubscribed - `bounce_date`: present if bounced - `spam_date`: present if spam
     *         complaint received - `firstname` - `lastname` - `ip` - `props`: hash array with
     *         props stored for this subscriber
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 129: Not allowed for subscriber with ID: %s
     *        - 121: Could not load subscriber
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function get($subscriberId)
    {
        return $this->client->call('subscriber.get', [
            'subscriber_id' => $subscriberId,
        ]);
    }

    /**
     * Returns subscriber data as hash (struct) array.
     *
     * API operation: subscriber.getByEmail (GET)
     *
     * @param int|string $listId The ID of the list in which to search the subscriber
     * @param string $email The email address of the subscriber
     *
     * @return array<string, mixed> struct Hash array with subscriber details: - `subscriber_id` - `email` -
     *         `status`: any of subscribed, unsubscribed, bounced, spam, inactivated -
     *         `subscribe_date`: present if subscribed - `unsubscribe_date`: present if
     *         unsubscribed - `bounce_date`: present if bounced - `spam_date`: present if spam
     *         complaint received - `firstname` - `lastname` - `ip` - `props`: hash array with
     *         props stored for this subscriber
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 121: Could not load subscriber
     *        - 123: Invalid email address '%s'.
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getByEmail($listId, $email)
    {
        return $this->client->call('subscriber.getByEmail', [
            'list_id' => $listId,
            'email' => $email,
        ]);
    }

    /**
     * Returns Gets if profiling is allowed or not for a subscriber.
     *
     * API operation: subscriber.getProfilingAllowed (GET)
     *
     * @param int|string $subscriberId The ID of the subscriber for which to get the data
     *
     * @return bool boolean The profiling_status
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 129: Not allowed for subscriber with ID: %s
     *        - 121: Could not load subscriber
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getProfilingAllowed($subscriberId)
    {
        return $this->client->call('subscriber.getProfilingAllowed', [
            'subscriber_id' => $subscriberId,
        ]);
    }

    /**
     * Retrieves multiple subscribers by email or subscriber_id.
     *
     * API operation: subscriber.getSubscribersBatch (GET)
     *
     * @param int|string $listId The ID of the list to which the subscribers belong
     * @param array<int, mixed> $subscribers Array containing emails or subscriber ids
     *
     * @return array<int, mixed> array containing data for the found subscribers
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 121: Invalid subscribers array / No subscribers found / The maximum subscriber count
     *          is 400
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getSubscribersBatch($listId, $subscribers)
    {
        return $this->client->call('subscriber.getSubscribersBatch', [
            'list_id' => $listId,
            'subscribers' => $subscribers,
        ]);
    }

    /**
     * Returns subscriber action history (last 100 actions) as struct (array with history entries).
     *
     * API operation: subscriber.history (GET)
     *
     * @param int|string $subscriberId The ID of the subscriber for which to get the data
     *
     * @return array<int, mixed> array The history list for this subscriber. Each history item is a struct made
     *         of: - `action`: bounce, click, view, subscribe, spam, send, unsubscribe -
     *         `date`: action date - `meta`: metadata regarding this action (ex: newsletter
     *         subject or id, link, etc.).
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 129: Not allowed for subscriber with ID: %s
     *        - 121: Could not load subscriber
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function history($subscriberId)
    {
        return $this->client->call('subscriber.history', [
            'subscriber_id' => $subscriberId,
        ]);
    }

    /**
     * Inits a confirmed opt in subscribe.
     *
     * Inits a confirmed opt in subscribe. Email is sent first to the subscriber with an unique link which
     * has to be clicked.
     *
     * **Rate limit:** 100 calls per hour.
     *
     * API operation: subscriber.initSubscribe (POST)
     * Rate limit: 100 calls per hour.
     *
     * @param int|string $listId The ID of the list in which to save the subscription
     * @param string $email The email of the subscriber
     * @param string|null $firstname The firstname of the subscriber, can be null.
     * @param string|null $lastname The lastname of the subscriber, can be null.
     * @param string $ip The ip address of the subscriber
     * @param array<string, mixed>|null $props Hash array with props (can be later used to build segment criteria)
     * @param array<string, mixed>|null $options Hash array with options for this init subscribe. Valid keys are: - `segments`:
     *        array with segment ids where user will be added - `template_id`: string with the
     *        ID of the template used for sending out the confirmation email. Templates are
     *        created through the template API. - `form_id`: string with the ID of the form
     *        used for confirmation email and form settings. Forms are created in the admin. -
     *        `check_already_subscribed`: Check if the subscriber is already subscribed in the
     *        list.
     *
     * @return int|string string|int The action id
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 10001: No such form found with ID: %s / No such template found with ID: %s / Cannot
     *          use both template_id and form_id
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s / Cannot subscribe to
     *          deactivated list
     *        - 141: No such segment with ID: %s. / Segment %s has been deleted.
     *        - 201: Internal ERROR. / Internal Database Error.
     *        - 122: Invalid IP received %s
     *        - 123: Invalid email address '%s'. / The subscription request seems to have been
     *          submitted by a bot or spam
     *        - 128: Too many recent requests for this subscriber / Too many requests for this
     *          subscriber. Can only send once per 10 minutes
     *        - 130: Subscriber is already subscribed
     *        - 144: Cannot subscribe to this segment
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function initSubscribe($listId, $email, $firstname, $lastname, $ip, $props, $options)
    {
        return $this->client->call('subscriber.initSubscribe', [
            'list_id' => $listId,
            'email' => $email,
            'firstname' => $firstname,
            'lastname' => $lastname,
            'ip' => $ip,
            'props' => $props,
            'options' => $options,
        ]);
    }

    /**
     * Inits an unsubscribe request.
     *
     * Inits an unsubscribe request. An email with an unsubscribe confirmation link is sent to the
     * subscriber
     *
     * API operation: subscriber.initUnsubscribe (POST)
     *
     * @param int|string $listId The ID of the list from which to unsubscribe
     * @param string $email The email of the subscriber
     * @param array<string, mixed>|null $options Hash array with options for this unsubscribe init request. Valid keys are: -
     *        `template_id`: string|int with the specific template used for sending out the
     *        unsubscribe confirmation email
     *
     * @return bool Always true; a failure is returned as an error
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 10001: No such template found with ID: %s
     *        - 201: Internal ERROR. / Internal Database Error.
     *        - 121: No such email found
     *        - 126: This email is not active
     *        - 203: Internal error.
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function initUnsubscribe($listId, $email, $options)
    {
        return $this->client->call('subscriber.initUnsubscribe', [
            'list_id' => $listId,
            'email' => $email,
            'options' => $options,
        ]);
    }

    /**
     * Removes a subscriber from a segment.
     *
     * API operation: subscriber.removeFromSegment (POST)
     *
     * @param int|string $subscriberId The ID of the subscriber to be removed
     * @param int|string $segmentId The ID of the segment from which to remove the subscriber
     *
     * @return bool boolean True if the removal was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 141: No such segment with ID: %s. / Segment %s has been deleted.
     *        - 129: Not allowed for subscriber with ID: %s
     *        - 201: Internal ERROR. / Internal Database Error.
     *        - 121: Could not load subscriber
     *        - 125: Subscriber and segment do not match
     *        - 144: Could not remove the subscriber from the segment
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function removeFromSegment($subscriberId, $segmentId)
    {
        return $this->client->call('subscriber.removeFromSegment', [
            'subscriber_id' => $subscriberId,
            'segment_id' => $segmentId,
        ]);
    }

    /**
     * Removes a tag from a subscriber.
     *
     * API operation: subscriber.removeTag (POST)
     *
     * @param int|string $subscriberId The ID of the subscriber for which to set the tags
     * @param string $tag The tag name. It cannot start with `tag_`.
     *
     * @return bool boolean True if update was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 129: Not allowed for subscriber with ID: %s
     *        - 124: No tag specified / No tags specified / Tag names cannot start with tag_
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function removeTag($subscriberId, $tag)
    {
        return $this->client->call('subscriber.removeTag', [
            'subscriber_id' => $subscriberId,
            'tag' => $tag,
        ]);
    }

    /**
     * Removes tags from a subscriber.
     *
     * API operation: subscriber.removeTags (POST)
     *
     * @param int|string $subscriberId The ID of the subscriber for which to set the tags
     * @param array<int, mixed> $tags Array with tags. A tag name cannot start with `tag_`.
     *
     * @return bool boolean True if update was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 129: Not allowed for subscriber with ID: %s
     *        - 124: No tags specified / Tag names cannot start with tag_
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function removeTags($subscriberId, $tags)
    {
        return $this->client->call('subscriber.removeTags', [
            'subscriber_id' => $subscriberId,
            'tags' => $tags,
        ]);
    }

    /**
     * Saves / subscribes a subscriber to the list.
     *
     * API operation: subscriber.saveSubscribe (POST)
     *
     * @param int|string $listId The ID of the list in which to save the subscriber
     * @param string $email The email of the subscriber
     * @param string|null $firstname The firstname of the subscriber, can be null.
     * @param string|null $lastname The lastname of the subscriber, can be null.
     * @param string $ip The ip address of the subscriber
     * @param array<string, mixed>|null $props Hash array with props (can be later used to build segment criteria). Tags may be
     *        specified by adding the tag_ prefix to the key of a prop, eg: tag_city
     *
     * @return int|string string|int The subscriber_id
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such list %s / We are sorry, subscriptions are
     *          no longer allowed for this list
     *        - 108: List %s has been deleted / Not allowed for list_id = %s / Cannot subscribe to
     *          deactivated list
     *        - 201: Internal ERROR. / Internal Database Error.
     *        - 122: Invalid IP received %s
     *        - 123: Invalid email address %s / Invalid email address '%s'. / The subscription request
     *          seems to have been submitted by a bot or spam
     *        - 126: Optout email received %s
     *        - 127: Subscriber limit for this account has been reached
     *        - 128: Too many requests for this subscriber. Can only send once per 10 minutes
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function saveSubscribe($listId, $email, $firstname, $lastname, $ip, $props)
    {
        return $this->client->call('subscriber.saveSubscribe', [
            'list_id' => $listId,
            'email' => $email,
            'firstname' => $firstname,
            'lastname' => $lastname,
            'ip' => $ip,
            'props' => $props,
        ]);
    }

    /**
     * Unsubscribes an email from a list.
     *
     * API operation: subscriber.saveUnsubscribe (POST)
     *
     * @param int|string $listId The ID of the list from which to unsubscribe
     * @param string $email The email of the subscriber
     * @param string $ip The ip address of the action
     *
     * @return int|string string|int The subscriber id
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 201: Internal ERROR. / Internal Database Error.
     *        - 121: No such subscriber for email %s and list_id %s
     *        - 122: Invalid IP received %s
     *        - 203: Internal ERROR.
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function saveUnsubscribe($listId, $email, $ip)
    {
        return $this->client->call('subscriber.saveUnsubscribe', [
            'list_id' => $listId,
            'email' => $email,
            'ip' => $ip,
        ]);
    }

    /**
     * Unsubscribes an abonat from a list.
     *
     * API operation: subscriber.saveUnsubscribeById (POST)
     *
     * @param int|string $listId The ID of the list from which to unsubscribe
     * @param int|string $subscriberId The ID of the subscriber
     * @param string $ip The ip address of the action
     *
     * @return int|string string|int The subscriber id
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 201: Internal ERROR. / Internal Database Error.
     *        - 121: No such subscriber for email %s and list_id %s / No such subscriber for id %s and
     *          list_id %s
     *        - 122: Invalid IP received %s
     *        - 203: Internal ERROR.
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function saveUnsubscribeById($listId, $subscriberId, $ip)
    {
        return $this->client->call('subscriber.saveUnsubscribeById', [
            'list_id' => $listId,
            'subscriber_id' => $subscriberId,
            'ip' => $ip,
        ]);
    }

    /**
     * Returns the subscribers matching keywords, status and since (optional) for a list.
     *
     * API operation: subscriber.search (GET)
     *
     * @param int|string $listId The ID of the list for which to get the subscribers
     * @param string $keywords They keywords to search by
     * @param string $status Can be: subscribed, unsubscribed, bounced, spam, inactivated (lowercase)
     * @param string|null $since Date since joining the list (>=), UTC date, format: YYYY-MM-DD HH:mm:ss
     * @param int|null $start Optional, for large lists. The page number to start. Defaults to first page
     *        (page = 0).
     * @param int|null $limit Optional, for large lists. The number of results to return per page. Defaults to
     *        100. Upper limit is 1000.
     *
     * @return array<int, mixed> array Hash array, each array item has: subscriber_id, email, date (refering to
     *         status, can be: subscribe, unsubscribe, bounce, spam and some times inactivated
     *         date).
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 137: Invalid date/time
     *        - 801: Database error / Please start from the first page and traverse pages
     *          consecutively. The first page is 0
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function search($listId, $keywords, $status, $since, $start, $limit)
    {
        return $this->client->call('subscriber.search', [
            'list_id' => $listId,
            'keywords' => $keywords,
            'status' => $status,
            'since' => $since,
            'start' => $start,
            'limit' => $limit,
        ]);
    }

    /**
     * Sets if profiling is allowed or not for a subscriber.
     *
     * API operation: subscriber.setProfilingAllowed (POST)
     *
     * @param int|string $subscriberId The ID of the subscriber for which to update the profiling
     * @param int|string $profilingStatus The profiling status for the subscriber. Allowed values are 0 or 1
     *
     * @return bool boolean True if update was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 129: Not allowed for subscriber with ID: %s
     *        - 121: Could not load subscriber
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function setProfilingAllowed($subscriberId, $profilingStatus)
    {
        return $this->client->call('subscriber.setProfilingAllowed', [
            'subscriber_id' => $subscriberId,
            'profiling_status' => $profilingStatus,
        ]);
    }

    /**
     * Updates email, firstname or lastname for a subscriber.
     *
     * API operation: subscriber.update (POST)
     *
     * @param int|string $subscriberId The ID of the subscriber to be updated
     * @param string|null $email The new email of the subscriber
     * @param string|null $firstname The firstname
     * @param string|null $lastname The lastname
     *
     * @return bool boolean True if update was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 129: Not allowed for subscriber with ID: %s
     *        - 201: Internal ERROR. / Internal Database Error.
     *        - 121: Could not load subscriber
     *        - 123: Invalid email address '%s'. / There is already another subscriber with the same
     *          email address
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function update($subscriberId, $email, $firstname, $lastname)
    {
        return $this->client->call('subscriber.update', [
            'subscriber_id' => $subscriberId,
            'email' => $email,
            'firstname' => $firstname,
            'lastname' => $lastname,
        ]);
    }

    /**
     * Updates one property of a subscriber.
     *
     * API operation: subscriber.updateProp (POST)
     *
     * @param int|string $subscriberId The ID of the subscriber for which to update the property
     * @param string $propName The property name to be updated.
     * @param string $propValue The new value of the updated property
     *
     * @return bool boolean True if update was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 129: Not allowed for subscriber with ID: %s
     *        - 121: Could not load subscriber
     *        - 124: INTERNAL ERROR / Could not update props
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function updateProp($subscriberId, $propName, $propValue)
    {
        return $this->client->call('subscriber.updateProp', [
            'subscriber_id' => $subscriberId,
            'prop_name' => $propName,
            'prop_value' => $propValue,
        ]);
    }

    /**
     * Updates the properties of a subscriber.
     *
     * API operation: subscriber.updateProps (POST)
     *
     * @param int|string $subscriberId The ID of the subscriber for which to update the properties
     * @param array<string, mixed> $props Hash array with props (can be later used to build segment criteria).
     *
     * @return bool boolean True if update was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 129: Not allowed for subscriber with ID: %s
     *        - 121: Could not load subscriber
     *        - 124: INTERNAL ERROR / Could not update props
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function updateProps($subscriberId, $props)
    {
        return $this->client->call('subscriber.updateProps', [
            'subscriber_id' => $subscriberId,
            'props' => $props,
        ]);
    }

    /**
     * Updates the properties of an array of subscribers.
     *
     * API operation: subscriber.updatePropsBatch (POST)
     *
     * @param int|string $listId The ID of the list to which belong the subscribers whose props are to be updated
     * @param array<string, mixed> $subscribers A key / value array with items, the key is the subscriber_id (numeric id or
     *        email) and the value is an array with props to update. Each prop item is a key /
     *        value array (the key is the prop name). A maximum of 200 subscribers are
     *        allowed, each having a maximum of 20 props.
     *
     * @return bool boolean True if update was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 121: Invalid subscribers array / No subscribers for update / The maximum subscriber
     *          count is 400
     *        - 124: %s / Could not update prop: %s / Invalid props for subscriber %s / The maximum
     *          prop count for a subscriber is 20
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function updatePropsBatch($listId, $subscribers)
    {
        return $this->client->call('subscriber.updatePropsBatch', [
            'list_id' => $listId,
            'subscribers' => $subscribers,
        ]);
    }
}
