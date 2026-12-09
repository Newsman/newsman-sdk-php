<?php

/**
 * Compares the live NewsMAN OpenAPI spec with the snapshot in resources/openapi/.
 *
 *     php tools/spec-update.php            reports the differences, exits 1 when there are any
 *     php tools/spec-update.php --write    also replaces the snapshot; run "composer generate" after
 */

declare(strict_types=1);

const SPEC_URL = 'https://api.newsman.app/docs/spec/en';

$root = dirname(__DIR__);
$snapshotFile = $root . '/resources/openapi/newsman-v2.en.json';
$write = in_array('--write', $argv, true);

$handle = curl_init(SPEC_URL);
if (false === $handle) {
    fwrite(STDERR, "cURL could not be started.\n");
    exit(2);
}
curl_setopt_array($handle, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_TIMEOUT => 120,
    CURLOPT_USERAGENT => 'newsman-sdk-php spec check',
]);
$live = curl_exec($handle);
$status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
if (!is_string($live) || 200 !== $status) {
    fwrite(STDERR, 'The live spec could not be downloaded (HTTP ' . $status . ', ' . curl_error($handle) . ").\n");
    exit(2);
}

$liveSpec = json_decode($live, true);
$snapshotSpec = json_decode((string) file_get_contents($snapshotFile), true);
if (!is_array($liveSpec) || !isset($liveSpec['paths']) || !is_array($snapshotSpec)) {
    fwrite(STDERR, "The live spec or the snapshot is not a readable OpenAPI document.\n");
    exit(2);
}

/**
 * @param array<string, mixed> $spec
 *
 * @return array<string, array<string, mixed>> operation id => what matters to the SDK
 */
function operationsOf(array $spec): array
{
    $out = [];
    foreach ((array) $spec['paths'] as $item) {
        foreach ((array) $item as $op) {
            if (!is_array($op) || !isset($op['operationId'])) {
                continue;
            }
            $params = [];
            foreach ((array) ($op['parameters'] ?? []) as $param) {
                $params[(string) $param['name']] = [
                    'required' => !empty($param['required']),
                    'schema' => $param['schema'] ?? ($param['content']['application/json']['schema'] ?? null),
                ];
            }
            $body = $op['requestBody']['content']['application/json']['schema'] ?? [];
            foreach ((array) ($body['properties'] ?? []) as $name => $schema) {
                unset($schema['description']);
                $params[(string) $name] = [
                    'required' => in_array($name, (array) ($body['required'] ?? []), true),
                    'schema' => $schema,
                ];
            }
            $errors = [];
            foreach ((array) ($op['x-newsman-errors'] ?? []) as $error) {
                $errors[] = $error['code'] . ' ' . $error['message'];
            }
            sort($errors);
            $out[(string) $op['operationId']] = [
                'http' => $op['x-newsman-accepted-http'] ?? null,
                'params' => $params,
                'response' => $op['responses']['200']['content']['application/json']['schema'] ?? null,
                'errors' => $errors,
                'rate' => $op['x-newsman-rate-limit'] ?? null,
                'formats' => $op['x-newsman-output-formats'] ?? null,
                'deprecated' => !empty($op['deprecated']),
            ];
        }
    }
    ksort($out);

    return $out;
}

$old = operationsOf($snapshotSpec);
$new = operationsOf($liveSpec);
$differences = 0;

foreach (array_diff_key($new, $old) as $id => $unused) {
    echo "ADDED    $id\n";
    ++$differences;
}
foreach (array_diff_key($old, $new) as $id => $unused) {
    echo "REMOVED  $id\n";
    ++$differences;
}
foreach ($new as $id => $operation) {
    if (!isset($old[$id])) {
        continue;
    }
    foreach ($operation as $aspect => $value) {
        if ($value !== $old[$id][$aspect]) {
            if ('params' === $aspect) {
                $added = array_keys(array_diff_key($value, $old[$id]['params']));
                $removed = array_keys(array_diff_key($old[$id]['params'], $value));
                echo "CHANGED  $id params"
                    . ([] !== $added ? ' +' . implode(' +', $added) : '')
                    . ([] !== $removed ? ' -' . implode(' -', $removed) : '')
                    . ([] === $added && [] === $removed ? ' (types or required flags)' : '') . "\n";
            } else {
                echo "CHANGED  $id $aspect\n";
            }
            ++$differences;
        }
    }
}

$textOnly = 0 === $differences && $live !== file_get_contents($snapshotFile);
if ($textOnly) {
    echo "Only texts or examples changed (descriptions, code samples).\n";
}

if (0 === $differences && !$textOnly) {
    echo "The live spec and the snapshot are identical.\n";
    exit(0);
}

if ($write) {
    file_put_contents($snapshotFile, $live);
    echo "Snapshot replaced. Run \"composer generate\", then review the diff.\n";
    exit(0);
}

echo $differences . " difference(s). Run \"php tools/spec-update.php --write\" and \"composer generate\" to take them in.\n";
exit(1);
