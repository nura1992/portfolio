<?php
/** Achievements preview cards. */
require_once __DIR__ . '/_helpers.php';
$limit = (int) ($section['settings']['limit'] ?? 6);
$achievements = app()->db()->select('SELECT * FROM achievements WHERE is_visible = 1 ORDER BY is_featured DESC, sort_order LIMIT ' . max(1, min(12, $limit)));
?>
<section class="<?= e(section_style_class($section)) ?>">
    <div class="container">
        <?= section_head($section, true) ?>
        <div class="grid grid--3">
            <?php foreach ($achievements as $i => $achievement): ?>
                <article class="card" data-reveal data-reveal-delay="<?= $i * 60 ?>">
                    <div class="card__icon"><?= icon((string) ($achievement['icon'] ?: 'award')) ?></div>
                    <h3><?= e($achievement['title']) ?></h3>
                    <?php if (!empty($achievement['issuer'])): ?><p style="font-size:.8rem;color:var(--accent);font-weight:600;margin-bottom:.5rem"><?= e($achievement['issuer']) ?></p><?php endif; ?>
                    <p><?= e(truncate_text((string) ($achievement['description'] ?? ''), 180)) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
        <?php if (!empty($section['button_label'])): ?>
            <div class="btn-row mt-4" style="justify-content:center"><?= section_button($section) ?></div>
        <?php endif; ?>
    </div>
</section>
