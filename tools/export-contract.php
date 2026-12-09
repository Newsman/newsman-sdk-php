<?php

/**
 * Writes what this SDK does, as data, for the SDKs in other languages to be checked against.
 *
 *     php tools/export-contract.php > contract.json
 *
 * The file holds, for every operation: the request this SDK sends for the example parameters
 * of the API description, the effect of the operation, its rate limit and how it pages. And a
 * list of hand-picked requests (text protection, nulls, long queries, characters that need
 * encoding), of error envelopes with the exception each one becomes, and of tracking scripts
 * with the steps that build them.
 *
 * Nothing leaves the machine: the calls go to the mock transport.
 */

declare(strict_types=1);

use Newsman\Sdk\Client;
use Newsman\Sdk\Config;
use Newsman\Sdk\Exception\ApiException;
use Newsman\Sdk\Operations;
use Newsman\Sdk\Pagination\Paging;
use Newsman\Sdk\Testing\MockTransport;

require dirname(__DIR__) . '/vendor/autoload.php';

/**
 * @param array<string, mixed> $params
 *
 * @return array<string, mixed>
 */
function requestOf(string $operation, array $params, bool $csv = false, bool $textProtection = true): array
{
    $transport = new MockTransport();
    $transport->queueResult(true);
    $config = (new Config('1-contract'))->withTextProtection($textProtection);
    $client = new Client($config, $transport);
    try {
        $csv ? $client->callCsv($operation, $params) : $client->call($operation, $params);
    } catch (\Throwable $exception) {
        // A CSV call answered with JSON throws after the request was recorded.
    }
    $request = $transport->getLastRequest();
    if (null === $request) {
        throw new \RuntimeException('No request for ' . $operation);
    }

    return [
        'operation' => $operation,
        'params' => [] === $params ? new \stdClass() : $params,
        'csv' => $csv,
        'text_protection' => $textProtection,
        'method' => $request->getMethod(),
        'url' => $request->getUrl(),
        'body' => 'GET' === $request->getMethod() ? null : $request->getBody(),
        'accept' => $request->getHeader('Accept'),
        'content_type' => $request->getHeader('Content-Type'),
    ];
}

$operations = [];
foreach (Operations::ids() as $id) {
    $described = Operations::describe($id);
    $params = [];
    $position = 0;
    foreach (($described['params'] ?? []) as $name => $param) {
        $params[$name] = array_key_exists('example', $param) ? $param['example'] : 'value-' . $position;
        ++$position;
    }
    $limit = Operations::rateLimit($id);
    $operations[$id] = [
        'http' => Operations::httpMethod($id),
        'risk' => Operations::risk($id),
        'required' => Operations::requiredParams($id),
        'types' => [] === Operations::paramTypes($id) ? new \stdClass() : Operations::paramTypes($id),
        'rate_limit' => $limit,
        'paging' => Paging::describe($id),
        'csv' => (bool) ($described['csv'] ?? false),
        'request' => requestOf($id, $params),
    ];
}

$long = str_repeat('k', 5000);
$requests = [
    requestOf('list.all', []),
    requestOf('list.count', ['list_id' => 1000]),
    requestOf('list.count', ['list_id' => '1000']),
    requestOf('future.newThing', []),
    requestOf('future.newThing', ['a' => 1, 'b' => null, 'c' => ['x' => 'y']]),
    requestOf('list.count', ['list_id' => 12, 'a' => null, 'b' => true, 'c' => false, 'd' => 1.5, 'e' => "it's (a) *!"]),
    requestOf('subscriber.getByEmail', ['list_id' => 1, 'email' => ['a@b.ro', 'c@d.ro']]),
    requestOf('subscriber.getByEmail', ['list_id' => 1, 'email' => 'ana+tag@newsman.dev']),
    requestOf('subscriber.search', ['list_id' => 1, 'keywords' => $long, 'status' => 'subscribed', 'since' => null, 'start' => null, 'limit' => null]),
    requestOf('subscriber.search', ['list_id' => 1, 'keywords' => '123', 'status' => 'subscribed', 'since' => null, 'start' => 0, 'limit' => 10]),
    requestOf('subscriber.search', ['list_id' => 1, 'keywords' => 'șțăîâ ĂÎÂȘȚ 日本 ~-._ a/b?c=d&e', 'status' => 'subscribed', 'since' => null, 'start' => 0, 'limit' => 10]),
    requestOf('newsletter.all', ['list_id' => 1], true),
];
foreach (['1e3', '123', 'null', 'true', 'false', '"quoted"', ' 12 ', '[1]', '{"a":1}', 'Popescu', "O'Neil", '1e', 'nul', '12 13', 'a"b', '{a}', '', '0', '-0', '1.50', 'ăâî', "line\nbreak"] as $text) {
    $requests[] = requestOf('subscriber.saveSubscribe', [
        'list_id' => 1, 'email' => 'a@newsman.dev', 'firstname' => $text, 'lastname' => null, 'ip' => '0.0.0.0', 'props' => null,
    ]);
    $requests[] = requestOf('subscriber.search', ['list_id' => 1, 'keywords' => $text, 'status' => 'subscribed', 'since' => null, 'start' => null, 'limit' => null]);
}
$requests[] = requestOf('subscriber.saveSubscribe', ['list_id' => 1, 'email' => 'a@newsman.dev', 'firstname' => '1e3', 'lastname' => 'null', 'ip' => '10', 'props' => ['code' => '1e3']], false, false);
$requests[] = requestOf('subscriber.saveSubscribe', ['list_id' => '1234', 'email' => 'a@newsman.dev', 'firstname' => null, 'lastname' => null, 'ip' => '10', 'props' => ['code' => '1e3', 'n' => 'null'], 'extra_id' => '123']);
$requests[] = requestOf('subscriber.updateProp', ['subscriber_id' => 1, 'prop_name' => 'phone', 'prop_value' => '0712345678']);
$requests[] = requestOf('subscriber.updateProp', ['subscriber_id' => 1, 'prop_name' => 'code', 'prop_value' => '0712345678']);
$requests[] = requestOf('subscriber.updateProp', ['subscriber_id' => 1, 'prop_name' => 'ip', 'prop_value' => '10']);
$requests[] = requestOf('sms.sendone', ['list_id' => 1, 'text' => '123', 'to' => '40712345678']);

$errors = [];
foreach ([
    [15, 'Api usage limit exceeded. Max 1000 calls / 60 seconds allowed.'],
    [15, 'Api usage limit exceeded. For method segment.all max 20 calls / minute are allowed.'],
    [21, 'Invalid Authorization header'],
    [403, 'Invalid API Key'],
    [403, 'invalid api key'],
    [403, 'API method list.all not allowed for this key'],
    [403, 'No headers provided in csv data'],
    [404, 'Unknown namespace'],
    [404, 'Unknown method'],
    [404, 'No email header provided in csv data'],
    [405, 'Output format not allowed'],
    [407, 'Missing required param list_id'],
    [407, 'Something else'],
    [500, 'Internal ERROR'],
    [501, 'No such user found'],
    [501, 'Subject key present in props but value is empty'],
    [122, 'Invalid IP received acme'],
    [17005, 'attachments entries must have name, content and content_type'],
] as [$code, $message]) {
    $exception = ApiException::fromEnvelope($message, $code, 'list.count');
    $class = substr((string) strrchr(get_class($exception), '\\'), 1);
    $errors[] = ['code' => $code, 'message' => $message, 'class' => $class];
}

// The tracking script: the steps that build it, as data, and what it renders.
$trackingId = '12345-1234-000000000000000000000000-0123456789abcdef0123456789abcdef';
$tracking = [];
foreach ([
    [],
    [['nonce', 'abc"\'<&>'], ['currency', 'RON']],
    [['withoutPageview'], ['identify', 'john@example.org', 'John', "O'Neil </script><script>alert(1)</script>"]],
    [['scriptHost', 'https://t.shop.example/nzm/'], ['config', 'no_tracking', 1], ['config', 'js_prefix', 'https://t.shop.example']],
    [['currency', 'EUR'], ['viewProduct', ['id' => 'S-003', 'name' => 'Geacă "Elkton" & Șoșoni', 'category' => 'Jackets/Men', 'price' => '249.50']]],
    [['viewList', [['id' => 1, 'name' => 'A', 'category' => 'C', 'list' => 'Search', 'position' => 1], ['id' => '2', 'name' => "B\u{2028}line", 'category' => 'C']]]],
    [['addToCart', ['id' => 7, 'name' => 'Cană', 'price' => 12.5, 'quantity' => 2]], ['removeFromCart', ['id' => 8, 'quantity' => 1]]],
    [['identify', 'ana@example.org'], ['purchase', ['id' => '1042', 'revenue' => '89.97', 'shipping' => '15', 'tax' => 0], [['id' => 23, 'name' => 'X', 'category' => 'Y', 'price' => '24.99', 'quantity' => 3]]]],
    [['track', 'wishlist_add', ['product' => 'S-003', 'nested' => ['a' => true, 'b' => null]]], ['run', 'set', 'page', '/căutare?q=a&b=<c>'], ['run', 'send', 'event', 'UX', 'click', 'back\\slash "quote"']],
] as $steps) {
    $script = new \Newsman\Sdk\Remarketing\TrackingScript($trackingId);
    foreach ($steps as $step) {
        $method = array_shift($step);
        $script->{$method}(...$step);
    }
    $tracking[] = ['id' => $trackingId, 'steps' => $steps, 'js' => $script->renderJs(), 'html' => $script->render()];
}

echo json_encode([
    'from' => 'newsman-sdk-php ' . \Newsman\Sdk\Version::VERSION,
    'max_query_string_length' => Client::MAX_QUERY_STRING_LENGTH,
    'operations' => $operations,
    'requests' => $requests,
    'errors' => $errors,
    'tracking' => $tracking,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR), "\n";
