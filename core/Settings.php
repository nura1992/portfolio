<?php
/**
 * Persistent key/value settings managed by the Super Admin.
 */

declare(strict_types=1);

namespace Core;

final class Settings
{
    private Database $db;

    /** @var array<string, mixed>|null */
    private ?array $loaded = null;

    /** @var array<int, string> */
    private array $jsonKeys = ['analytics', 'social', 'theme', 'seo_defaults', 'features'];

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();
        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public function all(): array
    {
        if ($this->loaded !== null) {
            return $this->loaded;
        }
        try {
            $rows = $this->db->select('SELECT `key`, `value`, `type` FROM settings');
        } catch (\Throwable) {
            return $this->loaded = [];
        }
        $out = [];
        foreach ($rows as $row) {
            $out[(string) $row['key']] = $this->cast((string) $row['value'], (string) $row['type']);
        }
        return $this->loaded = $out;
    }

    public function set(string $key, mixed $value, string $type = 'string'): void
    {
        $existing = $this->db->first('SELECT id FROM settings WHERE `key` = ? LIMIT 1', [$key]);
        $stored = is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : (string) $value;
        $type = is_array($value) ? 'json' : $type;
        if ($existing) {
            $this->db->update('settings', ['value' => $stored, 'type' => $type, 'updated_at' => date('Y-m-d H:i:s')], 'id = ?', [(int) $existing['id']]);
        } else {
            $this->db->insert('settings', [
                'key' => $key,
                'value' => $stored,
                'type' => $type,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }
        if ($this->loaded !== null) {
            $this->loaded[$key] = $value;
        }
        app()->flushCache();
    }

    public function forget(string $key): void
    {
        $this->db->delete('settings', '`key` = ?', [$key]);
        if ($this->loaded !== null) {
            unset($this->loaded[$key]);
        }
    }

    public function forgetAll(): void
    {
        $this->loaded = null;
    }

    public function theme(): array
    {
        $theme = $this->get('theme', []);
        return is_array($theme) ? $theme : [];
    }

    public function social(): array
    {
        $social = $this->get('social', []);
        return is_array($social) ? $social : [];
    }

    private function cast(string $value, string $type): mixed
    {
        return match ($type) {
            'int', 'integer' => (int) $value,
            'bool', 'boolean' => in_array($value, ['1', 'true', 'yes'], true),
            'json' => json_decode($value, true) ?? [],
            default => $value,
        };
    }
}
