<?php
/** @var array $profile $html $head */
require __DIR__ . '/../partials/page-head.php';
?>
<div class="card" style="margin-top:0">
    <div class="card__head">
        <h3>Rendered document</h3>
        <span class="badge"><?= e((string) $profile['template']) ?> · <?= e((string) $profile['accent_color']) ?></span>
    </div>
    <div class="card__body" style="background:var(--surface-3);padding:1.4rem">
        <div style="background:#fff;box-shadow:var(--shadow-md);margin:0 auto;max-width:840px;overflow:hidden">
            <iframe title="CV preview" style="width:100%;height:900px;border:0" srcdoc="<?= e($html) ?>"></iframe>
        </div>
    </div>
</div>
