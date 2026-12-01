<?php
/** Skills cloud preview grouped by category. */
require_once __DIR__ . '/_helpers.php';
$skills = app()->db()->select('SELECT * FROM skills WHERE is_visible = 1 ORDER BY is_featured DESC, sort_order');
?>
<section class="<?= e(section_style_class($section)) ?>">
    <div class="container split" style="align-items:flex-start">
        <div data-reveal>
            <?= section_head($section) ?>
            <div class="prose"><p>My toolkit is intentionally focused: a dependable stack that ships quickly and is maintainable by small teams on realistic hosting.</p></div>
            <div class="btn-row"><?= section_button($section) ?></div>
        </div>
        <div data-reveal="right">
            <div class="skill-chips">
                <?php foreach ($skills as $skill): ?>
                    <span class="skill-chip"><?= e($skill['name']) ?></span>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
