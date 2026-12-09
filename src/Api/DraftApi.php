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
 * The "draft" namespace of the NewsMAN API: draft campaigns.
 *
 * Reached through $client->draft().
 */
final class DraftApi
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * Returns a hash array with the info of a draft.
     *
     * API operation: draft.getDraftInfo (GET)
     *
     * @param string $draftId The ID of the draft for which to get the info
     *
     * @return array<string, mixed> struct key = value array
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such draft with ID: %s.
     *        - 201: Internal ERROR. / Internal Database Error.
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getDraftInfo($draftId)
    {
        return $this->client->call('draft.getDraftInfo', [
            'draft_id' => $draftId,
        ]);
    }

    /**
     * Parses the HTML code of a draft through Handlebars and returns the HTML code and the compile
     * parameters.
     *
     * API operation: draft.getParseDraftHTMLHandlebars (POST)
     *
     * @param int|string $listId The ID of the list in which the draft belongs
     * @param string $draftId The ID of the draft for which to parse the HTML code with Handlebars
     * @param array<int|string, mixed> $compileParams The parameters for the Handlebars compilation of the HTML code, as an object of
     *        names and values; an empty object is accepted and leaves every placeholder blank
     *
     * @return array<string, mixed> struct array with the parsed html and the compile params
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such draft with ID: %s.
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 201: Internal ERROR. / Internal Database Error.
     *        - 12001: Could not find the DRAFT HTML code / Could not parse the HTML with Handlebars:
     *          %s / Invalid compile params
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getParseDraftHTMLHandlebars($listId, $draftId, $compileParams)
    {
        return $this->client->call('draft.getParseDraftHTMLHandlebars', [
            'list_id' => $listId,
            'draft_id' => $draftId,
            'compile_params' => $compileParams,
        ]);
    }
}
