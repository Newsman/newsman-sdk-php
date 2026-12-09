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
 * The "download" namespace of the NewsMAN API: exports and downloadable reports.
 *
 * Reached through $client->download().
 */
final class DownloadApi
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * Returns a download link to a CSV file, valid for 1h, from your current IP with all the bounced users
     * of this list, subscribed or not.
     *
     * API operation: download.bounced (GET)
     *
     * @param int|string $listId The ID of the list for which to get the bounced users
     *
     * @return string The download link of the CSV file. It works only from the IP that called the
     *         API, for 1 hour and at most 100 downloads; after that it answers 404. The file
     *         is built when the link is opened.
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 701: Download not allowed for this account
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function bounced($listId)
    {
        return $this->client->call('download.bounced', [
            'list_id' => $listId,
        ]);
    }

    /**
     * Returns a download link to a CSV file, valid for 1h, from your current IP with the users which
     * bounced from this newsletter.
     *
     * API operation: download.newsletterBounced (GET)
     *
     * @param int|string $listId The ID of the list that contains the newsletter for which to get the users
     * @param int|string $newsletterId The ID of the newsletter for which to get the users; it must be a newsletter of
     *        `list_id`, otherwise error 131 is returned
     * @param int|string $startDate Only bounces on or after this date are listed, as YYYY-MM-DD
     * @param int|string $stopDate Only bounces on or before this date are listed, as YYYY-MM-DD
     *
     * @return string The download link of the CSV file. It works only from the IP that called the
     *         API, for 1 hour and at most 100 downloads; after that it answers 404. The file
     *         is built when the link is opened.
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 131: No such newsletter with ID: %s.
     *        - 701: Download not allowed for this account
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function newsletterBounced($listId, $newsletterId, $startDate, $stopDate)
    {
        return $this->client->call('download.newsletterBounced', [
            'list_id' => $listId,
            'newsletter_id' => $newsletterId,
            'start_date' => $startDate,
            'stop_date' => $stopDate,
        ]);
    }

    /**
     * Returns a download link to a CSV file, valid for 1h, from your current IP with the users which
     * clicked this newsletter.
     *
     * API operation: download.newsletterClicked (GET)
     *
     * @param int|string $listId The ID of the list that contains the newsletter for which to get the users
     * @param int|string $newsletterId The ID of the newsletter for which to get the users; it must be a newsletter of
     *        `list_id`, otherwise error 131 is returned
     * @param int|string $startDate Required but not used: the file lists every subscriber who clicked the
     *        newsletter, whatever the date
     * @param int|string $stopDate Required but not used, like `start_date`
     *
     * @return string The download link of the CSV file. It works only from the IP that called the
     *         API, for 1 hour and at most 100 downloads; after that it answers 404. The file
     *         is built when the link is opened.
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 131: No such newsletter with ID: %s.
     *        - 701: Download not allowed for this account
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function newsletterClicked($listId, $newsletterId, $startDate, $stopDate)
    {
        return $this->client->call('download.newsletterClicked', [
            'list_id' => $listId,
            'newsletter_id' => $newsletterId,
            'start_date' => $startDate,
            'stop_date' => $stopDate,
        ]);
    }

    /**
     * Returns a download link to a CSV file, valid for 1h, from your current IP with the users which
     * reported spam from this newsletter.
     *
     * API operation: download.newsletterReportedSpam (GET)
     *
     * @param int|string $listId The ID of the list that contains the newsletter for which to get the users
     * @param int|string $newsletterId The ID of the newsletter for which to get the users; it must be a newsletter of
     *        `list_id`, otherwise error 131 is returned
     * @param int|string $startDate Only spam reports on or after this date are listed, as YYYY-MM-DD
     * @param int|string $stopDate Required but not used: the period has no end date
     *
     * @return string The download link of the CSV file. It works only from the IP that called the
     *         API, for 1 hour and at most 100 downloads; after that it answers 404. The file
     *         is built when the link is opened.
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 131: No such newsletter with ID: %s.
     *        - 701: Download not allowed for this account
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function newsletterReportedSpam($listId, $newsletterId, $startDate, $stopDate)
    {
        return $this->client->call('download.newsletterReportedSpam', [
            'list_id' => $listId,
            'newsletter_id' => $newsletterId,
            'start_date' => $startDate,
            'stop_date' => $stopDate,
        ]);
    }

    /**
     * Returns a download link to a CSV file, valid for 1h, from your current IP with the users which
     * received this newsletter.
     *
     * API operation: download.newsletterSent (GET)
     *
     * @param int|string $listId The ID of the list that contains the newsletter for which to get the users
     * @param int|string $newsletterId The ID of the newsletter for which to get the users; it must be a newsletter of
     *        `list_id`, otherwise error 131 is returned
     * @param int|string $startDate Required but not used: the file lists every subscriber who received the
     *        newsletter, whatever the date
     * @param int|string $stopDate Required but not used, like `start_date`
     *
     * @return string The download link of the CSV file. It works only from the IP that called the
     *         API, for 1 hour and at most 100 downloads; after that it answers 404. The file
     *         is built when the link is opened.
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 131: No such newsletter with ID: %s.
     *        - 701: Download not allowed for this account
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function newsletterSent($listId, $newsletterId, $startDate, $stopDate)
    {
        return $this->client->call('download.newsletterSent', [
            'list_id' => $listId,
            'newsletter_id' => $newsletterId,
            'start_date' => $startDate,
            'stop_date' => $stopDate,
        ]);
    }

    /**
     * Returns a download link to a CSV file, valid for 1h, from your current IP with the users which
     * unsubscribed from this newsletter.
     *
     * API operation: download.newsletterUnsubscribes (GET)
     *
     * @param int|string $listId The ID of the list that contains the newsletter for which to get the users
     * @param int|string $newsletterId The ID of the newsletter for which to get the users; it must be a newsletter of
     *        `list_id`, otherwise error 131 is returned
     * @param int|string $startDate Only unsubscribes on or after this date are listed, as YYYY-MM-DD
     * @param int|string $stopDate Required but not used: the period has no end date
     *
     * @return string The download link of the CSV file. It works only from the IP that called the
     *         API, for 1 hour and at most 100 downloads; after that it answers 404. The file
     *         is built when the link is opened.
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 131: No such newsletter with ID: %s.
     *        - 701: Download not allowed for this account
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function newsletterUnsubscribes($listId, $newsletterId, $startDate, $stopDate)
    {
        return $this->client->call('download.newsletterUnsubscribes', [
            'list_id' => $listId,
            'newsletter_id' => $newsletterId,
            'start_date' => $startDate,
            'stop_date' => $stopDate,
        ]);
    }

    /**
     * Returns a download link to a CSV file, valid for 1h, from your current IP with the users which
     * viewed this newsletter.
     *
     * API operation: download.newsletterViewed (GET)
     *
     * @param int|string $listId The ID of the list that contains the newsletter for which to get the users
     * @param int|string $newsletterId The ID of the newsletter for which to get the users; it must be a newsletter of
     *        `list_id`, otherwise error 131 is returned
     * @param int|string $startDate Required but not used: the file lists every subscriber who viewed the
     *        newsletter, whatever the date
     * @param int|string $stopDate Required but not used, like `start_date`
     *
     * @return string The download link of the CSV file. It works only from the IP that called the
     *         API, for 1 hour and at most 100 downloads; after that it answers 404. The file
     *         is built when the link is opened.
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 131: No such newsletter with ID: %s.
     *        - 701: Download not allowed for this account
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function newsletterViewed($listId, $newsletterId, $startDate, $stopDate)
    {
        return $this->client->call('download.newsletterViewed', [
            'list_id' => $listId,
            'newsletter_id' => $newsletterId,
            'start_date' => $startDate,
            'stop_date' => $stopDate,
        ]);
    }

    /**
     * Returns a download link to a CSV file, valid for 1h, from your current IP with the users of this
     * list which reported newsletters as spam.
     *
     * API operation: download.reported_spam (GET)
     *
     * @param int|string $listId The ID of the list for which to get the users of this list which reported
     *        newsletters as spam
     *
     * @return string The download link of the CSV file. It works only from the IP that called the
     *         API, for 1 hour and at most 100 downloads; after that it answers 404. The file
     *         is built when the link is opened.
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 701: Download not allowed for this account
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function reportedSpam($listId)
    {
        return $this->client->call('download.reported_spam', [
            'list_id' => $listId,
        ]);
    }

    /**
     * Returns a download link to a CSV file with the users of this list matching your search criteria.
     *
     * API operation: download.search (GET)
     *
     * @param int|string $listId The ID of the list for which to get the users
     * @param array<string, mixed> $criteria The status filters, a hash array with one or more of: - `subscribe_status`: 1
     *        for subscribed, 0 for unsubscribed, `"any"` for both; default: 1 -
     *        `bounce_status`: 1 for bounced, 0 for not bounced, `"any"` for both; default: 0
     *        - `active_status`: 1 for active, 0 for inactive (deactivated after delivery
     *        errors or by an administrator), `"any"` for both; default: 1 A key left out
     *        takes its default, so an empty hash array returns the subscribed, not bounced,
     *        active subscribers, as the subscriber listing does. Guests and anonymised
     *        subscribers are never included.
     * @param array<string, mixed> $options The link options, a hash array with one or more of: - `ips`: array (or comma
     *        separated string) of the IPv4 or IPv6 addresses the link works from (an IPv6
     *        address may be written in any valid form); blank entries are skipped, and any
     *        other entry that is not a valid address is refused with error 122; default, or
     *        when it holds no address: the calling IP - `expire_seconds`: how many seconds
     *        the link works, at most 604800 (7 days); a value below 600 is raised to 600; a
     *        negative value or text that is not a number is refused with error 12; default,
     *        or when empty: 604800 Send an empty hash array for the defaults.
     *
     * @return string The download link of the CSV file. It works only from the IPs in `options.ips`
     *         (the calling IP when none is given), for `options.expire_seconds` (7 days when
     *         not sent) and at most 100 downloads; after that it answers 404. The file is
     *         built when the link is opened.
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 12: expire_seconds cannot be negative / expire_seconds must be a number of seconds
     *        - 122: Invalid IP received %s
     *        - 701: Download not allowed for this account
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function search($listId, $criteria, $options)
    {
        return $this->client->call('download.search', [
            'list_id' => $listId,
            'criteria' => $criteria,
            'options' => $options,
        ]);
    }

    /**
     * Returns a download link to a CSV file, valid for 1h, from your current IP with the subscribed users
     * of this list segment (active and not bounced).
     *
     * API operation: download.segment (GET)
     *
     * @param int|string $segmentId The ID of the segment for which to get the users
     *
     * @return string The download link of the CSV file. It works only from the IP that called the
     *         API, for 1 hour and at most 100 downloads; after that it answers 404. The file
     *         is built when the link is opened.
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 141: No such segment with ID: %s. / Segment %s has been deleted.
     *        - 701: Download not allowed for this account
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function segment($segmentId)
    {
        return $this->client->call('download.segment', [
            'segment_id' => $segmentId,
        ]);
    }

    /**
     * Returns a download link to a CSV file, valid for 1h, from your current IP with the subscribed users
     * of this list (active and not bounced).
     *
     * API operation: download.subscribed (GET)
     *
     * @param int|string $listId The ID of the list for which to get the subscribed users
     *
     * @return string The download link of the CSV file. It works only from the IP that called the
     *         API, for 1 hour and at most 100 downloads; after that it answers 404. The file
     *         is built when the link is opened.
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 701: Download not allowed for this account
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function subscribed($listId)
    {
        return $this->client->call('download.subscribed', [
            'list_id' => $listId,
        ]);
    }

    /**
     * Returns a download link to a CSV file, valid for 1h, from your current IP with the users who
     * unsubcribed from newsletters unsubscribe links.
     *
     * API operation: download.unsubscribed (GET)
     *
     * @param int|string $listId The ID of the list for which to get the unsubscribed users
     *
     * @return string The download link of the CSV file. It works only from the IP that called the
     *         API, for 1 hour and at most 100 downloads; after that it answers 404. The file
     *         is built when the link is opened.
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 701: Download not allowed for this account
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function unsubscribed($listId)
    {
        return $this->client->call('download.unsubscribed', [
            'list_id' => $listId,
        ]);
    }

    /**
     * Returns a download link to a CSV file, valid for 1h, from your current IP with all the unsubscribers
     * users in this list, regardless of unsubscribe method.
     *
     * API operation: download.unsubscribed_all (GET)
     *
     * @param int|string $listId The ID of the list for which to get the unsubscribed users
     *
     * @return string The download link of the CSV file. It works only from the IP that called the
     *         API, for 1 hour and at most 100 downloads; after that it answers 404. The file
     *         is built when the link is opened.
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 701: Download not allowed for this account
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function unsubscribedAll($listId)
    {
        return $this->client->call('download.unsubscribed_all', [
            'list_id' => $listId,
        ]);
    }
}
