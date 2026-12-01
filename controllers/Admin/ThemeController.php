<?php
/**
 * Theme & design: colours, typography, radii, logo and favicon.
 */

declare(strict_types=1);

namespace Controllers\Admin;

use Core\AdminController;

final class ThemeController extends AdminController
{
    protected string $activeKey = 'theme';

    public function index(): string
    {
        $theme = app()->get('theme');
        $colors = $theme->colors();
        $settings = app()->settings();
        $values = [];
        foreach (self::keys() as $key => $meta) {
            $values[$key] = (string) setting($key, $meta['default'] ?? '');
        }

        if ($this->isPost()) {
            $this->guardMutation('theme.manage');
            foreach (self::keys() as $key => $meta) {
                $value = (string) $this->input($key, $meta['default'] ?? '');
                if (($meta['type'] ?? '') === 'color' && !preg_match('/^#[0-9a-fA-F]{3,8}$/', $value)) {
                    $value = $meta['default'];
                }
                $settings->set($key, trim($value), 'string');
            }
            $this->audit('theme.update', 'settings');
            app()->flushCache();
            flash('success', 'Theme updated. The public site uses the new values immediately.');
            app()->redirect('admin/theme');
        }

        return $this->page('theme/index', [
            'values' => $values,
            'keys' => self::keys(),
            'colors' => $colors,
        ], [
            'title' => 'Theme & design',
            'subtitle' => 'Navy, white and electric blue by default — tune every colour token without touching CSS.',
            'actions' => [
                ['label' => 'View website', 'url' => url('/'), 'icon' => 'external', 'variant' => 'ghost', 'attrs' => 'target="_blank" rel="noopener"'],
                ['label' => 'SEO settings', 'url' => url('admin/seo'), 'icon' => 'search', 'variant' => 'ghost'],
            ],
        ], [['label' => 'Theme']]);
    }

    /** @return array<string, array<string, string>> */
    public static function keys(): array
    {
        return [
            'theme.navy' => ['label' => 'Navy (primary dark)', 'type' => 'color', 'default' => '#0b2545', 'group' => 'Core palette'],
            'theme.navy_deep' => ['label' => 'Navy deep', 'type' => 'color', 'default' => '#071730', 'group' => 'Core palette'],
            'theme.accent' => ['label' => 'Electric blue (accent)', 'type' => 'color', 'default' => '#2563eb', 'group' => 'Core palette'],
            'theme.accent_soft' => ['label' => 'Accent soft', 'type' => 'color', 'default' => '#60a5fa', 'group' => 'Core palette'],
            'theme.surface' => ['label' => 'Surface', 'type' => 'color', 'default' => '#ffffff', 'group' => 'Core palette'],
            'theme.surface_alt' => ['label' => 'Surface alternate', 'type' => 'color', 'default' => '#f5f8fd', 'group' => 'Core palette'],
            'theme.text' => ['label' => 'Body text', 'type' => 'color', 'default' => '#0f172a', 'group' => 'Core palette'],
            'theme.muted' => ['label' => 'Muted text', 'type' => 'color', 'default' => '#5b6b82', 'group' => 'Core palette'],
            'theme.border' => ['label' => 'Borders', 'type' => 'color', 'default' => '#dbe4f1', 'group' => 'Core palette'],
            'theme.heading_font' => ['label' => 'Heading font family', 'type' => 'text', 'default' => 'Sora', 'group' => 'Typography', 'hint' => 'Family name only — e.g. Sora or Playfair Display'],
            'theme.body_font' => ['label' => 'Body font family', 'type' => 'text', 'default' => 'Inter', 'group' => 'Typography', 'hint' => 'Family name only — e.g. Inter or Source Sans 3'],
            'theme.radius' => ['label' => 'Card radius', 'type' => 'text', 'default' => '18px', 'group' => 'Shape'],
            'theme.header_height' => ['label' => 'Header height', 'type' => 'text', 'default' => '76px', 'group' => 'Shape'],
            'site.logo' => ['label' => 'Logo image (optional)', 'type' => 'text', 'default' => '', 'group' => 'Brand assets'],
            'site.favicon' => ['label' => 'Favicon path', 'type' => 'text', 'default' => 'assets/img/favicon.svg', 'group' => 'Brand assets'],
        ];
    }
}
