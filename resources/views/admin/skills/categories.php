<?php
/** @var array $categories $head */
require __DIR__ . '/../partials/page-head.php';
$editing = null;
$editId = (int) (app()->request()->query('id') ?? 0);
foreach ($categories as $category) { if ((int) $category['id'] === $editId) { $editing = $category; } }
?>
<div class="grid-2" style="grid-template-columns:minmax(0,1fr) minmax(0,1.2fr);align-items:start">
    <div class="card" style="margin-top:0">
        <div class="card__head"><h3><?= $editing ? 'Edit category' : 'New category' ?></h3></div>
        <form method="post" action="<?= e(url('admin/skills/categories')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
            <div class="card__body">
                <div class="form-grid" style="grid-template-columns:1fr">
                    <?php foreach ([
                        ['name' => 'name', 'label' => 'Category name', 'required' => true, 'value' => $editing['name'] ?? ''],
                        ['name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'rows' => 3, 'value' => $editing['description'] ?? ''],
                        ['name' => 'icon', 'label' => 'Icon key', 'value' => $editing['icon'] ?? 'zap'],
                        ['name' => 'sort_order', 'label' => 'Display order', 'type' => 'number', 'value' => $editing['sort_order'] ?? 0],
                    ] as $field) { require __DIR__ . '/../partials/field.php'; } ?>
                </div>
            </div>
            <div class="card__foot">
                <?php if ($editing): ?><a class="btn btn--ghost" href="<?= e(url('admin/skills/categories')) ?>">Cancel</a><?php endif; ?>
                <button class="btn btn--primary" type="submit"><?= icon('check') ?> Save</button>
            </div>
        </form>
    </div>
    <div class="card" style="margin-top:0">
        <div class="card__head"><h3>Categories (<?= count($categories) ?>)</h3></div>
        <div class="table-wrap">
            <table class="table">
                <tbody>
                <?php foreach ($categories as $category): ?>
                    <tr>
                        <td>
                            <div style="display:flex;align-items:center;gap:.6rem">
                                <span class="stat-card__icon" style="position:static;width:32px;height:32px;border-radius:9px"><?= icon((string) ($category['icon'] ?: 'zap')) ?></span>
                                <div>
                                    <strong><?= e((string) $category['name']) ?></strong>
                                    <div class="form-hint"><?= (int) $category['skill_count'] ?> skills</div>
                                </div>
                            </div>
                        </td>
                        <td class="text-right">
                            <div class="table__actions">
                                <a class="btn btn--sm btn--ghost" href="<?= e(url('admin/skills/categories?id=' . (int) $category['id'])) ?>"><?= icon('edit') ?></a>
                                <form method="post" action="<?= e(url('admin/skills/categories')) ?>" onsubmit="return confirm('Delete this category? Skills stay but become uncategorised.')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $category['id'] ?>">
                                    <button class="btn btn--sm btn--danger" type="submit"><?= icon('trash') ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
