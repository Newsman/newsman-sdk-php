<?php

declare(strict_types=1);

namespace Newsman\Sdk\Cli;

/**
 * The named accounts ("profiles") the command line tool keeps on this computer, in one JSON
 * file only its owner can read.
 */
final class ProfileStore
{
    public const DEFAULT_PROFILE = 'default';

    private string $path;

    public function __construct(string $path)
    {
        $this->path = $path;
    }

    /**
     * Where the file is for this user: $NEWSMAN_CONFIG, or newsman/config.json under the
     * configuration directory of the user. Null when no home directory is known.
     *
     * @param array<string, string> $env
     */
    public static function defaultPath(array $env): ?string
    {
        if ('' !== ($env['NEWSMAN_CONFIG'] ?? '')) {
            return $env['NEWSMAN_CONFIG'];
        }
        if ('' !== ($env['XDG_CONFIG_HOME'] ?? '')) {
            return rtrim($env['XDG_CONFIG_HOME'], '/\\') . '/newsman/config.json';
        }
        if ('' !== ($env['HOME'] ?? '')) {
            return rtrim($env['HOME'], '/\\') . '/.config/newsman/config.json';
        }
        if ('' !== ($env['APPDATA'] ?? '')) {
            return rtrim($env['APPDATA'], '/\\') . '/newsman/config.json';
        }

        return null;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public static function isValidName(string $name): bool
    {
        return 1 === preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,63}$/D', $name);
    }

    /**
     * @return array<string, array{token: string, endpoint: string, read_only: bool}>
     */
    public function all(): array
    {
        return $this->read()['profiles'];
    }

    /**
     * @return array{token: string, endpoint: string, read_only: bool}|null
     */
    public function get(string $name): ?array
    {
        return $this->all()[$name] ?? null;
    }

    /**
     * The profile used when none is named.
     */
    public function getDefaultName(): string
    {
        return $this->read()['default_profile'];
    }

    public function set(string $name, string $token, string $endpoint = '', bool $readOnly = false, bool $makeDefault = false): void
    {
        $data = $this->read();
        $data['profiles'][$name] = ['token' => $token, 'endpoint' => $endpoint, 'read_only' => $readOnly];
        if ($makeDefault || 1 === count($data['profiles'])) {
            $data['default_profile'] = $name;
        }
        $this->write($data);
    }

    /**
     * @return bool False when there was no such profile
     */
    public function remove(string $name): bool
    {
        $data = $this->read();
        if (!isset($data['profiles'][$name])) {
            return false;
        }
        unset($data['profiles'][$name]);
        if ($data['default_profile'] === $name) {
            $names = array_keys($data['profiles']);
            $data['default_profile'] = $names[0] ?? self::DEFAULT_PROFILE;
        }
        $this->write($data);

        return true;
    }

    /**
     * @return array{default_profile: string, profiles: array<string, array{token: string, endpoint: string, read_only: bool}>}
     */
    private function read(): array
    {
        $data = ['default_profile' => self::DEFAULT_PROFILE, 'profiles' => []];
        if (!is_file($this->path)) {
            return $data;
        }

        $content = file_get_contents($this->path);
        $decoded = false === $content ? null : json_decode($content, true);
        if (!is_array($decoded)) {
            throw new ConfigurationException(sprintf('The configuration file %s cannot be read as JSON.', $this->path));
        }

        foreach (is_array($decoded['profiles'] ?? null) ? $decoded['profiles'] : [] as $name => $profile) {
            if (!is_array($profile) || !is_string($profile['token'] ?? null) || '' === $profile['token']) {
                continue;
            }
            $data['profiles'][(string) $name] = [
                'token' => $profile['token'],
                'endpoint' => is_string($profile['endpoint'] ?? null) ? $profile['endpoint'] : '',
                'read_only' => true === ($profile['read_only'] ?? false),
            ];
        }
        if (is_string($decoded['default_profile'] ?? null) && '' !== $decoded['default_profile']) {
            $data['default_profile'] = $decoded['default_profile'];
        }

        return $data;
    }

    /**
     * @param array{default_profile: string, profiles: array<string, array{token: string, endpoint: string, read_only: bool}>} $data
     */
    private function write(array $data): void
    {
        $directory = dirname($this->path);
        if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new ConfigurationException(sprintf('The directory %s cannot be created.', $directory));
        }

        // Written under another name with the final permissions, then moved: the keys are never
        // in a file other users can read, and a failed write leaves the old file whole.
        $temporary = $this->path . '.' . bin2hex(random_bytes(6)) . '.tmp';
        $previous = umask(0077);
        try {
            $written = @file_put_contents($temporary, Output::encode($data) . "\n", LOCK_EX);
        } finally {
            umask($previous);
        }
        if (false === $written) {
            throw new ConfigurationException(sprintf('The configuration file %s cannot be written.', $this->path));
        }
        @chmod($temporary, 0600);
        if (!@rename($temporary, $this->path)) {
            @unlink($temporary);

            throw new ConfigurationException(sprintf('The configuration file %s cannot be written.', $this->path));
        }
    }
}
