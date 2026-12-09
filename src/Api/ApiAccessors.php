<?php

/*
 * This file is generated from the NewsMAN OpenAPI spec by tools/generate.php.
 * Do not edit it by hand: change the generator and run "composer generate".
 */

declare(strict_types=1);

namespace Newsman\Sdk\Api;

/**
 * One accessor per API namespace. Used by Newsman\Sdk\Client.
 */
trait ApiAccessors
{
    /** @var array<string, object> */
    private array $apis = [];

    /**
     * A/B test campaigns and variants.
     */
    public function abtest(): AbtestApi
    {
        $api = $this->apis['abtest'] ?? null;
        if (!$api instanceof AbtestApi) {
            $api = new AbtestApi($this);
            $this->apis['abtest'] = $api;
        }

        return $api;
    }

    /**
     * Automation workflows and their statistics.
     */
    public function automation(): AutomationApi
    {
        $api = $this->apis['automation'] ?? null;
        if (!$api instanceof AutomationApi) {
            $api = new AutomationApi($this);
            $this->apis['automation'] = $api;
        }

        return $api;
    }

    /**
     * Coupon sets and codes.
     */
    public function coupons(): CouponsApi
    {
        $api = $this->apis['coupons'] ?? null;
        if (!$api instanceof CouponsApi) {
            $api = new CouponsApi($this);
            $this->apis['coupons'] = $api;
        }

        return $api;
    }

    /**
     * Exports and downloadable reports.
     */
    public function download(): DownloadApi
    {
        $api = $this->apis['download'] ?? null;
        if (!$api instanceof DownloadApi) {
            $api = new DownloadApi($this);
            $this->apis['download'] = $api;
        }

        return $api;
    }

    /**
     * Draft campaigns.
     */
    public function draft(): DraftApi
    {
        $api = $this->apis['draft'] ?? null;
        if (!$api instanceof DraftApi) {
            $api = new DraftApi($this);
            $this->apis['draft'] = $api;
        }

        return $api;
    }

    /**
     * Product feeds and product groups.
     */
    public function feeds(): FeedsApi
    {
        $api = $this->apis['feeds'] ?? null;
        if (!$api instanceof FeedsApi) {
            $api = new FeedsApi($this);
            $this->apis['feeds'] = $api;
        }

        return $api;
    }

    /**
     * Bulk subscriber imports.
     */
    public function import(): ImportApi
    {
        $api = $this->apis['import'] ?? null;
        if (!$api instanceof ImportApi) {
            $api = new ImportApi($this);
            $this->apis['import'] = $api;
        }

        return $api;
    }

    /**
     * Third-party integrations.
     */
    public function integration(): IntegrationApi
    {
        $api = $this->apis['integration'] ?? null;
        if (!$api instanceof IntegrationApi) {
            $api = new IntegrationApi($this);
            $this->apis['integration'] = $api;
        }

        return $api;
    }

    /**
     * Subscriber lists - creation, properties and removal.
     */
    public function list(): ListApi
    {
        $api = $this->apis['list'] ?? null;
        if (!$api instanceof ListApi) {
            $api = new ListApi($this);
            $this->apis['list'] = $api;
        }

        return $api;
    }

    /**
     * Campaigns and their delivery statistics.
     */
    public function newsletter(): NewsletterApi
    {
        $api = $this->apis['newsletter'] ?? null;
        if (!$api instanceof NewsletterApi) {
            $api = new NewsletterApi($this);
            $this->apis['newsletter'] = $api;
        }

        return $api;
    }

    /**
     * Remarketing sites, events and orders.
     */
    public function remarketing(): RemarketingApi
    {
        $api = $this->apis['remarketing'] ?? null;
        if (!$api instanceof RemarketingApi) {
            $api = new RemarketingApi($this);
            $this->apis['remarketing'] = $api;
        }

        return $api;
    }

    /**
     * Subscriber segments within a list.
     */
    public function segment(): SegmentApi
    {
        $api = $this->apis['segment'] ?? null;
        if (!$api instanceof SegmentApi) {
            $api = new SegmentApi($this);
            $this->apis['segment'] = $api;
        }

        return $api;
    }

    /**
     * SMS campaigns and credits.
     */
    public function sms(): SmsApi
    {
        $api = $this->apis['sms'] ?? null;
        if (!$api instanceof SmsApi) {
            $api = new SmsApi($this);
            $this->apis['sms'] = $api;
        }

        return $api;
    }

    /**
     * Individual subscribers within a list.
     */
    public function subscriber(): SubscriberApi
    {
        $api = $this->apis['subscriber'] ?? null;
        if (!$api instanceof SubscriberApi) {
            $api = new SubscriberApi($this);
            $this->apis['subscriber'] = $api;
        }

        return $api;
    }

    /**
     * Transactional email sending and its account.
     */
    public function transactional(): TransactionalApi
    {
        $api = $this->apis['transactional'] ?? null;
        if (!$api instanceof TransactionalApi) {
            $api = new TransactionalApi($this);
            $this->apis['transactional'] = $api;
        }

        return $api;
    }

    /**
     * List webhooks (NewsMAN to your endpoint).
     */
    public function webhook(): WebhookApi
    {
        $api = $this->apis['webhook'] ?? null;
        if (!$api instanceof WebhookApi) {
            $api = new WebhookApi($this);
            $this->apis['webhook'] = $api;
        }

        return $api;
    }

    /**
     * WhatsApp template messaging.
     */
    public function whatsapp(): WhatsappApi
    {
        $api = $this->apis['whatsapp'] ?? null;
        if (!$api instanceof WhatsappApi) {
            $api = new WhatsappApi($this);
            $this->apis['whatsapp'] = $api;
        }

        return $api;
    }
}
