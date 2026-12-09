# Webhooks

NewsMAN can call a URL of yours when something happens on a list: a subscription, an
unsubscribe, a bounce, a spam complaint. That is how your own database stays in step.

## Setting the URL

In the NewsMAN account (list settings), or through the API:

```php
use Newsman\Sdk\Webhook\WebhookEvent;

$newsman->webhook()->setListWebhook(
    $listId,
    'https://example.org/newsman/webhook/' . $secret,
    [WebhookEvent::TYPE_SUBSCRIBE, WebhookEvent::TYPE_UNSUBSCRIBE, WebhookEvent::TYPE_BOUNCE, WebhookEvent::TYPE_SPAM]
);
```

A list has one webhook: setting it replaces the one it had.

NewsMAN does not sign these calls, so put a long random
secret in the URL and check it before you trust what arrives. You can also let only NewsMAN's own
addresses reach that URL, in your web server or firewall: ask NewsMAN for the IP addresses its
webhooks come from.

## Receiving the events

NewsMAN sends a form POST with one field, `newsman_events`, that holds a JSON list of events.
Each event has a `type` and its fields under `data`:

```json
[
    {"type": "subscribe", "data": {"email": "john@example.org"}},
    {"type": "unsub", "data": {"email": "mary@example.org"}},
    {"type": "bounce", "data": {"email": "old@example.org", "hard_bounce": true}}
]
```

A complete endpoint in plain PHP, registered as `https://example.org/newsman-webhook.php?key=...`
(in a framework the secret is usually a part of the route instead):

```php
use Newsman\Sdk\Webhook\WebhookParser;

$expectedSecret = getenv('NEWSMAN_WEBHOOK_SECRET');
$secretFromTheUrl = $_GET['key'] ?? '';

if (!WebhookParser::isSecretValid($expectedSecret, $secretFromTheUrl)) {
    http_response_code(404);
    exit;
}

foreach (WebhookParser::fromPost($_POST) as $event) {
    if ($event->shouldStopSending()) {
        // an unsubscribe, a spam complaint or a hard bounce: stop writing to $event->getEmail()
    } elseif ($event->isSubscribe()) {
        // mark $event->getEmail() as subscribed
    }
}

http_response_code(200);
```

| Method                  | Meaning                                                              |
|-------------------------|----------------------------------------------------------------------|
| `getType()`             | The type as NewsMAN names it: `subscribe`, `subscribe_confirm`, `unsub`, `bounce`, `spam`, `import`, `view`, `click`... (the `WebhookEvent::TYPE_*` constants hold these names) |
| `getEmail()`            | The address the event is about; empty when it carries none           |
| `isSubscribe()`         | A direct subscription or a confirmed one                             |
| `isUnsubscribe()`       | The person unsubscribed                                              |
| `isHardBounce()`        | A bounce that will not go away                                       |
| `shouldStopSending()`   | Unsubscribe, spam complaint or hard bounce                           |
| `getSendId()`           | On transactional mail: the id `SendResult::getSendId()` returned     |
| `getTimestamp()`, `getDate()` | When it happened: seconds since 1970, and the same as a `DateTimeImmutable` in UTC |
| `getNewsletterId()`     | On view, click and newsletter_status: the id of the newsletter       |
| `getSubscriberId()`     | On view and click: the id of the subscriber                          |
| `getSubject()`          | The subject of the newsletter, or of the transactional message       |
| `getLink()`             | On click: the link that was clicked                                  |
| `getViewOnlineUrl()`    | On view and click: the newsletter's "view online" page               |
| `getFirstname()`, `getLastname()` | The name of the subscriber, on view and click              |
| `getNewsletterStatus()` | On newsletter_status: the new status, a number (5 is sent)           |
| `get($name)`, `getData()` | Any other field of the event                                       |

The payloads are not part of the published API reference. The methods above cover the fields
NewsMAN's own plugins read, and the view, click and newsletter_status events as NewsMAN
describes them:

```json
[
    {
        "type": "view",
        "timestamp": 1765195320,
        "data": {
            "newsletter_id": 512345,
            "subject": "Winter sale",
            "view_online_url": "https://<short link domain>/aB3xY",
            "subscriber_id": 98765432,
            "email": "ana@example.org",
            "firstname": "Ana",
            "lastname": "Popescu"
        }
    },
    {
        "type": "click",
        "timestamp": 1765195377,
        "data": {
            "newsletter_id": 512345,
            "subject": "Winter sale",
            "view_online_url": "https://<short link domain>/aB3xY",
            "subscriber_id": 98765432,
            "email": "ana@example.org",
            "firstname": "Ana",
            "lastname": "Popescu",
            "link": "https://shop.example.org/promo?utm_source=newsman"
        }
    },
    { "type": "newsletter_status", "timestamp": 1765190400, "data": { "newsletter_id": 512345, "status": 5 } }
]
```

The status of a newsletter is the number `newsletter.all` gives (5 is sent). NewsMAN does not
send `whatsapp` events for now, though the event can be chosen. For anything else read the raw
data with `getData()` and log a few real events before you build on them.

An event without the field a method reads gives an empty value, not an error: `getEmail()` is
`''` for an event that carries no address, and `getTimestamp()`, `getDate()` and
`getNewsletterStatus()` give `null`. `fromPost()` throws an `InvalidArgumentException` only
when `newsman_events` is not a list of events at all.

Answer quickly with a 2xx status and do slow work in a queue.

## Trying the endpoint

Post the same form NewsMAN would, with events of your own:

```
curl 'https://example.org/newsman-webhook.php?key=SECRET' \
  --data-urlencode 'newsman_events=[{"type":"unsub","data":{"email":"mary@example.org"}}]'
```

The Laravel package and the Symfony bundle have this endpoint ready-made: see
[`bridges/`](../../bridges/README.md).
