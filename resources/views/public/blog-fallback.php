<?php
/**
 * Blog listing used when no CMS page with slug /blog exists yet.
 *
 * @var array $posts @var array $categories @var array|null $featured
 */
?>
<section class="page-header">
    <div class="container page-header__inner">
        <span class="eyebrow">Insights</span>
        <h1>Notes on building software that ships</h1>
        <p>Practical writing on revenue systems, product engineering, payments and digital transformation.</p>
    </div>
</section>
<section class="section">
    <div class="container">
        <?php if (!empty($featured)): ?>
            <article class="post-card post-card--featured" style="margin-bottom:2.5rem">
                <a class="post-card__media" href="<?= e(url('blog/' . $featured['slug'])) ?>">
                    <img src="<?= e(media_url((string) ($featured['cover_image'] ?? ''), 'assets/img/blog-default.svg')) ?>" alt="<?= e($featured['title']) ?>">
                </a>
                <div class="post-card__body">
                    <div class="post-card__meta"><span class="badge badge--accent">Featured</span><span><?= e(format_date($featured['published_at'] ?? null)) ?></span></div>
                    <h2><a href="<?= e(url('blog/' . $featured['slug'])) ?>"><?= e($featured['title']) ?></a></h2>
                    <p><?= e(truncate_text((string) ($featured['excerpt'] ?: strip_tags((string) $featured['content'])), 220)) ?></p>
                    <a class="link-arrow" href="<?= e(url('blog/' . $featured['slug'])) ?>">Read article <?= icon('arrow-right') ?></a>
                </div>
            </article>
        <?php endif; ?>

        <?php if (!empty($categories)): ?>
            <div class="filter-bar" style="margin-bottom:1.5rem">
                <button class="filter-bar__btn is-active" data-filter="*">All</button>
                <?php foreach ($categories as $category): ?>
                    <button class="filter-bar__btn" data-filter="<?= e($category['slug']) ?>"><?= e($category['name']) ?></button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (empty($posts)): ?>
            <div class="empty-state"><div class="empty-state__icon"><?= icon('file-text') ?></div><h3>No articles yet</h3><p class="text-muted">New writing will appear here soon.</p></div>
        <?php else: ?>
            <div class="grid grid--3">
                <?php foreach ($posts as $post): ?>
                    <article class="post-card" data-category="<?= e((string) ($post['category_slug'] ?? '')) ?>">
                        <a class="post-card__media" href="<?= e(url('blog/' . $post['slug'])) ?>">
                            <img src="<?= e(media_url((string) ($post['cover_image'] ?? ''), 'assets/img/blog-default.svg')) ?>" alt="<?= e($post['title']) ?>" loading="lazy">
                        </a>
                        <div class="post-card__body">
                            <div class="post-card__meta">
                                <?php if (!empty($post['category_name'])): ?><span class="badge badge--light"><?= e($post['category_name']) ?></span><?php endif; ?>
                                <span><?= e(format_date($post['published_at'] ?? null)) ?></span>
                            </div>
                            <h3><a href="<?= e(url('blog/' . $post['slug'])) ?>"><?= e($post['title']) ?></a></h3>
                            <p><?= e(truncate_text((string) ($post['excerpt'] ?: strip_tags((string) $post['content'])), 120)) ?></p>
                            <a class="link-arrow" href="<?= e(url('blog/' . $post['slug'])) ?>">Read more <?= icon('arrow-right') ?></a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
