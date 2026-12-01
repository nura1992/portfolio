<?php
/** Compact contact details block. */
require_once __DIR__ . '/_helpers.php';
?>
<section class="<?= e(section_style_class($section)) ?>">
    <div class="container split">
        <div><?= section_head($section) ?><div class="prose"><?= content_html((string) ($section['body'] ?? '')) ?></div></div>
        <div class="card">
            <h3>Direct contact</h3>
            <ul class="feature-list" style="margin-top:1rem">
                <?php if ($email = setting('site.email')): ?><li><?= icon('mail') ?><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></li><?php endif; ?>
                <?php if ($phone = setting('site.phone')): ?><li><?= icon('phone') ?><a href="tel:<?= e($phone) ?>"><?= e($phone) ?></a></li><?php endif; ?>
                <?php if ($location = setting('site.location')): ?><li><?= icon('map-pin') ?><span><?= e($location) ?></span></li><?php endif; ?>
            </ul>
        </div>
    </div>
</section>
