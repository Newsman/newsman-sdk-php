# Errors

Every failure is an exception that implements `Newsman\Sdk\Exception\NewsmanException`, so one
`catch` can cover them all.

| Exception                    | When                                                                  | What to do                                   |
|------------------------------|-----------------------------------------------------------------------|----------------------------------------------|
| `ApiException`               | NewsMAN answered with an error. Base class of the six below.         | Read `getErrorCode()` and `getMessage()`.    |
| `AuthenticationException`    | The token is malformed, the key is wrong, or the user does not exist. | Check the credentials. Do not retry.         |
| `AccessDeniedException`      | The key is valid but may not call this method.                        | Use a key with the right permissions.        |
| `RateLimitException`         | A rate limit was reached.                                             | Wait and retry; see below.                   |
| `MissingParameterException`  | A required parameter was not sent (`getParameter()`).                 | Fix the call.                                |
| `UnknownOperationException`  | NewsMAN does not know the operation.                                  | Check the name; update the SDK.              |
| `ServerException`            | NewsMAN failed (an internal error).                                   | Retry later.                                 |
| `TransportException`         | No answer arrived: DNS, connection, TLS or timeout.                   | Retry later. The call may have gone through. |
| `InvalidResponseException`   | The answer is not one the API documents.                              | Retry later; report it if it persists.       |
| `InvalidArgumentException`   | The SDK refused a value before sending anything.                      | Fix the call.                                |
| `OAuthException`             | The OAuth flow failed; see [OAuth](oauth.md).                         | Read `getError()`.                           |
| `ImportInterruptedException` | A subscriber import in several calls stopped part-way; see [Subscribers](subscribers.md). | Keep `getImportIds()`; resend the rest only. |

```php
use Newsman\Sdk\Exception\ApiException;
use Newsman\Sdk\Exception\NewsmanException;
use Newsman\Sdk\Exception\RateLimitException;

try {
    $newsman->subscriber()->saveSubscribe($listId, $email, $firstname, $lastname, $ip, null);
} catch (RateLimitException $exception) {
    // try again in a minute
} catch (ApiException $exception) {
    $logger->warning('NewsMAN refused the subscription', [
        'code' => $exception->getErrorCode(),         // NewsMAN's error code
        'operation' => $exception->getOperation(),    // "subscriber.saveSubscribe"
        'message' => $exception->getMessage(),
    ]);
} catch (NewsmanException $exception) {
    // NewsMAN could not be reached: queue the subscription and try later
}
```

## Error codes

NewsMAN answers every error with HTTP status 400 and a code of its own, so branch on the
exception class or on `getErrorCode()`, not on the HTTP status. The codes of an operation are
listed in its docblock, in [the reference](../reference/README.md) and by
`newsman describe <operation>`.

The same number can mean different things in different operations (403, 404 and 501 are used
both for general errors and for method-specific ones). The SDK tells them apart for you: a
general error becomes one of the specific exceptions above, anything else stays an
`ApiException`.

## Rate limits

NewsMAN answers a call past a limit with error code 15. The SDK does not repeat such a call by
itself: either catch the `RateLimitException` and try later, or let the SDK wait for the account
limit to clear with `Config::withWaitOnRateLimit()` (it waits about a minute, once), or stay
under the limits with a rate limiter - both are in [Configuration](configuration.md).

`RateLimitException::isMethodLimit()` is true when the limit of one method was reached (for
example `import.*`), false for the limit of the whole account. `isClientSide()` is true when the
SDK's own rate limiter refused the call because the wait would have been too long; nothing was
sent in that case.

## Never break the page

A subscription form, a checkout or an account page must keep working when NewsMAN does not
answer. Catch `NewsmanException` around calls made while a page is rendered, log, and carry on.
For anything that can wait, call NewsMAN from a queue or a scheduled job.
