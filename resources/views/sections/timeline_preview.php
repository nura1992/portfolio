<?php
/** Experience preview (short timeline). */
require_once __DIR__ . '/_helpers.php';
$limit = (int) ($section['settings']['limit'] ?? 4);
$experiences = app()->db()->select('SELECT * FROM experiences WHERE is_visible = 1 ORDER BY sort_order LIMIT ' . max(1, min(12, $limit)));
?>
<section class="<?= e(section_style_class($section)) ?>">
    <div class="container">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-end;gap:1.5rem">
            <?= section_head($section) ?>
            <?php if (!empty($section['button_label'])): ?><div class="btn-row" style="padding-bottom:2.6rem"><?= section_button($section) ?></div><?php endif; ?>
        </div>
        <div class="timeline">
            <?php foreach ($experiences as $i => $experience): ?>
                <?php $highlights = json_decode((string) ($experience['highlights'] ?? '[]'), true) ?: []; ?>
                <div class="timeline-item" data-reveal data-reveal-delay="<?= $i * 60 ?>">
                    <span class="timeline-item__dot"><?= icon('briefcase') ?></span>
                    <div class="timeline-item__card">
                        <div class="timeline-item__meta">
                            <?php $range = date_range($experience['start_date'] ?? null, $experience['end_date'] ?? null, (bool) $experience['is_current']); ?>
                            <?php if ($range !== ''): ?><span class="badge badge--navy"><?= e($range) ?></span><?php endif; ?>
                            <?php if (!empty($experience['location'])): ?><span><?= e($experience['location']) ?></span><?php endif; ?>
                            <?php if (!empty($experience['employment_type'])): ?><span><?= e($experience['employment_type']) ?></span><?php endif; ?>
                        </div>
                        <h3><?= e($experience['role']) ?></h3>
                        <div class="timeline-item__role"><?= e($experience['company']) ?></div>
                        <?php if (!empty($experience['summary'])): ?><p><?= e($experience['summary']) ?></p><?php endif; ?>
                        <?php if ($highlights !== []): ?>
                            <ul class="feature-list">
                                <?php foreach (array_slice($highlights, 0, 3) as $highlight): ?>
                                    <li><?= icon('check') ?><span><?= e((string) $highlight) ?></span></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
