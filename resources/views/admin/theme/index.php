<?php
/** @var array $values $keys $colors $head */
require __DIR__ . '/../partials/page-head.php';
$groups = [];
foreach ($keys as $key => $meta) { $groups[$meta['group'] ?? 'Other'][$key] = $meta; }
?>
<form method="post" action="<?= e(url('admin/theme')) ?>" data-guard>
    <?= csrf_field() ?>
    <div class="grid-2" style="grid-template-columns:minmax(0,1.5fr) minmax(300px,1fr);align-items:start">
        <div style="display:grid;gap:1.1rem">
            <?php foreach ($groups as $groupName => $groupKeys): ?>
                <div class="card" style="margin-top:0">
                    <div class="card__head"><h3><?= e($groupName) ?></h3></div>
                    <div class="card__body">
                        <div class="form-grid">
                            <?php foreach ($groupKeys as $key => $meta):
                                $field = ['name' => $key, 'label' => $meta['label'], 'type' => ($meta['type'] ?? '') === 'color' ? 'color' : 'text', 'value' => $values[$key] ?? ''];
                                require __DIR__ . '/../partials/field.php';
                            endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div style="display:grid;gap:1.1rem;position:sticky;top:90px">
            <div class="card" style="margin-top:0">
                <div class="card__head"><h3>Live palette</h3></div>
                <div class="card__body">
                    <div style="border-radius:14px;overflow:hidden;border:1px solid var(--border)">
                        <div style="background:<?= e($values['theme.navy'] ?? '#0b2545') ?>;color:#fff;padding:.8rem 1rem;font-weight:600"><?= e((string) setting('site.name', 'Nura')) ?></div>
                        <div style="background:<?= e($values['theme.surface'] ?? '#fff') ?>;padding:1rem;color:<?= e($values['theme.text'] ?? '#0f172a') ?>">
                            <strong style="font-family:<?= e($values['theme.heading_font'] ?? 'inherit') ?>, system-ui, sans-serif">Headings</strong>
                            <p style="margin:.3rem 0 .8rem;color:<?= e($values['theme.muted'] ?? '#5b6b82') ?>;font-family:<?= e($values['theme.body_font'] ?? 'inherit') ?>, system-ui, sans-serif;font-size:.85rem">Body copy sample text.</p>
                            <span style="background:<?= e($values['theme.accent'] ?? '#2563eb') ?>;color:#fff;border-radius:9px;padding:.5rem .9rem;font-size:.8rem;font-weight:600">Primary action</span>
                        </div>
                    </div>
                    <div class="pill-row" style="margin-top:.8rem">
                        <?php foreach (($colors ?: []) as $name => $value): ?>
                            <span class="chip"><span style="width:10px;height:10px;border-radius:50%;background:<?= e((string) $value) ?>;display:inline-block"></span> <?= e((string) $name) ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="card__foot"><button class="btn btn--primary w-100" type="submit"><?= icon('check') ?> Save theme</button></div>
            </div>
        </div>
    </div>
</form>
