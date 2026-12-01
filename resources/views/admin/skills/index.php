<?php
/** @var array $rows $categories $head */
require __DIR__ . '/../partials/page-head.php';
$byCategory = [];
foreach ($rows as $row) {
    $byCategory[(string) ($row['category_name'] ?? 'Uncategorised')][] = $row;
}
?>
<div class="card" style="margin-bottom:1.1rem">
    <div class="card__body" style="display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap">
        <div class="pill-row">
            <?php foreach ($categories as $category): ?>
                <span class="chip"><?= icon((string) ($category['icon'] ?: 'zap')) ?> <?= e((string) $category['name']) ?> <strong><?= (int) $category['skill_count'] ?></strong></span>
            <?php endforeach; ?>
        </div>
        <a class="btn btn--ghost" href="<?= e(url('admin/skills/categories')) ?>"><?= icon('settings') ?> Manage categories</a>
    </div>
</div>

<?php foreach ($byCategory as $categoryName => $skills): ?>
    <div class="card">
        <div class="card__head"><h3><?= e($categoryName) ?></h3><span class="badge"><?= count($skills) ?></span></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Skill</th><th style="width:220px">Level</th><th>Years</th><th>Featured</th><th>Visible</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($skills as $skill): ?>
                    <tr>
                        <td><strong><?= e((string) $skill['name']) ?></strong>
                            <?php if (!empty($skill['description'])): ?><div class="form-hint"><?= e(truncate_text((string) $skill['description'], 80)) ?></div><?php endif; ?>
                        </td>
                        <td>
                            <div class="progress" title="<?= (int) $skill['level'] ?>%"><span style="width:<?= (int) $skill['level'] ?>%"></span></div>
                            <span class="form-hint"><?= (int) $skill['level'] ?>%</span>
                        </td>
                        <td><?= $skill['years'] !== null ? (int) $skill['years'] : '—' ?></td>
                        <td><?= (int) $skill['is_featured'] === 1 ? '<span class="badge badge--accent">Featured</span>' : '—' ?></td>
                        <td>
                            <form method="post" action="<?= e(url('admin/skills/toggle/' . (int) $skill['id'] . '?column=is_visible')) ?>">
                                <?= csrf_field() ?>
                                <button class="btn btn--sm btn--ghost" type="submit"><?= (int) $skill['is_visible'] === 1 ? '<span class="badge badge--success badge--dot">Visible</span>' : '<span class="badge">Hidden</span>' ?></button>
                            </form>
                        </td>
                        <td class="text-right"><a class="btn btn--sm btn--navy" href="<?= e(url('admin/skills/edit/' . (int) $skill['id'])) ?>"><?= icon('edit') ?> Edit</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endforeach; ?>
<?php if ($rows === []): ?>
    <div class="card"><div class="empty-state"><h3>No skills yet</h3><p>Add your first skill to populate the matrix and CVs.</p>
        <a class="btn btn--primary" href="<?= e(url('admin/skills/create')) ?>"><?= icon('plus') ?> Add skill</a></div></div>
<?php endif; ?>
