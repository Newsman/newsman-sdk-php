# NewsMAN PHP SDK - notes for AI agents

This file is for an AI agent that writes code with this SDK, runs its command line tool, or
changes the SDK itself. NewsMAN is an email, SMS and WhatsApp marketing service; the SDK calls
its API V2 (212 operations in 17 namespaces).

Longer explanations with examples are in `docs/guide/` (start at `docs/README.md`), and every
operation is in `docs/reference/<namespace>.md`.

## The three ways in

| You want to                         | Use                                                        |
|-------------------------------------|------------------------------------------------------------|
| Write PHP that calls NewsMAN        | `Newsman\Sdk\Client` (below)                               |
| Look something up or run one call   | the `newsman` command (`vendor/bin/newsman`, `bin/newsman`) |
| Work as an agent with tools         | the MCP server: `newsman mcp`                              |

## Find an operation before you write a call

Do not guess operation names or parameters. Look them up:

```sh
vendor/bin/newsman list-methods subscriber          # the operations of a namespace
vendor/bin/newsman list-methods --search=unsubscribe
vendor/bin/newsman describe subscriber.saveSubscribe   # parameters, answer, errors; add --json
```

`describe` also prints notes on how the API behaves where NewsMAN's reference is silent
or wrong (`Operations::notes($operation)`). Read them: they are the traps others already hit.

The same data is available in PHP: `Newsman\Sdk\Operations::ids()`, `::describe($operation)`,
`::paramTypes($operation)`, `::requiredParams($operation)`, `::risk($operation)`.

## Calling the API from PHP

```php
use Newsman\Sdk\Client;

$newsman = Client::create(getenv('NEWSMAN_API_TOKEN'));   // "<user id>-<api key>"

// Generated methods: $client-><namespace>()-><method>(required..., [optional => ...])
$lists = $newsman->list()->all();
$id = $newsman->subscriber()->saveSubscribe($listId, 'john@example.org', 'John', 'Doe', $ip, ['city' => 'Cluj']);
$sent = $newsman->newsletter()->all($listId, ['status' => 5, 'limit' => 5]);   // 5: sent

// The same call by name:
$id = $newsman->call('subscriber.saveSubscribe', ['list_id' => $listId, 'email' => 'john@example.org',
    'firstname' => 'John', 'lastname' => 'Doe', 'ip' => $ip, 'props' => ['city' => 'Cluj']]);
```

- Required parameters are positional, in the order of the API, with camelCase names
  (`list_id` is `$listId`). Optional parameters go in one last array keyed by the API names.
- Answers are plain PHP arrays and scalars, as NewsMAN returns them. `Newsman\Sdk\Model\*`
  classes (`Subscriber`, `SubscriberEvent`, `MailingList`, `Newsletter`, `ImportStatus`,
  `SendResult`, `TransactionalEvent`) are optional typed views: `Subscriber::fromArray($answer)`,
  `Newsletter::listFromArray($answer)`.
- A transactional send answers "queued", which is not "delivered". Ask
  `TransactionalMailer::status($sendId, $email)` (or `statusOf($sendResult)`) a moment later:
  it reads the history and gives a `Model\SendStatus` (pending, sent, viewed, clicked, bounced,
  rejected, with the reason).
- Every failure is an exception that implements `Newsman\Sdk\Exception\NewsmanException`.
  `ApiException` carries `getErrorCode()` (NewsMAN's code) and `getOperation()`; subclasses:
  `AuthenticationException`, `AccessDeniedException`, `RateLimitException`,
  `MissingParameterException`, `UnknownOperationException`, `ServerException`. No HTTP response
  at all is a `TransportException`.

### Helpers worth knowing

| Job                                   | Class                                                        |
|---------------------------------------|--------------------------------------------------------------|
| Read every page of a paged operation  | `$newsman->paginate('subscriber.search', $params)` (generator) |
| Import many subscribers               | `Helper\SubscriberImporter` (`import()`, `waitUntilDone()`)   |
| Send shop orders                      | `Helper\OrderSync` with `Remarketing\Order`                   |
| Read a `download.*` CSV               | `Helper\CsvDownloader` (`rows()`, `save()`)                   |
| Send a transactional email            | `Message\Email` + `Message\TransactionalMailer`               |
| Connect a customer account (OAuth)    | `OAuth\OAuthClient`                                           |
| Read the events NewsMAN posts to you  | `Webhook\WebhookParser::fromPost($_POST)`                     |
| Print the tracking script on a page   | `Remarketing\TrackingScript`                                  |
| Use the app's HTTP client (PSR-18)    | `Http\Psr18Transport` (Guzzle, Symfony HttpClient)            |
| Test code without the network         | `Testing\MockTransport` passed to `new Client($config, $mock)` |

## Traps

- **A required parameter that may be null must still be sent.** `subscriber.saveSubscribe`
  needs `firstname`, `lastname` and `props` even when they are `null`. The generated methods and
  the command line tool do this for you; with `call()` you pass them yourself.
- **Every API error is HTTP 400** with `{"err": true, "message": ..., "code": ...}`. Branch on
  the exception class or on `getErrorCode()`, never on the HTTP status.
- **Subscriber IP**: an empty value and `127.0.0.1` are refused (code 122). When the person's
  address is not known, send `0.0.0.0`.
- **Test addresses**: addresses at `example.com` are refused (code 123). Use a domain you own.
- **Text that looks like JSON**: NewsMAN decodes top-level text values once (`"1e3"` would become
  `1000`, `"null"` would become empty). The SDK protects such values by default
  (`Config::withTextProtection()`); do not add your own escaping.
- **Rate limits**: 1000 calls a minute per account; `import.*` 30 calls an hour together;
  `segment.all` 20 a minute; `subscriber.initSubscribe` 100 an hour. For many subscribers use
  `SubscriberImporter`, never a loop of `saveSubscribe`.
- **Imports and order batches run in the background.** The call returns an id; follow it with
  `import.status` or `SubscriberImporter::waitUntilDone()`.
- **Paging differs per operation** (page from 0, page from 1, offset, cursor). Use `paginate()`.
- **Subscriber status when reading** (`subscriber.search`, `list.getSubscribers`): required, one
  of `subscribed`, `unsubscribed`, `bounced`, `inactivated`. There is no "all", and a misspelt
  status is silently read as `subscribed`. To read a whole list, loop over the statuses
  (`docs/guide/subscribers.md`, "Reading many subscribers").
- **Webhook events** are `{"type": ..., "data": {"email": ...}}` inside the form field
  `newsman_events`; build test payloads in that shape (`docs/guide/webhooks.md`).
- **To see a request without sending it**: `newsman api <operation> ... --dry-run`, or in PHP a
  `Testing\MockTransport` and `getLastRequest()`.
- **GET and POST are chosen for you** from the API description. Do not build URLs by hand.
- **Never log or print the token.** `Config` and `Client` keep it out of `var_dump()` and logs.

## Safety: this acts on real people

`Operations::risk($operation)` gives the effect of an operation: `read`, `write`, `send`
(NewsMAN delivers email, SMS or WhatsApp messages) or `delete` (removes data, unsubscribes,
anonymises, cancels a send).

- Run a `send` or `delete` operation only when the user asked for exactly that action, on
  exactly that list. Never "to test".
- Prefer a dry run first: `newsman api <operation> ... --dry-run` prints the request and sends
  nothing.
- Never change the webhook of a list (`webhook.setListWebhook`) or the settings of an
  integration without being asked: a live shop may depend on them.

## The command line tool

```sh
newsman api subscriber.getByEmail --list_id=1000 --email=john@example.org
newsman api subscriber.search --list_id=1000 --keywords=example.org --status=subscribed --all --jsonl
newsman api subscriber.saveSubscribe --list_id=1000 --email=john@example.org --ip=203.0.113.10 \
    --props='{"city":"Cluj"}'
```

- Parameters are `--name=value` with the API names. `--name:json=VALUE` passes exact JSON
  (`--firstname:json=null`), `--name:file=PATH` passes the content of a file, `--data=JSON` (or
  `--data=@file`, `--data=-`) passes all parameters as one object.
- The answer is JSON on the standard output. Add `--json` to get errors as JSON on the standard
  error: `{"error": {"type", "message", "exit_code", "code", "operation"}}`.
- The token comes from `--token`, then `--profile`, then `NEWSMAN_API_TOKEN` (or
  `NEWSMAN_USER_ID` with `NEWSMAN_API_KEY`), then the saved default profile.
- `--read-only` (or `NEWSMAN_READ_ONLY=1`) refuses every operation that is not a read.
- A `send` or `delete` operation needs `--yes` when no person is at the keyboard. Do not add
  `--yes` on your own initiative.

Exit codes: 0 done, 1 unexpected failure, 2 wrong command line, 3 token missing or refused,
4 NewsMAN answered with an error, 5 rate limit, 6 NewsMAN not reachable, 7 refused (read-only
mode, or not confirmed).

## The MCP server

`newsman mcp` speaks the Model Context Protocol on the standard input and output. Example
client configuration:

```json
{
  "mcpServers": {
    "newsman": {
      "command": "vendor/bin/newsman",
      "args": ["mcp"],
      "env": { "NEWSMAN_API_TOKEN": "<user id>-<api key>" }
    }
  }
}
```

Tools: `newsman_list_operations`, `newsman_describe_operation`, `newsman_read`, and
`newsman_write` only when the server is started with `--allow-writes`. `newsman_write` runs a
`send` or `delete` operation only with `"confirm": true`, and has `"dry_run": true`.
`--allow='subscriber.*'` narrows the operations offered; it may be repeated.

## Changing the SDK itself

- PHP 7.4 syntax only: no enums, readonly, constructor promotion, union types, `match`, named
  arguments, nullsafe operator, or trailing comma in a parameter list.
- No runtime dependencies. Do not add one.
- Do not edit `src/Api/*`, `resources/operations.php`, `resources/operations-docs.php` or
  `resources/rate-limits.php`: they are generated from the API description by
  `php tools/generate.php`. `resources/operation-notes.php` is kept by hand: add a note there
  only for behaviour you checked against the real API.
- Before finishing: `composer check` (generated files and API reference up to date, coding
  standard, static analysis, unit tests), and the unit tests on the oldest supported PHP too
  (`php7.4 vendor/bin/phpunit --testsuite unit`). Every change in behaviour comes with a test
  in `tests/Unit/`.
