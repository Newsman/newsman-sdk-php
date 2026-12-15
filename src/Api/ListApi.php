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
 * The "list" namespace of the NewsMAN API: subscriber lists - creation, properties and removal.
 *
 * Reached through $client->list().
 */
final class ListApi
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * Returns a hash array with all available lists.
     *
     * API operation: list.all (GET)
     *
     *
     * @return array<int, mixed> An array of lists. Each list has 3 entries: list_name, list_id and list_type
     *         (keys)
     *
     * @throws ApiException When NewsMAN refuses the call
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function all()
    {
        return $this->client->call('list.all');
    }

    /**
     * Deletes a subscriber from a list.
     *
     * API operation: list.anonymiseSubscriber (POST)
     *
     * @param int|string $listId The ID of the list from which to delete
     * @param int|string $subscriberId The ID of the subscriber
     *
     * @return bool boolean True if delete was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 129: Not allowed for subscriber with ID: %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function anonymiseSubscriber($listId, $subscriberId)
    {
        return $this->client->call('list.anonymiseSubscriber', [
            'list_id' => $listId,
            'subscriber_id' => $subscriberId,
        ]);
    }

    /**
     * Returns the number of active subscribers from a list.
     *
     * API operation: list.count (GET)
     *
     * @param int|string $listId The ID of the list for which to get the subscriber count
     *
     * @return int int
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function count($listId)
    {
        return $this->client->call('list.count', [
            'list_id' => $listId,
        ]);
    }

    /**
     * Returns a list with the assigned IPs (one IP address per array item).
     *
     * API operation: list.getIps (GET)
     *
     * @param int|string $listId The ID of the list for which to get the ips
     *
     * @return array<int, mixed> array List of ips
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / List not found
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getIps($listId)
    {
        return $this->client->call('list.getIps', [
            'list_id' => $listId,
        ]);
    }

    /**
     * Returns an array with the moderator emails of this list (one email per array item).
     *
     * API operation: list.getModerators (GET)
     *
     * @param int|string $listId The ID of the list for which to get the moderators
     *
     * @return array<int, mixed> array list of emails
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / List not found
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getModerators($listId)
    {
        return $this->client->call('list.getModerators', [
            'list_id' => $listId,
        ]);
    }

    /**
     * Returns the property specified of a list.
     *
     * API operation: list.getProp (GET)
     *
     * @param int|string $listId The ID of the list for which to get the property
     * @param string $propName The property name to get; `branding` returns the list's brand, as described for
     *        list.getProps
     *
     * @return mixed The value of the property, as stored (usually a string); for `branding`, a hash
     *         array with the list's brand
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such list with ID: %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 105: No such list prop
     *        - 801: Database error
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getProp($listId, $propName)
    {
        return $this->client->call('list.getProp', [
            'list_id' => $listId,
            'prop_name' => $propName,
        ]);
    }

    /**
     * Returns a hash array with the properties of a list.
     *
     * API operation: list.getProps (GET)
     *
     * @param int|string $listId The ID of the list for which to get the properties
     *
     * @return array<string, mixed> struct
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such list with ID: %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 801: Database error
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getProps($listId)
    {
        return $this->client->call('list.getProps', [
            'list_id' => $listId,
        ]);
    }

    /**
     * Returns the names of the tags saved for the subscribers of a list.
     *
     * Returns the names of the tags saved for the subscribers of a list. It can include tags that no
     * subscriber has any more. The names can be sent as they are to `subscriber.addTags` and
     * `subscriber.removeTags`, except a name that itself starts with `tag_`, which they refuse.
     *
     * API operation: list.getSubscriberTags (GET)
     *
     * @param int|string $listId The ID of the list from which to identify the SMTP account
     *
     * @return array<int, mixed> array List of tag names
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such list with ID: %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getSubscriberTags($listId)
    {
        return $this->client->call('list.getSubscriberTags', [
            'list_id' => $listId,
        ]);
    }

    /**
     * Returns the custom variables for the subscribers of a list.
     *
     * Returns the custom variables for the subscribers of a list. Tags and the variables NewsMAN uses
     * internally are not included; for tags use `list.getSubscriberTags`.
     *
     * API operation: list.getSubscriberVariables (GET)
     *
     * @param int|string $listId The ID of the list for which to get the variables
     *
     * @return array<int, mixed> array List of variables, each with its name and type
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such list with ID: %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getSubscriberVariables($listId)
    {
        return $this->client->call('list.getSubscriberVariables', [
            'list_id' => $listId,
        ]);
    }

    /**
     * Returns the subscribers matching status and since (optional) for a list.
     *
     * API operation: list.getSubscribers (GET)
     *
     * @param int|string $listId The ID of the list for which to get the subscribers
     * @param string $status The subscribers to return (case-insensitive): - `subscribed` - subscribed,
     *        active and not bounced (the default when the value is empty or null) -
     *        `unsubscribed` - unsubscribed - `bounced` - bounced - `inactivated` - inactive
     *        (the response labels them `inactive`) Any other value is refused with error 110.
     *        Subscribers who reported spam are listed by `download.reported_spam`.
     * @param string|null $since Date since joining the list (>=), UTC date, format: YYYY-MM-DD HH:mm:ss
     * @param int|null $startPage Optional, for large lists. The page number to start. Defaults to first page
     *        (page = 0).
     * @param int|null $limit Optional, for large lists. The number of results to return per page. Defaults to
     *        100. Upper limit is 1000.
     *
     * @return array<int, mixed> array Hash array, each array item has: subscriber_id, email, date (refering to
     *         status, can be: subscribed, unsubscribed, bounced, spam, inactivated
     *         (lowercase)).
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 110: Invalid status: use subscribed, unsubscribed, bounced or inactivated
     *        - 137: Invalid date/time
     *        - 801: Database error / Please start from the first page and traverse pages
     *          consecutively. The first page is 0
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getSubscribers($listId, $status, $since, $startPage, $limit)
    {
        return $this->client->call('list.getSubscribers', [
            'list_id' => $listId,
            'status' => $status,
            'since' => $since,
            'start_page' => $startPage,
            'limit' => $limit,
        ]);
    }

    /**
     * Refreshes the custom variables for the subscribers of a list.
     *
     * API operation: list.refreshSubscriberVariables (POST)
     *
     * @param int|string $listId The ID of the list for which to update the variables
     *
     * @return bool boolean True if update was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such list with ID: %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function refreshSubscriberVariables($listId)
    {
        return $this->client->call('list.refreshSubscriberVariables', [
            'list_id' => $listId,
        ]);
    }

    /**
     * Replaces the moderators of a list with new moderators.
     *
     * API operation: list.setModerators (POST)
     *
     * @param int|string $listId The ID of the list for which to update the moderators
     * @param array<int, mixed> $moderators Array with one email per array item
     *
     * @return bool boolean True if update was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 12: Moderators must be an array / Moderators must contain at least 1 valid email
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function setModerators($listId, $moderators)
    {
        return $this->client->call('list.setModerators', [
            'list_id' => $listId,
            'moderators' => $moderators,
        ]);
    }

    /**
     * Returns, for a list, the evolution of the subscribers during a certain period (grouped by days: no.
     *
     * Returns, for a list, the evolution of the subscribers during a certain period (grouped by days: no.
     * total subscribers, no. eligible subscribers, no. unsubscribes, no. spam reports, no. hardbounces)
     *
     * This method can also deliver its result as a CSV file: request `/v2/list/subscribersEvolution.csv` -
     * same parameters, same data, returned as a file attachment instead of a JSON body. Errors still
     * return as JSON.
     *
     * API operation: list.subscribersEvolution (GET)
     *
     * @param int|string $listId The ID of the list for which to get the evolution of the subscribers
     * @param array{start_date?: int|string|bool, stop_date?: int|string|bool, days?: int|string|bool, month?: int|string|bool} $optionalParams Optional parameters:
     *        - start_date: Optional, the start date of the period for which to fetch results (>=),
     *          UTC date, format: YYYY-MM-DD
     *        - stop_date: Optional, the stop date of the period for which to fetch results (<=),
     *          UTC date, format: YYYY-MM-DD
     *        - days: Optional, searches for the last days specified by the value (eg: 90). Can be
     *          used as an alternative for start_date and stop_date.
     *        - month: Optional, the period is defined by the month (eg: 5 or 2025-05). Can be used
     *          as an alternative for start_date and stop_date
     *
     * @return array<int, mixed> An array with one item per day in the period. Each item has: list_id,
     *         total_subscribers_count, eligible_subscribers_count, date, unsubscribes_count,
     *         spam_reports_count, hardbounces_count
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 14001: The period interval must be max 90 days
     *        - 14002: The period interval is invalid
     *        - 14003: There was an error retrieving the data
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function subscribersEvolution($listId, array $optionalParams = [])
    {
        return $this->client->call('list.subscribersEvolution', [
            'list_id' => $listId,
        ] + $optionalParams);
    }

    /**
     * Returns, for a list, the evolution of the subscribers during a certain period (grouped by days: no,
     * as CSV text.
     *
     * Returns, for a list, the evolution of the subscribers during a certain period (grouped by days: no.
     * total subscribers, no. eligible subscribers, no. unsubscribes, no. spam reports, no. hardbounces)
     *
     * This method can also deliver its result as a CSV file: request `/v2/list/subscribersEvolution.csv` -
     * same parameters, same data, returned as a file attachment instead of a JSON body. Errors still
     * return as JSON.
     *
     * API operation: list.subscribersEvolution (GET), CSV output
     *
     * @param int|string $listId The ID of the list for which to get the evolution of the subscribers
     * @param array{start_date?: int|string|bool, stop_date?: int|string|bool, days?: int|string|bool, month?: int|string|bool} $optionalParams Optional parameters:
     *        - start_date: Optional, the start date of the period for which to fetch results (>=),
     *          UTC date, format: YYYY-MM-DD
     *        - stop_date: Optional, the stop date of the period for which to fetch results (<=),
     *          UTC date, format: YYYY-MM-DD
     *        - days: Optional, searches for the last days specified by the value (eg: 90). Can be
     *          used as an alternative for start_date and stop_date.
     *        - month: Optional, the period is defined by the month (eg: 5 or 2025-05). Can be used
     *          as an alternative for start_date and stop_date
     *
     * @return string The CSV text
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 14001: The period interval must be max 90 days
     *        - 14002: The period interval is invalid
     *        - 14003: There was an error retrieving the data
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function subscribersEvolutionCsv($listId, array $optionalParams = [])
    {
        return $this->client->callCsv('list.subscribersEvolution', [
            'list_id' => $listId,
        ] + $optionalParams);
    }

    /**
     * Returns an array with the history entries for the subscribers of a list.
     *
     * API operation: list.subscribersHistory (GET)
     *
     * @param int|string $listId The ID of the list for which to get the history
     * @param int|string $count Number of entries to return, a whole number from 1 to 5000. Any other value is
     *        refused (error 12).
     * @param string $beforeTimestamp Cursor for paging, newest first. Pass the `history_id` (recommended) or the
     *        `timestamp` of the last entry received; only older entries are returned. Only
     *        the `history_id` pages exactly: with a `timestamp`, entries written up to about
     *        0.1 ms before it may be skipped. A timestamp is seconds with an optional
     *        fraction (`1503058928`, `1503058928.0391`). Empty, null or 0: start from the
     *        newest entry. Any other value is refused (error 12).
     *
     * @return array<int, mixed> array Hash array, each history item contains the following fields: subscriber_id
     *         - the subscriber id, email - the subscriber email, newsletter_id - the id the
     *         newsletter on which the action was made, url - the URL of the link on which the
     *         action was made, newsletter_subject - the subject the newsletter on which the
     *         action was made, date - the date of the action (YYYY-mm-dd HH:ii:ss), action -
     *         the type of the action (send, view, click, bounce, spam, unsubscribe), timestamp
     *         - the date of the action as a Unix timestamp with a fraction, history_id - the
     *         id of the history entry; both can be used for pagination
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such list with ID: %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 12: Count must be between 1 and 5000 / Invalid before_timestamp: use seconds with an
     *          optional fraction, or a history_id
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function subscribersHistory($listId, $count, $beforeTimestamp)
    {
        return $this->client->call('list.subscribersHistory', [
            'list_id' => $listId,
            'count' => $count,
            'before_timestamp' => $beforeTimestamp,
        ]);
    }

    /**
     * Updates a list name.
     *
     * API operation: list.updateName (POST)
     *
     * @param int|string $listId The ID of the list for which to update the name
     * @param string $listName The new name of the list
     *
     * @return bool boolean True if update was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 142: List name cannot be empty
     *        - 143: There is already another list with this name
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function updateName($listId, $listName)
    {
        return $this->client->call('list.updateName', [
            'list_id' => $listId,
            'list_name' => $listName,
        ]);
    }

    /**
     * Updates one property of a list.
     *
     * API operation: list.updateProp (POST)
     *
     * @param int|string $listId The ID of the list for which to update the property
     * @param string $propName The property name to be updated. Can be any of: from_email, from_name,
     *        replyto_email, replyto_name, link_params_append, send_rate_text,
     *        after_unsubscribe_goto
     * @param string $propValue The new value of the updated property
     *
     * @return bool boolean True if update was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 105: No such list prop
     *        - 107: Prop not allowed to update
     *        - 1317: Prop from email is not validated
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function updateProp($listId, $propName, $propValue)
    {
        return $this->client->call('list.updateProp', [
            'list_id' => $listId,
            'prop_name' => $propName,
            'prop_value' => $propValue,
        ]);
    }

    /**
     * Updates the properties of a list.
     *
     * API operation: list.updateProps (POST)
     *
     * @param int|string $listId The ID of the list for which to update the properties
     * @param array<int|string, mixed> $props Hash array with the updated properties of a list. Allowed keys are: from_email,
     *        from_name, replyto_email, replyto_name, link_params_append, send_rate_text,
     *        after_unsubscribe_goto. Other keys are skipped; a call with none of the allowed
     *        keys is refused
     *
     * @return bool boolean True if update was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 105: Missing props
     *        - 107: No prop allowed to update was sent / Prop %s may not be empty
     *        - 1317: Prop from email is not validated
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function updateProps($listId, $props)
    {
        return $this->client->call('list.updateProps', [
            'list_id' => $listId,
            'props' => $props,
        ]);
    }

    /**
     * Returns a hash array with all available lists.
     *
     * API operation: list.userlistinfo (GET)
     *
     *
     * @return array<string, mixed> The account's details and its lists. Each list has 4 entries: list_id,
     *         list_name, site_url and list_type (keys)
     *
     * @throws ApiException When NewsMAN refuses the call
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function userlistinfo()
    {
        return $this->client->call('list.userlistinfo');
    }
}
