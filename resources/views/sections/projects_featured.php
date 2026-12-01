<?php
/** Featured projects preview (uses the projects table, dashboard managed). */
require_once __DIR__ . '/_helpers.php';
$limit = (int) ($section['settings']['limit'] ?? 3);
$projects = app()->db()->select(
    'SELECT p.*, c.name AS category_name, c.slug AS category_slug FROM projects p
     LEFT JOIN project_categories c ON c.id = p.category_id
     WHERE p.is_published = 1 ORDER BY p.is_featured DESC, p.display_order, p.id LIMIT ' . max(1, min(9, $limit))
);
?>
<section class="<?= e(section_style_class($section)) ?>">
    <div class="container">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-end;gap:1.5rem">
            <?= section_head($section) ?>
            <?php if (!empty($section['button_label'])): ?><div class="btn-row" style="padding-bottom:2.6rem"><?= section_button($section) ?></div><?php endif; ?>
        </div>
        <div class="grid grid--3">
            <?php foreach ($projects as $i => $project): ?>
                <?php $tags = tag_list((string) ($project['technologies'] ?? ''), 3); ?>
                <article class="project-card" data-reveal data-reveal-delay="<?= $i * 70 ?>">
                    <a class="project-card__media" href="<?= e(url('projects/' . $project['slug'])) ?>" aria-label="<?= e($project['title']) ?>">
                        <img src="<?= e(media_url((string) ($project['cover_image'] ?? ''), 'assets/img/project-default.svg')) ?>" alt="<?= e($project['title']) ?>" loading="lazy" width="640" height="400">
                        <div class="project-card__tags">
                            <?php if (!empty($project['category_name'])): ?><span class="badge"><?= e($project['category_name']) ?></span><?php endif; ?>
                        </div>
                    </a>
                    <div class="project-card__body">
                        <?php if (!empty($project['organization'])): ?><div class="project-card__org"><?= e($project['organization']) ?></div><?php endif; ?>
                        <h3><a href="<?= e(url('projects/' . $project['slug'])) ?>" style="color:inherit"><?= e($project['title']) ?></a></h3>
                        <p><?= e(truncate_text((string) ($project['short_description'] ?? ''), 130)) ?></p>
                        <div class="project-card__tech">
                            <?php foreach ($tags as $tag): ?><span class="tech-chip"><?= e($tag) ?></span><?php endforeach; ?>
                        </div>
                        <div class="project-card__foot">
                            <a class="link-arrow" href="<?= e(url('projects/' . $project['slug'])) ?>">Case study <?= icon('arrow-right') ?></a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
