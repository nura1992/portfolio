<?php
/** Engagement process steps from section items. */
require_once __DIR__ . '/_helpers.php';
$items = $section['items'] ?? [];
?>
<section class="<?= e(section_style_class($section)) ?>">
    <div class="container">
        <?= section_head($section, true) ?>
        <div class="grid grid--4">
            <?php foreach ($items as $i => $item): ?>
                <article class="card card--flat" data-reveal data-reveal-delay="<?= $i * 60 ?>">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem">
                        <div class="card__icon" style="margin:0"><?= icon((string) ($item['icon'] ?: 'sparkles')) ?></div>
                        <span style="font-family:var(--font-heading);font-weight:800;font-size:1.6rem;color:var(--border)"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
                    </div>
                    <h3><?= e((string) $item['title']) ?></h3>
                    <?php if (!empty($item['subtitle'])): ?><p style="font-size:.8rem;color:var(--accent);font-weight:600;margin-bottom:.35rem"><?= e($item['subtitle']) ?></p><?php endif; ?>
                    <p style="margin-bottom:0"><?= e((string) $item['body']) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
