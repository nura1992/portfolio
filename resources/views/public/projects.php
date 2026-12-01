<?php
/**
 * Project listing used when no CMS page with slug /projects exists.
 *
 * @var array $projects @var array $categories
 */
?>
<section class="page-header">
    <div class="container page-header__inner">
        <span class="eyebrow">Selected work</span>
        <h1>Projects &amp; case studies</h1>
        <p>Platforms built end to end — architecture, database design, API integration and product delivery.</p>
    </div>
</section>
<section class="section">
    <div class="container">
        <?php if (!empty($categories)): ?>
            <div class="filter-bar">
                <button class="filter-bar__btn is-active" data-filter="*">All projects</button>
                <?php foreach ($categories as $category): ?>
                    <button class="filter-bar__btn" data-filter="<?= e($category['slug']) ?>"><?= e($category['name']) ?></button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php if (empty($projects)): ?>
            <div class="empty-state"><div class="empty-state__icon"><?= icon('layers') ?></div><h3>Projects are on the way</h3><p class="text-muted">Published case studies will appear here.</p></div>
        <?php else: ?>
            <div class="grid grid--3">
                <?php foreach ($projects as $project): ?>
                    <article class="project-card" data-category="<?= e((string) ($project['category_slug'] ?? '')) ?>">
                        <a class="project-card__media" href="<?= e(url('projects/' . $project['slug'])) ?>">
                            <img src="<?= e(media_url((string) ($project['cover_image'] ?? ''), 'assets/img/project-default.svg')) ?>" alt="<?= e($project['title']) ?>" loading="lazy">
                            <?php if (!empty($project['is_featured'])): ?><span class="project-card__flag">Featured</span><?php endif; ?>
                        </a>
                        <div class="project-card__body">
                            <div class="project-card__meta">
                                <span><?= e((string) ($project['category_name'] ?? '')) ?></span>
                                <span class="dot-live"></span>
                                <span><?= e(ucfirst(str_replace('_', ' ', (string) $project['status']))) ?></span>
                            </div>
                            <h3><a href="<?= e(url('projects/' . $project['slug'])) ?>"><?= e($project['title']) ?></a></h3>
                            <p><?= e(truncate_text((string) $project['short_description'], 110)) ?></p>
                            <a class="link-arrow" href="<?= e(url('projects/' . $project['slug'])) ?>">View case study <?= icon('arrow-right') ?></a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
