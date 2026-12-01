<?php
/**
 * Master professional profile, social links and statistics.
 */

declare(strict_types=1);

namespace Controllers\Admin;

use Core\AdminController;

final class ProfileController extends AdminController
{
    protected string $activeKey = 'profile';

    public function index(): string
    {
        return $this->tab('profile');
    }

    public function social(): string
    {
        return $this->tab('social');
    }

    public function stats(): string
    {
        return $this->tab('stats');
    }

    public function account(): string
    {
        return $this->tab('account');
    }

    private function tab(string $tab): string
    {
        $db = app()->db();
        $profile = $db->first('SELECT * FROM profiles ORDER BY is_primary DESC, id LIMIT 1') ?? [];
        $social = $db->select('SELECT * FROM social_links ORDER BY sort_order');
        $stats = $db->select('SELECT * FROM statistics ORDER BY sort_order');

        if ($this->isPost()) {
            $this->guardMutation('profile.manage');
            return match ((string) $this->input('_tab', $tab)) {
                'social' => $this->saveSocial($social),
                'stats' => $this->saveStats($stats),
                'account' => $this->saveAccount(),
                default => $this->saveProfile($profile),
            };
        }

        return $this->page('profile/index', [
            'tab' => $tab,
            'profile' => $profile,
            'social' => $social,
            'stats' => $stats,
            'user' => auth()->user(),
        ], [
            'title' => 'Profile & bio',
            'subtitle' => 'The single source of truth for your name, positioning, bio and contact details across the site and every CV.',
            'actions' => [['label' => 'View about page', 'url' => url('about'), 'icon' => 'eye', 'variant' => 'ghost', 'attrs' => 'target="_blank" rel="noopener"']],
        ], [['label' => 'Profile']]);
    }

    private function saveProfile(array $profile): string
    {
        $data = $this->validateOrReturn([
            'full_name' => 'required|max:150',
            'professional_title' => 'required|max:190',
            'positioning' => 'nullable|max:255',
            'summary' => 'nullable',
            'email' => 'nullable|email|max:190',
            'phone' => 'nullable|max:40',
            'location' => 'nullable|max:190',
            'website' => 'nullable|max:255',
            'tagline' => 'nullable|max:255',
            'about' => 'nullable',
            'whatsapp' => 'nullable|max:40',
            'years_experience' => 'nullable|integer|min:0|max:70',
            'availability' => 'nullable|max:190',
            'languages' => 'nullable|max:255',
        ], ['full_name' => 'Full name'], url('admin/profile'));

        $this->snapshot('profile', (int) ($profile['id'] ?? 0), 'Before profile edit');
        $payload = [
            'full_name' => $data['full_name'],
            'professional_title' => $data['professional_title'],
            'positioning' => $data['positioning'] ?? '',
            'summary' => $data['summary'] ?? '',
            'email' => $data['email'] ?? '',
            'phone' => $data['phone'] ?? '',
            'location' => $data['location'] ?? '',
            'availability' => $data['availability'] ?? '',
            'languages' => $data['languages'] ?? '',
            'photo' => (string) $this->input('photo', $profile['photo'] ?? ''),
            'tagline' => (string) $this->input('tagline', $profile['tagline'] ?? ''),
            'about' => (string) $this->input('about', $profile['about'] ?? ''),
            'whatsapp' => (string) $this->input('whatsapp', $profile['whatsapp'] ?? ''),
            'years_experience' => (int) $this->input('years_experience', $profile['years_experience'] ?? 0) ?: null,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        $db = app()->db();
        if (!empty($profile['id'])) {
            $db->update('profiles', $payload, 'id = ?', [(int) $profile['id']]);
        } else {
            $payload['is_primary'] = 1;
            $payload['created_at'] = date('Y-m-d H:i:s');
            $db->insert('profiles', $payload);
        }
        $this->audit('profile.update', 'profile', (int) ($profile['id'] ?? 0));
        app()->flushCache();
        flash('success', 'Profile updated everywhere — pages and CVs use this data live.');
        app()->redirect('admin/profile');
    }

    private function saveSocial(array $existing): string
    {
        $db = app()->db();
        foreach ((array) $this->input('links', []) as $id => $row) {
            $id = (int) $id;
            if ($id <= 0 || !is_array($row)) { continue; }
            $db->update('social_links', [
                'label' => mb_substr((string) ($row['label'] ?? ''), 0, 80),
                'url' => mb_substr((string) ($row['url'] ?? ''), 0, 255),
                'icon' => mb_substr((string) ($row['icon'] ?? 'link'), 0, 60),
                'is_visible' => isset($row['is_visible']) ? 1 : 0,
            ], 'id = ?', [$id]);
        }
        if ($newUrl = trim((string) $this->input('new_url', ''))) {
            $db->insert('social_links', [
                'label' => (string) $this->input('new_label', 'Link'),
                'url' => $newUrl,
                'icon' => (string) $this->input('new_icon', 'link'),
                'is_visible' => 1,
                'sort_order' => (int) $db->scalar('SELECT COALESCE(MAX(sort_order),0)+1 FROM social_links', [], 1),
            ]);
        }
        $this->audit('profile.social', 'profile', null);
        app()->flushCache();
        flash('success', 'Social links updated.');
        app()->redirect('admin/profile/social');
    }

    private function saveStats(array $existing): string
    {
        $db = app()->db();
        foreach ((array) $this->input('stats', []) as $id => $row) {
            $id = (int) $id;
            if ($id <= 0 || !is_array($row)) { continue; }
            $db->update('statistics', [
                'label' => mb_substr((string) ($row['label'] ?? ''), 0, 150),
                'value' => mb_substr((string) ($row['value'] ?? ''), 0, 40),
                'suffix' => mb_substr((string) ($row['suffix'] ?? ''), 0, 20),
                'icon' => mb_substr((string) ($row['icon'] ?? 'layers'), 0, 60),
                'is_visible' => isset($row['is_visible']) ? 1 : 0,
            ], 'id = ?', [$id]);
        }
        if (trim((string) $this->input('new_label', '')) !== '') {
            $db->insert('statistics', [
                'label' => (string) $this->input('new_label'),
                'value' => (string) $this->input('new_value', '0'),
                'suffix' => (string) $this->input('new_suffix', ''),
                'icon' => (string) $this->input('new_icon', 'trend'),
                'is_visible' => 1,
                'sort_order' => (int) $db->scalar('SELECT COALESCE(MAX(sort_order),0)+1 FROM statistics', [], 1),
            ]);
        }
        $this->audit('profile.stats', 'profile');
        app()->flushCache();
        flash('success', 'Statistics updated. They appear on the home hero and stats band.');
        app()->redirect('admin/profile/stats');
    }

    private function saveAccount(): string
    {
        $user = auth()->user();
        $data = $this->validateOrReturn([
            'name' => 'required|max:150',
            'email' => 'required|email|max:190',
        ], [], url('admin/profile/account'));

        $db = app()->db();
        $dup = $db->first('SELECT id FROM users WHERE email = ? AND id <> ?', [$data['email'], (int) ($user['id'] ?? 0)]);
        if ($dup !== null) {
            flash('error', 'That email is already in use by another admin.');
            back(url('admin/profile/account'));
        }

        $db->update('users', [
            'name' => $data['name'],
            'email' => $data['email'],
            'updated_at' => date('Y-m-d H:i:s'),
        ], 'id = ?', [(int) ($user['id'] ?? 0)]);

        $current = (string) $this->input('current_password', '');
        $new = (string) $this->input('new_password', '');
        $confirm = (string) $this->input('new_password_confirmation', '');
        if ($new !== '') {
            if (!app()->security()->verifyPassword($current, (string) ($user['password_hash'] ?? ''))) {
                flash('error', 'Your current password is incorrect.');
                back(url('admin/profile/account'));
            }
            if (strlen($new) < 10) {
                flash('error', 'Choose a password of at least 10 characters.');
                back(url('admin/profile/account'));
            }
            if ($new !== $confirm) {
                flash('error', 'The new password confirmation does not match.');
                back(url('admin/profile/account'));
            }
            $db->update('users', [
                'password_hash' => app()->security()->hashPassword($new),
                'must_change_password' => 0,
            ], 'id = ?', [(int) ($user['id'] ?? 0)]);
            $this->audit('user.password_change', 'user', (int) ($user['id'] ?? 0));
        }

        app()->flushCache();
        flash('success', 'Your account was updated.');
        app()->redirect('admin/profile/account');
    }
}
