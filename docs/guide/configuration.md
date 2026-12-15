# Configuration

`Newsman\Sdk\Config` holds the credentials and the settings of a client. It cannot be changed
after it is built: every `with...()` method returns a new object.

```php
use Newsman\Sdk\Client;
use Newsman\Sdk\Config;

$config = Config::fromCredentials($userId, $apiKey)
    ->withTimeout(15)
    ->withMaxRetries(3)
    ->withUserAgentSuffix('my-app/2.1');

$newsman = new Client($config);
```

| Method                        | Default                        | What it does                                                        |
|-------------------------------|--------------------------------|---------------------------------------------------------------------|
| `withEndpoint($url)`          | `https://api.newsman.app/v2/`  | The API base URL. Must be https (http only for localhost).          |
| `withTimeout($seconds)`       | 30                             | The longest a call may take.                                        |
| `withConnectTimeout($seconds)`| 10                             | The longest the connection may take.                                |
| `withMaxRetries($times)`      | 2                              | How many times a failed call is tried again. 0 switches retries off.|
| `withRetryDelay($seconds)`    | 0.5                            | The wait before the first retry; it doubles after each one.         |
| `withWaitOnRateLimit()`       | off                            | On the account-wide rate limit, wait a minute and try once more.    |
| `withRateLimiter($limiter)`   | none                           | Stay under the rate limits on your side (below).                    |
| `withTextProtection($bool)`   | on                             | Keep text values that look like JSON as text (below).               |
| `withUserAgentSuffix($text)`  | none                           | Adds your application's name to the User-Agent header.              |

## Retries

A call is tried again only when doing so cannot repeat an action:

- an operation that **reads** is retried after a connection failure, a timeout or a server error;
- an operation that **writes** is retried only when the connection was never made (the host
  could not be resolved or reached), so NewsMAN cannot have received it.

An error NewsMAN answers with (a wrong parameter, a missing subscriber) is never retried.

## Rate limits

NewsMAN allows 1000 calls a minute per account, and less for a few operations (`import.*`: 30
an hour together; `segment.all`: 20 a minute; `subscriber.initSubscribe`: 100 an hour;
`remarketing.saveOrders` and `remarketing.saveOrdersFromXML`: 30 a minute together). Past a
limit the call fails with a `RateLimitException`.

For a long-running job, let the SDK pace the calls so the limit is never reached:

```php
use Newsman\Sdk\RateLimit\InMemoryRateLimiter;

$config = Config::fromToken($token)->withRateLimiter(new InMemoryRateLimiter());
```

The limiter counts the calls of this PHP process only. When several processes share the
account, give each a share: `new InMemoryRateLimiter(0.25)` uses a quarter of every limit. For
a limit shared through Redis or a database, implement
`Newsman\Sdk\RateLimit\RateLimiterInterface` (one method, `acquire(string $operation)`).

## Logging

Pass any PSR-3 logger (Monolog, the logger of your framework) as the third argument:

```php
$newsman = new Client($config, null, $logger);
```

A call that succeeds is logged at debug level, a retry at info, an error NewsMAN answers with at
warning, and a call with no usable answer at error; each entry has the operation, the HTTP
method and the duration. The token, the parameters and the answers are never logged.

## HTTP transport

The SDK sends its calls with cURL. To send them another way (a shared HTTP client, a proxy, a
recording for tests) implement `Newsman\Sdk\Http\TransportInterface` and pass it as the second
argument:

```php
$newsman = new Client($config, $transport);
```

The built-in transport takes extra cURL options, for example a proxy:

```php
use Newsman\Sdk\Http\CurlTransport;

$newsman = new Client($config, new CurlTransport([CURLOPT_PROXY => 'http://proxy.internal:3128']));
```

It always verifies the certificate and never follows redirects.

### A PSR-18 client (Guzzle, Symfony HttpClient)

To send the calls through the HTTP client your application already has - so its proxy, its
logging, its profiler and its test doubles apply - wrap it in `Psr18Transport`. The SDK does not
require the PSR packages; they come with the client.

```php
use GuzzleHttp\Client as Guzzle;
use GuzzleHttp\Psr7\HttpFactory;
use Newsman\Sdk\Client;
use Newsman\Sdk\Http\Psr18Transport;

$factory = new HttpFactory();
$guzzle = new Guzzle(['timeout' => 30, 'connect_timeout' => 10]);

$newsman = new Client($config, new Psr18Transport($guzzle, $factory, $factory));
```

With Symfony HttpClient the same object is the client and both factories:

```php
use Newsman\Sdk\Http\Psr18Transport;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\HttpClient\Psr18Client;

$http = new Psr18Client(HttpClient::create(['timeout' => 30, 'max_redirects' => 0]));

$newsman = new Client($config, new Psr18Transport($http, $http, $http));
```

Two settings are yours with a PSR-18 client, because the standard has no word for them:

- **Timeouts.** `withTimeout()` and `withConnectTimeout()` do not reach the client; set them on
  it, as above.
- **Redirects.** NewsMAN never redirects, and a client that follows one may hand the token to
  another host. Guzzle does not follow redirects for PSR-18 calls. Symfony HttpClient does unless
  `max_redirects` is 0.

A write (subscribe, send...) that fails before any answer is repeated only when the SDK can tell
that nothing was sent. It can tell with Guzzle; with other clients such a write is not repeated
and the `TransportException` reaches your code. Reads are repeated either way.

## Several accounts: a client per store

A shop platform often runs several stores, each with its own NewsMAN account. Code that must
work for all of them asks for a `ClientProviderInterface` instead of a `Client`:

```php
use Newsman\Sdk\ClientProviderInterface;
use Newsman\Sdk\Exception\NewsmanException;

final class NewsletterSignup
{
    private ClientProviderInterface $newsman;

    public function __construct(ClientProviderInterface $newsman)
    {
        $this->newsman = $newsman;
    }

    public function subscribe($storeId, int $listId, string $email, string $ip): void
    {
        if (!$this->newsman->isConfigured($storeId)) {
            return;
        }
        try {
            $this->newsman->get($storeId)->subscriber()->saveSubscribe($listId, $email, null, null, $ip, null);
        } catch (NewsmanException $exception) {
            // A NewsMAN outage must not break the page.
        }
    }
}
```

- `get()` gives the client of the current store, `get($store)` the one of another store. What a
  store is (an id, a code, an object) is up to the provider.
- `isConfigured()` tells whether `get()` would give a client, without a call to NewsMAN.
- `get()` throws an `InvalidArgumentException` of the SDK when the store has no account: it is
  a `NewsmanException`, so one `catch` covers it and the API errors.

Every bridge package for a shop platform (Magento 2, OpenCart, PrestaShop, CS-Cart, Shopware,
Sylius) has a provider that reads the settings of the platform, and says in its README how the
platform hands it to your classes. Without a bridge, and in tests, `ArrayClientProvider` holds
clients you built yourself:

```php
use Newsman\Sdk\ArrayClientProvider;
use Newsman\Sdk\Client;
use Newsman\Sdk\Config;

$provider = new ArrayClientProvider(
    new Client(Config::fromToken($defaultToken)),          // the current store, and every store not listed
    ['ro' => new Client(Config::fromToken($romanianToken))]
);

$provider->get('ro')->list()->all();
```

## Text protection

NewsMAN reads a top-level text parameter as JSON when it can: the text `1e3` would be saved as
`1000`, and the text `null` as nothing. So that what you send is what is saved, the SDK wraps
such values before sending. You do not need to do anything; switch it off with
`withTextProtection(false)` only if you rely on the API's own behaviour.
