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
 * The "transactional" namespace of the NewsMAN API: transactional email sending and its account.
 *
 * Reached through $client->transactional().
 */
final class TransactionalApi
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * Returns an array of actions, sorted in descending order, for a SMTP account.
     *
     * API operation: transactional.accountHistory (GET)
     *
     * @param int|string $listId The ID of the list from which to identify the SMTP account
     * @param array{date?: string, action_type?: string, count?: int|string, before_timestamp?: int|string, tag?: int|string, account_id?: string|bool} $optionalParams Optional parameters:
     *        - date: If date is present it must be in format YYYY-mm-dd in your local timezone and
     *          it limits the results to that specific day (eg: usefull when listing by days). If not
     *          present “before_timestamp” is used only. (optional)
     *        - action_type: Filter results to a specific action type. Can be send, view, click,
     *          unsub, bounce, spam, reject (optional)
     *        - count: Limit the number of results (must be between 50 and 10000 inclusive),
     *          default: 50
     *        - before_timestamp: Timestamp (seconds since epoch) used to navigate between the
     *          results. If not present current time is used. (optional)
     *        - tag: Limit the search for this tag only (optional)
     *        - account_id: The id of a specific SMTP ACCOUNT from which to fetch the history
     *          (optional).
     *
     * @return array<int, mixed> Array containing actions, sorted in descending order, for a SMTP account
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 17003: Could not find the SMTP account
     *        - 17004: The SMTP account is inactive
     *        - 17016: The account history could not be fetched: [error_reason]
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function accountHistory($listId, array $optionalParams = [])
    {
        return $this->client->call('transactional.accountHistory', [
            'list_id' => $listId,
        ] + $optionalParams);
    }

    /**
     * Returns stats for a SMTP account in a given period, grouped by unit.
     *
     * API operation: transactional.accountStats (GET)
     *
     * @param int|string $listId The ID of the list from which to identify the SMTP account
     * @param string $startDate The start of the period for which to fetch the stats (date or datetime).
     * @param string $stopDate The stop of the period for which to fetch the stats (date or datetime).
     * @param string $unit The group method. Can be either days or hours.
     * @param array{account_id?: string|bool} $optionalParams Optional parameters:
     *        - account_id: The id of a specific SMTP ACCOUNT from which to fetch the stats
     *          (optional).
     *
     * @return array<string, mixed> Struct containing the stats for a SMTP account between “start_date” and
     *         “stop_date” grouped by “unit”
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 17003: Could not find the SMTP account
     *        - 17004: The SMTP account is inactive
     *        - 17015: The account stats could not be fetched: [error_reason]
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function accountStats($listId, $startDate, $stopDate, $unit, array $optionalParams = [])
    {
        return $this->client->call('transactional.accountStats', [
            'list_id' => $listId,
            'start_date' => $startDate,
            'stop_date' => $stopDate,
            'unit' => $unit,
        ] + $optionalParams);
    }

    /**
     * Returns an array containing the info of the added tag.
     *
     * API operation: transactional.accountTagCreate (POST)
     *
     * @param int|string $listId The ID of the list from which to identify the SMTP account
     * @param string $tag The name of the tag to be added.
     * @param array{account_id?: string|bool} $optionalParams Optional parameters:
     *        - account_id: The id of a specific SMTP ACCOUNT from which to fetch the tags
     *          (optional).
     *
     * @return array<string, mixed> struct Key-value object containing the info of the added tag
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 17003: Could not find the SMTP account
     *        - 17004: The SMTP account is inactive
     *        - 17011: The tag could not be added: [error_reason]
     *        - 17012: Invalid tag
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function accountTagCreate($listId, $tag, array $optionalParams = [])
    {
        return $this->client->call('transactional.accountTagCreate', [
            'list_id' => $listId,
            'tag' => $tag,
        ] + $optionalParams);
    }

    /**
     * Returns an array containing the info of the deleted tag.
     *
     * API operation: transactional.accountTagDelete (POST)
     *
     * @param int|string $listId The ID of the list from which to identify the SMTP account
     * @param string $tag The name of the tag to be deleted.
     * @param array{account_id?: string|bool} $optionalParams Optional parameters:
     *        - account_id: The id of a specific SMTP ACCOUNT from which to fetch the tags
     *          (optional).
     *
     * @return array<string, mixed> struct Key-value object containing the info of the deleted tag
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 17003: Could not find the SMTP account
     *        - 17004: The SMTP account is inactive
     *        - 17012: Invalid tag
     *        - 17013: The tag could not be deleted: [error_reason]
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function accountTagDelete($listId, $tag, array $optionalParams = [])
    {
        return $this->client->call('transactional.accountTagDelete', [
            'list_id' => $listId,
            'tag' => $tag,
        ] + $optionalParams);
    }

    /**
     * Returns stats for a tag in a given period, grouped by unit.
     *
     * API operation: transactional.accountTagStats (GET)
     *
     * @param int|string $listId The ID of the list from which to identify the SMTP account
     * @param string $tag The name of the tag for which to fetch stats.
     * @param string $startDate The start of the period for which to fetch the stats (date or datetime).
     * @param string $stopDate The stop of the period for which to fetch the stats (date or datetime).
     * @param string $unit The group method. Can be either days or hours.
     * @param array{account_id?: string|bool} $optionalParams Optional parameters:
     *        - account_id: The id of a specific SMTP ACCOUNT from which to fetch the stats
     *          (optional).
     *
     * @return array<string, mixed> Struct containing the stats for a tag between “start_date” and
     *         “stop_date” grouped by “unit”
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 17003: Could not find the SMTP account
     *        - 17004: The SMTP account is inactive
     *        - 17012: Invalid tag
     *        - 17014: The tag stats could not be fetched: [error_reason]
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function accountTagStats($listId, $tag, $startDate, $stopDate, $unit, array $optionalParams = [])
    {
        return $this->client->call('transactional.accountTagStats', [
            'list_id' => $listId,
            'tag' => $tag,
            'start_date' => $startDate,
            'stop_date' => $stopDate,
            'unit' => $unit,
        ] + $optionalParams);
    }

    /**
     * Returns an array containing the account tags.
     *
     * API operation: transactional.accountTags (GET)
     *
     * @param int|string $listId The ID of the list from which to identify the SMTP account
     * @param array{account_id?: string|bool} $optionalParams Optional parameters:
     *        - account_id: The id of a specific SMTP ACCOUNT from which to fetch the tags
     *          (optional).
     *
     * @return array<int, mixed> Array containing the tags of the account
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 17003: Could not find the SMTP account
     *        - 17004: The SMTP account is inactive
     *        - 17010: The tags could not be fetched: [error_reason]
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function accountTags($listId, array $optionalParams = [])
    {
        return $this->client->call('transactional.accountTags', [
            'list_id' => $listId,
        ] + $optionalParams);
    }

    /**
     * Adds a reject status type for an email.
     *
     * Adds a reject status type for an email. A message will be rejected if an email has a count of at
     * least 1 for the status types spam, unsub, hardbounce. It will also be rejected if the status bounce
     * (softbounce eg: out of storage space) exceeds 10. The response is an int with the new value of the
     * status.
     *
     * API operation: transactional.emailAddRejectStatusType (POST)
     *
     * @param int|string $listId The ID of the list from which to identify the SMTP account
     * @param string $email The email for which to add the reject status
     * @param string $rejectType The reject status to be added. Can be one of: unsub, spam, bounce, hardbounce
     * @param array{account_id?: string|bool} $optionalParams Optional parameters:
     *        - account_id: The id of a specific SMTP ACCOUNT in which to add the email reject
     *          status (optional).
     *
     * @return int INT containing the new reject status value
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 17003: Could not find the SMTP account
     *        - 17004: The SMTP account is inactive
     *        - 17019: The email reject status could not be added: [error_reason]
     *        - 17020: Invalid reject type
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function emailAddRejectStatusType($listId, $email, $rejectType, array $optionalParams = [])
    {
        return $this->client->call('transactional.emailAddRejectStatusType', [
            'list_id' => $listId,
            'email' => $email,
            'reject_type' => $rejectType,
        ] + $optionalParams);
    }

    /**
     * Returns info about the reject status of an email.
     *
     * Returns info about the reject status of an email. The response is a dict with the keys: unsub,
     * hardbounce, spam, bounce. A message will be rejected if an email has a count of at least 1 for the
     * status types spam, unsub, hardbounce. It will also be rejected if the status bounce (softbounce eg:
     * out of storage space) exceeds 10.
     *
     * API operation: transactional.emailGetRejectStatus (GET)
     *
     * @param int|string $listId The ID of the list from which to identify the SMTP account
     * @param string $email The email for which to fetch the reject status info
     * @param array{account_id?: string|bool} $optionalParams Optional parameters:
     *        - account_id: The id of a specific SMTP ACCOUNT from which to fetch the email reject
     *          status info (optional).
     *
     * @return array<string, mixed> Dict containing the following keys: unsub, hardbounce, spam, bounce
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 17003: Could not find the SMTP account
     *        - 17004: The SMTP account is inactive
     *        - 17018: The email reject status could not be fetched: [error_reason]
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function emailGetRejectStatus($listId, $email, array $optionalParams = [])
    {
        return $this->client->call('transactional.emailGetRejectStatus', [
            'list_id' => $listId,
            'email' => $email,
        ] + $optionalParams);
    }

    /**
     * Returns an array of actions, sorted in descending order, for an email address.
     *
     * API operation: transactional.emailHistory (GET)
     *
     * @param int|string $listId The ID of the list from which to identify the SMTP account
     * @param string $email The email for which to fetch the history
     * @param array{count?: int|string, before_timestamp?: int|string, account_id?: string|bool} $optionalParams Optional parameters:
     *        - count: Limit the number of results (must be between 50 and 10000 inclusive),
     *          default: 50
     *        - before_timestamp: Timestamp (seconds since epoch) used to navigate between the
     *          results. If not present current time is used. (optional)
     *        - account_id: The id of a specific SMTP ACCOUNT from which to fetch the email history
     *          (optional).
     *
     * @return array<int, mixed> Array containing actions, sorted in descending order, for an email address
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 17003: Could not find the SMTP account
     *        - 17004: The SMTP account is inactive
     *        - 17017: The email history could not be fetched: [error_reason]
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function emailHistory($listId, $email, array $optionalParams = [])
    {
        return $this->client->call('transactional.emailHistory', [
            'list_id' => $listId,
            'email' => $email,
        ] + $optionalParams);
    }

    /**
     * Removes reject status types for an email.
     *
     * Removes reject status types for an email. A message will be rejected if an email has a count of at
     * least 1 for the status types spam, unsub, hardbounce. It will also be rejected if the status bounce
     * (softbounce eg: out of storage space) exceeds 10. The response is the string OK.
     *
     * API operation: transactional.emailRemoveRejectStatusTypes (POST)
     *
     * @param int|string $listId The ID of the list from which to identify the SMTP account
     * @param string $email The email for which to remove the reject status
     * @param string|array<int, mixed> $rejectTypes The reject status types to remove. Can be the string ALL (for all status types)
     *        or an array containing one or more of: unsub, spam, bounce, hardbounce
     * @param array{account_id?: string|bool} $optionalParams Optional parameters:
     *        - account_id: The id of a specific SMTP ACCOUNT in which to remove the email reject
     *          status (optional).
     *
     * @return array<string, mixed> Struct A dict containing the keys: user_id (string), removed (boolean), accounts
     *         (array), email (string)
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 17003: Could not find the SMTP account
     *        - 17004: The SMTP account is inactive
     *        - 17020: Invalid reject type
     *        - 17021: The email reject status could not be removed: [error_reason]
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function emailRemoveRejectStatusTypes($listId, $email, $rejectTypes, array $optionalParams = [])
    {
        return $this->client->call('transactional.emailRemoveRejectStatusTypes', [
            'list_id' => $listId,
            'email' => $email,
            'reject_types' => $rejectTypes,
        ] + $optionalParams);
    }

    /**
     * Sends a mail message over http API.
     *
     * Sends a mail message over http API. The SMTP account will be chosen based on the from address of the
     * list or a specific account may be sent.
     *
     * API operation: transactional.messageSend (POST)
     *
     * @param int|string $listId The ID of the list from which to identify the SMTP account
     * @param array<int|string, mixed> $message Array containing the info of the message to be sent. The array must contain the
     *        following keys: - `from_name` - `from_email` - `html` or `text` - `subject`
     *        Optional keys: - `headers` - `template_engine` - `images` - `attachments`
     * @param array<int|string, mixed> $recipients Array containing the message recipients. Each item must be an array with the
     *        following keys: - `email` (required) - `name` (optional, may be empty string) -
     *        `params` (optional - key / value array with props)
     * @param bool|array<int|string, mixed> $params Array containing global parameters for the template. May be null or false.
     * @param array{account_id?: string|bool} $optionalParams Optional parameters:
     *        - account_id: The id of a specific SMTP ACCOUNT through which to send (optional).
     *
     * @return array<int, mixed> Array containing a list of dict items (email, status, reason, send_id) for each
     *         recipient
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 17003: Could not find the SMTP account
     *        - 17004: The SMTP account is inactive
     *        - 17001: Message may not be empty
     *        - 17002: Recipients may not be empty
     *        - 17005: Could not send message: [error_reason]
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function messageSend($listId, $message, $recipients, $params, array $optionalParams = [])
    {
        return $this->client->call('transactional.messageSend', [
            'list_id' => $listId,
            'message' => $message,
            'recipients' => $recipients,
            'params' => $params,
        ] + $optionalParams);
    }

    /**
     * Sends a mail message over http API.
     *
     * Sends a mail message over http API. The SMTP account will be chosen based on the from address of the
     * list or a specific account may be sent.
     *
     * API operation: transactional.messageSendRaw (POST)
     *
     * @param int|string $listId The ID of the list from which to identify the SMTP account
     * @param string $mimeMessage The mime encoded message
     * @param array<int|string, mixed> $recipients Array of the recipients' email addresses, as strings (for example
     *        `["john@example.com"]`). Names and per-recipient params aren't supported here:
     *        the MIME message carries its own headers. An item that isn't a non-empty string
     *        is refused with error 17002.
     * @param array{account_id?: string|bool} $optionalParams Optional parameters:
     *        - account_id: The id of a specific SMTP ACCOUNT through which to send (optional).
     *
     * @return array<int, mixed> Array containing a list of dict items (email, status, reason, send_id) for each
     *         recipient
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 17003: Could not find the SMTP account
     *        - 17004: The SMTP account is inactive
     *        - 17001: Message may not be empty
     *        - 17002: Recipients may not be empty / Recipients must be email address strings
     *        - 17005: Could not send message: [error_reason]
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function messageSendRaw($listId, $mimeMessage, $recipients, array $optionalParams = [])
    {
        return $this->client->call('transactional.messageSendRaw', [
            'list_id' => $listId,
            'mime_message' => $mimeMessage,
            'recipients' => $recipients,
        ] + $optionalParams);
    }

    /**
     * Sends a mail message over http API using a stored template.
     *
     * Sends a mail message over http API using a stored template. The SMTP account will be chosen based on
     * the from address of the list or a specific account may be sent.
     *
     * API operation: transactional.messageSendTemplate (POST)
     *
     * @param int|string $listId The ID of the list from which to identify the SMTP account
     * @param array<int|string, mixed> $message Array containing the info of the message to be sent. The array must contain the
     *        following keys: - `from_name` - `from_email` - `template_id` or
     *        `html_template_id` or `text_template_id` - `subject` Optional keys: - `headers`
     *        - `template_engine` - `images` - `attachments`
     * @param array<int|string, mixed> $recipients Array containing the message recipients. Each item must be an array with the
     *        following keys: - `email` (required) - `name` (optional, may be empty string) -
     *        `params` (optional - key / value array with props)
     * @param bool|array<int|string, mixed> $params Array containing global parameters for the template. May be null or false.
     * @param array{account_id?: string|bool} $optionalParams Optional parameters:
     *        - account_id: The id of a specific SMTP ACCOUNT through which to send (optional).
     *
     * @return array<int, mixed> Array containing a list of dict items (email, status, reason, send_id) for each
     *         recipient
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 17003: Could not find the SMTP account
     *        - 17004: The SMTP account is inactive
     *        - 17001: Message may not be empty
     *        - 17002: Recipients may not be empty
     *        - 17005: Could not send message: [error_reason]
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function messageSendTemplate($listId, $message, $recipients, $params, array $optionalParams = [])
    {
        return $this->client->call('transactional.messageSendTemplate', [
            'list_id' => $listId,
            'message' => $message,
            'recipients' => $recipients,
            'params' => $params,
        ] + $optionalParams);
    }

    /**
     * Returns a dict with the templates for this account (keys are template ids).
     *
     * API operation: transactional.templateAll (GET)
     *
     * @param int|string $listId The ID of the list from which to identify the SMTP account
     * @param array{account_id?: string|bool} $optionalParams Optional parameters:
     *        - account_id: The id of a specific SMTP ACCOUNT from which to fetch the templates
     *          (optional).
     *
     * @return array<string, mixed> Dict containing a list with the templates for this account
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 17003: Could not find the SMTP account
     *        - 17004: The SMTP account is inactive
     *        - 17006: The templates could not be fetched: [error_reason]
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function templateAll($listId, array $optionalParams = [])
    {
        return $this->client->call('transactional.templateAll', [
            'list_id' => $listId,
        ] + $optionalParams);
    }

    /**
     * Deletes a template from an account.
     *
     * API operation: transactional.templateDelete (POST)
     *
     * @param int|string $listId The ID of the list from which to identify the SMTP account
     * @param string $templateId The ID of the template which is to be deleted
     * @param array{account_id?: string|bool} $optionalParams Optional parameters:
     *        - account_id: The id of a specific SMTP ACCOUNT from which to fetch the template
     *          (optional).
     *
     * @return bool boolean True if the deletion was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 17003: Could not find the SMTP account
     *        - 17004: The SMTP account is inactive
     *        - 17007: The template could not be deleted: [error_reason]
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function templateDelete($listId, $templateId, array $optionalParams = [])
    {
        return $this->client->call('transactional.templateDelete', [
            'list_id' => $listId,
            'template_id' => $templateId,
        ] + $optionalParams);
    }

    /**
     * Returns a dict containing the template data: type, content.
     *
     * API operation: transactional.templateGet (GET)
     *
     * @param int|string $listId The ID of the list from which to identify the SMTP account
     * @param string $templateId The ID of the template which is to be fetched
     * @param array{account_id?: string|bool} $optionalParams Optional parameters:
     *        - account_id: The id of a specific SMTP ACCOUNT from which to fetch the template
     *          (optional).
     *
     * @return array<string, mixed> Dict containing the template data: type, content
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 17003: Could not find the SMTP account
     *        - 17004: The SMTP account is inactive
     *        - 17006: The template could not be fetched: [error_reason]
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function templateGet($listId, $templateId, array $optionalParams = [])
    {
        return $this->client->call('transactional.templateGet', [
            'list_id' => $listId,
            'template_id' => $templateId,
        ] + $optionalParams);
    }

    /**
     * Returns a dict with the rendered HTML code in the key: content.
     *
     * API operation: transactional.templateRender (GET)
     *
     * @param int|string $listId The ID of the list from which to identify the SMTP account
     * @param string $templateId The ID of the template which is to be fetched and rendered
     * @param string $templateEngine The templateing engine. Currently can only be handlebars.
     * @param array<int|string, mixed> $params Array containing parameters for rendering the template.
     * @param array{account_id?: string|bool} $optionalParams Optional parameters:
     *        - account_id: The id of a specific SMTP ACCOUNT from which to fetch and render the
     *          template (optional).
     *
     * @return array<string, mixed> Dict with the rendered HTML code in the key: content
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 17003: Could not find the SMTP account
     *        - 17004: The SMTP account is inactive
     *        - 17006: The template could not be fetched: [error_reason]
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function templateRender($listId, $templateId, $templateEngine, $params, array $optionalParams = [])
    {
        return $this->client->call('transactional.templateRender', [
            'list_id' => $listId,
            'template_id' => $templateId,
            'template_engine' => $templateEngine,
            'params' => $params,
        ] + $optionalParams);
    }

    /**
     * Saves a template to an account.
     *
     * API operation: transactional.templateSave (POST)
     *
     * @param int|string $listId The ID of the list from which to identify the SMTP account
     * @param string $templateId The ID of the template which is to be saved
     * @param string $type The type of the content. Could be either text or html.
     * @param string $content The body of the template.
     * @param array{account_id?: string|bool} $optionalParams Optional parameters:
     *        - account_id: The id of a specific SMTP ACCOUNT from which to fetch the template
     *          (optional).
     *
     * @return bool boolean True if the deletion was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 17003: Could not find the SMTP account
     *        - 17004: The SMTP account is inactive
     *        - 17008: The template could not be saved: [error_reason]
     *        - 17009: Content may not be empty / Type must be either text or html
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function templateSave($listId, $templateId, $type, $content, array $optionalParams = [])
    {
        return $this->client->call('transactional.templateSave', [
            'list_id' => $listId,
            'template_id' => $templateId,
            'type' => $type,
            'content' => $content,
        ] + $optionalParams);
    }
}
