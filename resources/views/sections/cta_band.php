<?php
/** Call-to-action band. */
require_once __DIR__ . '/_helpers.php';
?>
<section class="section section--navy cta-band">
    <div class="container">
        <div class="cta-band__inner" data-reveal>
            <?php if (!empty($section['eyebrow'])): ?><span class="eyebrow"><?= e($section['eyebrow']) ?></span><?php endif; ?>
            <h2><?= e((string) ($section['heading'] ?? '')) ?></h2>
            <?php if (!empty($section['subheading'])): ?><p><?= e($section['subheading']) ?></p><?php endif; ?>
            <div class="btn-row">
                <?= section_button($section) ?>
                <?= section_button($section, true) ?>
            </div>
        </div>
    </div>
</section>
