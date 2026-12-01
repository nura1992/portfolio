<?php
/** Case studies index: summarised problem/solution per project. */
require_once __DIR__ . '/_helpers.php';
$projects = app()->db()->select(
    "SELECT p.*, c.name AS category_name FROM projects p LEFT JOIN project_categories c ON c.id = p.category_id
     WHERE p.is_published = 1 AND p.case_study_enabled = 1 ORDER BY p.is_featured DESC, p.display_order"
);
?>
<section class="<?= e(section_style_class($section)) ?>">
    <div class="container">
        <?= section_head($section) ?>
        <?php foreach ($projects as $i => $project): ?>
            <article class="case-study" data-reveal data-reveal-delay="<?= min($i * 40, 200) ?>">
                <a class="case-study__media" href="<?= e(url('projects/' . $project['slug'])) ?>">
                    <img src="<?= e(media_url((string) ($project['cover_image'] ?? ''), 'assets/img/project-default.svg')) ?>" alt="<?= e($project['title']) ?>" loading="lazy">
                </a>
                <div class="case-study__body">
                    <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-bottom:.6rem">
                        <?php if (!empty($project['category_name'])): ?><span class="badge"><?= e($project['category_name']) ?></span><?php endif; ?>
                        <span class="badge <?= $project['status'] === 'live' ? 'badge--success' : 'badge--navy' ?>"><?= e(ucfirst(str_replace('_', ' ', (string) $project['status']))) ?></span>
                    </div>
                    <h3><?= e($project['title']) ?></h3>
                    <p class="text-muted" style="font-size:.92rem"><?= e(truncate_text((string) ($project['short_description'] ?? ''), 200)) ?></p>
                    <div class="case-study__labels">
                        <div><strong>Problem</strong><?= e(truncate_text((string) ($project['problem_statement'] ?? ''), 90)) ?></div>
                        <div><strong>My role</strong><?= e(truncate_text((string) ($project['role'] ?? ''), 70)) ?></div>
                    </div>
                    <div class="mt-3"><a class="link-arrow" href="<?= e(url('projects/' . $project['slug'])) ?>">Read the case study <?= icon('arrow-right') ?></a></div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
