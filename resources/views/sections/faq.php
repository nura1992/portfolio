<?php
/** FAQ accordion from the faqs table. */
require_once __DIR__ . '/_helpers.php';
$faqs = app()->db()->select('SELECT * FROM faqs WHERE is_visible = 1 ORDER BY sort_order, id');
?>
<section class="<?= e(section_style_class($section)) ?>">
    <div class="container--narrow">
        <?= section_head($section) ?>
        <?php foreach ($faqs as $i => $faq): ?>
            <details class="faq-item" data-reveal data-reveal-delay="<?= $i * 40 ?>" <?= $i === 0 ? 'open' : '' ?>>
                <summary><?= e($faq['question']) ?></summary>
                <div class="faq-item__answer"><?= nl2br_e($faq['answer']) ?></div>
            </details>
        <?php endforeach; ?>
    </div>
</section>
