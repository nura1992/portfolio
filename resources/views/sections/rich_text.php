<?php
/** Rich text section — the universal fallback renderer. */
require_once __DIR__ . '/_helpers.php';
$layout = (string) ($section['layout'] ?? 'narrow');
$wrap = $layout === 'wide' ? 'container' : 'container--narrow';
?>
<section class="<?= e(section_style_class($section)) ?>">
    <div class="<?= e($wrap) ?>">
        <?= section_head($section) ?>
        <div class="prose" data-reveal><?= content_html((string) ($section['body'] ?? '')) ?></div>
        <?php if (!empty($section['button_label'])): ?>
            <div class="btn-row mt-3"><?= section_button($section) ?></div>
        <?php endif; ?>
    </div>
</section>
