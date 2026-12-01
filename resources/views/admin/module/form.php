<?php
/**
 * Generic module form.
 *
 * @var array $values $errors $fields $record $head
 * @var string $moduleKey $singular
 */
require __DIR__ . '/../partials/page-head.php';
$isEdit = !empty($record);
$action = $isEdit ? url('admin/' . $moduleKey . '/edit/' . (int) $record['id']) : url('admin/' . $moduleKey . '/create');
$errors = $errors ?? [];
// Group fields for the two-column sidebar layout.
$mainFields = [];
$sideFields = [];
foreach ($fields as $name => $field) {
    if (!empty($field['side'])) {
        $sideFields[$name] = $field;
    } else {
        $mainFields[$name] = $field;
    }
}
$renderField = static function (string $name, array $field) use (&$values, $errors): void {
    $field['name'] = $name;
    $field['value'] = $values[$name] ?? ($field['default'] ?? '');
    if (!isset($field['id'])) {
        $field['id'] = 'f_' . $name;
    }
    require __DIR__ . '/../partials/field.php';
};
?>
<form method="post" action="<?= e($action) ?>" enctype="multipart/form-data" data-guard>
    <?= csrf_field() ?>
    <div class="grid-2" style="grid-template-columns:minmax(0,1.55fr) minmax(280px,1fr);align-items:start">
        <div class="card" style="margin-top:0">
            <div class="card__head"><h3>Details</h3></div>
            <div class="card__body">
                <div class="form-grid">
                    <?php foreach ($mainFields as $name => $field) { $renderField((string) $name, $field); } ?>
                </div>
            </div>
        </div>

        <div style="display:grid;gap:1.1rem">
            <?php if ($sideFields !== []): ?>
                <div class="card" style="margin-top:0">
                    <div class="card__head"><h3>Publishing &amp; meta</h3></div>
                    <div class="card__body">
                        <div class="form-grid" style="grid-template-columns:1fr">
                            <?php foreach ($sideFields as $name => $field) { $renderField((string) $name, $field); } ?>
                        </div>
                    </div>
                    <div class="card__foot" style="flex-direction:column;align-items:stretch">
                        <button class="btn btn--primary" type="submit"><?= icon('check') ?> <?= $isEdit ? 'Save changes' : 'Create ' . e($singular) ?></button>
                    </div>
                </div>
            <?php else: ?>
                <div class="card" style="margin-top:0">
                    <div class="card__body">
                        <button class="btn btn--primary w-100" type="submit"><?= icon('check') ?> <?= $isEdit ? 'Save changes' : 'Create ' . e($singular) ?></button>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($isEdit): ?>
                <div class="card" style="margin-top:0">
                    <div class="card__head"><h3>Record</h3><span class="badge">#<?= (int) $record['id'] ?></span></div>
                    <div class="card__body">
                        <dl class="kv">
                            <dt>Created</dt><dd><?= e(format_date($record['created_at'] ?? null, 'd M Y H:i')) ?></dd>
                            <?php if (!empty($record['updated_at'])): ?><dt>Updated</dt><dd><?= e(format_date($record['updated_at'], 'd M Y H:i')) ?></dd><?php endif; ?>
                        </dl>
                    </div>
                    <div class="card__foot">
                        <?php if (can(($permissionPrefix ?? $moduleKey) . '.delete')): ?>
                            <button class="btn btn--danger" type="submit" formaction="<?= e(url('admin/' . $moduleKey . '/delete/' . (int) $record['id'])) ?>" formmethod="post" formnovalidate
                                    onclick="return confirm('Delete this <?= e($singular) ?> permanently?')"><?= icon('trash') ?> Delete</button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</form>
