<?php
/**
 * File based cache used for public page fragments.
 */

declare(strict_types=1);

namespace Core;

final class Cache
{
    private string $dir;
    private bool $enabled;

    public function __construct(string $dir, bool $enabled = true)
    {
        $this->dir = rtrim($dir, '/');
        $this->enabled = $enabled;
        if (!is_dir($this->dir)) {
            @mkdir($this->dir, 0775, true);
        }
    }

    public function remember(string $key, callable $callback, int $ttl = 300): mixed
    {
        if (!$this->enabled) {
            return $callback();
        }
        $cached = $this->get($key);
        if ($cached !== null && array_key_exists('value', $cached)) {
            return $cached['value'];
        }
        $value = $callback();
        $this->put($key, $value, $ttl);
        return $value;
    }

    public function get(string $key): ?array
    {
        $file = $this->file($key);
        if (!is_file($file)) {
            return null;
        }
        $content = @file_get_contents($file);
        if ($content === false || $content === '') {
            return null;
        }
        $payload = @unserialize($content, ['allowed_classes' => false]);
        if (!is_array($payload) || !isset($payload['expires'])) {
            return null;
        }
        if ($payload['expires'] > 0 && $payload['expires'] < time()) {
            @unlink($file);
            return null;
        }
        return $payload;
    }

    public function put(string $key, mixed $value, int $ttl = 300): void
    {
        if (!$this->enabled) {
            return;
        }
        $file = $this->file($key);
        $payload = ['expires' => $ttl > 0 ? time() + $ttl : 0, 'value' => $value];
        @file_put_contents($file, serialize($payload), LOCK_EX);
    }

    public function forget(string $key): void
    {
        $file = $this->file($key);
        if (is_file($file)) {
            @unlink($file);
        }
    }

    public function has(string $key): bool
    {
        return $this->get($key) !== null;
    }

    public function flush(): void
    {
        foreach (glob($this->dir . '/*.cache') ?: [] as $file) {
            @unlink($file);
        }
    }

    /** Versioned cache key helper for public content. */
    public function rememberView(string $name, callable $callback, int $ttl = 300): string
    {
        $version = $this->version();
        return (string) $this->remember($name . '.v' . $version, $callback, $ttl);
    }

    public function version(): int
    {
        $file = $this->dir . '/version.cache';
        return is_file($file) ? (int) file_get_contents($file) : 1;
    }

    public function bumpVersion(): void
    {
        $file = $this->dir . '/version.cache';
        @file_put_contents($file, (string) ((is_file($file) ? (int) file_get_contents($file) : 1) + 1));
    }

    private function file(string $key): string
    {
        return $this->dir . '/' . sha1($key) . '.cache';
    }
}
