<?php
/** Split intro block with image, checklist, CTAs. */
require_once __DIR__ . '/_helpers.php';
$settings = $section['settings'] ?? [];
$highlights = $settings['highlights'] ?? [];
?>
<section class="<?= e(section_style_class($section)) ?>">
    <div class="container split">
        <div class="split__copy" data-reveal>
            <?= section_head($section) ?>
            <div class="prose"><?= content_html((string) ($section['body'] ?? '')) ?></div>
            <?php if ($highlights !== []): ?>
                <ul class="checklist">
                    <?php foreach ($highlights as $highlight): ?>
                        <li><span class="ic"><?= icon('check') ?></span><span><?= e((string) $highlight) ?></span></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <div class="btn-row"><?= section_button($section) ?><?= section_button($section, true) ?></div>
        </div>
        <div class="split__media" data-reveal="right">
            <div class="media-frame">
                <img src="<?= e(section_image($section)) ?>" alt="Portrait" loading="lazy">
            </div>
            <div class="media-decor media-decor--tl">
                <?= icon('shield') ?>
                <div><strong>Production-first</strong><span>Security &amp; reliability</span></div>
            </div>
            <div class="media-decor media-decor--br">
                <?= icon('trend') ?>
                <div><strong>Full lifecycle</strong><span>Design → delivery</span></div>
            </div>
        </div>
    </div>
</section>
