# OAuth: connecting a customer's account

When your application works with the NewsMAN accounts of your customers, do not ask them to
copy an API key. Send them to NewsMAN, where they approve your application and choose the
lists it may use; your application then receives a key for their account.

You need a **client id** (and usually a **client secret**) for your application; NewsMAN issues
them on request, together with the callback URL you register.

```php
use Newsman\Sdk\Client;
use Newsman\Sdk\Exception\OAuthException;
use Newsman\Sdk\OAuth\OAuthClient;

$oauth = new OAuthClient('my-app', $clientSecret, 'https://my-app.example/newsman/callback');
```

## 1. Send the customer to NewsMAN

```php
$state = OAuthClient::generateState();
$_SESSION['newsman_oauth_state'] = $state;

header('Location: ' . $oauth->getAuthorizationUrl($state));
exit;
```

## 2. The callback

```php
try {
    $code = $oauth->getCodeFromCallback($_GET, $_SESSION['newsman_oauth_state'] ?? '');
    $token = $oauth->exchangeCode($code);
} catch (OAuthException $exception) {
    if ($exception->isDeclinedByUser()) {
        // the customer pressed "decline": not an error
    }
    // otherwise $exception->getError() says what went wrong
    exit;
}

// Store these for the customer:
$token->getUserId();
$token->getAccessToken();       // the API key
$token->getApiEndpoint();
$token->getLists();             // the ids of the lists the key may use

$newsman = new Client($token->toConfig());
```

- `getCodeFromCallback()` checks that the callback belongs to the request you started (the
  `state`); never skip it.
- Exchange the code as soon as it arrives.
- The key does not expire. It stops working when the customer deletes it in their account or
  your application revokes it.

## 3. When the customer disconnects

```php
$oauth->revoke($accessToken);
```

`revoke()` returns false when the key was already revoked, which is fine.
