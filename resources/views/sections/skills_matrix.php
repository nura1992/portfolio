<?php
/** Full skills matrix: grouped skill bars, with category filter. */
require_once __DIR__ . '/_helpers.php';
$categories = app()->db()->select('SELECT * FROM skill_categories WHERE is_visible = 1 ORDER BY sort_order');
$skills = app()->db()->select('SELECT s.*, c.name AS category_name, c.slug AS category_slug FROM skills s LEFT JOIN skill_categories c ON c.id = s.category_id WHERE s.is_visible = 1 ORDER BY c.sort_order, s.sort_order');
$grouped = [];
foreach ($skills as $skill) {
    $grouped[$skill['category_name'] ?? 'Other'][] = $skill;
}
?>
<section class="<?= e(section_style_class($section)) ?>">
    <div class="container">
        <?= section_head($section, true) ?>
        <div class="grid grid--2" style="gap:2.5rem">
            <?php foreach ($grouped as $category => $group): ?>
                <div class="skill-group" data-reveal>
                    <div class="skill-group__title"><?= icon((string) ($group[0]['icon'] ?: 'layers')) ?> <?= e($category) ?></div>
                    <?php foreach ($group as $skill): ?>
                        <div class="skill">
                            <div class="skill__head">
                                <strong><?= e($skill['name']) ?></strong>
                                <span><?= (int) $skill['level'] ?>%</span>
                            </div>
                            <div class="skill__bar" role="progressbar" aria-valuenow="<?= (int) $skill['level'] ?>" aria-valuemin="0" aria-valuemax="100" aria-label="<?= e($skill['name']) ?> proficiency">
                                <div class="skill__fill" data-level="<?= (int) $skill['level'] ?>"></div>
                            </div>
                            <?php if (!empty($skill['description'])): ?>
                                <p class="form-hint" style="margin-top:.35rem"><?= e($skill['description']) ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
