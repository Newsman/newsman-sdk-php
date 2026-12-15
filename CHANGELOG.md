# Changelog

All notable changes to this package are written here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the versions follow
[Semantic Versioning](https://semver.org/spec/v2.0.0.html); see "Versions" in the
[README](README.md) for what that covers.

## 1.1.0 - 2026-12-15

Follows the current NewsMAN API description (218 operations).

### Added

- `list.getSubscriberTags`: the names of the tags saved for the subscribers of a list. The API
  did not answer it yet when this version came out (see its note in the reference).
- `whatsapp.sendAudio`, `whatsapp.sendDocument`, `whatsapp.sendImage`, `whatsapp.sendSticker`
  and `whatsapp.sendVideo`.
- `webhook.setListWebhook` takes the optional `webhook_whatsapp_url`,
  `webhook_whatsapp_secret` and `webhook_secret` (deprecated by NewsMAN);
  `webhook.getListWebhook` returns them.

### Changed

- `remarketing.saveOrders` and `remarketing.saveOrdersFromXML` now have a rate limit: 30
  calls a minute together. The client-side rate limiter follows it.
- The answers of `integration.getIntegrationMapping` and `integration.getListIntegrationSetup`
  describe the `object` setting type and `metadata`.
- The reference lists the errors NewsMAN added to several operations, such as code 124 for a
  tag name that starts with `tag_`.

## 1.0.0 - 2026-12-09

First version.

### Added

- Client for the NewsMAN API V2 with one typed method for each of the 212 operations in 17
  namespaces, generated from the API description; GET and POST as the API documents them.
- Configuration: timeouts, retries that never repeat an action, waiting on the rate limit, an
  optional client-side rate limiter, PSR-3 logging without the token or the parameters.
- Exceptions for each kind of failure, with the API error code.
- Protection of text values that the API would otherwise read as JSON.
- Paging over the paged operations, whatever their style.
- Helpers: subscriber import in batches (an import that stops part-way reports the imports
  already queued, `ImportInterruptedException`), order synchronisation, CSV download.
- Builders: transactional email and mailer, remarketing order, remarketing tracking script.
  The email takes Cc (`cc()`, `toAndCc()`), Bcc, a reply-to with a name, headers, attachments
  and images.
  The mailer also tells what became of a send (`status()`: sent, viewed, bounced, rejected).
- Typed views of the answers used most (`Model\Subscriber`, `SubscriberEvent`, `MailingList`,
  `Newsletter`, `ImportStatus`, `SendResult`, `TransactionalEvent`).
- OAuth client for connecting a customer's account; webhook parser.
- Command line tool `newsman` (also as a PHAR) with profiles, a read-only mode, a dry run and
  confirmation before operations that send or delete.
- `newsman send-status <list> <send_id> <email>`: what became of a transactional email.
- `Cli\EmbeddedTool`: the `newsman` tool inside the console of a framework, on the account of
  the application (used by the Symfony and Laravel packages).
- MCP server (`newsman mcp`) for AI agents, read-only unless started with `--allow-writes`.
- `Http\Psr18Transport` to send the calls through any PSR-18 client (Guzzle, Symfony
  HttpClient) instead of the built-in cURL transport.
- `Testing\MockTransport` for testing code that uses the SDK.
- Documentation: guide, generated API reference, `AGENTS.md`, `llms.txt`.
- `ClientProviderInterface`: what code asks for when each store of a shop has its own NewsMAN
  account (`get($store)`, `isConfigured($store)`). The bridge packages implement it over the
  settings of each platform; `ArrayClientProvider` holds clients you built yourself.
