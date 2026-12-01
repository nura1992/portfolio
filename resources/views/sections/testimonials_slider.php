<?php
/** Testimonials grid/slider (CSS scroll snap, no JS dependency). */
require_once __DIR__ . '/_helpers.php';
$testimonials = app()->db()->select('SELECT * FROM testimonials WHERE is_visible = 1 ORDER BY is_featured DESC, sort_order LIMIT 9');
if ($testimonials === []) { return; }
?>
<section class="<?= e(section_style_class($section)) ?>">
    <div class="container">
        <?= section_head($section, true) ?>
        <div class="grid grid--3">
            <?php foreach ($testimonials as $i => $t): ?>
                <article class="quote-card" data-reveal data-reveal-delay="<?= $i * 60 ?>">
                    <div class="quote-card__icon"><?= icon('quote') ?></div>
                    <?php $rating = (int) ($t['rating'] ?: 5); ?>
                    <div class="stars" aria-label="<?= $rating ?> out of 5">
                        <?php for ($s = 0; $s < $rating; $s++): ?><?= icon('star') ?><?php endfor; ?>
                    </div>
                    <blockquote>“<?= e($t['quote']) ?>”</blockquote>
                    <div class="quote-card__author">
                        <?php if (!empty($t['avatar'])): ?>
                            <img class="avatar" src="<?= e(media_url($t['avatar'])) ?>" alt="<?= e($t['name']) ?>" loading="lazy">
                        <?php else: ?>
                            <span class="avatar"><?= e(mb_substr($t['name'], 0, 1)) ?></span>
                        <?php endif; ?>
                        <div>
                            <strong><?= e($t['name']) ?></strong>
                            <span><?= e(trim(($t['role'] ?? '') . (!empty($t['company']) ? ', ' . $t['company'] : ''), ', ')) ?></span>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
