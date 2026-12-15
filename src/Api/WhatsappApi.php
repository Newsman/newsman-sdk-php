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
 * The "whatsapp" namespace of the NewsMAN API: whatsApp template messaging.
 *
 * Reached through $client->whatsapp().
 */
final class WhatsappApi
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * Deletes local draft metadata for a WhatsApp template.
     *
     * API operation: whatsapp.deleteTemplateDraft (POST)
     *
     * @param int|string $listId The list ID
     * @param string $templateName WhatsApp template name
     *
     * @return bool boolean True if the delete succeeded
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such list with ID: %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 304: Missing template_name
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function deleteTemplateDraft($listId, $templateName)
    {
        return $this->client->call('whatsapp.deleteTemplateDraft', [
            'list_id' => $listId,
            'template_name' => $templateName,
        ]);
    }

    /**
     * Deletes the variable mapping for a WhatsApp template.
     *
     * API operation: whatsapp.deleteTemplateMapping (POST)
     *
     * @param int|string $listId The list ID
     * @param string $templateName WhatsApp template name
     *
     * @return bool boolean True if the delete succeeded
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such list with ID: %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 304: Missing template_name / WhatsApp not configured for this list (missing
     *          business_id)
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function deleteTemplateMapping($listId, $templateName)
    {
        return $this->client->call('whatsapp.deleteTemplateMapping', [
            'list_id' => $listId,
            'template_name' => $templateName,
        ]);
    }

    /**
     * Returns the sync status of the list's Meta product catalog that NewsMAN keeps from a product feed:
     * whether a catalog and a feed are linked, whether sync is enabled, its last state, time and product
     * count.
     *
     * Returns the sync status of the list's Meta product catalog that NewsMAN keeps from a product feed:
     * whether a catalog and a feed are linked, whether sync is enabled, its last state, time and product
     * count. Read-only.
     *
     * API operation: whatsapp.getCatalogStatus (GET)
     *
     * @param int|string $listId The ID of the list from which to identify the SMTP account
     *
     * @return array<int|string, mixed> struct|array Object with has_catalog, has_feed, catalog_id, catalog_name,
     *         feed_id, feed_name, sync_enabled, sync_status, synced_at, product_count and
     *         sync_error
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such list with ID: %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getCatalogStatus($listId)
    {
        return $this->client->call('whatsapp.getCatalogStatus', [
            'list_id' => $listId,
        ]);
    }

    /**
     * Returns the default WhatsApp phone number for a list and the available phone numbers.
     *
     * API operation: whatsapp.getDefaultPhoneNumber (GET)
     *
     * @param int|string $listId The ID of the list for which to read the WhatsApp configuration
     *
     * @return array<int|string, mixed> struct|array An object with default_phone_number_id and available_phone_numbers
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such list with ID: %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getDefaultPhoneNumber($listId)
    {
        return $this->client->call('whatsapp.getDefaultPhoneNumber', [
            'list_id' => $listId,
        ]);
    }

    /**
     * Returns allowed mapping keys for a list (built-ins + custom list fields).
     *
     * Returns allowed mapping keys for a list (built-ins + custom list fields). Tags and the variables
     * NewsMAN uses internally are not included
     *
     * API operation: whatsapp.getMappingOptions (GET)
     *
     * @param int|string $listId The list ID
     *
     * @return array<int|string, mixed> struct|array Object {key: label}
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getMappingOptions($listId)
    {
        return $this->client->call('whatsapp.getMappingOptions', [
            'list_id' => $listId,
        ]);
    }

    /**
     * Reads local draft metadata for a WhatsApp template.
     *
     * Reads local draft metadata for a WhatsApp template. Returns null if none exists.
     *
     * API operation: whatsapp.getTemplateDraft (GET)
     *
     * @param int|string $listId The list ID
     * @param string $templateName WhatsApp template name
     *
     * @return array<int|string, mixed>|null struct|array|null Draft document or null
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such list with ID: %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 304: Missing template_name
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getTemplateDraft($listId, $templateName)
    {
        return $this->client->call('whatsapp.getTemplateDraft', [
            'list_id' => $listId,
            'template_name' => $templateName,
        ]);
    }

    /**
     * Reads the stored variable mapping for a WhatsApp template.
     *
     * Reads the stored variable mapping for a WhatsApp template. Returns null if none exists.
     *
     * API operation: whatsapp.getTemplateMapping (GET)
     *
     * @param int|string $listId The list ID
     * @param string $templateName WhatsApp template name
     *
     * @return array<int|string, mixed>|null struct|array|null Mapping document or null
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such list with ID: %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 304: Missing template_name / WhatsApp not configured for this list (missing
     *          business_id)
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function getTemplateMapping($listId, $templateName)
    {
        return $this->client->call('whatsapp.getTemplateMapping', [
            'list_id' => $listId,
            'template_name' => $templateName,
        ]);
    }

    /**
     * Lists the products NewsMAN has cached from the list's Meta catalog - the retailer_ids accepted by
     * sendMpmTemplate - with title and availability, paged by limit and offset.
     *
     * Lists the products NewsMAN has cached from the list's Meta catalog - the retailer_ids accepted by
     * sendMpmTemplate - with title and availability, paged by limit and offset. Read-only.
     *
     * API operation: whatsapp.listCatalogProducts (GET)
     *
     * @param int|string $listId The ID of the list from which to identify the SMTP account
     * @param array{limit?: int, offset?: int} $optionalParams Optional parameters:
     *        - limit: (Optional) Page size. Default: 50
     *        - offset: (Optional) Number of products to skip. Default: 0
     *
     * @return array<int|string, mixed> struct|array Object with total and records; each record has retailer_id, title,
     *         availability and catalog_id
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such list with ID: %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function listCatalogProducts($listId, array $optionalParams = [])
    {
        return $this->client->call('whatsapp.listCatalogProducts', [
            'list_id' => $listId,
        ] + $optionalParams);
    }

    /**
     * Sends a WhatsApp session audio message (aac, amr, mp3, m4a or ogg) inside the 24-hour customer-care
     * window.
     *
     * Sends a WhatsApp session audio message (aac, amr, mp3, m4a or ogg) inside the 24-hour customer-care
     * window. Uploads audio_base64 to Meta media then sends type=audio. mime_type is required unless
     * audio_base64 is a data:audio/...;base64 URL. Max decoded size 16MB. Does not trigger automations.
     *
     * API operation: whatsapp.sendAudio (POST)
     *
     * @param int|string $listId The ID of the list from which to identify the SMTP account
     * @param string $to Recipient phone number (digits only; non-digits are stripped)
     * @param string $audioBase64 Audio bytes as base64, or a data:audio/...;base64,... string. The type must be
     *        written without parameters such as codecs=opus
     * @param array{mime_type?: string, phone_number_id?: string} $optionalParams Optional parameters:
     *        - mime_type: (Optional if data URL) audio/aac, audio/amr, audio/mpeg, audio/mp4 or
     *          audio/ogg, without parameters such as codecs=opus
     *        - phone_number_id: (Optional) Meta phone_number_id to send from. If missing, uses the
     *          list default or the first available number
     *
     * @return array<int|string, mixed> struct|array Object with success, message_id, phone_number_id, media_id and
     *         response
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such list with ID: %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 203: Could not create temp file for media / Could not write temp media file
     *        - 206: Audio exceeds maximum size of 16777216 bytes / Invalid audio_base64 / Invalid
     *          phone_number_id for this list WhatsApp business
     *        - 304: Missing audio_base64 / Missing mime_type / Missing recipient phone number / ...
     *        - 21001: WhatsApp 24-hour customer care window is closed; send an approved template
     *          instead
     *        - 21002: Unsupported audio type: %s
     *        - 21003: Failed to send WhatsApp audio message
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function sendAudio($listId, $to, $audioBase64, array $optionalParams = [])
    {
        return $this->client->call('whatsapp.sendAudio', [
            'list_id' => $listId,
            'to' => $to,
            'audio_base64' => $audioBase64,
        ] + $optionalParams);
    }

    /**
     * Sends a WhatsApp session document (PDF, TXT, DOC/DOCX, XLS/XLSX or PPT/PPTX) inside the 24-hour
     * customer-care window.
     *
     * Sends a WhatsApp session document (PDF, TXT, DOC/DOCX, XLS/XLSX or PPT/PPTX) inside the 24-hour
     * customer-care window. Uploads document_base64 to Meta media then sends type=document. Max decoded
     * size 16MB. Does not trigger automations.
     *
     * API operation: whatsapp.sendDocument (POST)
     *
     * @param int|string $listId The ID of the list from which to identify the SMTP account
     * @param string $to Recipient phone number (digits only; non-digits are stripped)
     * @param string $documentBase64 Document bytes as base64, or a data:<type>;base64,... string
     * @param array{mime_type?: string, caption?: string, filename?: string, phone_number_id?: string} $optionalParams Optional parameters:
     *        - mime_type: (Optional) application/pdf, text/plain, application/msword,
     *          application/vnd.openxmlformats-officedocument.wordprocessingml.document,
     *          application/vnd.ms-excel,
     *          application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,
     *          application/vnd.ms-powerpoint or
     *          application/vnd.openxmlformats-officedocument.presentationml.presentation. If missing,
     *          the type of the data URL is used, otherwise application/pdf
     *        - caption: (Optional) Caption shown with the document
     *        - filename: (Optional) Filename shown in WhatsApp. Characters other than unaccented
     *          letters, digits, dots, hyphens and underscores are replaced with underscores, and the
     *          extension of the document type is added when it is missing. If missing, the recipient
     *          sees a generated name, so it is best to send it
     *        - phone_number_id: (Optional) Meta phone_number_id to send from. If missing, uses the
     *          list default or the first available number
     *
     * @return array<int|string, mixed> struct|array Object with success, message_id, phone_number_id, media_id and
     *         response
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such list with ID: %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 203: Could not create temp file for document / Could not write temp document file
     *        - 206: Document exceeds maximum size of 16777216 bytes / Invalid document_base64 /
     *          Invalid phone_number_id for this list WhatsApp business
     *        - 304: Missing document_base64 / Missing recipient phone number / WhatsApp not
     *          configured for this list (missing access token) / ...
     *        - 21001: WhatsApp 24-hour customer care window is closed; send an approved template
     *          instead
     *        - 21002: Unsupported document type: %s
     *        - 21003: Failed to send WhatsApp document message
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function sendDocument($listId, $to, $documentBase64, array $optionalParams = [])
    {
        return $this->client->call('whatsapp.sendDocument', [
            'list_id' => $listId,
            'to' => $to,
            'document_base64' => $documentBase64,
        ] + $optionalParams);
    }

    /**
     * Sends a WhatsApp session image inside the 24-hour customer-care window.
     *
     * Sends a WhatsApp session image inside the 24-hour customer-care window. Uploads image_base64 to Meta
     * media then sends type=image. mime_type is required unless image_base64 is a data:image/...;base64
     * URL. Max decoded size 5MB. Does not trigger automations.
     *
     * API operation: whatsapp.sendImage (POST)
     *
     * @param int|string $listId The ID of the list from which to identify the SMTP account
     * @param string $to Recipient phone number (digits only; non-digits are stripped)
     * @param string $imageBase64 Image bytes as base64, or a data:image/...;base64,... string
     * @param array{mime_type?: string, caption?: string, phone_number_id?: string} $optionalParams Optional parameters:
     *        - mime_type: (Optional if data URL) image/jpeg, image/png, image/webp, or image/gif
     *        - caption: (Optional) Caption shown with the image
     *        - phone_number_id: (Optional) Meta phone_number_id to send from. If missing, uses the
     *          list default or the first available number
     *
     * @return array<int|string, mixed> struct|array Object with success, message_id, phone_number_id, media_id and
     *         response
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such list with ID: %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 203: Could not create temp file for image / Could not write temp image file
     *        - 206: Image exceeds maximum size of 5242880 bytes / Invalid image_base64 / Invalid
     *          phone_number_id for this list WhatsApp business
     *        - 304: Missing image_base64 / Missing mime_type / Missing recipient phone number / ...
     *        - 21001: WhatsApp 24-hour customer care window is closed; send an approved template
     *          instead
     *        - 21002: Unsupported image type: %s
     *        - 21003: Failed to send WhatsApp image message
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function sendImage($listId, $to, $imageBase64, array $optionalParams = [])
    {
        return $this->client->call('whatsapp.sendImage', [
            'list_id' => $listId,
            'to' => $to,
            'image_base64' => $imageBase64,
        ] + $optionalParams);
    }

    /**
     * Sends a WhatsApp session (free-form text) message through Meta Cloud API.
     *
     * Sends a WhatsApp session (free-form text) message through Meta Cloud API. Allowed only inside the
     * 24-hour customer-care window that opens with the customer's last message; outside it Meta refuses
     * with error 131047, returned here as code 21001 - send an approved template instead. Only type text
     * is supported. Does not trigger automations.
     *
     * API operation: whatsapp.sendMessage (POST)
     *
     * @param int|string $listId The ID of the list from which to identify the SMTP account
     * @param string $to Recipient phone number (digits only; non-digits are stripped)
     * @param array{type?: string, body?: string, phone_number_id?: string} $optionalParams Optional parameters:
     *        - type: (Optional) Message type. Only "text" is supported; empty means text, anything
     *          else is refused with code 21002
     *        - body: The text to send. Required in effect: an empty or blank body is refused with
     *          code 304
     *        - phone_number_id: (Optional) Meta phone_number_id to send from. If missing, uses the
     *          list default or the first available number
     *
     * @return array<int|string, mixed> struct|array Object with success, message_id, phone_number_id and response
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such list with ID: %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 203: Invalid response from WhatsApp send API
     *        - 206: Invalid phone_number_id for this list WhatsApp business
     *        - 304: Missing message body / Missing recipient phone number / WhatsApp not configured
     *          for this list (missing access token) / ...
     *        - 21001: WhatsApp 24-hour customer care window is closed; send an approved template
     *          instead
     *        - 21002: Unsupported WhatsApp message type: %s (only text is supported)
     *        - 21003: Failed to send WhatsApp message
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function sendMessage($listId, $to, array $optionalParams = [])
    {
        return $this->client->call('whatsapp.sendMessage', [
            'list_id' => $listId,
            'to' => $to,
        ] + $optionalParams);
    }

    /**
     * Sends a WhatsApp multi-product (MPM) template message through Meta Cloud API with the given
     * product_retailer_ids (NewsMAN product ids / Meta content ids).
     *
     * Sends a WhatsApp multi-product (MPM) template message through Meta Cloud API with the given
     * product_retailer_ids (NewsMAN product ids / Meta content ids). Unknown ids are dropped against the
     * catalog cache; nothing left after the filter is an error. Does not read cart data and does not
     * trigger automations.
     *
     * API operation: whatsapp.sendMpmTemplate (POST)
     *
     * @param int|string $listId The ID of the list from which to identify the SMTP account
     * @param string $to Recipient phone number (digits only; non-digits are stripped)
     * @param string $templateName WhatsApp template name
     * @param array{template_language?: string, product_retailer_ids?: array<int|string, mixed>, section_title?: string|null, thumbnail_product_retailer_id?: string|null, body_params?: array<int|string, mixed>, phone_number_id?: string|null, header_text?: string|null, footer_text?: string|null, abonat_id?: int|null} $optionalParams Optional parameters:
     *        - template_language: (Optional) Template language code. Default: ro
     *        - product_retailer_ids: Array of product retailer ids to show (NewsMAN product ids /
     *          Meta content ids). Required in effect: empty is refused with code 304; ids unknown to
     *          the catalog cache are dropped, and at most 30 are sent
     *        - section_title: (Optional) Title of the product section
     *        - thumbnail_product_retailer_id: (Optional) Retailer id of the product shown as the
     *          message thumbnail
     *        - body_params: (Optional) Ordered array of body variable values ({{1}}, {{2}} or
     *          named). If empty and abonat_id is set, values are resolved from the stored mapping
     *        - phone_number_id: (Optional) Meta phone_number_id. If missing, uses the list default
     *          or the first available number
     *        - header_text: (Optional) Text for the header component (if the template allows it)
     *        - footer_text: (Optional) Text for the footer component (if the template allows it)
     *        - abonat_id: (Optional) Subscriber ID. If body_params is empty, values are resolved
     *          from the template mapping
     *
     * @return array<int|string, mixed> struct|array Object with message_id, phone_number_id, product_retailer_ids (the
     *         ids actually sent, after the catalog filter) and response
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such list with ID: %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 12: product_retailer_ids must be an array
     *        - 121: No such subscriber with ID: %s
     *        - 203: Failed to send WhatsApp MPM template message
     *        - 206: Invalid phone_number_id for this list WhatsApp business
     *        - 304: Missing product_retailer_ids / Missing recipient phone number / Missing
     *          template_name / ...
     *        - 21004: WhatsApp marketing messages stopped for this recipient
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function sendMpmTemplate($listId, $to, $templateName, array $optionalParams = [])
    {
        return $this->client->call('whatsapp.sendMpmTemplate', [
            'list_id' => $listId,
            'to' => $to,
            'template_name' => $templateName,
        ] + $optionalParams);
    }

    /**
     * Sends a WhatsApp session sticker (WebP) inside the 24-hour customer-care window.
     *
     * Sends a WhatsApp session sticker (WebP) inside the 24-hour customer-care window. Uploads
     * sticker_base64 to Meta media then sends type=sticker. Max decoded size 500KB. Does not trigger
     * automations.
     *
     * API operation: whatsapp.sendSticker (POST)
     *
     * @param int|string $listId The ID of the list from which to identify the SMTP account
     * @param string $to Recipient phone number (digits only; non-digits are stripped)
     * @param string $stickerBase64 WebP bytes as base64, or a data:image/webp;base64,... string
     * @param array{mime_type?: string, phone_number_id?: string} $optionalParams Optional parameters:
     *        - mime_type: (Optional) Only image/webp, which is also the default
     *        - phone_number_id: (Optional) Meta phone_number_id to send from. If missing, uses the
     *          list default or the first available number
     *
     * @return array<int|string, mixed> struct|array Object with success, message_id, phone_number_id, media_id and
     *         response
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such list with ID: %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 203: Could not create temp file for media / Could not write temp media file
     *        - 206: Invalid phone_number_id for this list WhatsApp business / Invalid sticker_base64
     *          / Sticker exceeds maximum size of 512000 bytes
     *        - 304: Missing recipient phone number / Missing sticker_base64 / WhatsApp not configured
     *          for this list (missing access token) / ...
     *        - 21001: WhatsApp 24-hour customer care window is closed; send an approved template
     *          instead
     *        - 21002: Unsupported sticker type: %s
     *        - 21003: Failed to send WhatsApp sticker message
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function sendSticker($listId, $to, $stickerBase64, array $optionalParams = [])
    {
        return $this->client->call('whatsapp.sendSticker', [
            'list_id' => $listId,
            'to' => $to,
            'sticker_base64' => $stickerBase64,
        ] + $optionalParams);
    }

    /**
     * Sends a WhatsApp template message through Meta Cloud API.
     *
     * Sends a WhatsApp template message through Meta Cloud API. Does not trigger automations.
     *
     * API operation: whatsapp.sendTemplate (POST)
     *
     * @param int|string $listId The ID of the list with WhatsApp configured
     * @param string $to Recipient phone number (digits only; non-digits are stripped)
     * @param string $templateName Name of the approved WhatsApp template in Meta
     * @param array{template_language?: string, body_params?: array<int|string, mixed>, phone_number_id?: string, header_text?: string, footer_text?: string, abonat_id?: int|string} $optionalParams Optional parameters:
     *        - template_language: (Optional) Template language code. Default: ro
     *        - body_params: (Optional) Ordered array of body variable values ({{1}}, {{2}} or
     *          named). If empty and abonat_id is set, values are resolved from the stored mapping
     *        - phone_number_id: (Optional) Meta phone_number_id. If missing, uses the list default
     *          or the first available number
     *        - header_text: (Optional) Text for the header component (if the template allows it)
     *        - footer_text: (Optional) Text for the footer component (if the template allows it)
     *        - abonat_id: (Optional) Subscriber ID. If body_params is empty, values are resolved
     *          from the template mapping
     *
     * @return array<int|string, mixed> struct|array Object with success, message_id, phone_number_id and response
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such list with ID: %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 12: body_params entries must be scalar values / body_params must be an array
     *        - 121: No such subscriber with ID: %s
     *        - 203: Invalid response from WhatsApp send API
     *        - 206: Invalid phone_number_id for this list WhatsApp business
     *        - 304: Missing recipient phone number / Missing template_name / WhatsApp not configured
     *          for this list (missing access token) / ...
     *        - 21001: WhatsApp 24-hour customer care window is closed; send an approved template
     *          instead
     *        - 21003: Failed to send WhatsApp template message
     *        - 21004: WhatsApp marketing messages stopped for this recipient
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function sendTemplate($listId, $to, $templateName, array $optionalParams = [])
    {
        return $this->client->call('whatsapp.sendTemplate', [
            'list_id' => $listId,
            'to' => $to,
            'template_name' => $templateName,
        ] + $optionalParams);
    }

    /**
     * Sends a WhatsApp session video (mp4 or 3gpp with H.264 video and AAC audio) inside the 24-hour
     * customer-care window.
     *
     * Sends a WhatsApp session video (mp4 or 3gpp with H.264 video and AAC audio) inside the 24-hour
     * customer-care window. Uploads video_base64 to Meta media then sends type=video. mime_type is
     * required unless video_base64 is a data:video/...;base64 URL. Max decoded size 16MB. Meta doesn't
     * accept HEVC/H.265 video; it is refused before the upload when it is detected. Does not trigger
     * automations.
     *
     * API operation: whatsapp.sendVideo (POST)
     *
     * @param int|string $listId The ID of the list from which to identify the SMTP account
     * @param string $to Recipient phone number (digits only; non-digits are stripped)
     * @param string $videoBase64 Video bytes as base64, or a data:video/...;base64,... string
     * @param array{mime_type?: string, caption?: string, phone_number_id?: string} $optionalParams Optional parameters:
     *        - mime_type: (Optional if data URL) video/mp4 or video/3gpp
     *        - caption: (Optional) Caption shown with the video
     *        - phone_number_id: (Optional) Meta phone_number_id to send from. If missing, uses the
     *          list default or the first available number
     *
     * @return array<int|string, mixed> struct|array Object with success, message_id, phone_number_id, media_id and
     *         response
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such list with ID: %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 203: Could not create temp file for media / Could not write temp media file
     *        - 206: Invalid phone_number_id for this list WhatsApp business / Invalid video_base64 /
     *          Video exceeds maximum size of 16777216 bytes
     *        - 304: Missing mime_type / Missing recipient phone number / Missing video_base64 / ...
     *        - 21001: WhatsApp 24-hour customer care window is closed; send an approved template
     *          instead
     *        - 21002: Unsupported video type: %s / WhatsApp rejects HEVC/H.265 video (Meta 131053).
     *          Re-encode as H.264/AAC in an MP4 or 3GP container before send.
     *        - 21003: Failed to send WhatsApp video message
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function sendVideo($listId, $to, $videoBase64, array $optionalParams = [])
    {
        return $this->client->call('whatsapp.sendVideo', [
            'list_id' => $listId,
            'to' => $to,
            'video_base64' => $videoBase64,
        ] + $optionalParams);
    }

    /**
     * Sets the default WhatsApp phone number for a list.
     *
     * Sets the default WhatsApp phone number for a list. Send an empty phone_number_id to clear the
     * preference.
     *
     * API operation: whatsapp.setDefaultPhoneNumber (POST)
     *
     * @param int|string $listId The ID of the list for which to set the default phone number
     * @param string $phoneNumberId Meta phone_number_id from the available numbers. Empty string clears the
     *        preference
     *
     * @return array<int|string, mixed> struct|array The updated configuration (same shape as getDefaultPhoneNumber)
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such list with ID: %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 206: Invalid phone_number_id for this list WhatsApp business
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function setDefaultPhoneNumber($listId, $phoneNumberId)
    {
        return $this->client->call('whatsapp.setDefaultPhoneNumber', [
            'list_id' => $listId,
            'phone_number_id' => $phoneNumberId,
        ]);
    }

    /**
     * Creates or updates the variable mapping for a WhatsApp template.
     *
     * API operation: whatsapp.setTemplateMapping (POST)
     *
     * @param int|string $listId The list ID
     * @param string $templateName WhatsApp template name
     * @param array<int|string, mixed> $bodyParams Ordered array of mapping keys for {{1}}, {{2}}, ... (e.g. firstname,
     *        coupon_code). See getMappingOptions
     *
     * @return array<int|string, mixed> struct|array The saved mapping document
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such list with ID: %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 12: body_params entries must be scalar values / body_params must be an array
     *        - 304: Missing template_name / WhatsApp not configured for this list (missing
     *          business_id)
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function setTemplateMapping($listId, $templateName, $bodyParams)
    {
        return $this->client->call('whatsapp.setTemplateMapping', [
            'list_id' => $listId,
            'template_name' => $templateName,
            'body_params' => $bodyParams,
        ]);
    }

    /**
     * Returns one WhatsApp template by name.
     *
     * API operation: whatsapp.template (GET)
     *
     * @param int|string $listId The ID of the list with WhatsApp configured
     * @param string $templateName Exact Meta template name
     *
     * @return array<int|string, mixed> struct|array The template object
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such list with ID: %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 203: WhatsApp template API error: %s
     *        - 202: No such WhatsApp template: %s
     *        - 304: Missing template_name / WhatsApp not configured for this list (missing access
     *          token) / WhatsApp not configured for this list (missing business_id)
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function template($listId, $templateName)
    {
        return $this->client->call('whatsapp.template', [
            'list_id' => $listId,
            'template_name' => $templateName,
        ]);
    }

    /**
     * Returns WhatsApp templates from Meta for a list.
     *
     * API operation: whatsapp.templates (GET)
     *
     * @param int|string $listId The ID of the list with WhatsApp configured
     * @param array{status?: string} $optionalParams Optional parameters:
     *        - status: (Optional) Status filter (e.g. approved, pending, rejected). `all`, empty,
     *          `false` or `null` means no filter. Default: all
     *
     * @return array<int, mixed> An array of templates
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such list with ID: %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 203: WhatsApp template API error: %s
     *        - 304: WhatsApp not configured for this list (missing access token) / WhatsApp not
     *          configured for this list (missing business_id)
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function templates($listId, array $optionalParams = [])
    {
        return $this->client->call('whatsapp.templates', [
            'list_id' => $listId,
        ] + $optionalParams);
    }

    /**
     * Creates or updates local draft metadata for a WhatsApp template.
     *
     * API operation: whatsapp.updateTemplateDraft (POST)
     *
     * @param int|string $listId The list ID
     * @param string $templateName WhatsApp template name
     * @param array<int|string, mixed> $draft Hash array with draft metadata. Allowed keys: header_type, header_asset_id,
     *        header_text, body_params (array), footer_text, template_language, coupon_id,
     *        notes
     *
     * @return array<int|string, mixed> struct|array The saved draft document
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such list with ID: %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 12: body_params entries must be scalar values / body_params must be an array / draft
     *          must be an array
     *        - 304: Missing template_name
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function updateTemplateDraft($listId, $templateName, $draft)
    {
        return $this->client->call('whatsapp.updateTemplateDraft', [
            'list_id' => $listId,
            'template_name' => $templateName,
            'draft' => $draft,
        ]);
    }

    /**
     * Compatibility alias for updateTemplateDraft.
     *
     * Compatibility alias for updateTemplateDraft. Creates/updates local draft metadata for a WhatsApp
     * template
     *
     * API operation: whatsapp.upsertTemplateDraft (POST)
     *
     * @param int|string $listId The list ID
     * @param string $templateName WhatsApp template name
     * @param array<int|string, mixed> $draft Hash array with draft metadata (same keys as updateTemplateDraft)
     *
     * @return array<int|string, mixed> struct|array The saved draft document
     *
     * @throws ApiException When NewsMAN refuses the call. Codes of this method:
     *        - 101: Not allowed for list_id = %s / No such list with ID: %s
     *        - 108: List %s has been deleted / Not allowed for list_id = %s
     *        - 12: body_params entries must be scalar values / body_params must be an array / draft
     *          must be an array
     *        - 304: Missing template_name
     * @throws NewsmanException For every other failure (network, unexpected response, bad input)
     */
    public function upsertTemplateDraft($listId, $templateName, $draft)
    {
        return $this->client->call('whatsapp.upsertTemplateDraft', [
            'list_id' => $listId,
            'template_name' => $templateName,
            'draft' => $draft,
        ]);
    }
}
