<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

// Local, untracked settings for the live tests: NEWSMAN_API_TOKEN=<user_id>-<api_key>
$envFile = dirname(__DIR__) . '/.env.local';
if (is_file($envFile) && is_readable($envFile)) {
    foreach ((array) file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim((string) $line);
        if ('' === $line || '#' === $line[0] || false === strpos($line, '=')) {
            continue;
        }
        [$name, $value] = explode('=', $line, 2);
        $name = trim($name);
        if ('' !== $name && false === getenv($name)) {
            putenv($name . '=' . trim($value));
        }
    }
}
