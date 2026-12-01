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
        <div class="card__head"><h3><?= $editing ? 'Edit certification' : 'Add certification' ?></h3></div>
        <form method="post" action="<?= e(url('admin/education/certifications')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="_action" value="save">
            <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
            <div class="card__body">
                <div class="form-grid" style="grid-template-columns:1fr">
                    <?php foreach ([
                        ['name' => 'name', 'label' => 'Certification name', 'required' => true, 'value' => $editing['name'] ?? ''],
                        ['name' => 'issuer', 'label' => 'Issuing body', 'required' => true, 'value' => $editing['issuer'] ?? ''],
                        ['name' => 'issue_date', 'label' => 'Issue date', 'type' => 'date', 'value' => $editing['issue_date'] ?? ''],
                        ['name' => 'expiry_date', 'label' => 'Expiry date', 'type' => 'date', 'value' => $editing['expiry_date'] ?? ''],
                        ['name' => 'credential_id', 'label' => 'Credential ID', 'value' => $editing['credential_id'] ?? ''],
                        ['name' => 'credential_url', 'label' => 'Verification URL', 'value' => $editing['credential_url'] ?? ''],
                        ['name' => 'image', 'label' => 'Badge image', 'value' => $editing['image'] ?? ''],
                        ['name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'value' => $editing['description'] ?? ''],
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
        <div class="card__head"><h3>Certifications (<?= count($records) ?>)</h3></div>
        <div class="table-wrap">
            <table class="table">
                <tbody>
                <?php foreach ($records as $rec): ?>
                    <tr>
                        <td><strong><?= e((string) $rec['name']) ?></strong><div class="form-hint"><?= e((string) $rec['issuer']) ?> · <?= e(format_date($rec['issue_date'] ?? null)) ?></div></td>
                        <td class="text-right">
                            <div class="table__actions">
                                <a class="btn btn--sm btn--ghost" href="<?= e(url('admin/education/certifications?id=' . (int) $rec['id'])) ?>"><?= icon('edit') ?></a>
                                <form method="post" action="<?= e(url('admin/education/certifications')) ?>" onsubmit="return confirm('Delete this certification?')">
                                    <?= csrf_field() ?><input type="hidden" name="_action" value="delete"><input type="hidden" name="id" value="<?= (int) $rec['id'] ?>">
                                    <button class="btn btn--sm btn--danger" type="submit"><?= icon('trash') ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($records === []): ?><tr><td class="table-empty">No certifications yet.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
