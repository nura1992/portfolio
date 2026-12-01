<?php
/** @var array $section $items $definition $head */
require __DIR__ . '/../partials/page-head.php';
$editing = null;
$editId = (int) (app()->request()->query('item') ?? 0);
foreach ($items as $item) {
    if ((int) $item['id'] === $editId) { $editing = $item; }
}
$val = static fn (string $key) => e((string) ($editing[$key] ?? ''));
?>
<div class="grid-2" style="grid-template-columns:minmax(0,1fr) minmax(0,1.1fr);align-items:start">
    <div class="card" style="margin-top:0">
        <div class="card__head">
            <h3><?= $editing ? 'Edit item' : 'Add item' ?></h3>
            <?php if ($editing): ?><a class="btn btn--sm btn--ghost" href="<?= e(url('admin/sections/items/' . (int) $section['id'])) ?>"><?= icon('plus') ?> New item</a><?php endif; ?>
        </div>
        <form method="post" action="<?= e(url('admin/sections/items/' . (int) $section['id'])) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="item_action" value="save">
            <input type="hidden" name="item_id" value="<?= (int) ($editing['id'] ?? 0) ?>">
            <div class="card__body">
                <div class="form-grid" style="grid-template-columns:1fr">
                    <?php
                    foreach ([
                        ['name' => 'custom_title', 'label' => 'Title', 'required' => true, 'value' => $editing['title'] ?? ''],
                        ['name' => 'custom_subtitle', 'label' => 'Subtitle', 'value' => $editing['subtitle'] ?? ''],
                        ['name' => 'custom_body', 'label' => 'Body', 'type' => 'textarea', 'rows' => 4, 'value' => $editing['body'] ?? ''],
                        ['name' => 'custom_icon', 'label' => 'Icon key', 'value' => $editing['icon'] ?? '', 'hint' => 'e.g. shield, rocket, users, code, zap'],
                        ['name' => 'custom_url', 'label' => 'Link URL', 'value' => $editing['link_url'] ?? ''],
                        ['name' => 'custom_image', 'label' => 'Image path', 'value' => $editing['image'] ?? ''],
                    ] as $field) {
                        require __DIR__ . '/../partials/field.php';
                    }
                    ?>
                </div>
            </div>
            <div class="card__foot">
                <button class="btn btn--primary" type="submit"><?= icon('check') ?> <?= $editing ? 'Save item' : 'Add item' ?></button>
            </div>
        </form>
    </div>

    <div class="card" style="margin-top:0">
        <div class="card__head"><h3>Items (<?= count($items) ?>)</h3></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Title</th><th>Icon</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td>
                            <strong><?= e((string) ($item['title'] ?: 'Untitled')) ?></strong>
                            <div class="form-hint"><?= e(truncate_text((string) ($item['body'] ?? ''), 60)) ?></div>
                        </td>
                        <td><?php if (!empty($item['icon'])): ?><?= icon((string) $item['icon']) ?><?php endif; ?></td>
                        <td class="text-right">
                            <div class="table__actions">
                                <a class="btn btn--sm btn--ghost" href="<?= e(url('admin/sections/items/' . (int) $section['id'] . '?item=' . (int) $item['id'])) ?>"><?= icon('edit') ?></a>
                                <form method="post" action="<?= e(url('admin/sections/items/' . (int) $section['id'])) ?>" onsubmit="return confirm('Delete this item?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="item_action" value="delete">
                                    <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
                                    <button class="btn btn--sm btn--danger" type="submit"><?= icon('trash') ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($items === []): ?><tr><td colspan="3" class="table-empty">No items yet.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
