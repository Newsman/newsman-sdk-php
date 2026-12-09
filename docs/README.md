# NewsMAN PHP SDK - documentation

## Guide

1. [Getting started](guide/getting-started.md): install, credentials, the first call
2. [Configuration](guide/configuration.md): timeouts, retries, rate limits, logging, HTTP transport
3. [Errors](guide/errors.md): the exceptions and what to do with each
4. [Subscribers](guide/subscribers.md): subscribe, confirm, unsubscribe, look up, import, export
5. [Messages](guide/messages.md): transactional email, SMS, WhatsApp
6. [Ecommerce](guide/ecommerce.md): orders, order status, the tracking script
7. [Webhooks](guide/webhooks.md): receive what NewsMAN reports
8. [OAuth](guide/oauth.md): connect a customer's account without asking for a key
9. [Command line](guide/cli.md): the `newsman` tool
10. [AI agents](guide/ai-agents.md): the MCP server and the notes for agents
11. [Testing your code](guide/testing.md): without the network
12. [Coming from `newsman/api`](guide/migration-from-newsman-api.md)

## Reference

[One page per API namespace](reference/README.md), generated from the API description: every
operation with its PHP call, its parameters, its answer and its errors.

The full API documentation is at <https://api.newsman.app/docs/en>.

## Framework packages

Laravel, Symfony, WordPress, Magento 2, OpenCart, PrestaShop, CS-Cart, Shopware, Sylius,
Drupal, Joomla and other frameworks and shops have packages of their own: see
[`bridges/`](../bridges/README.md).

## For people who work on the SDK

Run `composer check` before a pull request: generated files and API reference up to date,
coding standard, static analysis and unit tests.
