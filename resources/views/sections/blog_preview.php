<?php
/** Latest blog posts preview. */
require_once __DIR__ . '/_helpers.php';
$limit = (int) ($section['settings']['limit'] ?? 3);
$posts = app()->db()->select(
    "SELECT p.*, c.name AS category_name, c.slug AS category_slug FROM blog_posts p
     LEFT JOIN blog_categories c ON c.id = p.category_id
     WHERE p.status = 'published' AND (p.published_at IS NULL OR p.published_at <= NOW())
     ORDER BY p.is_featured DESC, p.published_at DESC LIMIT " . max(1, min(9, $limit))
);
if ($posts === []) { return; }
?>
<section class="<?= e(section_style_class($section)) ?>">
    <div class="container">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-end;gap:1.5rem">
            <?= section_head($section) ?>
            <?php if (!empty($section['button_label'])): ?><div class="btn-row" style="padding-bottom:2.6rem"><?= section_button($section) ?></div><?php endif; ?>
        </div>
        <div class="grid grid--3">
            <?php foreach ($posts as $i => $post): ?>
                <article class="post-card" data-reveal data-reveal-delay="<?= $i * 60 ?>">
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
                        <p><?= e(truncate_text((string) ($post['excerpt'] ?? ''), 120)) ?></p>
                        <a class="link-arrow mt-2" href="<?= e(url('blog/' . $post['slug'])) ?>">Read article <?= icon('arrow-right') ?></a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
