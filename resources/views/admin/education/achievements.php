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
        <div class="card__head"><h3><?= $editing ? 'Edit achievement' : 'Add achievement' ?></h3></div>
        <form method="post" action="<?= e(url('admin/education/achievements')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="_action" value="save">
            <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
            <div class="card__body">
                <div class="form-grid" style="grid-template-columns:1fr">
                    <?php foreach ([
                        ['name' => 'title', 'label' => 'Achievement', 'required' => true, 'value' => $editing['title'] ?? ''],
                        ['name' => 'issuer', 'label' => 'Awarded by', 'value' => $editing['issuer'] ?? ''],
                        ['name' => 'achieved_on', 'label' => 'Date', 'type' => 'date', 'value' => $editing['achieved_on'] ?? ''],
                        ['name' => 'icon', 'label' => 'Icon key', 'value' => $editing['icon'] ?? 'award'],
                        ['name' => 'link_url', 'label' => 'Link', 'value' => $editing['link_url'] ?? ''],
                        ['name' => 'image', 'label' => 'Image', 'value' => $editing['image'] ?? ''],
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
        <div class="card__head"><h3>Achievements (<?= count($records) ?>)</h3></div>
        <div class="table-wrap">
            <table class="table">
                <tbody>
                <?php foreach ($records as $rec): ?>
                    <tr>
                        <td><strong><?= e((string) $rec['title']) ?></strong><div class="form-hint"><?= e((string) ($rec['issuer'] ?? '')) ?> · <?= e(format_date($rec['achieved_on'] ?? null)) ?></div></td>
                        <td class="text-right">
                            <div class="table__actions">
                                <a class="btn btn--sm btn--ghost" href="<?= e(url('admin/education/achievements?id=' . (int) $rec['id'])) ?>"><?= icon('edit') ?></a>
                                <form method="post" action="<?= e(url('admin/education/achievements')) ?>" onsubmit="return confirm('Delete this achievement?')">
                                    <?= csrf_field() ?><input type="hidden" name="_action" value="delete"><input type="hidden" name="id" value="<?= (int) $rec['id'] ?>">
                                    <button class="btn btn--sm btn--danger" type="submit"><?= icon('trash') ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($records === []): ?><tr><td class="table-empty">No achievements yet.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
