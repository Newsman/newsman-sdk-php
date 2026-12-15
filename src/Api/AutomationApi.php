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
 * The "automation" namespace of the NewsMAN API: automation workflows and their statistics.
 *
 * Reached through $client->automation().
 */
final class AutomationApi
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * Returns a list of workflows with name $name, type $type, status $status updated between $start_date,
     * $stop_date (inclusive).
     *
     * API operation: automation.all (GET)
     *
     * @param int|string $listId The ID of the list for which to get the workflows
     * @param string $name The name of the workflow
     * @param string $type Type of workflow can be: - `all` - all workflows - `sub_date` -
     *        `newsletter_view` - `newsletter_click` - `advanced` - `unsub` - `manual` -
     *        `ecommerce_cart_update` - `ecommerce_order_completed` - `ecommerce_product_view`
     *        - `segment_add` - `segment_remove` - `productalert_stock` - `productalert_price`
     * @param int|string|bool $status Status of workflow can be (case-insensitive): - `all`, `any`, `null` or empty -
     *        all workflows - `0`, `false` or `inactive` - inactive workflows - `1`, `true`,
     *        `active` or any other value - active workflows
     * @param string|bool $startDate Start of the period between which the workflow was updated: a date (YYYY-MM-DD,
     *        optionally with a time) or a Unix timestamp. A value made only of digits is read
     *        as a timestamp. False, null, 0 or empty - no limit. Any other value is refused
     *        (error 137).
     * @param string|bool $stopDate End of the period between which the workflow was updated: a date (YYYY-MM-DD,
     *        optionally with a time) or a Unix timestamp. A date sent as YYYY-MM-DD includes
     *        that whole day. A value made only of digits is read as a timestamp. False, null,
     *        0 or empty - no limit. Any other value is refused (error 137).
     *
     * @return array<int, mixed> Array with workflows. Each array item is a hash with keys: workflow_id, list_id,
     *         name, type, key, key_recurrent, recurrence, modified_at, status, version, stats,
     *         preview_link, preview_images, allow_reprocess, allow_import_process,
     *         workflow_frequency, workflow_frequency_days
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 137: Invalid date/time
     *        - 13001: Invalid workflow type
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function all($listId, $name, $type, $status, $startDate, $stopDate)
    {
        return $this->client->call('automation.all', [
            'list_id' => $listId,
            'name' => $name,
            'type' => $type,
            'status' => $status,
            'start_date' => $startDate,
            'stop_date' => $stopDate,
        ]);
    }

    /**
     * Returns data for the specified workflow.
     *
     * API operation: automation.getWorkflow (GET)
     *
     * @param string $workflowId The ID of the workflow for which to get the data
     *
     * @return array<int|string, mixed> struct Key/Value Array containing the keys: workflow_id, list_id, name, type,
     *         key, key_recurrent, recurrence, modified_at, status, version, stats,
     *         preview_link, preview_images, allow_reprocess, allow_import_process,
     *         workflow_frequency, workflow_frequency_days
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 13003: Workflow not found
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getWorkflow($workflowId)
    {
        return $this->client->call('automation.getWorkflow', [
            'workflow_id' => $workflowId,
        ]);
    }

    /**
     * Sets the status for a workflow.
     *
     * API operation: automation.setWorkflowStatus (POST)
     *
     * @param string $workflowId The ID of the workflow for which to update the status
     * @param int|string $status The status of the workflow: 0 (inactive) or 1 (active)
     *
     * @return bool boolean True if the operation was ok, false otherwise
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 13002: This workflow cannot be activated: %s
     *        - 13003: Workflow not found
     *        - 13005: Workflow is locked by an in-progress AI assistant apply operation, please retry
     *          shortly
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function setWorkflowStatus($workflowId, $status)
    {
        return $this->client->call('automation.setWorkflowStatus', [
            'workflow_id' => $workflowId,
            'status' => $status,
        ]);
    }

    /**
     * Returns stats, grouped by days, for workflows between $start_date, $stop_date (inclusive).
     *
     * Returns stats, grouped by days, for workflows between $start_date, $stop_date (inclusive)
     *
     * This method can also deliver its result as a CSV file: request `/v2/automation/stats.csv` - same
     * parameters, same data, returned as a file attachment instead of a JSON body. Errors still return as
     * JSON.
     *
     * API operation: automation.stats (GET)
     *
     * @param int|string $listId The ID of the list for which to get the workflows
     * @param array{workflow_ids?: string|bool|array<int, mixed>, trigger_id?: int|string|bool, start_date?: string|bool, stop_date?: string|bool, days?: int|string|bool, month?: int|string|bool} $optionalParams Optional parameters:
     *        - workflow_ids: Optional, ids to filter stats from certain workflows (array or string
     *          with comma-separated ids). If missing stats will be fetched for all the workflows in
     *          the list.
     *        - trigger_id: Optional, the id of a specific workflow trigger for which to filter the
     *          stats; requires workflow_ids (error 13006 otherwise)
     *        - start_date: Optional, Start of the period for which to fetch the stats
     *        - stop_date: Optional, End of the period for which to fetch the stats
     *        - days: Optional, searches for the last days specified by the value (eg: 90). Can be
     *          used as an alternative for start_date and stop_date.
     *        - month: Optional, the period is defined by the month (eg: 5 or 2025-05). Can be used
     *          as an alternative for start_date and stop_date
     *
     * @return array<int, mixed> Array with stats grouped by days. Each array item represents stats for a date
     *         and is a hash with keys: date, sends_unique, sends_total, opens_unique,
     *         opens_total, clicks_unique, clicks_total, purchase_count, purchases_value_ron,
     *         purchases_value_eur, purchase_count_ron, purchase_count_eur, bounce_total,
     *         unsub_total, spam_total, events_ok, events_failed, conditions_ok,
     *         conditions_failed, actions_ok, actions_failed, currency, formatted_revenue_ron,
     *         formatted_revenue_eur, purchases_value_aov_ron, formatted_value_aov_ron,
     *         purchases_value_aov_eur, formatted_value_aov_eur, opens_unique_percent,
     *         clicks_unique_percent
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 13003: workflow list mismatch
     *        - 13006: trigger_id requires workflow_ids
     *        - 14001: The period interval must be max 90 days
     *        - 14002: The period interval is invalid
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function stats($listId, array $optionalParams = [])
    {
        return $this->client->call('automation.stats', [
            'list_id' => $listId,
        ] + $optionalParams);
    }

    /**
     * Returns stats, grouped by days, for workflows between $start_date, $stop_date (inclusive), as CSV
     * text.
     *
     * Returns stats, grouped by days, for workflows between $start_date, $stop_date (inclusive)
     *
     * This method can also deliver its result as a CSV file: request `/v2/automation/stats.csv` - same
     * parameters, same data, returned as a file attachment instead of a JSON body. Errors still return as
     * JSON.
     *
     * API operation: automation.stats (GET), CSV output
     *
     * @param int|string $listId The ID of the list for which to get the workflows
     * @param array{workflow_ids?: string|bool|array<int, mixed>, trigger_id?: int|string|bool, start_date?: string|bool, stop_date?: string|bool, days?: int|string|bool, month?: int|string|bool} $optionalParams Optional parameters:
     *        - workflow_ids: Optional, ids to filter stats from certain workflows (array or string
     *          with comma-separated ids). If missing stats will be fetched for all the workflows in
     *          the list.
     *        - trigger_id: Optional, the id of a specific workflow trigger for which to filter the
     *          stats; requires workflow_ids (error 13006 otherwise)
     *        - start_date: Optional, Start of the period for which to fetch the stats
     *        - stop_date: Optional, End of the period for which to fetch the stats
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
     *        - 13003: workflow list mismatch
     *        - 13006: trigger_id requires workflow_ids
     *        - 14001: The period interval must be max 90 days
     *        - 14002: The period interval is invalid
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function statsCsv($listId, array $optionalParams = [])
    {
        return $this->client->callCsv('automation.stats', [
            'list_id' => $listId,
        ] + $optionalParams);
    }
}
