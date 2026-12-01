<?php
/** Public CV versions list with download/preview links. */
require_once __DIR__ . '/_helpers.php';
$profiles = app()->get('cv')->profiles(true);
?>
<section class="<?= e(section_style_class($section)) ?>">
    <div class="container">
        <?= section_head($section, true) ?>
        <div class="grid grid--3">
            <?php foreach ($profiles as $i => $cvProfile): ?>
                <article class="cv-card" data-reveal data-reveal-delay="<?= $i * 60 ?>">
                    <div class="cv-card__top">
                        <div class="cv-card__doc">PDF</div>
                        <?php if ((int) $cvProfile['is_default'] === 1): ?><span class="badge badge--success">Recommended</span><?php endif; ?>
                    </div>
                    <h3><?= e($cvProfile['name']) ?></h3>
                    <?php if (!empty($cvProfile['target_role'])): ?><p style="font-size:.82rem;color:var(--accent);font-weight:600;margin-bottom:.4rem"><?= e($cvProfile['target_role']) ?></p><?php endif; ?>
                    <p><?= e(truncate_text((string) ($cvProfile['summary'] ?? ''), 120)) ?></p>
                    <div class="cv-card__actions">
                        <a class="btn btn--primary btn--sm" href="<?= e(url('cv/' . $cvProfile['slug'] . '/download')) ?>"><?= icon('download') ?> PDF</a>
                        <a class="btn btn--ghost btn--sm" href="<?= e(url('cv/' . $cvProfile['slug'])) ?>"><?= icon('eye') ?> Preview</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
