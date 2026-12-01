<?php
/** @var array $user $values $errors $roles $isSelf $head */
require __DIR__ . '/../partials/page-head.php';
$isEdit = !empty($user);
$action = $isEdit ? url('admin/users/edit/' . (int) $user['id']) : url('admin/users/create');
?>
<div class="grid-2" style="grid-template-columns:minmax(0,1.4fr) minmax(280px,1fr);align-items:start">
    <form method="post" action="<?= e($action) ?>" class="card" style="margin-top:0">
        <?= csrf_field() ?>
        <div class="card__head"><h3>Account details</h3></div>
        <div class="card__body">
            <div class="form-grid">
                <?php foreach ([
                    ['name' => 'name', 'label' => 'Full name', 'required' => true],
                    ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => true],
                    ['name' => 'job_title', 'label' => 'Job title'],
                    ['name' => 'phone', 'label' => 'Phone'],
                    ['name' => 'role_id', 'label' => 'Role', 'type' => 'select', 'options' => $roles, 'required' => true],
                ] as $field) { $field['value'] = $values[$field['name']] ?? ''; require __DIR__ . '/../partials/field.php'; } ?>
                <div class="form-field">
                    <label for="password"><?= $isEdit ? 'New password (leave blank to keep)' : 'Temporary password' ?></label>
                    <input class="input" type="password" id="password" name="password" <?= $isEdit ? '' : 'required' ?> minlength="10" autocomplete="new-password">
                    <span class="form-hint">At least 10 characters. The user can change it after signing in.</span>
                </div>
                <?php if (!$isSelf): ?>
                    <div class="form-field form-field--full">
                        <input type="hidden" name="is_active" value="0">
                        <label class="switch"><input type="checkbox" name="is_active" value="1"<?= (int) ($values['is_active'] ?? 1) === 1 ? ' checked' : '' ?>><span>Account is active</span></label>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="card__foot">
            <a class="btn btn--ghost" href="<?= e(url('admin/users')) ?>">Cancel</a>
            <button class="btn btn--primary" type="submit"><?= icon('check') ?> <?= $isEdit ? 'Save user' : 'Create user' ?></button>
        </div>
    </form>

    <div class="card" style="margin-top:0">
        <div class="card__head"><h3>What this role can do</h3></div>
        <div class="card__body">
            <p class="form-hint" style="margin-top:0">Permissions are managed per role. Open <a href="<?= e(url('admin/roles')) ?>">Roles &amp; permissions</a> after saving to fine-tune access.</p>
            <ul style="padding-left:1.1rem;font-size:.88rem;line-height:1.8;margin:.5rem 0 0">
                <li><strong>Super Admin</strong> — everything, including users &amp; backups</li>
                <li><strong>Administrator</strong> — full content and settings, no role editing</li>
                <li><strong>Editor</strong> — pages, projects, blog, media</li>
                <li><strong>Author</strong> — own posts and media</li>
                <li><strong>Viewer</strong> — read-only dashboard</li>
            </ul>
        </div>
    </div>
</div>
