# Testing your code

Code that calls NewsMAN should be tested without the network. The package ships a transport
for that: it answers from a queue and records what was sent.

```php
use Newsman\Sdk\Client;
use Newsman\Sdk\Config;
use Newsman\Sdk\Testing\MockTransport;

$transport = new MockTransport();
$newsman = new Client(Config::fromToken('1-test'), $transport);

$transport->queueResult(98765);                         // what the next call returns

$service = new NewsletterSignup($newsman);              // your code
$service->signUp('john@example.org');

$request = $transport->getLastRequest();
self::assertSame('POST', $request->getMethod());
self::assertStringEndsWith('/subscriber/saveSubscribe', $request->getUrl());
self::assertSame('john@example.org', $transport->getLastParams()['email']);
```

| Method                                   | The next call...                                        |
|------------------------------------------|---------------------------------------------------------|
| `queueResult($result)`                   | returns `$result`                                       |
| `queueError($code, $message)`            | throws the exception NewsMAN's error code maps to       |
| `queueTransportFailure($message)`        | throws a `TransportException` (no answer arrived)       |
| `queueResponse($response)`               | gets this exact HTTP response                           |

`getRequests()`, `getLastRequest()` and `getLastParams()` show what your code sent. A call made
with nothing queued throws a `LogicException`, so a test cannot reach the network by accident.

## Failures

```php
$transport->queueError(15, 'Too many requests');        // a RateLimitException
$transport->queueTransportFailure();                    // a timeout
```

By default a read that got no answer (`queueTransportFailure()`) or a server error is retried
twice, and each retry takes one more queued answer. An error NewsMAN answers with - a rate limit
included - is not retried. In tests either queue the answers of the retries too, or switch
retries off:

```php
$newsman = new Client(Config::fromToken('1-test')->withMaxRetries(0), $transport);
```

## A dry run against the real account

`vendor/bin/newsman api <operation> ... --dry-run` prints the request the SDK would send (HTTP
method, URL, body) and sends nothing. It is a quick way to see what a call looks like.
