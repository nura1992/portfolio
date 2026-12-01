<?php
/** Achievements cards (full list). */
require_once __DIR__ . '/_helpers.php';
$rows = app()->db()->select('SELECT * FROM achievements WHERE is_visible = 1 ORDER BY is_featured DESC, sort_order');
?>
<section class="<?= e(section_style_class($section)) ?>">
    <div class="container">
        <?= section_head($section) ?>
        <div class="grid grid--3">
            <?php foreach ($rows as $i => $row): ?>
                <article class="card" data-reveal data-reveal-delay="<?= $i * 60 ?>">
                    <div class="card__icon"><?= icon((string) ($row['icon'] ?: 'award')) ?></div>
                    <h3><?= e($row['title']) ?></h3>
                    <?php if (!empty($row['issuer'])): ?><p style="font-size:.82rem;color:var(--accent);font-weight:600"><?= e($row['issuer']) ?></p><?php endif; ?>
                    <p><?= e((string) ($row['description'] ?? '')) ?></p>
                    <?php if (!empty($row['achieved_on'])): ?><p class="form-hint"><?= e(format_date($row['achieved_on'])) ?></p><?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
