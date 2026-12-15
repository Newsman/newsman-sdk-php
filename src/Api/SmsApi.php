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
 * The "sms" namespace of the NewsMAN API: sMS campaigns and credits.
 *
 * Reached through $client->sms().
 */
final class SmsApi
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * Returns a list of campaigns with status $status between $start_date, $stop_date (inclusive).
     *
     * API operation: sms.allCampaigns (GET)
     *
     * @param int|string $listId The ID of the list for which to get the campaigns
     * @param string|bool $startDate Start of the period between which the campaign was created
     * @param string|bool $stopDate End of the period between which the campaign was created
     * @param int|string|bool $status Status of campaign, as a number or a word (case-insensitive): - `all` or `any` -
     *        all campaigns (also when empty, null or false) - `-1` or `cancelled` - `0` or
     *        `unconfirmed` (new) - `1` or `confirmed` (also when true) - `2` or `sending` -
     *        `3` or `paused` - `4` or `resumed` (resumed sending) - `5` or `sent` (finished)
     *        - a comma separated combination of the above, eg: `1,5` or `confirmed,sent` Any
     *        other value is refused with error 1318.
     * @param array{start?: int|string, limit?: int|string} $optionalParams Optional parameters:
     *        - start: Optional, for large lists. The page number to start. Defaults to first page
     *          (page = 0).
     *        - limit: Optional, for large lists. The number of results to return per page. Defaults
     *          to 100. Upper limit is 1000.
     *
     * @return array<int, mixed> Array with campaigns. Each array item is an hash with keys: campaign_id,
     *         subject, status, create_date, stats, view_online_link, visual_report_link,
     *         segments
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 1318: Invalid status: use -1 to 5 or cancelled, unconfirmed, confirmed, sending,
     *          paused, resumed, sent, comma separated, or all
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function allCampaigns($listId, $startDate, $stopDate, $status, array $optionalParams = [])
    {
        return $this->client->call('sms.allCampaigns', [
            'list_id' => $listId,
            'start_date' => $startDate,
            'stop_date' => $stopDate,
            'status' => $status,
        ] + $optionalParams);
    }

    /**
     * Returns links clicked for the specified campaign.
     *
     * API operation: sms.campaignLinksClicked (GET)
     *
     * @param int|string $campaignId The ID of the campaign for which to get the clicked links
     *
     * @return array<int, mixed> array Array with stats (link, number of clicks, last click time)
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s.
     *        - 18: Database error
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function campaignLinksClicked($campaignId)
    {
        return $this->client->call('sms.campaignLinksClicked', [
            'campaign_id' => $campaignId,
        ]);
    }

    /**
     * Returns stats for the specified campaign.
     *
     * API operation: sms.campaignStats (GET)
     *
     * @param int|string $campaignId The ID of the campaign for which to get the stats
     *
     * @return array<string, mixed> struct Array with stats (send count, send speed, views, clicks, unsubscribes,
     *         bounces, spam reports, report links)
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s. / No such campaign with ID: %s
     *        - 18: Database error
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function campaignStats($campaignId)
    {
        return $this->client->call('sms.campaignStats', [
            'campaign_id' => $campaignId,
        ]);
    }

    /**
     * Returns info about the campaign status and actions which may be taken.
     *
     * API operation: sms.campaignStatusActions (GET)
     *
     * @param int|string $campaignId The ID of the campaign for which to get the status
     *
     * @return array<string, mixed> The campaign's status and the actions available for it
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s.
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function campaignStatusActions($campaignId)
    {
        return $this->client->call('sms.campaignStatusActions', [
            'campaign_id' => $campaignId,
        ]);
    }

    /**
     * Returns an array with the history entries for the subscribers of a campaign.
     *
     * API operation: sms.campaignSubscribersHistory (GET)
     *
     * @param int|string $campaignId The ID of the campaign for which to get the history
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
     *        - 131: No such newsletter with ID: %s. / No such campaign with ID: %s
     *        - 12: Count must be between 1 and 5000 / Invalid before_timestamp: use seconds with an
     *          optional fraction, or a history_id
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function campaignSubscribersHistory($campaignId, $count, $beforeTimestamp)
    {
        return $this->client->call('sms.campaignSubscribersHistory', [
            'campaign_id' => $campaignId,
            'count' => $count,
            'before_timestamp' => $beforeTimestamp,
        ]);
    }

    /**
     * Cancels a campaign.
     *
     * API operation: sms.cancelCampaign (POST)
     *
     * @param int|string $campaignId The ID of the campaign to be cancelled
     *
     * @return bool boolean True if the operation was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s.
     *        - 201: Internal ERROR. / Internal Database Error.
     *        - 1312: Campaign %s can't cancel
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function cancelCampaign($campaignId)
    {
        return $this->client->call('sms.cancelCampaign', [
            'campaign_id' => $campaignId,
        ]);
    }

    /**
     * Confirms a campaign via API.
     *
     * API operation: sms.confirmCampaign (POST)
     *
     * @param int|string $campaignId The ID of the campaign to be confirmed
     *
     * @return bool boolean True if the operation was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s.
     *        - 201: Internal ERROR. / Internal Database Error.
     *        - 108: Cannot confirm campaign on deactivated list
     *        - 1312: Campaign %s can't confirm
     *        - 1316: Campaign confirmation not allowed for this account - account locked / Campaign
     *          confirmation not allowed for this account - maximum free credits limit has been
     *          reached / Campaign confirmation not allowed for this account - not enough SMS credits
     *          / ...
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function confirmCampaign($campaignId)
    {
        return $this->client->call('sms.confirmCampaign', [
            'campaign_id' => $campaignId,
        ]);
    }

    /**
     * Creates a new campaign in this list.
     *
     * API operation: sms.createCampaign (POST)
     *
     * @param int|string $listId The list_id in which the campaign is created
     * @param string|bool $text The text content
     * @param string|bool $viewOnlineHtml The view_online_html content or false if no view_online_html present. May be
     *        accessed by introducing a view online link.
     * @param array<int|string, mixed> $campaignProps Hash array with campaign props. Allowed keys are: - `subject` - the newsletter
     *        subject. will be encoded using encoding. required - `encoding` - the default
     *        encoding of this campaign (default utf-8). optional - `txt_encoding` - the
     *        encoding of the text part (default: encoding). optional - `html_encoding` - the
     *        encoding of the view online html (default: encoding). optional - `use_best_time`
     *        - Send to each subscriber at the time they are most active (default false).
     *        optional - `preheader` - the preview text of the view online html. optional -
     *        `campaign_name` - the campaign name shown in the reports. optional -
     *        `link_params_append` - the parameters appended to the tracked links (default:
     *        the list setting). optional Any other key is ignored.
     *
     * @return int|string string|int the campaign id
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s / Cannot create campaign
     *          on deactivated list
     *        - 201: Internal ERROR. / Internal Database Error.
     *        - 132: Campaign content validation errors: %s / Missing txt content.
     *        - 133: Missing subject param.
     *        - 11004: List is not configured to send SMS messages
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function createCampaign($listId, $text, $viewOnlineHtml, $campaignProps)
    {
        return $this->client->call('sms.createCampaign', [
            'list_id' => $listId,
            'text' => $text,
            'view_online_html' => $viewOnlineHtml,
            'campaign_props' => $campaignProps,
        ]);
    }

    /**
     * Returns subscriber data as hash (struct) array.
     *
     * API operation: sms.getByTelephone (GET)
     *
     * @param int|string $listId The ID of the list in which to search the subscriber
     * @param string $telephone The telephone number of the subscriber
     *
     * @return array<string, mixed> struct Hash array with subscriber details: - `subscriber_id` - `telephone` -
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
     *        - 123: Cannot use SMS methods on this list / Invalid telephone number '%s'.
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getByTelephone($listId, $telephone)
    {
        return $this->client->call('sms.getByTelephone', [
            'list_id' => $listId,
            'telephone' => $telephone,
        ]);
    }

    /**
     * Returns a hash array with the excluded segments of a campaign.
     *
     * API operation: sms.getCampaignExcludedSegments (GET)
     *
     * @param int|string $campaignId The ID of the campaign for which to get the excluded segments
     *
     * @return array<int, mixed> array containing the excluded segments ids
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s.
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getCampaignExcludedSegments($campaignId)
    {
        return $this->client->call('sms.getCampaignExcludedSegments', [
            'campaign_id' => $campaignId,
        ]);
    }

    /**
     * Returns the specified property of a campaign.
     *
     * API operation: sms.getCampaignProp (GET)
     *
     * @param int|string $campaignId The ID of the campaign for which to get the property
     * @param string $propName The property name. Allowed is any of: - `from_email` - From Email, ex:
     *        newsletter@newsmanapp.com - `from_name` - From Name, ex: Newsman Newsletter -
     *        `replyto_email` - Reply To Email - `replyto_name` - Reply To Name -
     *        `campaign_name` - The campaign name (showed in the reports)
     *
     * @return mixed The value of the property, as stored (usually a string)
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s. / No such campaign with ID: %s
     *        - 1311: No such prop: %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getCampaignProp($campaignId, $propName)
    {
        return $this->client->call('sms.getCampaignProp', [
            'campaign_id' => $campaignId,
            'prop_name' => $propName,
        ]);
    }

    /**
     * Returns a hash array with the properties of a campaign.
     *
     * API operation: sms.getCampaignProps (GET)
     *
     * @param int|string $campaignId The ID of the campaign for which to get the properties
     *
     * @return array<string, mixed> struct key = value array
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s. / No such campaign with ID: %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getCampaignProps($campaignId)
    {
        return $this->client->call('sms.getCampaignProps', [
            'campaign_id' => $campaignId,
        ]);
    }

    /**
     * Returns a hash array with the segments of a campaign.
     *
     * API operation: sms.getCampaignSegments (GET)
     *
     * @param int|string $campaignId The ID of the campaign for which to get the segments
     *
     * @return array<int, mixed> array containing the segments ids
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s.
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getCampaignSegments($campaignId)
    {
        return $this->client->call('sms.getCampaignSegments', [
            'campaign_id' => $campaignId,
        ]);
    }

    /**
     * Returns the number of currently available SMS credits.
     *
     * API operation: sms.getCurrentCreditsNumber (GET)
     *
     *
     * @return int int The number of currently available SMS credits
     *
     * @throws ApiException When NewsMAN refuses the call
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getCurrentCreditsNumber()
    {
        return $this->client->call('sms.getCurrentCreditsNumber');
    }

    /**
     * Returns a hash array with all available lists of type SMS.
     *
     * API operation: sms.lists (GET)
     *
     *
     * @return array<int, mixed> An array of lists of type SMS. Each list has 3 entries: list_name, list_id and
     *         list_type (keys)
     *
     * @throws ApiException When NewsMAN refuses the call
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function lists()
    {
        return $this->client->call('sms.lists');
    }

    /**
     * Pauses a sending campaign.
     *
     * API operation: sms.pauseCampaign (POST)
     *
     * @param int|string $campaignId The ID of the campaign to be paused
     *
     * @return bool boolean True if the operation was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s.
     *        - 201: Internal ERROR. / Internal Database Error.
     *        - 1312: Campaign %s can't pause
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function pauseCampaign($campaignId)
    {
        return $this->client->call('sms.pauseCampaign', [
            'campaign_id' => $campaignId,
        ]);
    }

    /**
     * Restarts a cancelled / sent campaign.
     *
     * API operation: sms.restartCampaign (POST)
     *
     * @param int|string $campaignId The ID of the campaign to be restarted
     *
     * @return bool boolean True if the operation was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s.
     *        - 1312: Campaign %s can't restart. Only sent campaigns may be restarted
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function restartCampaign($campaignId)
    {
        return $this->client->call('sms.restartCampaign', [
            'campaign_id' => $campaignId,
        ]);
    }

    /**
     * Resumes a paused campaign.
     *
     * API operation: sms.resumeCampaign (POST)
     *
     * @param int|string $campaignId The ID of the campaign to be resumed
     *
     * @return bool boolean True if the operation was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s.
     *        - 201: Internal ERROR. / Internal Database Error.
     *        - 1312: Campaign %s can't resume
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function resumeCampaign($campaignId)
    {
        return $this->client->call('sms.resumeCampaign', [
            'campaign_id' => $campaignId,
        ]);
    }

    /**
     * Saves / subscribes a subscriber to the list.
     *
     * API operation: sms.saveSubscribe (POST)
     *
     * @param int|string $listId The ID of the list in which to save the subscriber
     * @param string $telephone The telephone number of the subscriber
     * @param string|null $firstname The firstname of the subscriber, can be null.
     * @param string|null $lastname The lastname of the subscriber, can be null.
     * @param string $ip The ip address of the subscriber
     * @param array<string, mixed>|null $props Hash array with props (can be later used to build segment criteria)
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
     *        - 123: Cannot use SMS methods on this list / Invalid telephone '%s'.
     *        - 126: Optout telephone received %s
     *        - 127: Subscriber limit for this account has been reached
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function saveSubscribe($listId, $telephone, $firstname, $lastname, $ip, $props)
    {
        return $this->client->call('sms.saveSubscribe', [
            'list_id' => $listId,
            'telephone' => $telephone,
            'firstname' => $firstname,
            'lastname' => $lastname,
            'ip' => $ip,
            'props' => $props,
        ]);
    }

    /**
     * Unsubscribes a telephone from a list.
     *
     * API operation: sms.saveUnsubscribe (POST)
     *
     * @param int|string $listId The ID of the list from which to unsubscribe
     * @param string $telephone The email of the subscriber
     * @param string $ip The ip address of the action
     *
     * @return int|string string|int The subscriber id
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 201: Internal ERROR. / Internal Database Error.
     *        - 121: No such subscriber for telephone %s and list_id %s
     *        - 123: Cannot use SMS methods on this list / Invalid telephone '%s'.
     *        - 203: Internal ERROR.
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function saveUnsubscribe($listId, $telephone, $ip)
    {
        return $this->client->call('sms.saveUnsubscribe', [
            'list_id' => $listId,
            'telephone' => $telephone,
            'ip' => $ip,
        ]);
    }

    /**
     * Schedules a campaign to be sent in the future.
     *
     * API operation: sms.scheduleCampaign (POST)
     *
     * @param int|string $campaignId The ID of the campaign for which to set the schedule
     * @param string $scheduleTime The schedule UNIVERSAL Time (UTC / GMT+0), format: YYYY-MM-DD HH:II:SS
     *
     * @return bool boolean True if the operation was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s.
     *        - 201: Internal ERROR. / Internal Database Error.
     *        - 136: Invalid schedule date/time
     *        - 137: Invalid schedule date/time
     *        - 138: Invalid schedule date/time
     *        - 1312: Campaign %s can't schedule
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function scheduleCampaign($campaignId, $scheduleTime)
    {
        return $this->client->call('sms.scheduleCampaign', [
            'campaign_id' => $campaignId,
            'schedule_time' => $scheduleTime,
        ]);
    }

    /**
     * Sends a newsletter confirmation mail.
     *
     * API operation: sms.sendCampaignConfirm (POST)
     *
     * @param int|string $campaignId The ID of the campaign for which to send the confirmation
     *
     * @return bool boolean True if the operation was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s.
     *        - 1312: Campaign %s can't confirm
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function sendCampaignConfirm($campaignId)
    {
        return $this->client->call('sms.sendCampaignConfirm', [
            'campaign_id' => $campaignId,
        ]);
    }

    /**
     * Send one text SMS message to a recipient.
     *
     * Send one text SMS message to a recipient
     *
     * **Rate limit:** calls to this method are not counted against any limit.
     *
     * API operation: sms.sendone (POST)
     * Rate limit: not counted against the account limit.
     *
     * @param int|string $listId The ID of the SMS type list from which to send the message
     * @param string $text The text of the message to be sent
     * @param string $to The telephone number of the recipient
     *
     * @return array<string, mixed> struct Key-value object containing send_id and status
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / Invalid list
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 11001: Invalid Message text
     *        - 11002: Invalid Message Recipient Number
     *        - 11004: List is not configured to send SMS messages
     *        - 11005: Not enough remaining SMS credits
     *        - 11006: Invalid user SMS sending settings
     *        - 11007: Could not send message / Could not send message | reason: %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function sendone($listId, $text, $to)
    {
        return $this->client->call('sms.sendone', [
            'list_id' => $listId,
            'text' => $text,
            'to' => $to,
        ]);
    }

    /**
     * Updates the segments of a campaign.
     *
     * Updates the segments of a campaign. Only an unconfirmed campaign can have its segments changed
     *
     * API operation: sms.setCampaignSegments (POST)
     *
     * @param int|string $campaignId The ID of the campaign for which to update the segments
     * @param array<int, mixed> $segmentIds Array of segment ids (one int per array item)
     *
     * @return bool boolean True if update was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s.
     *        - 141: No such segment with ID: %s. / Segment %s has been deleted.
     *        - 201: Internal ERROR. / Internal Database Error.
     *        - 1312: Campaign %s can't set segments
     *        - 1314: The campaign is not unconfirmed.
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function setCampaignSegments($campaignId, $segmentIds)
    {
        return $this->client->call('sms.setCampaignSegments', [
            'campaign_id' => $campaignId,
            'segment_ids' => $segmentIds,
        ]);
    }

    /**
     * Updates the excluded segments of a campaign.
     *
     * Updates the excluded segments of a campaign. Only an unconfirmed campaign can have its segments
     * changed
     *
     * API operation: sms.setExcludedCampaignSegments (POST)
     *
     * @param int|string $campaignId The ID of the campaign for which to update the excluded segments
     * @param array<int, mixed> $segmentIds Array of excluded segment ids (one int per array item)
     *
     * @return bool boolean True if update was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s.
     *        - 141: No such segment with ID: %s. / Segment %s has been deleted.
     *        - 201: Internal ERROR. / Internal Database Error.
     *        - 1312: Campaign %s can't set segments
     *        - 1314: The campaign is not unconfirmed.
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function setExcludedCampaignSegments($campaignId, $segmentIds)
    {
        return $this->client->call('sms.setExcludedCampaignSegments', [
            'campaign_id' => $campaignId,
            'segment_ids' => $segmentIds,
        ]);
    }

    /**
     * Updates one property of a campaign.
     *
     * API operation: sms.updateCampaignProp (POST)
     *
     * @param int|string $campaignId The ID of the campaign for which to update the property
     * @param string $propName The property name to be updated. Can be any of: - `campaign_name` - The campaign
     *        name (showed in the reports)
     * @param string $propValue The new value of the updated property
     *
     * @return bool boolean True if update was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s.
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function updateCampaignProp($campaignId, $propName, $propValue)
    {
        return $this->client->call('sms.updateCampaignProp', [
            'campaign_id' => $campaignId,
            'prop_name' => $propName,
            'prop_value' => $propValue,
        ]);
    }

    /**
     * Updates the properties of a campaign.
     *
     * API operation: sms.updateCampaignProps (POST)
     *
     * @param int|string $campaignId The ID of the campaign for which to update the properties
     * @param array<int|string, mixed> $props Hash array with the updated properties of a list. Allowed keys are: -
     *        `campaign_name` - The campaign name (showed in the reports)
     *
     * @return bool boolean True if update was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s.
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function updateCampaignProps($campaignId, $props)
    {
        return $this->client->call('sms.updateCampaignProps', [
            'campaign_id' => $campaignId,
            'props' => $props,
        ]);
    }
}
