# Getting started

## Requirements

PHP 7.4 or newer with the `curl` and `json` extensions. The SDK has no other dependency.

## Install

```sh
composer require newsman/newsman-sdk-php
```

Until the package is on Packagist, tell Composer where it is first:

```sh
composer config repositories.newsman-sdk-php vcs https://github.com/Newsman/newsman-sdk-php
```

## Credentials

Every call is made for one NewsMAN account. You need its **user id** and an **API key**; both
are in the NewsMAN account under Account > API. Together they form the token the API expects:
the user id, a dash, the API key.

```php
use Newsman\Sdk\Client;
use Newsman\Sdk\Config;

$newsman = Client::create('12345-abcdef0123456789');                              // the token
$newsman = new Client(Config::fromCredentials('12345', 'abcdef0123456789'));      // or the two parts
```

Keep the key out of the code: read it from the environment or from your application's
configuration. The SDK does not print it: it is masked in `var_dump()` and in logs, and on
PHP 8.2 and above in the stack traces of exceptions.

## The first call

```php
$lists = $newsman->list()->all();

foreach ($lists as $list) {
    echo $list['list_id'], ' ', $list['list_name'], ' (', $list['list_type'], ")\n";
}
```

Most operations work on a list, so the list id from this answer is what you pass next. For
example `$newsman->list()->count($listId)` gives the number of subscribers on one.

## How calls look

The API has 212 operations in 17 namespaces; an operation is named `namespace.method`, for
example `subscriber.saveSubscribe`. Each one is a PHP method:

```php
$subscriberId = $newsman->subscriber()->saveSubscribe(
    $listId,
    'john@example.org',
    'John',                 // firstname, may be null
    'Doe',                  // lastname, may be null
    '203.0.113.10',         // the IP address the person subscribed from
    ['city' => 'Cluj']      // properties, may be null
);
```

- **Required parameters** are positional, in the order of the API, with camelCase names
  (`list_id` is `$listId`). A required parameter that may be empty is passed as `null`.
- **Optional parameters** go in one last array, keyed by the API names:

  ```php
  $sent = $newsman->newsletter()->all($listId, ['status' => 5, 'limit' => 5]);   // 5: sent
  ```

- **Answers** are plain PHP arrays and scalars, as NewsMAN returns them. For the answers used
  most there are small read-only classes that give the fields names and types; use them when
  you like, the arrays stay available (`toArray()`, `get('field')`):

  ```php
  use Newsman\Sdk\Model\Newsletter;

  foreach (Newsletter::listFromArray($sent) as $newsletter) {
      echo $newsletter->getSubject(), ': ', $newsletter->getUniqueViews(), ' of ', $newsletter->getTotalSent(), " opened\n";
  }
  ```

  | Class                      | Built from                                                    |
  |----------------------------|---------------------------------------------------------------|
  | `Model\Subscriber`         | `subscriber.getByEmail`, a row of `subscriber.search`          |
  | `Model\SubscriberEvent`    | an entry of `subscriber.history`                               |
  | `Model\MailingList`        | an item of `list.all`                                          |
  | `Model\Newsletter`         | an item of `newsletter.all`, with its figures                  |
  | `Model\ImportStatus`       | `import.status`                                                |
  | `Model\SendResult`         | an item of the answer to a transactional send                  |
  | `Model\TransactionalEvent` | an entry of `transactional.emailHistory` / `accountHistory`    |
  | `Model\SendStatus`         | what became of a send: see [Messages](messages.md)             |

The same call can be made by name, which is handy when the operation comes from configuration:

```php
$subscriber = $newsman->call('subscriber.getByEmail', ['list_id' => $listId, 'email' => 'john@example.org']);
```

## Finding an operation

- Your editor completes `$newsman->` with the namespaces and their methods; each method has the
  API's description, its parameters, its answer and its error codes in the docblock.
- [The reference](../reference/README.md) has one page per namespace.
- On the command line: `vendor/bin/newsman list-methods subscriber` and
  `vendor/bin/newsman describe subscriber.saveSubscribe`.

## When a call fails

Every failure is an exception; see [Errors](errors.md).

```php
use Newsman\Sdk\Exception\ApiException;
use Newsman\Sdk\Exception\NewsmanException;

try {
    $subscriber = $newsman->subscriber()->getByEmail($listId, 'john@example.org');
} catch (ApiException $exception) {
    // NewsMAN answered with an error: $exception->getErrorCode(), $exception->getMessage()
} catch (NewsmanException $exception) {
    // NewsMAN could not be reached, or its answer could not be read
}
```
