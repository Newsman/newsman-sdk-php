# Coming from `newsman/api`

`newsman/api` (class `Newsman_Client`) talks to NewsMAN API 1.2. This SDK talks to API V2.
Operations keep their `namespace.method` names, so most code changes line by line.

```php
// Before
$client = new Newsman_Client($userId, $apiKey);
$lists = $client->list->all();
$id = $client->subscriber->saveSubscribe($listId, $email, $firstname, $lastname, $ip, $props);

// After
$newsman = new Newsman\Sdk\Client(Newsman\Sdk\Config::fromCredentials($userId, $apiKey));
$lists = $newsman->list()->all();
$id = $newsman->subscriber()->saveSubscribe($listId, $email, $firstname, $lastname, $ip, $props);
```

The same user id and API key work.

## What changes

| `newsman/api`                                         | This SDK                                                       |
|-------------------------------------------------------|----------------------------------------------------------------|
| `$client->subscriber->method()` (a property)          | `$newsman->subscriber()->method()` (a method)                  |
| Any method name is accepted and sent                  | Only operations that exist; a typo fails in your editor        |
| All parameters positional                             | Required ones positional, optional ones in a last array        |
| One exception, `Newsman_Client_Exception`             | A hierarchy; see [Errors](errors.md)                           |
| The user id and the key are part of the URL           | The token is sent in the `Authorization` header                |
| No timeout, no retries                                | Timeouts, safe retries, rate limit handling                    |
| PHP 5.3 and above, a global class                     | PHP 7.4 and above, namespace `Newsman\Sdk`, PSR-4              |

### Optional parameters

Where the API marks a parameter as optional, it moves from its position into the last array,
keyed by its API name:

```php
$newsman->newsletter()->all($listId, ['status' => 5, 'limit' => 5]);   // 5: sent
```

A parameter that is required but may be empty stays positional and is passed as `null`. The
docblock of each method, or `vendor/bin/newsman describe <operation>`, shows which is which.

### Errors

```php
// Before
try {
    $client->subscriber->getByEmail($listId, $email);
} catch (Newsman_Client_Exception $e) {
    // everything
}

// After
try {
    $newsman->subscriber()->getByEmail($listId, $email);
} catch (Newsman\Sdk\Exception\ApiException $e) {
    // NewsMAN answered with an error: $e->getErrorCode()
} catch (Newsman\Sdk\Exception\NewsmanException $e) {
    // no usable answer
}
```

### Check while you migrate

- Of the 60 operations the examples of `newsman/api` use, 54 exist in V2 under the same name.
  The others: `import.csv` (use `import.csvfile` or `import.jsonl`, or the
  [import helper](subscribers.md#many-subscribers-import)) and the five
  `template.mailTemplate*` operations, which V2 does not have under that name
  (`newsman list-methods --names | grep -i template` shows what it has).
- Compare the parameters of each operation you call with `newsman describe <operation>`, and run
  your calls once against a test list: answers may differ in detail from 1.2.
- `setApiUrl()`, `setApiVersion()`, `setOutputFormat()`, `setCallType()` and `setTransport()`
  have no direct equivalents; see [Configuration](configuration.md) for the endpoint and the
  HTTP transport.

Both packages can be installed side by side, so a project can move one call at a time.
