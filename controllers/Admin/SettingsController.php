<?php
/**
 * Website settings: identity, contact details, social proof, mail and
 * installation health.
 */

declare(strict_types=1);

namespace Controllers\Admin;

use Core\AdminController;

final class SettingsController extends AdminController
{
    protected string $activeKey = 'settings';

    public function index(): string
    {
        return $this->tab('site');
    }

    public function mail(): string
    {
        return $this->tab('mail');
    }

    public function system(): string
    {
        return $this->tab('system');
    }

    private function tab(string $tab): string
    {
        $settings = app()->settings();
        $groups = self::groups();
        $values = [];
        foreach ($groups as $group) {
            foreach ($group['keys'] as $key => $meta) {
                $values[$key] = (string) setting($key, $meta['default'] ?? '');
            }
        }

        if ($this->isPost()) {
            $this->guardMutation('settings.website');
            foreach ($groups as $group) {
                foreach ($group['keys'] as $key => $meta) {
                    if (($meta['tab'] ?? 'site') !== (string) $this->input('_tab', $tab)) {
                        continue;
                    }
                    $value = (string) $this->input($key, '');
                    if (($meta['type'] ?? '') === 'switch') {
                        $value = (string) $this->input($key, '0') === '1' ? '1' : '0';
                    }
                    $settings->set($key, trim($value), 'string');
                }
            }
            $this->audit('settings.update', 'settings', null, ['tab' => $tab]);
            app()->flushCache();
            flash('success', 'Settings saved.');
            app()->redirect('admin/settings' . ($tab === 'site' ? '' : '/' . $tab));
        }

        $health = [];
        if ($tab === 'system') {
            $health = [
                ['PHP version', PHP_VERSION, version_compare(PHP_VERSION, '8.1', '>=')],
                ['PDO MySQL', in_array('mysql', \PDO::getAvailableDrivers(), true) ? 'available' : 'missing', in_array('mysql', \PDO::getAvailableDrivers(), true)],
                ['GD extension', extension_loaded('gd') ? 'available' : 'missing', extension_loaded('gd')],
                ['mbstring', extension_loaded('mbstring') ? 'available' : 'polyfill', true],
                ['Dompdf', class_exists(\Dompdf\Dompdf::class) ? 'installed' : 'missing', class_exists(\Dompdf\Dompdf::class)],
                ['storage writable', is_writable((string) config('paths.storage')) ? 'yes' : 'no', is_writable((string) config('paths.storage'))],
                ['uploads writable', is_writable((string) config('paths.uploads')) ? 'yes' : 'no', is_writable((string) config('paths.uploads'))],
                ['install.lock', is_file(BASE_PATH . '/install.lock') ? 'present' : 'missing', is_file(BASE_PATH . '/install.lock')],
                ['HTTPS', app()->request()->isSecure() ? 'yes' : 'no', app()->request()->isSecure()],
            ];
        }

        return $this->page('settings/index', [
            'tab' => $tab,
            'tabs' => [
                'site' => ['label' => 'Website', 'url' => 'admin/settings'],
                'mail' => ['label' => 'Email', 'url' => 'admin/settings/mail'],
                'system' => ['label' => 'System health', 'url' => 'admin/settings/system'],
            ],
            'groups' => $groups,
            'values' => $values,
            'health' => $health,
        ], [
            'title' => 'Site settings',
            'subtitle' => 'Identity, contact details, email delivery and system diagnostics.',
        ], [['label' => 'Settings']]);
    }

    public static function groups(): array
    {
        return [
            'identity' => ['label' => 'Site identity', 'keys' => [
                'site.name' => ['label' => 'Site name', 'default' => 'Nura', 'tab' => 'site'],
                'site.full_name' => ['label' => 'Full name', 'default' => 'Nura', 'tab' => 'site'],
                'site.tagline' => ['label' => 'Tagline', 'default' => '', 'tab' => 'site'],
                'site.positioning' => ['label' => 'Positioning statement', 'default' => '', 'tab' => 'site'],
                'site.description' => ['label' => 'Short description', 'default' => '', 'tab' => 'site', 'textarea' => true],
                'site.footer_note' => ['label' => 'Footer note', 'default' => '', 'tab' => 'site', 'textarea' => true],
                'site.copyright' => ['label' => 'Copyright text', 'default' => 'All rights reserved.', 'tab' => 'site'],
                'site.availability' => ['label' => 'Availability badge', 'default' => '', 'tab' => 'site'],
            ]],
            'contact' => ['label' => 'Contact', 'keys' => [
                'site.email' => ['label' => 'Public email', 'default' => '', 'tab' => 'site'],
                'site.phone' => ['label' => 'Phone', 'default' => '', 'tab' => 'site'],
                'site.whatsapp' => ['label' => 'WhatsApp', 'default' => '', 'tab' => 'site'],
                'site.location' => ['label' => 'Location', 'default' => '', 'tab' => 'site'],
                'site.calendar_url' => ['label' => 'Booking URL', 'default' => '', 'tab' => 'site'],
            ]],
            'behaviour' => ['label' => 'Site behaviour', 'keys' => [
                'site.analytics_enabled' => ['label' => 'Record privacy-friendly analytics', 'type' => 'switch', 'default' => '1', 'tab' => 'site'],
                'site.comments_default' => ['label' => 'Allow comments on new posts', 'type' => 'switch', 'default' => '1', 'tab' => 'site'],
                'site.maintenance' => ['label' => 'Maintenance mode', 'type' => 'switch', 'default' => '0', 'tab' => 'site'],
                'site.default_cv' => ['label' => 'Default CV slug', 'default' => 'fullstack-engineer', 'tab' => 'site'],
            ]],
            'mail' => ['label' => 'Email delivery', 'keys' => [
                'mail.driver' => ['label' => 'Driver (mail|smtp|log)', 'default' => 'mail', 'tab' => 'mail'],
                'mail.from_email' => ['label' => 'From address', 'default' => '', 'tab' => 'mail'],
                'mail.from_name' => ['label' => 'From name', 'default' => '', 'tab' => 'mail'],
                'mail.notify_to' => ['label' => 'Contact notifications to', 'default' => '', 'tab' => 'mail'],
                'mail.smtp_host' => ['label' => 'SMTP host', 'default' => '', 'tab' => 'mail'],
                'mail.smtp_port' => ['label' => 'SMTP port', 'default' => '587', 'tab' => 'mail'],
                'mail.smtp_user' => ['label' => 'SMTP username', 'default' => '', 'tab' => 'mail'],
                'mail.smtp_pass' => ['label' => 'SMTP password', 'default' => '', 'tab' => 'mail', 'password' => true],
                'mail.smtp_secure' => ['label' => 'SMTP encryption (tls|ssl)', 'default' => 'tls', 'tab' => 'mail'],
            ]],
        ];
    }
}
