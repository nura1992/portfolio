<?php
/** Principles / values cards from section items. */
require_once __DIR__ . '/_helpers.php';
$items = $section['items'] ?? [];
?>
<section class="<?= e(section_style_class($section)) ?>">
    <div class="container">
        <?= section_head($section, true) ?>
        <div class="grid grid--3">
            <?php foreach ($items as $i => $item): ?>
                <article class="card" data-reveal data-reveal-delay="<?= $i * 70 ?>">
                    <div class="card__icon"><?= icon((string) ($item['icon'] ?: 'sparkles')) ?></div>
                    <h3><?= e((string) $item['title']) ?></h3>
                    <?php if (!empty($item['subtitle'])): ?><p style="font-weight:600;color:var(--accent);font-size:.82rem;margin-bottom:.4rem"><?= e($item['subtitle']) ?></p><?php endif; ?>
                    <p><?= e((string) $item['body']) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
