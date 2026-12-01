<?php
/** @var array $menus $menu $items $pages $head */
require __DIR__ . '/../partials/page-head.php';
?>
<div class="card" style="margin-bottom:1.1rem">
    <div class="card__body" style="display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap;align-items:center">
        <div class="pill-row">
            <?php foreach ($menus as $item): ?>
                <a class="btn btn--sm <?= (int) $item['id'] === (int) ($menu['id'] ?? 0) ? 'btn--navy' : 'btn--ghost' ?>" href="<?= e(url('admin/navigation?menu=' . (int) $item['id'])) ?>">
                    <?= e((string) $item['name']) ?> <span class="badge"><?= (int) $item['item_count'] ?></span>
                </a>
            <?php endforeach; ?>
        </div>
        <button class="btn btn--ghost btn--sm" type="button" data-modal-open="new-menu-modal"><?= icon('plus') ?> New menu</button>
    </div>
</div>

<?php if ($menu !== null): ?>
<form method="post" action="<?= e(url('admin/navigation?menu=' . (int) $menu['id'])) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="nav_action" value="save_item">
    <div class="card" style="margin-bottom:1.1rem">
        <div class="card__head"><h3>Menu settings</h3><span class="badge"><?= e((string) $menu['slug']) ?></span></div>
        <div class="card__body">
            <div class="form-grid form-grid--3">
                <div class="form-field"><label for="menu_name">Menu name</label><input class="input" id="menu_name" name="menu_name" value="<?= e((string) $menu['name']) ?>"></div>
                <div class="form-field"><label for="location">Location</label>
                    <select class="select" id="location" name="location">
                        <?php foreach (['header' => 'Header', 'mobile' => 'Mobile drawer', 'footer' => 'Footer column', 'footer_legal' => 'Footer legal'] as $value => $label): ?>
                            <option value="<?= e($value) ?>"<?= (string) $menu['location'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-field"><label>Active</label>
                    <input type="hidden" name="is_active" value="0">
                    <label class="switch"><input type="checkbox" name="is_active" value="1"<?= (int) $menu['is_active'] === 1 ? ' checked' : '' ?>><span>Menu is active</span></label>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card__head"><h3>Links (<?= count($items) ?>)</h3><span class="form-hint">Order matters — use the arrows to move links.</span></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th style="width:74px">Order</th><th>Label</th><th>URL</th><th>Icon</th><th>Parent</th><th>Target</th><th>Visible</th><th>Highlight</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($items as $index => $item): ?>
                    <tr style="<?= (int) $item['depth'] > 0 ? 'background:var(--surface-2)' : '' ?>">
                        <td>
                            <?php if ((int) $item['depth'] === 0): ?>
                            <div style="display:flex;gap:2px">
                                <button class="btn btn--icon btn--ghost btn--sm" type="submit" formaction="<?= e(url('admin/navigation?menu=' . (int) $menu['id'])) ?>" name="nav_action" value="move"
                                        onclick="this.form.querySelector('[name=item_id]').value='<?= (int) $item['id'] ?>';this.form.querySelector('[name=direction]').value='up'"><?= icon('arrow-up') ?></button>
                                <button class="btn btn--icon btn--ghost btn--sm" type="submit" formaction="<?= e(url('admin/navigation?menu=' . (int) $menu['id'])) ?>" name="nav_action" value="move"
                                        onclick="this.form.querySelector('[name=item_id]').value='<?= (int) $item['id'] ?>';this.form.querySelector('[name=direction]').value='down'"><?= icon('arrow-down') ?></button>
                            </div>
                            <?php else: ?>
                                <span class="form-hint">↳ child</span>
                            <?php endif; ?>
                        </td>
                        <td><input class="input" name="items[<?= (int) $item['id'] ?>][label]" value="<?= e((string) $item['label']) ?>" style="min-width:130px"></td>
                        <td><input class="input" name="items[<?= (int) $item['id'] ?>][url]" value="<?= e((string) $item['url']) ?>" style="min-width:170px"></td>
                        <td><input class="input" name="items[<?= (int) $item['id'] ?>][icon]" value="<?= e((string) ($item['icon'] ?? '')) ?>" style="width:90px"></td>
                        <td>
                            <select class="select" name="items[<?= (int) $item['id'] ?>][parent_id]" style="width:120px">
                                <option value="0">Top level</option>
                                <?php foreach ($items as $candidate): ?>
                                    <?php if ((int) $candidate['depth'] === 0 && (int) $candidate['id'] !== (int) $item['id']): ?>
                                        <option value="<?= (int) $candidate['id'] ?>"<?= (int) ($item['parent_id'] ?? 0) === (int) $candidate['id'] ? ' selected' : '' ?>><?= e((string) $candidate['label']) ?></option>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td>
                            <select class="select" name="items[<?= (int) $item['id'] ?>][target]" style="width:100px">
                                <option value="_self"<?= (string) $item['target'] === '_self' ? ' selected' : '' ?>>Same tab</option>
                                <option value="_blank"<?= (string) $item['target'] === '_blank' ? ' selected' : '' ?>>New tab</option>
                            </select>
                        </td>
                        <td>
                            <input type="hidden" name="items[<?= (int) $item['id'] ?>][is_visible]" value="0">
                            <input type="checkbox" name="items[<?= (int) $item['id'] ?>][is_visible]" value="1" style="accent-color:var(--accent)"<?= (int) $item['is_visible'] === 1 ? ' checked' : '' ?>>
                        </td>
                        <td>
                            <input type="hidden" name="items[<?= (int) $item['id'] ?>][highlight]" value="0">
                            <input type="checkbox" name="items[<?= (int) $item['id'] ?>][highlight]" value="1" style="accent-color:var(--accent)"<?= (int) $item['highlight'] === 1 ? ' checked' : '' ?>>
                        </td>
                        <td class="text-right">
                            <input type="hidden" name="items[<?= (int) $item['id'] ?>][sort_order]" value="<?= (int) $item['sort_order'] ?>">
                            <button class="btn btn--sm btn--danger" type="submit" formaction="<?= e(url('admin/navigation?menu=' . (int) $menu['id'])) ?>" name="nav_action" value="delete_item"
                                    onclick="this.form.querySelector('[name=item_id]').value='<?= (int) $item['id'] ?>'" formnovalidate><?= icon('trash') ?></button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <tr style="background:var(--surface-2)">
                    <td><strong>New</strong></td>
                    <td><input class="input" name="new_label" placeholder="Label"></td>
                    <td><input class="input" name="new_url" placeholder="/page or https://…" value="/"></td>
                    <td><input class="input" name="new_icon" placeholder="link" style="width:90px"></td>
                    <td>
                        <select class="select" name="new_parent_id" style="width:120px">
                            <option value="0">Top level</option>
                            <?php foreach ($items as $candidate): ?>
                                <?php if ((int) $candidate['depth'] === 0): ?><option value="<?= (int) $candidate['id'] ?>"><?= e((string) $candidate['label']) ?></option><?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td colspan="2" class="form-hint">Visible by default</td>
                    <td><input type="checkbox" name="new_highlight" value="1" style="accent-color:var(--accent)"></td>
                    <td></td>
                </tr>
                </tbody>
            </table>
        </div>
        <input type="hidden" name="item_id" value="">
        <input type="hidden" name="direction" value="up">
        <div class="card__foot" style="justify-content:space-between">
            <span class="form-hint">Published pages: <?= count($pages) ?> — copy a slug into the URL field.</span>
            <button class="btn btn--primary" type="submit"><?= icon('check') ?> Save navigation</button>
        </div>
    </div>
</form>
<?php endif; ?>

<div class="modal" id="new-menu-modal">
    <div class="modal__panel">
        <div class="modal__head"><h3>New menu</h3><button class="modal__close" type="button" data-modal-close><?= icon('close') ?></button></div>
        <form method="post" action="<?= e(url('admin/navigation')) ?>">
            <?= csrf_field() ?><input type="hidden" name="nav_action" value="create_menu">
            <div class="modal__body">
                <div class="form-grid" style="grid-template-columns:1fr">
                    <div class="form-field"><label for="nm">Menu name</label><input class="input" id="nm" name="menu_name" required></div>
                    <div class="form-field"><label for="nloc">Location</label>
                        <select class="select" id="nloc" name="location">
                            <?php foreach (['footer' => 'Footer column', 'header' => 'Header', 'mobile' => 'Mobile drawer', 'footer_legal' => 'Footer legal'] as $value => $label): ?><option value="<?= e($value) ?>"><?= e($label) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal__foot"><button class="btn btn--ghost" type="button" data-modal-close>Cancel</button><button class="btn btn--primary" type="submit">Create menu</button></div>
        </form>
    </div>
</div>
