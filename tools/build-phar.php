<?php

/**
 * Builds build/newsman.phar: the command line tool as one file, for use outside a Composer project.
 *
 *     php -d phar.readonly=0 tools/build-phar.php
 *     php build/newsman.phar help
 *
 * The archive holds src/, the generated registry in resources/ and the licence. The SDK has no
 * dependencies, so nothing from vendor/ goes in.
 */

declare(strict_types=1);

if ('1' === ini_get('phar.readonly') || true === filter_var(ini_get('phar.readonly'), FILTER_VALIDATE_BOOLEAN)) {
    fwrite(STDERR, "PHP refuses to write PHAR files. Run: php -d phar.readonly=0 tools/build-phar.php\n");
    exit(1);
}

$root = dirname(__DIR__);
$target = $root . '/build/newsman.phar';
if (!is_dir($root . '/build') && !mkdir($root . '/build', 0755, true)) {
    fwrite(STDERR, "Cannot create the build directory.\n");
    exit(1);
}
if (is_file($target)) {
    unlink($target);
}

$files = [$root . '/LICENSE' => 'LICENSE'];
foreach (['operations.php', 'operations-docs.php', 'operation-notes.php', 'rate-limits.php'] as $resource) {
    $files[$root . '/resources/' . $resource] = 'resources/' . $resource;
}
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/src', FilesystemIterator::SKIP_DOTS));
foreach ($iterator as $file) {
    if ($file instanceof SplFileInfo && $file->isFile() && 'php' === $file->getExtension()) {
        $files[$file->getPathname()] = 'src/' . str_replace('\\', '/', substr($file->getPathname(), strlen($root . '/src/')));
    }
}
// The same bytes whatever the order the file system lists the files in.
asort($files);

$stub = <<<'PHP'
#!/usr/bin/env php
<?php

declare(strict_types=1);

if (PHP_VERSION_ID < 70400) {
    fwrite(STDERR, 'The NewsMAN command line tool needs PHP 7.4 or above; this is PHP ' . PHP_VERSION . ".\n");
    exit(1);
}

Phar::mapPhar('newsman.phar');

spl_autoload_register(static function (string $class): void {
    $prefix = 'Newsman\\Sdk\\';
    if (0 === strpos($class, $prefix)) {
        $file = 'phar://newsman.phar/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) {
            require_once $file;
        }
    }
});

exit((new Newsman\Sdk\Cli\Application())->run(array_slice($argv, 1)));

__HALT_COMPILER();
PHP;

$phar = new Phar($target, 0, 'newsman.phar');
$phar->startBuffering();
foreach ($files as $path => $name) {
    $phar->addFile($path, $name);
}
$phar->setStub($stub);
$phar->setSignatureAlgorithm(Phar::SHA256);
$phar->stopBuffering();
unset($phar);
chmod($target, 0755);

printf("%s: %d files, %d KB, sha256 %s\n", 'build/newsman.phar', count($files), (int) ceil(filesize($target) / 1024), hash_file('sha256', $target));
