<?php
/** @var array $profile $social $stats $user $tab $head */
require __DIR__ . '/../partials/page-head.php';
$tabs = [
    'profile' => ['label' => 'Profile', 'url' => 'admin/profile'],
    'social' => ['label' => 'Social links', 'url' => 'admin/profile/social'],
    'stats' => ['label' => 'Statistics', 'url' => 'admin/profile/stats'],
    'account' => ['label' => 'My account', 'url' => 'admin/profile/account'],
];
$v = static fn (string $key) => e((string) ($profile[$key] ?? ''));
?>
<div class="tabs">
    <?php foreach ($tabs as $key => $item): ?>
        <a class="<?= $tab === $key ? 'is-active' : '' ?>" href="<?= e(url($item['url'])) ?>"><?= e($item['label']) ?></a>
    <?php endforeach; ?>
</div>

<?php if ($tab === 'profile'): ?>
<form method="post" action="<?= e(url('admin/profile')) ?>" data-guard>
    <?= csrf_field() ?><input type="hidden" name="_tab" value="profile">
    <div class="grid-2" style="grid-template-columns:minmax(0,1.5fr) minmax(0,1fr);align-items:start">
        <div class="card" style="margin-top:0">
            <div class="card__head"><h3>Identity</h3></div>
            <div class="card__body">
                <div class="form-grid">
                    <?php foreach ([
                        ['name' => 'full_name', 'label' => 'Full name', 'required' => true, 'value' => $profile['full_name'] ?? ''],
                        ['name' => 'professional_title', 'label' => 'Professional title', 'required' => true, 'value' => $profile['professional_title'] ?? '', 'placeholder' => 'Fullstack and Product Engineer'],
                        ['name' => 'positioning', 'label' => 'Positioning line', 'full' => true, 'value' => $profile['positioning'] ?? '', 'hint' => 'e.g. Independent Software Developer, Technology Entrepreneur and Digital Transformation Professional', 'placeholder' => 'How you introduce yourself'],
                        ['name' => 'tagline', 'label' => 'Short tagline', 'full' => true, 'value' => $profile['tagline'] ?? ''],
                        ['name' => 'email', 'label' => 'Public email', 'type' => 'email', 'value' => $profile['email'] ?? ''],
                        ['name' => 'phone', 'label' => 'Phone', 'value' => $profile['phone'] ?? ''],
                        ['name' => 'whatsapp', 'label' => 'WhatsApp', 'value' => $profile['whatsapp'] ?? ''],
                        ['name' => 'location', 'label' => 'Location', 'value' => $profile['location'] ?? ''],
                        ['name' => 'availability', 'label' => 'Availability', 'value' => $profile['availability'] ?? '', 'placeholder' => 'Available for select projects'],
                        ['name' => 'languages', 'label' => 'Languages', 'value' => $profile['languages'] ?? '', 'placeholder' => 'English, Hausa, ...'],
                        ['name' => 'years_experience', 'label' => 'Years of experience', 'type' => 'number', 'min' => 0, 'value' => $profile['years_experience'] ?? ''],
                    ] as $field) { require __DIR__ . '/../partials/field.php'; }
                    ?>
                    <div class="form-field form-field--full"><label>Professional summary</label>
                        <textarea class="textarea" name="summary" rows="5"><?= e((string) ($profile['summary'] ?? '')) ?></textarea>
                        <div class="form-hint">Used at the top of every CV. Keep it factual and specific.</div>
                    </div>
                    <div class="form-field form-field--full"><label>About copy (extended)</label>
                        <textarea class="textarea" name="about" rows="7"><?= e((string) ($profile['about'] ?? '')) ?></textarea>
                    </div>
                </div>
            </div>
            <div class="card__foot"><button class="btn btn--primary" type="submit"><?= icon('check') ?> Save profile</button></div>
        </div>
        <div class="card" style="margin-top:0">
            <div class="card__head"><h3>Portrait</h3></div>
            <div class="card__body">
                <div class="image-picker" style="margin-bottom:1rem">
                    <img class="image-picker__preview" src="<?= e(media_url((string) ($profile['photo'] ?? ''), 'assets/img/profile-placeholder.svg')) ?>" alt="Profile photo">
                    <div class="image-picker__body">
                        <label class="label" for="photo">Photo path or URL</label>
                        <input class="input" type="text" id="photo" name="photo" value="<?= e((string) ($profile['photo'] ?? '')) ?>" placeholder="uploads/images/portrait.jpg" data-media-preview=".image-picker__preview">
                        <button class="btn btn--sm btn--ghost mt-1" type="button" data-media-pick="#photo"><?= icon('image') ?> Choose from library</button>
                    </div>
                </div>
                <div class="help-block">Upload images via <a href="<?= e(url('admin/media')) ?>">Media library</a>, then paste the path here. Recommended: 800×800 portrait, under 2 MB.</div>
            </div>
        </div>
    </div>
</form>

<?php elseif ($tab === 'social'): ?>
<form method="post" action="<?= e(url('admin/profile/social')) ?>">
    <?= csrf_field() ?><input type="hidden" name="_tab" value="social">
    <div class="card" style="margin-top:0">
        <div class="card__head"><h3>Social &amp; professional links</h3><span class="form-hint">Shown in the footer, contact page and CV.</span></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Platform</th><th>Label</th><th>URL</th><th>Icon</th><th>Visible</th></tr></thead>
                <tbody>
                <?php foreach ($social as $link): ?>
                    <tr>
                        <td><strong><?= e((string) $link['platform']) ?></strong></td>
                        <td><input class="input" type="text" name="links[<?= (int) $link['id'] ?>][label]" value="<?= e((string) $link['label']) ?>"></td>
                        <td><input class="input" type="text" name="links[<?= (int) $link['id'] ?>][url]" value="<?= e((string) $link['url']) ?>" placeholder="https://…"></td>
                        <td><input class="input" type="text" name="links[<?= (int) $link['id'] ?>][icon]" value="<?= e((string) $link['icon']) ?>" style="width:120px"></td>
                        <td>
                            <input type="hidden" name="links[<?= (int) $link['id'] ?>][is_visible]" value="0">
                            <input type="checkbox" name="links[<?= (int) $link['id'] ?>][is_visible]" value="1" style="accent-color:var(--accent)"<?= (int) $link['is_visible'] === 1 ? ' checked' : '' ?>>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <tr style="background:var(--surface-2)">
                    <td><strong>New</strong></td>
                    <td><input class="input" type="text" name="new_label" placeholder="e.g. Behance"></td>
                    <td><input class="input" type="text" name="new_url" placeholder="https://…"></td>
                    <td><input class="input" type="text" name="new_icon" placeholder="link" style="width:120px"></td>
                    <td class="form-hint">Added</td>
                </tr>
                </tbody>
            </table>
        </div>
        <div class="card__foot"><button class="btn btn--primary" type="submit"><?= icon('check') ?> Save links</button></div>
    </div>
</form>

<?php elseif ($tab === 'stats'): ?>
<form method="post" action="<?= e(url('admin/profile/stats')) ?>">
    <?= csrf_field() ?><input type="hidden" name="_tab" value="stats">
    <div class="card" style="margin-top:0">
        <div class="card__head"><h3>Statistics</h3><span class="form-hint">These numbers appear on the hero card and the statistics band.</span></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Label</th><th>Value</th><th>Suffix</th><th>Icon</th><th>Visible</th></tr></thead>
                <tbody>
                <?php foreach ($stats as $stat): ?>
                    <tr>
                        <td><input class="input" type="text" name="stats[<?= (int) $stat['id'] ?>][label]" value="<?= e((string) $stat['label']) ?>"></td>
                        <td><input class="input" type="text" name="stats[<?= (int) $stat['id'] ?>][value]" value="<?= e((string) $stat['value']) ?>" style="width:90px"></td>
                        <td><input class="input" type="text" name="stats[<?= (int) $stat['id'] ?>][suffix]" value="<?= e((string) ($stat['suffix'] ?? '')) ?>" style="width:70px"></td>
                        <td><input class="input" type="text" name="stats[<?= (int) $stat['id'] ?>][icon]" value="<?= e((string) $stat['icon']) ?>" style="width:130px"></td>
                        <td>
                            <input type="hidden" name="stats[<?= (int) $stat['id'] ?>][is_visible]" value="0">
                            <input type="checkbox" name="stats[<?= (int) $stat['id'] ?>][is_visible]" value="1" style="accent-color:var(--accent)"<?= (int) $stat['is_visible'] === 1 ? ' checked' : '' ?>>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <tr style="background:var(--surface-2)">
                    <td><input class="input" type="text" name="new_label" placeholder="New statistic label"></td>
                    <td><input class="input" type="text" name="new_value" placeholder="0" style="width:90px"></td>
                    <td><input class="input" type="text" name="new_suffix" placeholder="+" style="width:70px"></td>
                    <td><input class="input" type="text" name="new_icon" placeholder="trend" style="width:130px"></td>
                    <td class="form-hint">Added</td>
                </tr>
                </tbody>
            </table>
        </div>
        <div class="card__foot"><button class="btn btn--primary" type="submit"><?= icon('check') ?> Save statistics</button></div>
    </div>
</form>

<?php else: ?>
<form method="post" action="<?= e(url('admin/profile/account')) ?>">
    <?= csrf_field() ?><input type="hidden" name="_tab" value="account">
    <div class="grid-2" style="align-items:start">
        <div class="card" style="margin-top:0">
            <div class="card__head"><h3>Account details</h3></div>
            <div class="card__body">
                <div class="form-grid" style="grid-template-columns:1fr">
                    <?php foreach ([
                        ['name' => 'name', 'label' => 'Your name', 'required' => true, 'value' => $user['name'] ?? ''],
                        ['name' => 'email', 'label' => 'Login email', 'type' => 'email', 'required' => true, 'value' => $user['email'] ?? ''],
                    ] as $field) { require __DIR__ . '/../partials/field.php'; }
                    ?>
                </div>
            </div>
            <div class="card__foot"><button class="btn btn--primary" type="submit"><?= icon('check') ?> Save account</button></div>
        </div>
        <div class="card" style="margin-top:0">
            <div class="card__head"><h3>Change password</h3><span class="badge badge--accent"><?= e((string) ($user['role_name'] ?? 'Admin')) ?></span></div>
            <div class="card__body">
                <div class="form-grid" style="grid-template-columns:1fr">
                    <?php foreach ([
                        ['name' => 'current_password', 'label' => 'Current password', 'type' => 'password'],
                        ['name' => 'new_password', 'label' => 'New password', 'type' => 'password', 'hint' => 'Minimum 10 characters; use a passphrase.'],
                        ['name' => 'new_password_confirmation', 'label' => 'Confirm new password', 'type' => 'password'],
                    ] as $field) { require __DIR__ . '/../partials/field.php'; }
                    ?>
                </div>
                <div class="help-block" style="margin-top:.8rem">Changing your password signs out other sessions. <?= icon('shield') ?></div>
            </div>
            <div class="card__foot"><button class="btn btn--navy" type="submit"><?= icon('lock') ?> Update password</button></div>
        </div>
    </div>
</form>
<?php endif; ?>
