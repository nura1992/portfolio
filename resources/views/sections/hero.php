<?php
/**
 * Hero section — headline, copy, CTAs, floating profile card.
 * All copy, including the trust line and the card rows, is editable in the
 * dashboard (section settings) or pulled live from the database.
 *
 * @var array $section
 */
require_once __DIR__ . '/_helpers.php';
$settings = $section['settings'] ?? [];
$profile = app()->db()->first('SELECT * FROM profiles ORDER BY is_primary DESC, id LIMIT 1') ?? [];
$stats = app()->db()->select('SELECT * FROM statistics WHERE is_visible = 1 ORDER BY sort_order LIMIT ' . max(1, min(3, (int) ($settings['stat_count'] ?? 3))));
$badge = trim((string) ($settings['badge'] ?? ''));
if ($badge === '') {
    $badge = (string) setting('site.availability', '');
}
$photo = media_url((string) ($profile['photo'] ?? 'assets/img/profile-placeholder.svg'));
$trustLine = trim((string) ($settings['trust'] ?? ''));
$trustItems = $trustLine !== ''
    ? array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $trustLine) ?: [])))
    : [];
$cardName = trim((string) ($settings['card_name'] ?? '')) ?: (string) ($profile['full_name'] ?? setting('site.full_name', ''));
$cardRole = trim((string) ($settings['card_role'] ?? '')) ?: (string) ($profile['professional_title'] ?? setting('site.tagline', ''));
$cardCode = trim((string) ($settings['card_code'] ?? ''));
$showCard = !array_key_exists('show_card', $settings) || (int) $settings['show_card'] === 1;
$primaryLabel = trim((string) ($settings['primary_label'] ?? ''));
$primaryUrl = trim((string) ($settings['primary_url'] ?? ''));
$secondaryLabel = trim((string) ($settings['secondary_label'] ?? ''));
$secondaryUrl = trim((string) ($settings['secondary_url'] ?? ''));
$headline = (string) ($section['heading'] ?? '');
?>
<section class="hero">
    <div class="container hero__inner">
        <div class="hero__copy">
            <?php if ($badge !== ''): ?>
                <div class="hero__badge" data-reveal>
                    <span class="badge badge--light badge--dot"><span class="dot-live"></span><?= e($badge) ?></span>
                </div>
            <?php endif; ?>
            <h1 data-reveal><?= $headline !== '' ? $headline : e((string) ($profile['professional_title'] ?? '')) ?></h1>
            <?php if (trim((string) ($section['subheading'] ?? '')) !== ''): ?>
                <p class="hero__sub" data-reveal data-reveal-delay="80"><?= e((string) $section['subheading']) ?></p>
            <?php endif; ?>
            <div class="btn-row" data-reveal data-reveal-delay="140">
                <?php if ($primaryLabel !== '' && $primaryUrl !== ''): ?>
                    <a class="btn btn--white" href="<?= e(preg_match('#^https?://#i', $primaryUrl) ? $primaryUrl : url(ltrim($primaryUrl, '/'))) ?>"<?= preg_match('#^https?://#i', $primaryUrl) ? ' target="_blank" rel="noopener"' : '' ?>><?= e($primaryLabel) ?> <?= icon('arrow-right') ?></a>
                <?php endif; ?>
                <?php if ($secondaryLabel !== '' && $secondaryUrl !== ''): ?>
                    <a class="btn btn--outline-light" href="<?= e(preg_match('#^https?://#i', $secondaryUrl) ? $secondaryUrl : url(ltrim($secondaryUrl, '/'))) ?>"<?= preg_match('#^https?://#i', $secondaryUrl) ? ' target="_blank" rel="noopener"' : '' ?>><?= e($secondaryLabel) ?></a>
                <?php endif; ?>
            </div>
            <?php if ($trustItems !== []): ?>
                <div class="hero__trust" data-reveal data-reveal-delay="200">
                    <?php foreach ($trustItems as $trust): ?><span><?= icon('check') ?> <?= e($trust) ?></span><?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php if ($showCard): ?>
            <div class="hero__side" data-reveal="right" data-reveal-delay="120">
                <div class="hero-card">
                    <div class="hero-card__top">
                        <div style="display:flex;align-items:center;gap:.8rem">
                            <img class="hero-card__avatar" src="<?= e($photo) ?>" alt="<?= e($cardName) ?>" loading="eager" width="54" height="54">
                            <div>
                                <div class="hero-card__name"><?= e($cardName) ?></div>
                                <div class="hero-card__role"><?= e($cardRole) ?></div>
                            </div>
                        </div>
                        <span class="badge badge--light badge--dot"><span class="dot-live"></span>Online</span>
                    </div>
                    <?php foreach ($stats as $stat): ?>
                        <div class="hero-card__row">
                            <div class="hero-card__ic"><?= icon((string) (($stat['icon'] ?? '') ?: 'layers')) ?></div>
                            <div>
                                <strong><?= e((string) $stat['value']) ?><?= e((string) ($stat['suffix'] ?? '')) ?></strong>
                                <span><?= e((string) $stat['label']) ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php if ($cardCode !== ''): ?>
                        <div class="hero-card__row" style="padding-bottom:.2rem">
                            <span class="hero-card__code"><?= e($cardCode) ?></span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
