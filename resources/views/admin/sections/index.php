<?php
/** @var array $pageRow $pages $sections $registry $head */
require __DIR__ . '/../partials/page-head.php';
$previewBase = url(ltrim((string) $pageRow['slug'], '/'));
?>
<div class="card" style="margin-bottom:1.1rem">
    <div class="card__body" style="display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap;align-items:center">
        <form method="get" action="<?= e(url('admin/sections')) ?>" style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap">
            <label class="label" for="page-switch" style="margin:0">Editing page</label>
            <select class="select" id="page-switch" name="page" style="width:260px" onchange="this.form.submit()">
                <?php foreach ($pages as $item): ?>
                    <option value="<?= (int) $item['id'] ?>"<?= (int) $item['id'] === (int) $pageRow['id'] ? ' selected' : '' ?>>
                        <?= e((string) $item['title']) ?><?= (int) $item['is_home'] === 1 ? ' (home)' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <noscript><button class="btn btn--sm btn--ghost" type="submit">Switch</button></noscript>
        </form>
        <div class="pill-row">
            <span class="badge"><?= count($sections) ?> sections</span>
            <span class="badge badge--success"><?= count(array_filter($sections, static fn ($s) => (int) $s['is_visible'] === 1)) ?> visible</span>
        </div>
    </div>
</div>

<div class="card">
    <div class="card__head">
        <h3>Page structure</h3>
        <a class="btn btn--sm btn--primary" href="<?= e(url('admin/sections/create?page=' . (int) $pageRow['id'])) ?>"><?= icon('plus') ?> Add section</a>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th style="width:60px">Order</th><th>Section</th><th>Type</th><th>Visibility</th><th style="width:290px"></th></tr></thead>
            <tbody>
            <?php foreach ($sections as $index => $section): ?>
                <?php $def = $registry[$section['type']] ?? ['label' => $section['type'], 'icon' => 'sparkles']; ?>
                <tr>
                    <td>
                        <div style="display:flex;flex-direction:column;gap:2px">
                            <form method="post" action="<?= e(url('admin/sections/move/' . (int) $section['id'] . '?direction=up')) ?>">
                                <?= csrf_field() ?><input type="hidden" name="direction" value="up">
                                <button class="btn btn--icon btn--ghost btn--sm" type="submit" title="Move up"<?= $index === 0 ? ' disabled' : '' ?>><?= icon('arrow-up') ?></button>
                            </form>
                            <form method="post" action="<?= e(url('admin/sections/move/' . (int) $section['id'] . '?direction=down')) ?>">
                                <?= csrf_field() ?><input type="hidden" name="direction" value="down">
                                <button class="btn btn--icon btn--ghost btn--sm" type="submit" title="Move down"<?= $index === count($sections) - 1 ? ' disabled' : '' ?>><?= icon('arrow-down') ?></button>
                            </form>
                        </div>
                    </td>
                    <td>
                        <div class="table__title">
                            <span class="stat-card__icon" style="position:static;width:38px;height:38px;border-radius:10px;flex:none"><?= icon($def['icon']) ?></span>
                            <span>
                                <strong><?= e((string) ($section['name'] ?: $section['type'])) ?></strong>
                                <small><?= e(truncate_text((string) ($section['heading'] ?? ''), 60)) ?></small>
                            </span>
                        </div>
                    </td>
                    <td><span class="badge"><?= e((string) $section['type']) ?></span></td>
                    <td>
                        <?php if ((int) $section['is_visible'] === 1): ?>
                            <span class="badge badge--success badge--dot">Visible</span>
                        <?php else: ?>
                            <span class="badge badge--warning">Hidden</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="table__actions">
                            <a class="btn btn--sm btn--ghost" href="<?= e($previewBase) ?>#section-<?= (int) $section['id'] ?>" target="_blank" rel="noopener" title="View on the site"><?= icon('eye') ?></a>
                            <form method="post" action="<?= e(url('admin/sections/toggle/' . (int) $section['id'])) ?>">
                                <?= csrf_field() ?>
                                <button class="btn btn--sm btn--ghost" type="submit" title="<?= (int) $section['is_visible'] === 1 ? 'Hide' : 'Show' ?>"><?= icon((int) $section['is_visible'] === 1 ? 'lock' : 'check') ?></button>
                            </form>
                            <a class="btn btn--sm btn--navy" href="<?= e(url('admin/sections/edit/' . (int) $section['id'])) ?>"><?= icon('edit') ?> Edit</a>
                            <form method="post" action="<?= e(url('admin/sections/duplicate/' . (int) $section['id'])) ?>">
                                <?= csrf_field() ?>
                                <button class="btn btn--sm btn--ghost" type="submit" title="Duplicate"><?= icon('copy') ?></button>
                            </form>
                            <form method="post" action="<?= e(url('admin/sections/delete/' . (int) $section['id'])) ?>" onsubmit="return confirm('Remove this section from the page?')">
                                <?= csrf_field() ?>
                                <button class="btn btn--sm btn--danger" type="submit" title="Delete"><?= icon('trash') ?></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($sections === []): ?>
                <tr><td colspan="5" class="table-empty">This page has no sections yet. Add a hero to get started.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card__foot" style="justify-content:space-between">
        <span class="form-hint">Changes apply immediately to the public page. Hidden sections keep their content.</span>
        <a class="btn btn--ghost" href="<?= e($previewBase) ?>" target="_blank" rel="noopener"><?= icon('external') ?> Preview live page</a>
    </div>
</div>
