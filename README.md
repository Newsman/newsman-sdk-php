# NewsMAN PHP SDK

PHP SDK for the [NewsMAN API V2](https://api.newsman.app/docs/en).

Version 1.1.0, on [Packagist](https://packagist.org/packages/newsman/newsman-sdk-php): `composer require newsman/newsman-sdk-php`.

- [Guide](docs/README.md): getting started, configuration, errors, subscribers, messages,
  ecommerce, webhooks, OAuth, command line, AI agents, testing, coming from `newsman/api`
- [API reference](docs/reference/README.md): every operation, by namespace
- Packages for 20 frameworks and shop platforms (Laravel, Symfony, WordPress, Magento 2,
  OpenCart, PrestaShop, CS-Cart, Shopware, Sylius, Drupal, Joomla and more), each in a
  repository of its own: [`bridges/`](bridges/README.md)

## Requirements

- PHP 7.4 or newer
- The `curl` and `json` extensions

The SDK has no other dependency.

## Usage

```php
use Newsman\Sdk\Client;
use Newsman\Sdk\Exception\ApiException;

// The authorization token from your NewsMAN account, Account > API: "<user_id>-<api_key>".
$newsman = Client::create('12345-0123456789abcdef0123456789abcdef');

$lists = $newsman->list()->all();

try {
    $subscriberId = $newsman->subscriber()->saveSubscribe(
        1000,                    // list_id
        'john@example.org',      // email
        'John',                  // firstname
        null,                    // lastname
        '203.0.113.10',          // ip
        ['city' => 'Bucharest']  // props
    );
} catch (ApiException $e) {
    // NewsMAN refused the call: $e->getErrorCode(), $e->getMessage(), $e->getOperation()
}
```

Every API namespace has an accessor (`$newsman->subscriber()`, `->list()`, `->segment()`,
`->newsletter()`, `->sms()`, `->transactional()`, ...) and every API method is a PHP method on
it, with the required parameters in the order of the API. Optional parameters go in a last array:

```php
$newsletters = $newsman->newsletter()->all(1000, ['status' => 5, 'limit' => 20]);   // 5: sent
```

Any operation can also be called by its id:

```php
$count = $newsman->call('list.count', ['list_id' => 1000]);
```

With the user id and the API key kept apart, a timeout and a logger:

```php
use Newsman\Sdk\Client;
use Newsman\Sdk\Config;

$config = Config::fromCredentials(12345, '0123456789abcdef0123456789abcdef')
    ->withTimeout(10)
    ->withUserAgentSuffix('MyShop/2.1');

$newsman = new Client($config, null, $psr3Logger);
```

## More than endpoints

| Job                                   | Class                                                          |
|---------------------------------------|----------------------------------------------------------------|
| Read every page of a paged operation  | `$newsman->paginate('subscriber.search', $params)`             |
| Import many subscribers               | `Helper\SubscriberImporter`                                    |
| Send shop orders                      | `Helper\OrderSync` with `Remarketing\Order`                    |
| Read a `download.*` CSV               | `Helper\CsvDownloader`                                         |
| Send a transactional email            | `Message\Email` + `Message\TransactionalMailer`                |
| Connect a customer account (OAuth)    | `OAuth\OAuthClient`                                            |
| Read the events NewsMAN posts to you  | `Webhook\WebhookParser`                                        |
| Print the tracking script on a page   | `Remarketing\TrackingScript`                                   |
| Use your own HTTP client (PSR-18)     | `Http\Psr18Transport`                                          |
| Test your code without the network    | `Testing\MockTransport`                                        |

```php
use Newsman\Sdk\Message\Email;
use Newsman\Sdk\Message\TransactionalMailer;

$email = Email::create()
    ->from('shop@example.org', 'My Shop')
    ->to('john@example.org', 'John')
    ->subject('Your order')
    ->html('<p>Thank you.</p>');

$results = (new TransactionalMailer($newsman, $listId))->send($email);
```

## Command line

```sh
export NEWSMAN_API_TOKEN=12345-abcdef0123456789        # or: vendor/bin/newsman login

vendor/bin/newsman lists
vendor/bin/newsman list-methods subscriber
vendor/bin/newsman describe subscriber.saveSubscribe
vendor/bin/newsman api subscriber.getByEmail --list_id=1000 --email=john@example.org
vendor/bin/newsman import 1000 subscribers.csv --wait
vendor/bin/newsman doctor
```

`newsman help` lists the commands, the options and the exit codes. Operations that send
messages or delete ask first (`--yes` to skip), `--dry-run` shows a request without sending it,
and `--read-only` refuses every change. `composer build:phar` builds the tool as one file,
`build/newsman.phar`.

## AI agents

`newsman mcp` runs a [Model Context Protocol](https://modelcontextprotocol.io) server on the
standard input and output. It is read-only unless started with `--allow-writes`. See
[AGENTS.md](AGENTS.md) for the client configuration and for the rules an agent should follow.

## Errors

Every exception implements `Newsman\Sdk\Exception\NewsmanException`.

| Exception | When |
|---|---|
| `ApiException` | NewsMAN refused the call; carries the API error code |
| `RateLimitException` | code 15, too many calls |
| `AuthenticationException` | the token was refused |
| `AccessDeniedException` | the key may not call this method |
| `MissingParameterException` | code 407, a required parameter was not sent |
| `UnknownOperationException` | no such namespace or method |
| `ServerException` | code 500, internal error at NewsMAN |
| `TransportException` | no HTTP response (network, DNS, TLS, timeout) |
| `InvalidResponseException` | a response the API does not document |
| `InvalidArgumentException` | the SDK was called with a value it cannot use |

`RateLimitException` to `ServerException` extend `ApiException`.

## Versions

The package follows [Semantic Versioning](https://semver.org). What counts as its public
interface: the classes under `Newsman\Sdk` except those marked `@internal` and the namespace
`Newsman\Sdk\Internal`; the commands, options and exit codes of the `newsman` tool; the names
and inputs of the MCP tools. The first release is 1.0.0; the [changelog](CHANGELOG.md) says
what each version changes.

The methods under `Newsman\Sdk\Api` are generated from NewsMAN's API description. When NewsMAN
adds an optional parameter, no signature changes; when it adds an operation, a method appears.

Security: see [SECURITY.md](SECURITY.md).

## License

MIT
