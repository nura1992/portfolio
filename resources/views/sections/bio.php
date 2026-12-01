<?php
/** Biography section: rich text alongside the profile card. */
require_once __DIR__ . '/_helpers.php';
$profile = app()->db()->first('SELECT * FROM profiles ORDER BY is_primary DESC, id LIMIT 1') ?? [];
$social = app()->db()->select('SELECT * FROM social_links WHERE is_visible = 1 ORDER BY sort_order');
?>
<section class="<?= e(section_style_class($section)) ?>">
    <div class="container split">
        <div data-reveal>
            <?= section_head($section) ?>
            <div class="prose"><?= content_html((string) ($section['body'] ?? '')) ?></div>
            <?php if ($social !== []): ?>
                <div class="footer-social" style="margin-top:1.5rem">
                    <?php foreach ($social as $s): ?>
                        <a href="<?= e($s['url']) ?>" target="_blank" rel="noopener" aria-label="<?= e($s['label']) ?>" style="border-color:var(--border);color:var(--navy)">
                            <?= icon((string) ($s['icon'] ?: $s['platform'])) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <div data-reveal="right">
            <div class="card" style="padding:2rem">
                <img src="<?= e(media_url((string) ($profile['photo'] ?? 'assets/img/profile-placeholder.svg'))) ?>" alt="<?= e((string) ($profile['full_name'] ?? '')) ?>" style="width:104px;height:104px;border-radius:50%;object-fit:cover;margin-bottom:1.2rem;border:3px solid var(--surface-3)">
                <h3 style="margin-bottom:.2rem"><?= e((string) ($profile['full_name'] ?? '')) ?></h3>
                <p style="color:var(--accent);font-weight:600;font-size:.9rem;margin-bottom:1rem"><?= e((string) ($profile['professional_title'] ?? '')) ?></p>
                <div class="feature-list">
                    <?php if (!empty($profile['location'])): ?>
                        <div style="display:flex;gap:.6rem;align-items:center;font-size:.9rem;color:var(--muted)"><?= icon('map-pin') ?><span><?= e($profile['location']) ?></span></div>
                    <?php endif; ?>
                    <?php if (!empty($profile['email'])): ?>
                        <div style="display:flex;gap:.6rem;align-items:center;font-size:.9rem;color:var(--muted)"><?= icon('mail') ?><a href="mailto:<?= e($profile['email']) ?>"><?= e($profile['email']) ?></a></div>
                    <?php endif; ?>
                    <?php if (!empty($profile['availability'])): ?>
                        <div style="display:flex;gap:.6rem;align-items:center;font-size:.9rem;color:var(--muted)"><?= icon('sparkles') ?><span><?= e($profile['availability']) ?></span></div>
                    <?php endif; ?>
                    <?php if (!empty($profile['languages'])): ?>
                        <div style="display:flex;gap:.6rem;align-items:center;font-size:.9rem;color:var(--muted)"><?= icon('globe') ?><span><?= e($profile['languages']) ?></span></div>
                    <?php endif; ?>
                </div>
                <div class="btn-row mt-3"><a class="btn btn--primary btn--sm" href="<?= e(url('contact')) ?>">Work with me <?= icon('arrow-right') ?></a></div>
            </div>
        </div>
    </div>
</section>
