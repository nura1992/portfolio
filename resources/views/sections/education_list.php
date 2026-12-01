<?php
/** Education records. */
require_once __DIR__ . '/_helpers.php';
$rows = app()->db()->select('SELECT * FROM education WHERE is_visible = 1 ORDER BY sort_order');
?>
<section class="<?= e(section_style_class($section)) ?>">
    <div class="container container--narrow">
        <?= section_head($section) ?>
        <div class="timeline">
            <?php foreach ($rows as $i => $row): ?>
                <div class="timeline-item" data-reveal>
                    <span class="timeline-item__dot"><?= icon('graduation') ?></span>
                    <div class="timeline-item__card">
                        <div class="timeline-item__meta">
                            <?php $years = trim((string) ($row['start_year'] ?? '') . ' — ' . (string) ($row['end_year'] ?? ''), ' —'); ?>
                            <?php if ($years !== ''): ?><span class="badge badge--navy"><?= e($years) ?></span><?php endif; ?>
                            <?php if (!empty($row['location'])): ?><span><?= e($row['location']) ?></span><?php endif; ?>
                        </div>
                        <h3><?= e($row['qualification']) ?></h3>
                        <div class="timeline-item__role"><?= e($row['institution']) ?></div>
                        <?php if (!empty($row['field_of_study'])): ?><p style="font-size:.9rem;color:var(--muted)"><?= e($row['field_of_study']) ?></p><?php endif; ?>
                        <?php if (!empty($row['description'])): ?><p><?= e($row['description']) ?></p><?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
