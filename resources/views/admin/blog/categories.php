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
        <form method="post" action="<?= e(url('admin/blog/categories')) ?>">
            <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
            <div class="card__body">
                <div class="form-grid" style="grid-template-columns:1fr">
                    <?php foreach ([
                        ['name' => 'name', 'label' => 'Name', 'required' => true, 'value' => $editing['name'] ?? ''],
                        ['name' => 'description', 'label' => 'Description', 'value' => $editing['description'] ?? ''],
                        ['name' => 'color', 'label' => 'Colour', 'type' => 'color', 'value' => $editing['color'] ?? '#2563eb'],
                        ['name' => 'sort_order', 'label' => 'Order', 'type' => 'number', 'value' => $editing['sort_order'] ?? 0],
                    ] as $field) { require __DIR__ . '/../partials/field.php'; } ?>
                </div>
            </div>
            <div class="card__foot"><button class="btn btn--primary" type="submit"><?= icon('check') ?> Save</button></div>
        </form>
    </div>
    <div class="card" style="margin-top:0">
        <div class="card__head"><h3>Categories</h3></div>
        <div class="table-wrap">
            <table class="table">
                <tbody>
                <?php foreach ($categories as $category): ?>
                    <tr>
                        <td>
                            <div style="display:flex;align-items:center;gap:.6rem">
                                <span style="width:10px;height:10px;border-radius:50%;background:<?= e((string) $category['color']) ?>"></span>
                                <div><strong><?= e((string) $category['name']) ?></strong><div class="form-hint"><?= (int) $category['post_count'] ?> posts</div></div>
                            </div>
                        </td>
                        <td class="text-right">
                            <div class="table__actions">
                                <a class="btn btn--sm btn--ghost" href="<?= e(url('admin/blog/categories?id=' . (int) $category['id'])) ?>"><?= icon('edit') ?></a>
                                <form method="post" action="<?= e(url('admin/blog/categories')) ?>" onsubmit="return confirm('Delete this category?')">
                                    <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $category['id'] ?>">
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
