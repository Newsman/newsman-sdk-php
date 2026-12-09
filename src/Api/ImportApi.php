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
 * The "import" namespace of the NewsMAN API: bulk subscriber imports.
 *
 * Reached through $client->import().
 */
final class ImportApi
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * Creates a task to import users from csv file (data in $csv_data) into the database.
     *
     * Creates a task to import users from csv file (data in $csv_data) into the database. Import will run
     * in background. This method was previously published as import.csv; the old name remains callable.
     *
     * **Rate limit:** 30 calls per hour, counted together with `import.csv`, `import.jsonl`,
     * `import.schedulecsv`, `import.schedulecsvfile`, `import.schedulejsonl`.
     *
     * API operation: import.csvfile (POST)
     * Rate limit: 30 calls per hour, shared with import.csv, import.jsonl, import.schedulecsv, import.schedulecsvfile, import.schedulejsonl.
     *
     * @param int|string $listId The ID of the list for which to import the subscribers
     * @param array<int, mixed>|null $segments Array of segment ids where the users should be added to. You can also add tag
     *        names, by using the prefix tag_, to set tags on subscribers, eg: tag_tag1
     * @param string $csvData The source of the CSV file (comma separated) - Must be UTF-8 encoded - CSV data
     *        should be delimited by comma only (,) - CSV data can be enclosed in " - first
     *        ROW of CSV data is the header of the file. Required header is: email. Optional
     *        suggeste headers: firstname,lastname,ip. Any other header will be used to save
     *        the data to the subscriber. Saved data can be used when building segments.
     *        Recommended: at most 10,000 rows and 5 MB per call; split larger files into
     *        several imports, they finish sooner and fail smaller. Hard limits, as the code
     *        measures them: 15 million characters (15,728,640, about 15 MB of plain text;
     *        error 401) and 30,000 lines counted on newlines, header included (error 402).
     *        Header columns: at most 50 recommended.
     *
     * @return string The ID of the queued import, to pass to import.status. The same list, content
     *         and segments sent again within 3 hours return the earlier import's ID instead of
     *         a new import (rarely, while that import is still being registered, the text
     *         duplicated).
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such list %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s / Cannot import in
     *          deactivated list
     *        - 141: No such segment with ID: %s. / Segment %s has been deleted.
     *        - 127: Subscriber limit for this account has been reached
     *        - 144: Cannot import to segment %s / Cannot import to this segment
     *        - 401: Max size for csv data is 15 MB
     *        - 402: Max rows for csv exceeded lines %s
     *        - 403: No headers provided in csv data
     *        - 404: No email header provided in csv data
     *        - 405: The only delimiter allowed is comma (,)
     *        - 408: Import could not be made
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function csvfile($listId, $segments, $csvData)
    {
        return $this->client->call('import.csvfile', [
            'list_id' => $listId,
            'segments' => $segments,
            'csv_data' => $csvData,
        ]);
    }

    /**
     * Imports users (specified in the json_lines parameter in JSONL format) immediately.
     *
     * Imports users (specified in the json_lines parameter in JSONL format) immediately. A task will be
     * created for every 20000 users. You may send a maximum of 100000 lines and 20 MB of data per call.
     * The imports will run in the background. This is the JSONL equivalent of import.csvfile; use
     * import.schedulejsonl for a scheduled run.
     *
     * **Rate limit:** 30 calls per hour, counted together with `import.csv`, `import.csvfile`,
     * `import.schedulecsv`, `import.schedulecsvfile`, `import.schedulejsonl`.
     *
     * API operation: import.jsonl (POST)
     * Rate limit: 30 calls per hour, shared with import.csv, import.csvfile, import.schedulecsv, import.schedulecsvfile, import.schedulejsonl.
     *
     * @param int|string $listId The ID of the list for which to import the subscribers
     * @param array<int, mixed>|null $segments Array of segment ids where the users should be added to. You can also add tag
     *        names, by using the prefix tag_, to set tags on subscribers, eg: tag_tag1
     * @param string $jsonLines A string containing the users which are to be imported (lines separated by
     *        newline, each line containing the subscriber information in valid JSON format).
     *        Each line must contain the email field.
     *
     * @return array<int, mixed> The IDs of the queued imports, one per 20,000 accepted lines. A line that is not
     *         a JSON object, or has no email, is skipped; the list is empty when no line is
     *         accepted. A batch identical to one sent for the same list and segments within
     *         the last 3 hours returns the earlier import's ID.
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such list %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s / Cannot import in
     *          deactivated list
     *        - 141: No such segment with ID: %s. / Segment %s has been deleted.
     *        - 144: Cannot import to segment %s / Cannot import to this segment
     *        - 408: Import could not be made
     *        - 409: Could not parse JSON lines / Max size for json lines is 20 MB / Please send at
     *          most 100000 lines
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function jsonl($listId, $segments, $jsonLines)
    {
        return $this->client->call('import.jsonl', [
            'list_id' => $listId,
            'segments' => $segments,
            'json_lines' => $jsonLines,
        ]);
    }

    /**
     * Creates a task to import users from csv file (data in $csv_data) into the database, after the
     * specified delay Import will run in background.
     *
     * Creates a task to import users from csv file (data in $csv_data) into the database, after the
     * specified delay Import will run in background. This method was previously published as
     * import.schedulecsv; the old name remains callable.
     *
     * **Rate limit:** 30 calls per hour, counted together with `import.csv`, `import.csvfile`,
     * `import.jsonl`, `import.schedulecsv`, `import.schedulejsonl`.
     *
     * API operation: import.schedulecsvfile (POST)
     * Rate limit: 30 calls per hour, shared with import.csv, import.csvfile, import.jsonl, import.schedulecsv, import.schedulejsonl.
     *
     * @param int|string $listId The ID of the list for which to import the subscribers
     * @param array<int, mixed>|null $segments Array of segment ids where the users should be added to. You can also add tag
     *        names, by using the prefix tag_, to set tags on subscribers, eg: tag_tag1
     * @param string $csvData The source of the CSV file (comma separated) - Must be UTF-8 encoded - CSV data
     *        should be delimited by comma only (,) - CSV data can be enclosed in " - first
     *        ROW of CSV data is the header of the file. Required header is: email. Optional
     *        suggeste headers: firstname,lastname,ip. Any other header will be used to save
     *        the data to the subscriber. Saved data can be used when building segments.
     *        Recommended: at most 10,000 rows and 5 MB per call; split larger files into
     *        several imports, they finish sooner and fail smaller. Hard limits, as the code
     *        measures them: 15 million characters (15,728,640, about 15 MB of plain text;
     *        error 401) and 30,000 lines counted on newlines, header included (error 402).
     *        Header columns: at most 50 recommended.
     * @param int|string $delay The delay in seconds after which the import will be scheduled
     *
     * @return string The ID of the scheduled import, to pass to import.status. The same list, content
     *         and segments sent again within 3 hours return the earlier import's ID instead of
     *         a new import, whatever the delay (rarely, while that import is still being
     *         registered, the text duplicated).
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such list %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s / Cannot import in
     *          deactivated list
     *        - 141: No such segment with ID: %s. / Segment %s has been deleted.
     *        - 127: Subscriber limit for this account has been reached
     *        - 144: Cannot import to segment %s / Cannot import to this segment
     *        - 401: Max size for csv data is 15 MB
     *        - 402: Max rows for csv exceeded lines %s
     *        - 403: No headers provided in csv data
     *        - 404: No email header provided in csv data
     *        - 405: The only delimiter allowed is comma (,)
     *        - 408: Import could not be made / Delay is not valid
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function schedulecsvfile($listId, $segments, $csvData, $delay)
    {
        return $this->client->call('import.schedulecsvfile', [
            'list_id' => $listId,
            'segments' => $segments,
            'csv_data' => $csvData,
            'delay' => $delay,
        ]);
    }

    /**
     * Creates a task to import users (specified in the json_lines parameter in JSONL format).
     *
     * Creates a task to import users (specified in the json_lines parameter in JSONL format). A task will
     * be created for every 20000 users. You may send a maximum of 100000 lines and 20 MB of data per call.
     * The imports will run in the background.
     *
     * **Rate limit:** 30 calls per hour, counted together with `import.csv`, `import.csvfile`,
     * `import.jsonl`, `import.schedulecsv`, `import.schedulecsvfile`.
     *
     * API operation: import.schedulejsonl (POST)
     * Rate limit: 30 calls per hour, shared with import.csv, import.csvfile, import.jsonl, import.schedulecsv, import.schedulecsvfile.
     *
     * @param int|string $listId The ID of the list for which to import the subscribers
     * @param array<int, mixed>|null $segments Array of segment ids where the users should be added to. You can also add tag
     *        names, by using the prefix tag_, to set tags on subscribers, eg: tag_tag1
     * @param string $jsonLines A string containing the users which are to be imported (lines separated by
     *        newline, each line containing the subscriber information in valid JSON format).
     *        Each line must contain the email field.
     * @param int|string $delay If the imports should start after a period of time, a numerical value greater
     *        than 0 can be set for delay (the number of seconds after which the imports
     *        should start)
     *
     * @return array<int, mixed> The IDs of the scheduled imports, one per 20,000 accepted lines. A line that is
     *         not a JSON object, or has no email, is skipped; the list is empty when no line
     *         is accepted. A batch identical to one sent for the same list and segments within
     *         the last 3 hours returns the earlier import's ID.
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such list %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s / Cannot import in
     *          deactivated list
     *        - 141: No such segment with ID: %s. / Segment %s has been deleted.
     *        - 144: Cannot import to segment %s / Cannot import to this segment
     *        - 408: Import could not be made
     *        - 409: Could not parse JSON lines / Max size for json lines is 20 MB / Please send at
     *          most 100000 lines
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function schedulejsonl($listId, $segments, $jsonLines, $delay)
    {
        return $this->client->call('import.schedulejsonl', [
            'list_id' => $listId,
            'segments' => $segments,
            'json_lines' => $jsonLines,
            'delay' => $delay,
        ]);
    }

    /**
     * Retrieves the status of import by ID.
     *
     * API operation: import.status (GET)
     *
     * @param string $importId The ID of the import for which to get the status
     *
     * @return array<string, mixed> The state and the counters of the import
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 406: NO SUCH import found
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function status($importId)
    {
        return $this->client->call('import.status', [
            'import_id' => $importId,
        ]);
    }
}
