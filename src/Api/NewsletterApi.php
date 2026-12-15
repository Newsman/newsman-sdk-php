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
 * The "newsletter" namespace of the NewsMAN API: campaigns and their delivery statistics.
 *
 * Reached through $client->newsletter().
 */
final class NewsletterApi
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * Returns a list of newsletters with status $status between $start_date, $stop_date (inclusive).
     *
     * Returns a list of newsletters with status $status between $start_date, $stop_date (inclusive). The
     * method can also return results in CSV format by using the CSV output format: newsletter.all.csv
     *
     * This method can also deliver its result as a CSV file: request `/v2/newsletter/all.csv` - same
     * parameters, same data, returned as a file attachment instead of a JSON body. Errors still return as
     * JSON.
     *
     * API operation: newsletter.all (GET)
     *
     * @param int|string $listId The ID of the list for which to get the newsletters
     * @param array{start_date?: string|bool, stop_date?: string|bool, status?: int|string|bool, start?: int|string, limit?: int|string, days?: int|string|bool} $optionalParams Optional parameters:
     *        - start_date: Start of the period between which the newsletter was created
     *        - stop_date: End of the period between which the newsletter was created
     *        - status: Status of newsletter, as a number or a word (case-insensitive): - `all` or
     *          `any` - all newsletters (also when empty, null or false) - `-1` or `cancelled` - `0`
     *          or `unconfirmed` (new) - `1` or `confirmed` (also when true) - `2` or `sending` - `3`
     *          or `paused` - `4` or `resumed` (resumed sending) - `5` or `sent` (finished) - a comma
     *          separated combination of the above, eg: `1,5` or `confirmed,sent` Any other value is
     *          refused with error 1318.
     *        - start: Optional, for large lists. The page number to start. Defaults to first page
     *          (page = 0).
     *        - limit: Optional, for large lists. The number of results to return per page. Defaults
     *          to 100. Upper limit is 1000.
     *        - days: Optional, searches for the last days specified by the value (eg: 90). Can be
     *          used as an alternative for start_date and stop_date.
     *
     * @return array<int, mixed> Array with newsletters. Each array item is an hash with keys: newsletter_id,
     *         subject, segments, skip_segments, status, create_date, send_date, stats,
     *         view_online_link, visual_report_link, preview.
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 1318: Invalid status: use -1 to 5 or cancelled, unconfirmed, confirmed, sending,
     *          paused, resumed, sent, comma separated, or all
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function all($listId, array $optionalParams = [])
    {
        return $this->client->call('newsletter.all', [
            'list_id' => $listId,
        ] + $optionalParams);
    }

    /**
     * Returns a list of newsletters with status $status between $start_date, $stop_date (inclusive), as
     * CSV text.
     *
     * Returns a list of newsletters with status $status between $start_date, $stop_date (inclusive). The
     * method can also return results in CSV format by using the CSV output format: newsletter.all.csv
     *
     * This method can also deliver its result as a CSV file: request `/v2/newsletter/all.csv` - same
     * parameters, same data, returned as a file attachment instead of a JSON body. Errors still return as
     * JSON.
     *
     * API operation: newsletter.all (GET), CSV output
     *
     * @param int|string $listId The ID of the list for which to get the newsletters
     * @param array{start_date?: string|bool, stop_date?: string|bool, status?: int|string|bool, start?: int|string, limit?: int|string, days?: int|string|bool} $optionalParams Optional parameters:
     *        - start_date: Start of the period between which the newsletter was created
     *        - stop_date: End of the period between which the newsletter was created
     *        - status: Status of newsletter, as a number or a word (case-insensitive): - `all` or
     *          `any` - all newsletters (also when empty, null or false) - `-1` or `cancelled` - `0`
     *          or `unconfirmed` (new) - `1` or `confirmed` (also when true) - `2` or `sending` - `3`
     *          or `paused` - `4` or `resumed` (resumed sending) - `5` or `sent` (finished) - a comma
     *          separated combination of the above, eg: `1,5` or `confirmed,sent` Any other value is
     *          refused with error 1318.
     *        - start: Optional, for large lists. The page number to start. Defaults to first page
     *          (page = 0).
     *        - limit: Optional, for large lists. The number of results to return per page. Defaults
     *          to 100. Upper limit is 1000.
     *        - days: Optional, searches for the last days specified by the value (eg: 90). Can be
     *          used as an alternative for start_date and stop_date.
     *
     * @return string The CSV text
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 1318: Invalid status: use -1 to 5 or cancelled, unconfirmed, confirmed, sending,
     *          paused, resumed, sent, comma separated, or all
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function allCsv($listId, array $optionalParams = [])
    {
        return $this->client->callCsv('newsletter.all', [
            'list_id' => $listId,
        ] + $optionalParams);
    }

    /**
     * Cancels a newsletter.
     *
     * API operation: newsletter.cancel (POST)
     *
     * @param int|string $newsletterId The ID of the newsletter to be cancelled
     *
     * @return bool boolean True if the operation was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s.
     *        - 201: Internal ERROR. / Internal Database Error.
     *        - 1312: Newsletter %s can't cancel
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function cancel($newsletterId)
    {
        return $this->client->call('newsletter.cancel', [
            'newsletter_id' => $newsletterId,
        ]);
    }

    /**
     * Confirms a newsletter via API.
     *
     * API operation: newsletter.confirm (POST)
     *
     * @param int|string $newsletterId The ID of the newsletter to be confirmed
     *
     * @return bool boolean True if the operation was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s.
     *        - 201: Internal ERROR. / Internal Database Error.
     *        - 108: Cannot confirm newsletter on deactivated list
     *        - 1312: Newsletter %s can't confirm
     *        - 1316: Newsletter confirmation not allowed for this account - account locked /
     *          Newsletter confirmation not allowed for this account - maximum free credits limit has
     *          been reached / Newsletter confirmation not allowed for this account - not enough SMS
     *          credits / ...
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function confirm($newsletterId)
    {
        return $this->client->call('newsletter.confirm', [
            'newsletter_id' => $newsletterId,
        ]);
    }

    /**
     * Creates a new newsletter in this list.
     *
     * API operation: newsletter.create (POST)
     *
     * @param int|string $listId The list_id in which the newsletter is created
     * @param string|bool $html The html content or false if no html present
     * @param string|bool $text The text alternative or false if no text present
     * @param array<int|string, mixed> $newsletterProps Hash array with newsletter props. Allowed keys are: - `subject` - the newsletter
     *        subject. will be encoded using encoding. required - `encoding` - the default
     *        encoding of this newsletter (default utf-8). optional - `txt_encoding` - the
     *        encoding of the text part (default: encoding). optional - `html_encoding` - the
     *        encoding of the html part (default: encoding). optional - `use_best_time` - Send
     *        to each subscriber at the time they are most active (default false). optional -
     *        `resend_unopen_id` - Send to those which have received the newsletter with this
     *        id and did not open it. optional - `preheader` - the preview text shown after
     *        the subject in the inbox. optional - `from_email`, `from_name` - the sender
     *        (default: the list sender); the from email must be on a validated domain.
     *        optional - `replyto_email`, `replyto_name` - the reply-to address and name.
     *        optional - `campaign_name` - the campaign name shown in the reports. optional -
     *        `link_params_append` - the parameters appended to the tracked links (default:
     *        the list setting). optional Any other key is ignored.
     *
     * @return int|string string|int the newsletter id
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s / Cannot create
     *          newsletter on deactivated list
     *        - 201: Internal ERROR. / Internal Database Error.
     *        - 132: Campaign content validation errors: %s / Campaign content validation errors: %s
     *          product groups are missing. Are you importing content from another list ? There should
     *          be product groups with the same name in this list / Missing both html and txt content.
     *        - 133: Missing subject param. / Subject length cannot exceed 500 characters.
     *        - 1311: Invalid resend to unopen newsletter id.
     *        - 1317: List from email is not validated
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function create($listId, $html, $text, $newsletterProps)
    {
        return $this->client->call('newsletter.create', [
            'list_id' => $listId,
            'html' => $html,
            'text' => $text,
            'newsletter_props' => $newsletterProps,
        ]);
    }

    /**
     * Returns a hash array with the excluded segments of a newsletter.
     *
     * API operation: newsletter.getExcludedSegments (GET)
     *
     * @param int|string $newsletterId The ID of the newsletter for which to get the excluded segments
     *
     * @return array<int, mixed> array containing the excluded segments ids
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s.
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getExcludedSegments($newsletterId)
    {
        return $this->client->call('newsletter.getExcludedSegments', [
            'newsletter_id' => $newsletterId,
        ]);
    }

    /**
     * Returns the specified property of a newsletter.
     *
     * API operation: newsletter.getProp (GET)
     *
     * @param int|string $newsletterId The ID of the newsletter for which to get the property
     * @param string $propName The property name. Allowed is any of: - `from_email` - From Email, ex:
     *        newsletter@newsmanapp.com - `from_name` - From Name, ex: Newsman Newsletter -
     *        `replyto_email` - Reply To Email - `replyto_name` - Reply To Name -
     *        `campaign_name` - The campaign name (showed in the reports)
     *
     * @return mixed The value of the property, as stored (usually a string)
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s. / No such newsletter with ID: %s
     *        - 1311: No such prop: %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getProp($newsletterId, $propName)
    {
        return $this->client->call('newsletter.getProp', [
            'newsletter_id' => $newsletterId,
            'prop_name' => $propName,
        ]);
    }

    /**
     * Returns a hash array with the properties of a newsletter.
     *
     * API operation: newsletter.getProps (GET)
     *
     * @param int|string $newsletterId The ID of the newsletter for which to get the properties
     *
     * @return array<string, mixed> struct key = value array
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s. / No such newsletter with ID: %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getProps($newsletterId)
    {
        return $this->client->call('newsletter.getProps', [
            'newsletter_id' => $newsletterId,
        ]);
    }

    /**
     * Returns a hash array with the segments of a newsletter.
     *
     * API operation: newsletter.getSegments (GET)
     *
     * @param int|string $newsletterId The ID of the newsletter for which to get the segments
     *
     * @return array<int, mixed> array containing the segments ids
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s.
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getSegments($newsletterId)
    {
        return $this->client->call('newsletter.getSegments', [
            'newsletter_id' => $newsletterId,
        ]);
    }

    /**
     * Returns links clicked for the specified newsletter.
     *
     * API operation: newsletter.linksClicked (GET)
     *
     * @param int|string $newsletterId The ID of the newsletter for which to get the clicked links
     *
     * @return array<int, mixed> array Array with stats (link, number of clicks, last click time)
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s.
     *        - 18: Database error
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function linksClicked($newsletterId)
    {
        return $this->client->call('newsletter.linksClicked', [
            'newsletter_id' => $newsletterId,
        ]);
    }

    /**
     * Pauses a sending newsletter.
     *
     * API operation: newsletter.pause (POST)
     *
     * @param int|string $newsletterId The ID of the newsletter to be paused
     *
     * @return bool boolean True if the operation was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s.
     *        - 201: Internal ERROR. / Internal Database Error.
     *        - 1312: Newsletter %s can't pause
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function pause($newsletterId)
    {
        return $this->client->call('newsletter.pause', [
            'newsletter_id' => $newsletterId,
        ]);
    }

    /**
     * Restarts a cancelled / sent newsletter.
     *
     * API operation: newsletter.restart (POST)
     *
     * @param int|string $newsletterId The ID of the newsletter to be restarted
     *
     * @return bool boolean True if the operation was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s.
     *        - 1312: Newsletter %s can't restart. Only sent newsletters may be restarted
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function restart($newsletterId)
    {
        return $this->client->call('newsletter.restart', [
            'newsletter_id' => $newsletterId,
        ]);
    }

    /**
     * Resumes a paused newsletter.
     *
     * API operation: newsletter.resume (POST)
     *
     * @param int|string $newsletterId The ID of the newsletter to be resumed
     *
     * @return bool boolean True if the operation was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s.
     *        - 201: Internal ERROR. / Internal Database Error.
     *        - 1312: Newsletter %s can't resume
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function resume($newsletterId)
    {
        return $this->client->call('newsletter.resume', [
            'newsletter_id' => $newsletterId,
        ]);
    }

    /**
     * Schedules a newsletter to be sent in the future.
     *
     * API operation: newsletter.schedule (POST)
     *
     * @param int|string $newsletterId The ID of the newsletter for which to set the schedule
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
     *        - 1312: Newsletter %s can't schedule
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function schedule($newsletterId, $scheduleTime)
    {
        return $this->client->call('newsletter.schedule', [
            'newsletter_id' => $newsletterId,
            'schedule_time' => $scheduleTime,
        ]);
    }

    /**
     * Sends a newsletter confirmation mail.
     *
     * API operation: newsletter.sendConfirm (POST)
     *
     * @param int|string $newsletterId The ID of the newsletter for which to send the confirmation
     *
     * @return bool boolean True if the operation was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s.
     *        - 1312: Newsletter %s can't confirm
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function sendConfirm($newsletterId)
    {
        return $this->client->call('newsletter.sendConfirm', [
            'newsletter_id' => $newsletterId,
        ]);
    }

    /**
     * Sends a test to the specified emails.
     *
     * API operation: newsletter.sendTest (POST)
     *
     * @param int|string $listId The list_id for which the test is made
     * @param string $html The html content
     * @param string $text The text alternative
     * @param array<int|string, mixed> $emails Array with emails (recipients of the test)
     * @param string $subject The subject for the test
     *
     * @return bool boolean True if update was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 1315: A maximum of 5 emails is allowed / An email is not valid / Either html or text
     *          must not be empty / ...
     *        - 1317: List from email is not validated
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function sendTest($listId, $html, $text, $emails, $subject)
    {
        return $this->client->call('newsletter.sendTest', [
            'list_id' => $listId,
            'html' => $html,
            'text' => $text,
            'emails' => $emails,
            'subject' => $subject,
        ]);
    }

    /**
     * Sets the alternate content for a newsletter (viewable online at
     * ##NEWSMAN:view_online##?akey=<akey>).
     *
     * Sets the alternate content for a newsletter (viewable online at
     * ##NEWSMAN:view_online##?akey=<akey>). Only an unconfirmed newsletter can have its alternate content
     * set
     *
     * API operation: newsletter.setAlternateContent (POST)
     *
     * @param int|string $newsletterId The ID of the newsletter for which to update the segments
     * @param string $akey The alternate key
     * @param string $content The html content
     *
     * @return bool boolean True if update was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s.
     *        - 201: Internal ERROR. / Internal Database Error.
     *        - 139: No content for newsletter ID: %s.
     *        - 1312: Newsletter %s can't set content
     *        - 1314: The newsletter is not unconfirmed.
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function setAlternateContent($newsletterId, $akey, $content)
    {
        return $this->client->call('newsletter.setAlternateContent', [
            'newsletter_id' => $newsletterId,
            'akey' => $akey,
            'content' => $content,
        ]);
    }

    /**
     * Updates the excluded segments of a newsletter.
     *
     * Updates the excluded segments of a newsletter. Only an unconfirmed newsletter can have its segments
     * changed
     *
     * API operation: newsletter.setExcludedSegments (POST)
     *
     * @param int|string $newsletterId The ID of the newsletter for which to update the excluded segments
     * @param array<int, mixed> $segmentIds Array of excluded segment ids (one int per array item)
     *
     * @return bool boolean True if update was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s.
     *        - 141: No such segment with ID: %s. / Segment %s has been deleted.
     *        - 201: Internal ERROR. / Internal Database Error.
     *        - 1312: Newsletter %s can't set segments
     *        - 1314: The newsletter is not unconfirmed.
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function setExcludedSegments($newsletterId, $segmentIds)
    {
        return $this->client->call('newsletter.setExcludedSegments', [
            'newsletter_id' => $newsletterId,
            'segment_ids' => $segmentIds,
        ]);
    }

    /**
     * Updates the segments of a newsletter.
     *
     * Updates the segments of a newsletter. Only an unconfirmed newsletter can have its segments changed
     *
     * API operation: newsletter.setSegments (POST)
     *
     * @param int|string $newsletterId The ID of the newsletter for which to update the segments
     * @param array<int, mixed> $segmentIds Array of segment ids (one int per array item)
     *
     * @return bool boolean True if update was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s.
     *        - 141: No such segment with ID: %s. / Segment %s has been deleted.
     *        - 201: Internal ERROR. / Internal Database Error.
     *        - 1312: Newsletter %s can't set segments
     *        - 1314: The newsletter is not unconfirmed.
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function setSegments($newsletterId, $segmentIds)
    {
        return $this->client->call('newsletter.setSegments', [
            'newsletter_id' => $newsletterId,
            'segment_ids' => $segmentIds,
        ]);
    }

    /**
     * Returns stats for the specified newsletter.
     *
     * API operation: newsletter.stats (GET)
     *
     * @param int|string $newsletterId The ID of the newsletter for which to get the stats
     *
     * @return array<string, mixed> struct Array with stats (send count, send speed, views, clicks, unsubscribes,
     *         bounces, spam reports, report links)
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s. / No such newsletter with ID: %s
     *        - 18: Database error
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function stats($newsletterId)
    {
        return $this->client->call('newsletter.stats', [
            'newsletter_id' => $newsletterId,
        ]);
    }

    /**
     * Returns info about the newsletter status and actions which may be taken.
     *
     * API operation: newsletter.statusactions (GET)
     *
     * @param int|string $newsletterId The ID of the newsletter for which to get the status
     *
     * @return array<string, mixed> The newsletter's status and the actions available for it
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s.
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function statusactions($newsletterId)
    {
        return $this->client->call('newsletter.statusactions', [
            'newsletter_id' => $newsletterId,
        ]);
    }

    /**
     * Returns an array with the history entries for the subscribers of a newsletter.
     *
     * API operation: newsletter.subscribersHistory (GET)
     *
     * @param int|string $newsletterId The ID of the newsletter for which to get the history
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
     *        - 131: No such newsletter with ID: %s. / No such newsletter with ID: %s
     *        - 12: Count must be between 1 and 5000 / Invalid before_timestamp: use seconds with an
     *          optional fraction, or a history_id
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function subscribersHistory($newsletterId, $count, $beforeTimestamp)
    {
        return $this->client->call('newsletter.subscribersHistory', [
            'newsletter_id' => $newsletterId,
            'count' => $count,
            'before_timestamp' => $beforeTimestamp,
        ]);
    }

    /**
     * Updates one property of a newsletter.
     *
     * API operation: newsletter.updateProp (POST)
     *
     * @param int|string $newsletterId The ID of the newsletter for which to update the property
     * @param string $propName The property name to be updated. Can be any of: - `from_email` - From Email, ex:
     *        newsletter@newsmanapp.com - `from_name` - From Name, ex: Newsman Newsletter -
     *        `replyto_email` - Reply To Email - `replyto_name` - Reply To Name -
     *        `campaign_name` - The campaign name (showed in the reports)
     * @param string $propValue The new value of the updated property
     *
     * @return bool boolean True if update was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s.
     *        - 206: Prop %s must be a non-empty string / Prop %s must be a valid email address / Prop
     *          campaign_name must be a string / ...
     *        - 1317: Prop from email is not validated
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function updateProp($newsletterId, $propName, $propValue)
    {
        return $this->client->call('newsletter.updateProp', [
            'newsletter_id' => $newsletterId,
            'prop_name' => $propName,
            'prop_value' => $propValue,
        ]);
    }

    /**
     * Updates the properties of a newsletter.
     *
     * API operation: newsletter.updateProps (POST)
     *
     * @param int|string $newsletterId The ID of the newsletter for which to update the properties
     * @param array<int|string, mixed> $props Hash array with the updated properties of a list. Allowed keys are: -
     *        `from_email` - From Email, ex: newsletter@newsmanapp.com - `from_name` - From
     *        Name, ex: Newsman Newsletter - `replyto_email` - Reply To Email - `replyto_name`
     *        - Reply To Name - `campaign_name` - The campaign name (showed in the reports)
     *
     * @return bool boolean True if update was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s.
     *        - 206: Prop %s must be a non-empty string / Prop %s must be a valid email address / Prop
     *          campaign_name must be a string / ...
     *        - 1317: Prop from email is not validated
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function updateProps($newsletterId, $props)
    {
        return $this->client->call('newsletter.updateProps', [
            'newsletter_id' => $newsletterId,
            'props' => $props,
        ]);
    }
}
