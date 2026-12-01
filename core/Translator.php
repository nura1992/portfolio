<?php
/**
 * UI string translation, backed by the `translations` table with an
 * in-memory English fallback. Enables the English + Hausa (Nigeria) language
 * options without changing templates.
 */

declare(strict_types=1);

namespace Core;

final class Translator
{
    private Database $db;
    private string $locale;

    /** @var array<string, string> */
    private array $strings = [];

    public function __construct(Database $db, string $defaultLocale = 'en')
    {
        $this->db = $db;
        $this->locale = $defaultLocale;
    }

    public function setLocale(string $locale): void
    {
        if (preg_match('/^[a-z]{2}(-[A-Za-z]{2,4})?$/', $locale) === 1) {
            $this->locale = $locale;
            $this->strings = [];
        }
    }

    public function locale(): string
    {
        return $this->locale;
    }

    public function get(string $key, string $default = ''): string
    {
        if ($this->strings === []) {
            $this->load();
        }
        return $this->strings[$key] ?? ($default !== '' ? $default : $key);
    }

    private function load(): void
    {
        $this->strings = [];
        try {
            $rows = $this->db->select(
                'SELECT `key`, `value` FROM translations WHERE locale = ? AND `value` IS NOT NULL AND `value` <> ""',
                [$this->locale]
            );
            foreach ($rows as $row) {
                $this->strings[(string) $row['key']] = (string) $row['value'];
            }
        } catch (\Throwable) {
            // Missing table during installation — ignore
        }
    }
}
