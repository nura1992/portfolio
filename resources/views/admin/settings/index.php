<?php
/** @var array $tab $tabs $groups $values $health $head */
require __DIR__ . '/../partials/page-head.php';
?>
<div class="tabs">
    <?php foreach ($tabs as $key => $item): ?><a class="<?= $tab === $key ? 'is-active' : '' ?>" href="<?= e(url($item['url'])) ?>"><?= e($item['label']) ?></a><?php endforeach; ?>
</div>

<?php if ($tab === 'system'): ?>
    <div class="card" style="margin-top:0">
        <div class="card__head"><h3>System health</h3></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Check</th><th>Result</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($health as [$label, $value, $ok]): ?>
                    <tr>
                        <td><strong><?= e((string) $label) ?></strong></td>
                        <td class="text-muted"><?= e((string) $value) ?></td>
                        <td><span class="badge badge--<?= $ok ? 'success' : 'danger' ?> badge--dot"><?= $ok ? 'OK' : 'Attention' ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card__foot"><span class="form-hint">App version <?= e((string) config('app.version', '1.0.0')) ?> · PHP <?= e(PHP_VERSION) ?></span></div>
    </div>
<?php else: ?>
    <form method="post" action="<?= e(url('admin/settings' . ($tab === 'site' ? '' : '/' . $tab))) ?>" data-guard>
        <?= csrf_field() ?>
        <input type="hidden" name="_tab" value="<?= e($tab) ?>">
        <div style="display:grid;gap:1.1rem">
            <?php foreach ($groups as $groupKey => $group): ?>
                <?php
                $visible = false;
                foreach ($group['keys'] as $meta) { if (($meta['tab'] ?? 'site') === $tab) { $visible = true; } }
                if (!$visible) { continue; }
                ?>
                <div class="card" style="margin-top:0">
                    <div class="card__head"><h3><?= e($group['label']) ?></h3></div>
                    <div class="card__body">
                        <div class="form-grid">
                            <?php foreach ($group['keys'] as $key => $meta):
                                if (($meta['tab'] ?? 'site') !== $tab) { continue; }
                                if (($meta['type'] ?? '') === 'switch'):
                                    ?>
                                    <div class="form-field form-field--full">
                                        <input type="hidden" name="<?= e($key) ?>" value="0">
                                        <label class="switch"><input type="checkbox" name="<?= e($key) ?>" value="1"<?= ($values[$key] ?? '0') === '1' ? ' checked' : '' ?>><span><?= e($meta['label']) ?></span></label>
                                    </div>
                                    <?php
                                else:
                                    $field = [
                                        'name' => $key,
                                        'label' => $meta['label'],
                                        'value' => $values[$key] ?? '',
                                        'type' => !empty($meta['textarea']) ? 'textarea' : (!empty($meta['password']) ? 'password' : 'text'),
                                        'rows' => 3,
                                    ];
                                    require __DIR__ . '/../partials/field.php';
                                endif;
                            endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            <div class="card"><div class="card__foot"><button class="btn btn--primary" type="submit"><?= icon('check') ?> Save settings</button></div></div>
        </div>
    </form>
<?php endif; ?>
