<?php
/** Statistics strip — values managed in the dashboard (statistics table). */
require_once __DIR__ . '/_helpers.php';
$stats = app()->db()->select('SELECT * FROM statistics WHERE is_visible = 1 ORDER BY sort_order LIMIT 6');
if ($stats === []) { return; }
?>
<div class="container stats" data-reveal>
    <div class="stats__grid">
        <?php foreach ($stats as $stat): ?>
            <div class="stat">
                <div class="stat__value">
                    <span data-count="<?= e($stat['value']) ?>" <?= !empty($stat['suffix']) ? 'data-suffix="' . e($stat['suffix']) . '"' : '' ?>><?= e($stat['value']) ?><?= e((string) ($stat['suffix'] ?? '')) ?></span>
                </div>
                <div class="stat__label"><?= e($stat['label']) ?></div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
