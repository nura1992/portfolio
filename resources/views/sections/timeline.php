<?php
/** Full experience timeline with technology chips. */
require_once __DIR__ . '/_helpers.php';
$experiences = app()->db()->select('SELECT * FROM experiences WHERE is_visible = 1 ORDER BY sort_order');
?>
<section class="<?= e(section_style_class($section)) ?>">
    <div class="container container--narrow" style="max-width:900px">
        <?= section_head($section) ?>
        <div class="timeline">
            <?php foreach ($experiences as $i => $experience): ?>
                <?php $highlights = json_decode((string) ($experience['highlights'] ?? '[]'), true) ?: []; ?>
                <div class="timeline-item" data-reveal data-reveal-delay="<?= min($i * 50, 300) ?>">
                    <span class="timeline-item__dot"><?= icon('briefcase') ?></span>
                    <div class="timeline-item__card">
                        <div class="timeline-item__meta">
                            <?php $range = date_range($experience['start_date'] ?? null, $experience['end_date'] ?? null, (bool) $experience['is_current']); ?>
                            <?php if ($range !== ''): ?><span class="badge badge--navy"><?= e($range) ?></span><?php endif; ?>
                            <?php if (!empty($experience['location'])): ?><span><?= icon('map-pin') ?> <?= e($experience['location']) ?></span><?php endif; ?>
                        </div>
                        <h3><?= e($experience['role']) ?></h3>
                        <div class="timeline-item__role"><?= e($experience['company']) ?></div>
                        <?php if (!empty($experience['summary'])): ?><p><?= e($experience['summary']) ?></p><?php endif; ?>
                        <?php if ($highlights !== []): ?>
                            <ul class="feature-list">
                                <?php foreach ($highlights as $highlight): ?>
                                    <li><?= icon('check') ?><span><?= e((string) $highlight) ?></span></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                        <?php if (!empty($experience['technologies'])): ?>
                            <div class="pill-row" style="margin-top:1rem">
                                <?php foreach (tag_list((string) $experience['technologies'], 8) as $tech): ?>
                                    <span class="pill" style="font-size:.76rem;padding:.3rem .7rem"><?= e($tech) ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
