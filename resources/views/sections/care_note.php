<?php
/** Editorial note / placeholder guidance block. */
require_once __DIR__ . '/_helpers.php';
?>
<section class="<?= e(section_style_class($section)) ?>">
    <div class="container--narrow">
        <div class="alert alert--info" data-reveal>
            <?= icon('help') ?>
            <div>
                <strong><?= e((string) ($section['heading'] ?? '')) ?></strong>
                <?php if (!empty($section['subheading'])): ?><div style="margin-top:.3rem"><?= e($section['subheading']) ?></div><?php endif; ?>
                <?php if (!empty($section['body'])): ?><div style="margin-top:.4rem"><?= content_html($section['body']) ?></div><?php endif; ?>
            </div>
        </div>
    </div>
</section>
