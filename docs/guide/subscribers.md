# Subscribers

All examples assume `$newsman` is a `Newsman\Sdk\Client` and `$listId` is the id of an email
list (`$newsman->list()->all()`).

## Subscribe

```php
$subscriberId = $newsman->subscriber()->saveSubscribe(
    $listId,
    'john@example.org',
    'John',                         // firstname, or null
    'Doe',                          // lastname, or null
    $ip,                            // the address the person subscribed from
    ['city' => 'Cluj', 'tag_vip' => '1']
);
```

- The person is subscribed at once, with no confirmation email. An address that unsubscribed
  before is subscribed again, so call it only when the person asked for it.
- `props` are the custom properties of the subscriber; a key that starts with `tag_` sets a tag.
- The IP address is part of the proof of consent. NewsMAN refuses an empty value and
  `127.0.0.1`; when you really do not have one, send `0.0.0.0`.

### With a confirmation email (double opt-in)

```php
$newsman->subscriber()->initSubscribe(
    $listId,
    'john@example.org',
    'John',
    'Doe',
    $ip,
    null,                               // props
    ['form_id' => $formId]              // options, or null
);
```

NewsMAN sends the confirmation email; the person is subscribed after the click. `options` may
hold `form_id` (the NewsMAN form whose confirmation email and settings are used), `template_id`,
`segments` and `check_already_subscribed`. Leave `form_id` out when you have none: an unknown
form id is refused. At most 100 calls an hour.

## Unsubscribe

```php
$newsman->subscriber()->saveUnsubscribe($listId, 'john@example.org', $ip);
```

## Look up

```php
use Newsman\Sdk\Exception\ApiException;
use Newsman\Sdk\Model\Subscriber;

try {
    $subscriber = Subscriber::fromArray($newsman->subscriber()->getByEmail($listId, 'john@example.org'));

    $subscriber->getId();
    $subscriber->getStatus();            // "subscribed", "unsubscribed"...
    $subscriber->isSubscribed();
    $subscriber->getProp('city');
} catch (ApiException $exception) {
    // code 121: there is no such subscriber on the list
}
```

`Subscriber` is an optional, typed view of the answer; the plain array is what the API method
returns, and `$subscriber->toArray()` gives it back.

## Properties, tags, segments

```php
$newsman->subscriber()->updateProp($subscriberId, 'city', 'Iasi');
$newsman->subscriber()->addTag($subscriberId, 'vip');
$newsman->subscriber()->addToSegment($subscriberId, $segmentId);

$segments = $newsman->segment()->all($listId);          // at most 20 calls a minute
```

## Many subscribers: import

Never loop over `saveSubscribe()` for more than a handful of people: use an import. NewsMAN
does the work in the background, and the SDK cuts the data into calls that stay under the API's
limits (100000 lines and 20 MB per call; 30 import calls an hour).

```php
use Newsman\Sdk\Helper\SubscriberImporter;

$rows = [
    ['email' => 'john@example.org', 'firstname' => 'John', 'city' => 'Cluj'],
    ['email' => 'ana@example.org', 'firstname' => 'Ana', 'city' => 'Iasi'],
];

$importer = new SubscriberImporter($newsman);
$importIds = $importer->import($listId, $rows, [$segmentId]);     // the segments are optional

$statuses = $importer->waitUntilDone($importIds);                 // optional: wait for NewsMAN
```

`$rows` can be any iterable, so a generator that reads a database cursor or a file keeps the
memory flat. `email` is required; `firstname`, `lastname` and `ip` are the usual others; any
other key is saved as a property.

A large import goes out in several calls. When something fails after the first ones went
through (a row without an email, a rate limit, the source of the rows), `import()` throws an
`ImportInterruptedException`: `getImportIds()` are the imports NewsMAN already runs,
`getSubscribersSent()` says how many rows from the start they cover, and `getPrevious()` is what
went wrong. Send again only the rows after those. A failure before anything was sent comes as
the plain exception.

From the command line: `vendor/bin/newsman import 1000 subscribers.csv --wait`.

## Reading many subscribers

Paged operations differ in how they page. `paginate()` hides that and yields one item at a time:

```php
$params = ['list_id' => $listId, 'keywords' => 'example.org', 'status' => 'subscribed', 'since' => null];

foreach ($newsman->paginate('subscriber.search', $params) as $subscriber) {
    // ...
}
```

`keywords` may be empty (every address), and `since` may be null. A row has `abonat_id` (the
subscriber id), `email`, `firstname`, `lastname`, `subscription_status` and `subscription_date`.

The API has no "every status" value: `status` is required and takes one of `subscribed`,
`unsubscribed`, `bounced`, `inactivated`. To read a whole list, ask once per status:

```php
$byEmail = [];

foreach (['subscribed', 'unsubscribed', 'bounced', 'inactivated'] as $status) {
    $params = ['list_id' => $listId, 'keywords' => '', 'status' => $status, 'since' => null];

    foreach ($newsman->paginate('subscriber.search', $params) as $row) {
        $email = is_array($row['email']) ? reset($row['email']) : $row['email'];
        $byEmail[$email] = $row;
    }
}
```

What the API does here is worth knowing:

- A status it does not know is read as `subscribed`, without an error. Check the spelling.
- `spam` returned the same rows as `unsubscribed`.
- A few inactive addresses also come back under `unsubscribed`, so the same address can arrive
  twice across statuses: key the rows by address, as above.
- A subscriber that has two records on the list comes back as one row whose values are lists
  (`"email": ["a@b.c", "a@b.c"]`). It is rare; the `is_array()` above is for it.
- `list.count` is a little behind the number of rows with the status `subscribed`.

For a full copy of a large list an export is the better tool: see below.

## Exports

The `download.*` operations return a link to a CSV file that NewsMAN builds when the link is
opened. The link works for one hour and only from the IP address that asked for it.

```php
use Newsman\Sdk\Helper\CsvDownloader;

$url = $newsman->download()->unsubscribed($listId);

$downloader = new CsvDownloader();
foreach ($downloader->rows($url) as $row) {           // one row at a time, keyed by the column names
    // $row['email'] ...
}

$downloader->save($url, '/tmp/unsubscribed.csv');     // or keep the file
```
