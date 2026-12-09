<?php

declare(strict_types=1);

// Router of the local web server that CurlTransportTest starts: it says back what it received.

$path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);

if ('/redirect' === $path) {
    header('Location: /echo', true, 302);

    return;
}
if ('/slow' === $path) {
    sleep(1);
}
if (0 === strpos($path, '/error')) {
    http_response_code(400);
}

header('Content-Type: application/json');
header('X-Test-Header: from the server');

echo json_encode([
    'method' => $_SERVER['REQUEST_METHOD'] ?? '',
    'uri' => $_SERVER['REQUEST_URI'] ?? '',
    'authorization' => $_SERVER['HTTP_AUTHORIZATION'] ?? null,
    'content_type' => $_SERVER['CONTENT_TYPE'] ?? ($_SERVER['HTTP_CONTENT_TYPE'] ?? null),
    'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
    'body' => (string) file_get_contents('php://input'),
]);
