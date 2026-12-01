<?php
/** @var array $projects $pagination $categories $statusOptions $search $status $head */
require __DIR__ . '/../partials/page-head.php';
?>
<div class="card" style="margin-bottom:1.1rem">
    <div class="card__body" style="display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap;align-items:center">
        <form method="get" action="<?= e(url('admin/projects')) ?>" style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center">
            <input class="input" style="width:230px" type="search" name="q" value="<?= e($search) ?>" placeholder="Search projects…">
            <select class="select" style="width:160px" name="status">
                <option value="">All statuses</option>
                <?php foreach ($statusOptions as $value => $label): ?>
                    <option value="<?= e($value) ?>"<?= $status === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn--ghost btn--sm" type="submit"><?= icon('filter') ?> Filter</button>
        </form>
        <div class="pill-row">
            <span class="badge"><?= number_format((int) $pagination['total']) ?> projects</span>
            <?php foreach ($categories as $category): ?>
                <span class="chip"><?= e((string) $category['name']) ?> <strong><?= (int) $category['project_count'] ?></strong></span>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="grid-3">
    <?php foreach ($projects as $project): ?>
        <article class="card" style="margin-top:0;overflow:hidden;display:flex;flex-direction:column">
            <div style="position:relative;aspect-ratio:16/10;background:var(--surface-3)">
                <img src="<?= e(media_url((string) ($project['cover_image'] ?? ''), 'assets/img/project-default.svg')) ?>" alt="" style="width:100%;height:100%;object-fit:cover" loading="lazy">
                <div style="position:absolute;top:.6rem;left:.6rem;display:flex;gap:.35rem">
                    <?php if ((int) $project['is_featured'] === 1): ?><span class="badge badge--navy">Featured</span><?php endif; ?>
                    <span class="badge badge--<?= (int) $project['is_published'] === 1 ? 'success' : 'warning' ?>"><?= (int) $project['is_published'] === 1 ? 'Published' : 'Draft' ?></span>
                </div>
            </div>
            <div class="card__body" style="flex:1">
                <div class="form-hint" style="margin-bottom:.25rem"><?= e((string) ($project['category_name'] ?? 'Uncategorised')) ?> · <?= e(ucfirst(str_replace('_', ' ', (string) $project['status']))) ?></div>
                <h3 style="font-size:1.02rem"><?= e((string) $project['title']) ?></h3>
                <p class="form-hint" style="margin:.35rem 0 0"><?= e(truncate_text((string) $project['short_description'], 90)) ?></p>
                <div class="pill-row" style="margin-top:.6rem">
                    <span class="chip"><?= icon('image') ?> <?= (int) $project['media_count'] ?></span>
                    <span class="chip"><?= icon('eye') ?> <?= number_format((int) $project['views']) ?></span>
                </div>
            </div>
            <div class="card__foot" style="justify-content:space-between">
                <a class="btn btn--sm btn--ghost" href="<?= e(url('admin/projects/media/' . (int) $project['id'])) ?>"><?= icon('image') ?> Gallery</a>
                <div style="display:flex;gap:.35rem">
                    <a class="btn btn--sm btn--ghost" href="<?= e(url('projects/' . $project['slug'])) ?>" target="_blank" rel="noopener"><?= icon('eye') ?></a>
                    <a class="btn btn--sm btn--navy" href="<?= e(url('admin/projects/edit/' . (int) $project['id'])) ?>"><?= icon('edit') ?> Edit</a>
                </div>
            </div>
        </article>
    <?php endforeach; ?>
</div>
<?php if ($projects === []): ?>
    <div class="card"><div class="empty-state"><h3>No projects yet</h3><p>Add your first case study to populate the portfolio.</p>
        <a class="btn btn--primary" href="<?= e(url('admin/projects/create')) ?>"><?= icon('plus') ?> New project</a></div></div>
<?php endif; ?>
<?php if ((int) $pagination['pages'] > 1): ?>
    <div class="card"><div class="card__foot" style="justify-content:center">
        <?php for ($p = 1; $p <= (int) $pagination['pages']; $p++): ?>
            <a class="btn btn--sm <?= $p === (int) $pagination['page'] ? 'btn--navy' : 'btn--ghost' ?>" href="<?= e(admin_url('admin/projects', array_filter(['q' => $search, 'status' => $status, 'page' => $p]))) ?>"><?= $p ?></a>
        <?php endfor; ?>
    </div></div>
<?php endif; ?>
