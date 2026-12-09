# Messages: transactional email, SMS, WhatsApp

These operations deliver messages to real people. Test with addresses and numbers of your own.

## Transactional email

A transactional email (order confirmation, password reset) is sent through the SMTP account of
a list.

```php
use Newsman\Sdk\Message\Email;
use Newsman\Sdk\Message\TransactionalMailer;

$email = Email::create()
    ->from('shop@example.org', 'My Shop')
    ->to('john@example.org', 'John', ['order' => '1042'])       // values for this recipient
    ->subject('Your order {{order}}')
    ->html('<p>Thank you for order {{order}}.</p>')
    ->text('Thank you for order {{order}}.')
    ->templateEngine('handlebars')
    ->replyTo('support@example.org', 'Support');

$mailer = new TransactionalMailer($newsman, $listId);

foreach ($mailer->send($email) as $result) {
    if (!$result->isQueued()) {
        // $result->getEmail() was refused: $result->getReason()
    }
    // $result->getSendId() identifies the send in the history and in webhook events
}
```

- Each recipient added with `to()` gets their own copy.
- `params()` sets values shared by all recipients; the third argument of `to()` sets values for
  one recipient.
- A template stored in NewsMAN replaces the body: `->template($templateId)`, or
  `->htmlTemplate($id)` and `->textTemplate($id)`.
- Subject, names and header values must be single lines; the builder refuses anything else.
- `->bcc('archive@example.org')` adds addresses that get a hidden copy.
- `->cc('boss@example.org', 'The Boss')` adds a person in Cc (at most 50). Every copy shows them
  in its Cc header, and each copy goes to them too: with two recipients they get two copies.
  For a message written for an ordinary mail server, `->toAndCc($to, $cc)` (each a list of
  `[address, name]`) makes a real Cc when there is one recipient and adds the people in Cc as
  recipients when there are several, so that nobody gets the message twice.

### Which SMTP account sends

NewsMAN picks the SMTP account from the sender address of the list. When it finds none, the API
answers error 17003 "Could not find the SMTP account"; name the account then. Its id is shown
with the SMTP settings of the NewsMAN account (API settings, ID):

```php
$mailer = new TransactionalMailer($newsman, $listId, 'my_smtp_account_id');
```

### "queued" is not "sent"

The answer to a send says only that NewsMAN took the message. What happened next is in the
history, and in the webhook events of the list. A sender address on a domain the SMTP account
may not use is the usual surprise: the answer is "queued", nothing is delivered, and the history
has a "reject" entry with the reason `notallowed_from_domain example.org`. Send from a domain
that is set up for the SMTP account in NewsMAN.

```php
$history = $newsman->transactional()->emailHistory($listId, 'john@example.org', [
    'account_id' => 'my_smtp_account_id',
]);
// [['action' => 'send', 'timestamp' => 1788111915, 'data' => ['email' => ..., 'send_id' => ..., 'meta' => ['subject' => ...]]], ...]
// actions: send, view, bounce, reject
```

`accountHistory()` gives the same for the whole account. Both take `count` between 50 and 10000
(50 when left out); `$newsman->paginate('transactional.accountHistory', [...])` reads all of it.
`Model\TransactionalEvent::listFromArray($history)` gives the entries names and types.

### What became of a send

The mailer reads the history for you and answers for one message and one recipient:

```php
foreach ($mailer->send($email) as $result) {
    if ($result->isQueued()) {
        $sendIds[$result->getEmail()] = $result->getSendId();   // keep them, for example with the order
    }
}

// a little later (NewsMAN writes the history about a second after the send)
$status = $mailer->status($sendId, 'john@example.org');

$status->getState();     // "pending", "sent", "viewed", "clicked", "bounced" or "rejected"
$status->isFailed();     // rejected by NewsMAN, or given back by the recipient's mail server
$status->getReason();    // why: "notallowed_from_domain example.org", "smtp; 550 5.1.1 ..."
$status->getEvents();    // the history entries of this message, newest first
```

| State      | Meaning                                                                          |
|------------|----------------------------------------------------------------------------------|
| `pending`  | The history has nothing about the message. Right after a send: ask again. Still nothing after a minute: the message did not go out. |
| `sent`     | NewsMAN handed it to the recipient's mail server.                                |
| `viewed`   | The recipient opened it.                                                         |
| `clicked`  | The recipient clicked a link.                                                    |
| `bounced`  | The recipient's mail server gave it back.                                        |
| `rejected` | NewsMAN did not send it.                                                         |

- The state is the furthest point reached; `isSent()` and `isViewed()` stay true after it.
- `$mailer->statusOf($result)` does the same from a `SendResult`.
- Each call reads the history of that recipient (one request, more when the address has a long
  history since the send). To follow many messages, take the events from a
  [webhook](webhooks.md) instead.
- NewsMAN records a rejected message without its send id. The mailer recognises it by the
  recipient and the moment of the send (NewsMAN's send ids carry their time), so two messages
  to one address within half a minute, both rejected, are not told apart.

### Templates stored in NewsMAN

A template lives in the SMTP account under an id you choose, one for HTML and one for text.

```php
$smtp = ['account_id' => 'my_smtp_account_id'];   // leave out when the list leads to the account
$t = $newsman->transactional();

$t->templateSave($listId, 'order_html', 'html', '<p>Hello {{name}}, order {{order}}</p>', $smtp);
$t->templateSave($listId, 'order_text', 'text', 'Hello {{name}}, order {{order}}', $smtp);

$t->templateRender($listId, 'order_html', 'handlebars', ['name' => 'Ana', 'order' => '1042'], $smtp);
// ['content' => '<p>Hello Ana, order 1042</p>', 'engine' => 'handlebars', 'type' => 'html', 'props' => null]

$email = Email::create()
    ->from('shop@example.org', 'My Shop')
    ->to('ana@example.org', 'Ana', ['name' => 'Ana'])
    ->subject('Your order')
    ->htmlTemplate('order_html')
    ->textTemplate('order_text')
    ->templateEngine('handlebars')
    ->params(['order' => '1042']);
$mailer->send($email);

$t->templateAll($listId, $smtp);                  // ['order_html' => ['content' => ..., 'type' => 'html', ...], ...]
$t->templateDelete($listId, 'order_html', $smtp);
```

Handlebars escapes HTML in the values it fills in. A send that names a template the account
does not have is refused (error 17005, "No template found").

### See what would be sent

Nothing in the API is a sandbox: a send is a send. To look at a message before it goes, read it
from the builder, or send it into the mock transport, which records the request and reaches no
network:

```php
use Newsman\Sdk\Client;
use Newsman\Sdk\Config;
use Newsman\Sdk\Message\TransactionalMailer;
use Newsman\Sdk\Testing\MockTransport;

$email->toMessage();       // sender, subject, bodies, headers, attachments
$email->toRecipients();    // one entry per recipient, with their own values

$transport = new MockTransport();
$transport->queueResult([['email' => 'john@example.org', 'send_id' => 'test-1', 'status' => 'queued']]);

$mailer = new TransactionalMailer(new Client(Config::fromToken('1-test'), $transport), $listId);
$mailer->send($email);

$request = $transport->getLastRequest();
echo $request->getMethod(), ' ', $request->getUrl(), "\n";
echo json_encode($transport->getLastParams(), JSON_PRETTY_PRINT), "\n";
```

The queued answer above is the shape NewsMAN gives back: one item per recipient with `email`,
`send_id` and `status` ("queued", or a refusal with a `reason`).

### Attachments and images inside the body

```php
$email->attachFile('/path/invoice-1042.pdf', 'invoice.pdf', 'application/pdf');
$email->attach('notes.txt', $content, 'text/plain');

// An image shown inside the HTML: give it an id and refer to it as "cid:" and the id.
$email->embedImage('logo', file_get_contents('/path/logo.png'), 'image/png')
    ->html('<p><img src="cid:logo" alt="My Shop"></p>');
```

You hand over the raw bytes; the builder encodes them. In the request an attachment is
`{name, content_type, content}` and an image `{name, cid, content_type, content}`, with
`content` in base64, and the headers are a list of `{name, value}`: the API refuses other
shapes by name. Give the image a file name with an extension as the fourth argument when
recipients may save it (`embedImage('logo', $bytes, 'image/png', 'logo.png')`).

If you already build MIME messages (Symfony Mailer, Laravel), `sendRaw()` hands your message
over unchanged, attachments included. Its recipients are plain addresses:

```php
$mailer->sendRaw($mimeMessage, ['john@example.org']);
```

For Laravel, Symfony, Shopware and Sylius there are mailer transports that do this for you: see
[`bridges/`](../../bridges/README.md).

## SMS

```php
$result = $newsman->sms()->sendone($smsListId, 'Your code is 1234', '40723123456');
// ['send_id' => '...', 'status' => 'queued']
```

The list must be an SMS list (`list_type` is `sms` in `list()->all()`). Write the number with
the country code and without "+" (`40723123456`).

## WhatsApp

```php
$newsman->whatsapp()->sendTemplate($listId, '40723123456', 'order_shipped', [
    'template_language' => 'en',
    'body_params' => ['John', '1042'],
]);

$newsman->whatsapp()->sendMessage($listId, '40723123456', ['body' => 'Thank you!']);
```

A template must be approved by Meta before it can be sent. A free text message is delivered
only inside the conversation window WhatsApp allows after the person wrote to you.
