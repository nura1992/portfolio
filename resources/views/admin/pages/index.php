<?php
/** @var array $pages $pagination $filters $statuses $head */
require __DIR__ . '/../partials/page-head.php';
?>
<div class="card">
    <div class="card__head" style="gap:.7rem">
        <form method="get" action="<?= e(url('admin/pages')) ?>" style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center">
            <input class="input" style="width:220px" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Search title or slug…">
            <select class="select" style="width:150px" name="status">
                <option value="">All statuses</option>
                <?php foreach ($statuses as $value => $label): ?>
                    <option value="<?= e($value) ?>"<?= $filters['status'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn--ghost btn--sm" type="submit"><?= icon('filter') ?> Filter</button>
            <?php if ($filters['q'] !== '' || $filters['status'] !== ''): ?>
                <a class="btn btn--sm" href="<?= e(url('admin/pages')) ?>">Reset</a>
            <?php endif; ?>
        </form>
        <span class="badge"><?= number_format((int) $pagination['total']) ?> pages</span>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr><th>Page</th><th>Sections</th><th>Status</th><th>Updated</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($pages as $pageRow): ?>
                <tr>
                    <td>
                        <div class="table__title">
                            <span class="stat-card__icon" style="position:static;width:38px;height:38px;border-radius:10px;flex:none">
                                <?= icon((int) $pageRow['is_home'] === 1 ? 'home' : 'layout') ?>
                            </span>
                            <span>
                                <strong><?= e((string) $pageRow['title']) ?>
                                    <?php if ((int) $pageRow['is_home'] === 1): ?><span class="badge badge--accent" style="margin-left:.35rem">Home</span><?php endif; ?>
                                </strong>
                                <small>/<?= e(ltrim((string) $pageRow['slug'], '/')) ?> · <?= e((string) $pageRow['template']) ?></small>
                            </span>
                        </div>
                    </td>
                    <td><span class="badge"><?= (int) $pageRow['section_count'] ?></span></td>
                    <td><?= e(ucfirst((string) $pageRow['status'])) ?></td>
                    <td class="text-muted"><?= e(format_date($pageRow['updated_at'], 'd M Y')) ?></td>
                    <td>
                        <div class="table__actions">
                            <a class="btn btn--sm btn--ghost" href="<?= e(url('admin/sections?page=' . (int) $pageRow['id'])) ?>" title="Sections"><?= icon('layers') ?></a>
                            <a class="btn btn--sm btn--ghost" href="<?= e(url(ltrim((string) $pageRow['slug'], '/'))) ?>" target="_blank" rel="noopener" title="Preview"><?= icon('eye') ?></a>
                            <?php if (can('pages.update')): ?>
                                <a class="btn btn--sm btn--navy" href="<?= e(url('admin/pages/edit/' . (int) $pageRow['id'])) ?>"><?= icon('edit') ?> Edit</a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($pages === []): ?>
                <tr><td colspan="5" class="table-empty">No pages match your filters.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ((int) $pagination['pages'] > 1): ?>
        <div class="card__foot" style="justify-content:space-between;align-items:center">
            <span class="form-hint">Page <?= (int) $pagination['page'] ?> of <?= (int) $pagination['pages'] ?></span>
            <div style="display:flex;gap:.4rem">
                <?php for ($p = 1; $p <= (int) $pagination['pages']; $p++): ?>
                    <?php if ($p === 1 || $p === (int) $pagination['pages'] || abs($p - (int) $pagination['page']) <= 2): ?>
                        <a class="btn btn--sm <?= $p === (int) $pagination['page'] ? 'btn--navy' : 'btn--ghost' ?>" href="<?= e(admin_url('admin/pages', array_filter(['q' => $filters['q'], 'status' => $filters['status'], 'page' => $p]))) ?>"><?= $p ?></a>
                    <?php elseif (abs($p - (int) $pagination['page']) === 3): ?>
                        <span class="text-muted">…</span>
                    <?php endif; ?>
                <?php endfor; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
