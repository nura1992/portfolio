<?php
/** @var array $posts $pagination $categories $search $status $pendingComments $head */
require __DIR__ . '/../partials/page-head.php';
?>
<div class="card" style="margin-bottom:1.1rem">
    <div class="card__body" style="display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap;align-items:center">
        <form method="get" action="<?= e(url('admin/blog')) ?>" style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center">
            <input class="input" style="width:240px" type="search" name="q" value="<?= e($search) ?>" placeholder="Search posts…">
            <select class="select" style="width:150px" name="status">
                <option value="">All statuses</option>
                <?php foreach (['published' => 'Published', 'draft' => 'Draft', 'scheduled' => 'Scheduled'] as $value => $label): ?>
                    <option value="<?= e($value) ?>"<?= $status === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn--ghost btn--sm" type="submit"><?= icon('filter') ?> Filter</button>
        </form>
        <div class="pill-row">
            <span class="badge"><?= (int) $pagination['total'] ?> posts</span>
            <?php if ($pendingComments > 0): ?><a class="badge badge--accent" href="<?= e(url('admin/blog/comments')) ?>"><?= (int) $pendingComments ?> comments awaiting</a><?php endif; ?>
        </div>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Post</th><th>Category</th><th>Status</th><th>Views</th><th>Updated</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($posts as $post): ?>
                <tr>
                    <td>
                        <div class="table__title">
                            <img class="table__thumb" src="<?= e(media_url((string) ($post['cover_image'] ?? ''), 'assets/img/blog-default.svg')) ?>" alt="">
                            <span>
                                <strong><?= e((string) $post['title']) ?></strong>
                                <small>/<?= e((string) $post['slug']) ?> · <?= e((string) ($post['author_name'] ?? 'Unknown')) ?></small>
                            </span>
                        </div>
                    </td>
                    <td><?= e((string) ($post['category_name'] ?? '—')) ?></td>
                    <td>
                        <span class="badge badge--<?= (string) $post['status'] === 'published' ? 'success' : 'warning' ?> badge--dot"><?= e(ucfirst((string) $post['status'])) ?></span>
                        <?php if ((int) $post['is_featured'] === 1): ?><span class="badge badge--accent">Featured</span><?php endif; ?>
                    </td>
                    <td><?= number_format((int) $post['views']) ?></td>
                    <td class="text-muted"><?= e(format_date($post['updated_at'] ?? $post['created_at'], 'd M Y')) ?></td>
                    <td>
                        <div class="table__actions">
                            <a class="btn btn--sm btn--ghost" href="<?= e(url('blog/' . $post['slug'])) ?>" target="_blank" rel="noopener"><?= icon('eye') ?></a>
                            <?php if (can('blog.manage')): ?>
                                <form method="post" action="<?= e(url('admin/blog/publish/' . (int) $post['id'])) ?>">
                                    <?= csrf_field() ?>
                                    <button class="btn btn--sm btn--ghost" type="submit" title="Toggle publish"><?= icon((string) $post['status'] === 'published' ? 'lock' : 'check') ?></button>
                                </form>
                                <a class="btn btn--sm btn--navy" href="<?= e(url('admin/blog/edit/' . (int) $post['id'])) ?>"><?= icon('edit') ?> Edit</a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($posts === []): ?><tr><td colspan="6" class="table-empty">No posts yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ((int) $pagination['pages'] > 1): ?>
        <div class="card__foot" style="justify-content:center">
            <?php for ($p = 1; $p <= (int) $pagination['pages']; $p++): ?>
                <a class="btn btn--sm <?= $p === (int) $pagination['page'] ? 'btn--navy' : 'btn--ghost' ?>" href="<?= e(admin_url('admin/blog', array_filter(['q' => $search, 'status' => $status, 'page' => $p]))) ?>"><?= $p ?></a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</div>
