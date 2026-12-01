<?php
/**
 * CV versions listing fallback (normally rendered from the CMS /cv page).
 *
 * @var array $profiles
 */
?>
<section class="page-header">
    <div class="container page-header__inner">
        <span class="eyebrow">Curriculum vitae</span>
        <h1>Choose the CV that fits the role</h1>
        <p>Each version is assembled from the same verified experience — tailored for a different opportunity.</p>
    </div>
</section>
<section class="section">
    <div class="container">
        <div class="grid grid--3">
            <?php foreach ($profiles as $profile): ?>
                <article class="cv-card">
                    <div class="cv-card__top">
                        <div class="cv-card__doc"><?= icon('file-text') ?></div>
                        <div>
                            <h3><?= e($profile['name']) ?></h3>
                            <p class="form-hint"><?= e((string) ($profile['headline'] ?? '')) ?></p>
                        </div>
                    </div>
                    <?php if (!empty($profile['focus_areas'])): ?>
                        <div class="pill-row"><?php foreach (array_slice(array_filter(array_map('trim', explode(',', (string) $profile['focus_areas']))), 0, 4) as $area): ?><span class="pill"><?= e($area) ?></span><?php endforeach; ?></div>
                    <?php endif; ?>
                    <div class="cv-card__actions">
                        <a class="btn btn--primary btn--sm" href="<?= e(url('cv/' . $profile['slug'])) ?>"><?= icon('eye') ?> View online</a>
                        <a class="btn btn--ghost btn--sm" href="<?= e(url('cv/' . $profile['slug'] . '/download')) ?>"><?= icon('download') ?> PDF</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
