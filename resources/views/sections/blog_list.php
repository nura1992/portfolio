<?php
/** Blog listing: featured post + paginated grid + category filters. */
require_once __DIR__ . '/_helpers.php';
$pageNum = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 6;
$categorySlug = trim((string) ($_GET['category'] ?? ''));
$categories = app()->db()->select('SELECT c.*, (SELECT COUNT(*) FROM blog_posts p WHERE p.category_id = c.id AND p.status = "published") AS total FROM blog_categories c ORDER BY c.sort_order');

$where = "p.status = 'published' AND (p.published_at IS NULL OR p.published_at <= NOW())";
$params = [];
if ($categorySlug !== '') {
    $where .= ' AND c.slug = ?';
    $params[] = $categorySlug;
}
$total = (int) app()->db()->scalar("SELECT COUNT(*) FROM blog_posts p LEFT JOIN blog_categories c ON c.id = p.category_id WHERE $where", $params, 0);
$offset = ($pageNum - 1) * $perPage;
$posts = app()->db()->select(
    "SELECT p.*, c.name AS category_name, c.slug AS category_slug FROM blog_posts p
     LEFT JOIN blog_categories c ON c.id = p.category_id
     WHERE $where ORDER BY p.is_featured DESC, p.published_at DESC LIMIT $perPage OFFSET $offset",
    $params
);
$pages = (int) ceil($total / $perPage);
?>
<section class="<?= e(section_style_class($section)) ?>">
    <div class="container">
        <div class="filter-bar" data-reveal>
            <a class="filter-btn <?= $categorySlug === '' ? 'is-active' : '' ?>" href="<?= e(url('blog')) ?>">All posts</a>
            <?php foreach ($categories as $category): ?>
                <a class="filter-btn <?= $categorySlug === $category['slug'] ? 'is-active' : '' ?>" href="<?= e(url('blog?category=' . $category['slug'])) ?>">
                    <?= e($category['name']) ?> <span style="opacity:.6"><?= (int) $category['total'] ?></span>
                </a>
            <?php endforeach; ?>
        </div>
        <?php if ($posts === []): ?>
            <div class="empty-state">
                <?= icon('book') ?>
                <h3>No articles yet</h3>
                <p>New engineering notes are published regularly — check back soon.</p>
            </div>
        <?php else: ?>
            <div class="grid grid--3">
                <?php foreach ($posts as $i => $post): ?>
                    <article class="post-card" data-reveal data-reveal-delay="<?= $i * 50 ?>">
                        <a class="post-card__media" href="<?= e(url('blog/' . $post['slug'])) ?>">
                            <img src="<?= e(media_url((string) ($post['cover_image'] ?? ''), 'assets/img/blog-default.svg')) ?>" alt="<?= e($post['title']) ?>" loading="lazy">
                        </a>
                        <div class="post-card__body">
                            <div class="post-card__meta">
                                <?php if (!empty($post['category_name'])): ?><span class="badge" style="font-size:.7rem"><?= e($post['category_name']) ?></span><?php endif; ?>
                                <span><?= e(format_date($post['published_at'] ?? null)) ?></span>
                                <?php if (!empty($post['reading_minutes'])): ?><span><?= (int) $post['reading_minutes'] ?> min read</span><?php endif; ?>
                            </div>
                            <h3><a href="<?= e(url('blog/' . $post['slug'])) ?>"><?= e($post['title']) ?></a></h3>
                            <p><?= e(truncate_text((string) ($post['excerpt'] ?? ''), 130)) ?></p>
                            <a class="link-arrow mt-2" href="<?= e(url('blog/' . $post['slug'])) ?>">Read article <?= icon('arrow-right') ?></a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <?php if ($pages > 1): ?>
                <nav class="pagination" aria-label="Blog pagination">
                    <?php for ($p = 1; $p <= $pages; $p++): ?>
                        <?php $link = url('blog') . '?' . http_build_query(array_filter(['category' => $categorySlug, 'page' => $p > 1 ? $p : null])); ?>
                        <?php if ($p === $pageNum): ?>
                            <span class="is-current" aria-current="page"><?= $p ?></span>
                        <?php else: ?>
                            <a href="<?= e($link) ?>"><?= $p ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
