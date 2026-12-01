<?php
/** Full projects grid with category filters. */
require_once __DIR__ . '/_helpers.php';
$categories = app()->db()->select('SELECT c.*, (SELECT COUNT(*) FROM projects p WHERE p.category_id = c.id AND p.is_published = 1) AS total FROM project_categories c WHERE c.is_visible = 1 ORDER BY c.sort_order');
$activeCategory = trim((string) ($_GET['category'] ?? ''));
$params = [];
$where = 'p.is_published = 1';
if ($activeCategory !== '' && $activeCategory !== 'all') {
    $where .= ' AND c.slug = ?';
    $params[] = $activeCategory;
}
$projects = app()->db()->select(
    "SELECT p.*, c.name AS category_name, c.slug AS category_slug FROM projects p
     LEFT JOIN project_categories c ON c.id = p.category_id
     WHERE $where ORDER BY p.is_featured DESC, p.display_order, p.id",
    $params
);
$showFilters = (bool) ($section['settings']['show_filters'] ?? true);
?>
<section class="<?= e(section_style_class($section)) ?>">
    <div class="container">
        <?php if ($showFilters): ?>
            <div class="filter-bar" data-filter-bar>
                <a class="filter-btn <?= $activeCategory === '' ? 'is-active' : '' ?>" href="<?= e(url('projects')) ?>">All work</a>
                <?php foreach ($categories as $category): ?>
                    <a class="filter-btn <?= $activeCategory === $category['slug'] ? 'is-active' : '' ?>" href="<?= e(url('projects?category=' . $category['slug'])) ?>">
                        <?= e($category['name']) ?> <span style="opacity:.6"><?= (int) $category['total'] ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php if ($projects === []): ?>
            <div class="empty-state"><?= icon('grid') ?><h3>No projects in this category yet</h3><p>Try another filter or <a href="<?= e(url('projects')) ?>">view all work</a>.</p></div>
        <?php else: ?>
            <div class="grid grid--3">
                <?php foreach ($projects as $i => $project): ?>
                    <?php $tags = tag_list((string) ($project['technologies'] ?? ''), 3); ?>
                    <article class="project-card" data-project-category="<?= e((string) ($project['category_slug'] ?? 'uncategorised')) ?>" data-reveal data-reveal-delay="<?= $i * 50 ?>">
                        <a class="project-card__media" href="<?= e(url('projects/' . $project['slug'])) ?>">
                            <img src="<?= e(media_url((string) ($project['cover_image'] ?? ''), 'assets/img/project-default.svg')) ?>" alt="<?= e($project['title']) ?>" loading="lazy">
                            <div class="project-card__tags">
                                <?php if (!empty($project['category_name'])): ?><span class="badge"><?= e($project['category_name']) ?></span><?php endif; ?>
                                <?php if ($project['status'] === 'live'): ?><span class="badge badge--success">● Live</span><?php endif; ?>
                            </div>
                        </a>
                        <div class="project-card__body">
                            <?php if (!empty($project['organization'])): ?><div class="project-card__org"><?= e($project['organization']) ?></div><?php endif; ?>
                            <h3><a href="<?= e(url('projects/' . $project['slug'])) ?>" style="color:inherit"><?= e($project['title']) ?></a></h3>
                            <p><?= e(truncate_text((string) ($project['short_description'] ?? ''), 130)) ?></p>
                            <div class="project-card__tech"><?php foreach ($tags as $tag): ?><span class="tech-chip"><?= e($tag) ?></span><?php endforeach; ?></div>
                            <div class="project-card__foot">
                                <a class="link-arrow" href="<?= e(url('projects/' . $project['slug'])) ?>">Case study <?= icon('arrow-right') ?></a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
