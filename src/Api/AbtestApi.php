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
 * The "abtest" namespace of the NewsMAN API: a/B test campaigns and variants.
 *
 * Reached through $client->abtest().
 */
final class AbtestApi
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * Creates a newsletter variant (part of AB Test).
     *
     * API operation: abtest.createVariant (POST)
     *
     * @param int|string $newsletterId The parent newsletter_id for which this variant is created
     * @param string|bool $html The html content of the variant. If false or empty, it will use the parent
     *        content.
     * @param string|bool $text The text alternative of the variant. If false or empty, it will use the parent
     *        content.
     * @param array<int|string, mixed> $props Hash array with variant props. Allowed keys are: - `encoding` - the default
     *        encoding of this variant (default is utf-8). optional - `subject` - the variant
     *        subject, a string of 3 to 500 characters, counted after conversion to the
     *        variant's encoding. if missing it will use the parent value. optional -
     *        `from_name` - the variant from name, a non-empty string. if missing it will use
     *        the parent value. optional - `from_email` - the variant from email, a sender the
     *        list may send from. if missing it will use the parent value. optional
     *
     * @return int The ID of the new variant, which is itself a newsletter ID
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s.
     *        - 133: Subject length cannot exceed 500 characters. / Subject must have at least 3
     *          characters.
     *        - 205: Could not update newsletter prop for newsletter: %s.
     *        - 206: Prop encoding must be a string / Prop from_email must be a valid email address /
     *          Prop from_email uses a forbidden domain / ...
     *        - 501: Subject key present in props but value is empty
     *        - 502: This newsletter_id %s is already a variant of another newsletter.
     *        - 1314: Can only create variant on unconfirmed newsletter
     *        - 1317: Prop from email is not validated
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function createVariant($newsletterId, $html, $text, $props)
    {
        return $this->client->call('abtest.createVariant', [
            'newsletter_id' => $newsletterId,
            'html' => $html,
            'text' => $text,
            'props' => $props,
        ]);
    }

    /**
     * Deletes a test variant.
     *
     * API operation: abtest.deleteVariant (POST)
     *
     * @param int|string $newsletterId The parent newsletter_id
     * @param int|string $variantId The variant id to be deleted
     *
     * @return bool Always true; a failure is returned as an error
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s.
     *        - 502: This newsletter_id %s is already a variant of another newsletter.
     *        - 503: No variant with id %s found for newsletter %s.
     *        - 504: This variant is not editable.
     *        - 1314: Can only delete variant of unconfirmed newsletter
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function deleteVariant($newsletterId, $variantId)
    {
        return $this->client->call('abtest.deleteVariant', [
            'newsletter_id' => $newsletterId,
            'variant_id' => $variantId,
        ]);
    }

    /**
     * Returns the current Newsletter AB Test properties.
     *
     * API operation: abtest.getTestProps (GET)
     *
     * @param int|string $newsletterId The ID of the list for which to get the ips
     *
     * @return mixed The test properties that are set; each key appears only once it has been set,
     *         and an empty array comes back when none is set
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s.
     *        - 502: This newsletter_id %s is already a variant of another newsletter.
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getTestProps($newsletterId)
    {
        return $this->client->call('abtest.getTestProps', [
            'newsletter_id' => $newsletterId,
        ]);
    }

    /**
     * Returns specific variant of this test.
     *
     * API operation: abtest.getVariant (GET)
     *
     * @param int|string $newsletterId The parent newsletter_id
     * @param int|string $variantId The variant id
     *
     * @return array<string, mixed> The variant's content, with the subject and sender set on it
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s.
     *        - 502: This newsletter_id %s is already a variant of another newsletter.
     *        - 503: No variant with id %s found for newsletter %s.
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getVariant($newsletterId, $variantId)
    {
        return $this->client->call('abtest.getVariant', [
            'newsletter_id' => $newsletterId,
            'variant_id' => $variantId,
        ]);
    }

    /**
     * Returns an array with the variants ids.
     *
     * API operation: abtest.getVariantsIds (GET)
     *
     * @param int|string $newsletterId The ID of the newsletter for which to get the variants ids
     *
     * @return array<int, mixed> The IDs of the test's variants, in ascending order
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s.
     *        - 502: This newsletter_id %s is already a variant of another newsletter.
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getVariantsIds($newsletterId)
    {
        return $this->client->call('abtest.getVariantsIds', [
            'newsletter_id' => $newsletterId,
        ]);
    }

    /**
     * Updates the AB Test properties.
     *
     * API operation: abtest.setTestProps (POST)
     *
     * @param int|string $newsletterId The parent newsletter_id
     * @param array<int|string, mixed> $props Hash array with test properties. Allowed keys are: - `test_duration` - the
     *        duration which we wait after the test was sent in order to pick a winner. value
     *        is specified in minutes. required - `winner_method` - the winner detection
     *        method. Can be: open, click, manual. open for open rate, click for click rate,
     *        manual for manual selection. required - `test_group_size` - the size (percent)
     *        of the test group. required
     *
     * @return bool Always true; a failure is returned as an error
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s.
     *        - 201: Internal ERROR. / Internal Database Error.
     *        - 206: test_duration must be a number and bigger than 0 / test_group_size must be
     *          between 0 and 100% / winner_method must be one of: open, click or manual
     *        - 207: Missing required property: %s
     *        - 502: This newsletter_id %s is already a variant of another newsletter.
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function setTestProps($newsletterId, $props)
    {
        return $this->client->call('abtest.setTestProps', [
            'newsletter_id' => $newsletterId,
            'props' => $props,
        ]);
    }

    /**
     * Sets a TEST winner.
     *
     * API operation: abtest.setWinner (POST)
     *
     * @param int|string $newsletterId The parent newsletter_id
     * @param int|string $variantId The variant id of the winner
     *
     * @return bool Always true; a failure is returned as an error
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 131: No such newsletter with ID: %s.
     *        - 502: This newsletter_id %s is already a variant of another newsletter.
     *        - 503: No variant with id %s found for newsletter %s.
     *        - 505: This newsletter_id %s already has a winner.
     *        - 507: Cannot set winner for this newsletter.
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function setWinner($newsletterId, $variantId)
    {
        return $this->client->call('abtest.setWinner', [
            'newsletter_id' => $newsletterId,
            'variant_id' => $variantId,
        ]);
    }
}
