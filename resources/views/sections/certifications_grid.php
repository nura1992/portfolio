<?php
/** Certifications cards. */
require_once __DIR__ . '/_helpers.php';
$rows = app()->db()->select('SELECT * FROM certifications WHERE is_visible = 1 ORDER BY is_featured DESC, sort_order');
?>
<section class="<?= e(section_style_class($section)) ?>">
    <div class="container">
        <?= section_head($section) ?>
        <?php if ($rows === []): ?>
            <div class="empty-state"><?= icon('award') ?><h3>No certifications published yet</h3><p>Certifications added in the dashboard appear here.</p></div>
        <?php else: ?>
            <div class="grid grid--3">
                <?php foreach ($rows as $i => $row): ?>
                    <article class="card" data-reveal data-reveal-delay="<?= $i * 60 ?>">
                        <div class="card__icon"><?= icon('award') ?></div>
                        <h3><?= e($row['name']) ?></h3>
                        <p style="font-size:.82rem;color:var(--accent);font-weight:600"><?= e($row['issuer']) ?></p>
                        <?php if (!empty($row['issue_date'])): ?><p class="form-hint">Issued <?= e(format_date($row['issue_date'])) ?></p><?php endif; ?>
                        <?php if (!empty($row['description'])): ?><p><?= e($row['description']) ?></p><?php endif; ?>
                        <?php if (!empty($row['credential_url'])): ?>
                            <a class="link-arrow" href="<?= e($row['credential_url']) ?>" target="_blank" rel="noopener">Verify credential <?= icon('external') ?></a>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
