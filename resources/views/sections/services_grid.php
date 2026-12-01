<?php
/** Services grid — pulls published services from the dashboard. */
require_once __DIR__ . '/_helpers.php';
$limit = (int) ($section['settings']['limit'] ?? 6);
$services = app()->db()->select('SELECT * FROM services WHERE is_visible = 1 ORDER BY is_featured DESC, sort_order LIMIT ' . max(1, min(24, $limit)));
?>
<section class="<?= e(section_style_class($section)) ?>">
    <div class="container">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-end;gap:1.5rem">
            <?= section_head($section) ?>
            <?php if (!empty($section['button_label'])): ?><div class="btn-row" style="padding-bottom:2.6rem"><?= section_button($section) ?></div><?php endif; ?>
        </div>
        <div class="grid grid--3">
            <?php foreach ($services as $i => $service): ?>
                <?php $features = json_decode((string) ($service['features'] ?? '[]'), true) ?: []; ?>
                <article class="card" id="<?= e($service['slug']) ?>" data-reveal data-reveal-delay="<?= $i * 60 ?>">
                    <div class="card__icon"><?= icon((string) ($service['icon'] ?: 'code')) ?></div>
                    <h3><?= e($service['title']) ?></h3>
                    <p><?= e($service['short_description'] ?? '') ?></p>
                    <?php if ($features !== []): ?>
                        <ul class="feature-list">
                            <?php foreach (array_slice($features, 0, 4) as $feature): ?>
                                <li><?= icon('check') ?><span><?= e((string) $feature) ?></span></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                    <div class="mt-3">
                        <a class="link-arrow" href="<?= e(url('services#' . $service['slug'])) ?>">Learn more <?= icon('arrow-right') ?></a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
