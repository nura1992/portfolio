<?php
/**
 * Turns the stored theme settings into CSS custom properties.
 *
 * @package NuraPortfolio\Services
 */

declare(strict_types=1);

namespace Services;

final class ThemeService
{
    private const DEFAULTS = [
        'theme.navy' => '#0b2545',
        'theme.navy_deep' => '#071730',
        'theme.accent' => '#2563eb',
        'theme.accent_soft' => '#60a5fa',
        'theme.surface' => '#ffffff',
        'theme.surface_alt' => '#f5f8fd',
        'theme.text' => '#0f172a',
        'theme.muted' => '#5b6b82',
        'theme.border' => '#dbe4f1',
        'theme.heading_font' => 'Sora',
        'theme.body_font' => 'Inter',
        'theme.radius' => '18px',
        'theme.header_height' => '76px',
    ];

    public function colors(): array
    {
        $out = [];
        foreach (self::DEFAULTS as $key => $default) {
            $value = (string) setting($key, $default);
            $out[substr($key, 6)] = $this->sanitize($value, $default);
        }
        return $out;
    }

    public function cssVariables(): string
    {
        $colors = $this->colors();
        $vars = [
            '--navy' => $colors['navy'] ?? '#0b2545',
            '--navy-deep' => $colors['navy_deep'] ?? '#071730',
            '--accent' => $colors['accent'] ?? '#2563eb',
            '--accent-soft' => $colors['accent_soft'] ?? '#60a5fa',
            '--surface' => $colors['surface'] ?? '#ffffff',
            '--surface-alt' => $colors['surface_alt'] ?? '#f5f8fd',
            '--text' => $colors['text'] ?? '#0f172a',
            '--muted' => $colors['muted'] ?? '#5b6b82',
            '--border' => $colors['border'] ?? '#dbe4f1',
            '--header-height' => $this->sanitize((string) setting('theme.header_height', '76px'), '76px'),
            '--radius' => $this->sanitize((string) setting('theme.radius', '18px'), '18px'),
            '--font-heading' => "'" . $this->sanitizeFont((string) setting('theme.heading_font', 'Sora')) . "', system-ui, sans-serif",
            '--font-body' => "'" . $this->sanitizeFont((string) setting('theme.body_font', 'Inter')) . "', system-ui, sans-serif",
        ];
        $css = ':root{';
        foreach ($vars as $name => $value) {
            $css .= $name . ':' . $value . ';';
        }
        return $css . '}';
    }

    private function sanitize(string $value, string $default): string
    {
        // Only allow hex colours and simple radius values
        if (preg_match('/^#[0-9a-fA-F]{3,8}$/', $value) || preg_match('/^\d{1,3}(px|rem|em|%)$/', $value)) {
            return $value;
        }
        return $default;
    }

    private function sanitizeFont(string $font): string
    {
        return preg_replace('/[^A-Za-z0-9 \-]/', '', $font) ?: 'Inter';
    }
}
