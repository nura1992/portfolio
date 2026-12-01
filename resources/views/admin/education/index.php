<?php
/** @var array $records $tabs $tab $head */
require __DIR__ . '/../partials/page-head.php';
$editing = null;
$editId = (int) (app()->request()->query('id') ?? 0);
foreach ($records as $rec) { if ((int) $rec['id'] === $editId) { $editing = $rec; } }
?>
<div class="tabs">
    <?php foreach ($tabs as $key => $item): ?><a class="<?= $tab === $key ? 'is-active' : '' ?>" href="<?= e(url($item['url'])) ?>"><?= e($item['label']) ?></a><?php endforeach; ?>
</div>
<div class="grid-2" style="grid-template-columns:minmax(0,1fr) minmax(0,1.25fr);align-items:start">
    <div class="card" style="margin-top:0">
        <div class="card__head"><h3><?= $editing ? 'Edit qualification' : 'Add qualification' ?></h3>
            <?php if ($editing): ?><a class="btn btn--sm btn--ghost" href="<?= e(url('admin/education')) ?>"><?= icon('plus') ?> New</a><?php endif; ?>
        </div>
        <form method="post" action="<?= e(url('admin/education')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="_action" value="save">
            <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
            <div class="card__body">
                <div class="form-grid" style="grid-template-columns:1fr">
                    <?php foreach ([
                        ['name' => 'qualification', 'label' => 'Qualification', 'required' => true, 'value' => $editing['qualification'] ?? '', 'placeholder' => 'e.g. B.Sc. Computer Science'],
                        ['name' => 'institution', 'label' => 'Institution', 'required' => true, 'value' => $editing['institution'] ?? ''],
                        ['name' => 'field_of_study', 'label' => 'Field of study', 'value' => $editing['field_of_study'] ?? ''],
                        ['name' => 'start_year', 'label' => 'Start year', 'type' => 'number', 'value' => $editing['start_year'] ?? ''],
                        ['name' => 'end_year', 'label' => 'End year', 'type' => 'number', 'value' => $editing['end_year'] ?? '', 'hint' => 'Leave blank if in progress.'],
                        ['name' => 'grade', 'label' => 'Grade', 'value' => $editing['grade'] ?? ''],
                        ['name' => 'location', 'label' => 'Location', 'value' => $editing['location'] ?? ''],
                        ['name' => 'logo', 'label' => 'Logo path', 'value' => $editing['logo'] ?? ''],
                        ['name' => 'certificate_url', 'label' => 'Certificate link', 'value' => $editing['certificate_url'] ?? ''],
                        ['name' => 'description', 'label' => 'Notes', 'type' => 'textarea', 'value' => $editing['description'] ?? ''],
                        ['name' => 'sort_order', 'label' => 'Display order', 'type' => 'number', 'value' => $editing['sort_order'] ?? 0],
                    ] as $field) { require __DIR__ . '/../partials/field.php'; } ?>
                    <input type="hidden" name="is_visible" value="0">
                    <label class="switch"><input type="checkbox" name="is_visible" value="1"<?= (int) ($editing['is_visible'] ?? 1) === 1 ? ' checked' : '' ?>><span>Visible on site</span></label>
                </div>
            </div>
            <div class="card__foot"><button class="btn btn--primary" type="submit"><?= icon('check') ?> Save</button></div>
        </form>
    </div>
    <div class="card" style="margin-top:0">
        <div class="card__head"><h3>Education (<?= count($records) ?>)</h3></div>
        <div class="table-wrap">
            <table class="table">
                <tbody>
                <?php foreach ($records as $rec): ?>
                    <tr>
                        <td>
                            <strong><?= e((string) $rec['qualification']) ?></strong>
                            <div class="form-hint"><?= e((string) $rec['institution']) ?> · <?= e(trim((string) ($rec['start_year'] ?? '') . '–' . (string) ($rec['end_year'] ?? ''), '–')) ?></div>
                        </td>
                        <td><?= (int) $rec['is_visible'] === 1 ? '<span class="badge badge--success badge--dot">Visible</span>' : '<span class="badge">Hidden</span>' ?></td>
                        <td class="text-right">
                            <div class="table__actions">
                                <a class="btn btn--sm btn--ghost" href="<?= e(url('admin/education?id=' . (int) $rec['id'])) ?>"><?= icon('edit') ?></a>
                                <form method="post" action="<?= e(url('admin/education')) ?>" onsubmit="return confirm('Delete this qualification?')">
                                    <?= csrf_field() ?><input type="hidden" name="_action" value="delete"><input type="hidden" name="id" value="<?= (int) $rec['id'] ?>">
                                    <button class="btn btn--sm btn--danger" type="submit"><?= icon('trash') ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($records === []): ?><tr><td class="table-empty">No education records yet.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
