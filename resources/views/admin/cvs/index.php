<?php
/** @var array $profiles $templates $head */
require __DIR__ . '/../partials/page-head.php';
?>
<div class="grid-3">
    <?php foreach ($profiles as $profile): ?>
        <article class="card" style="margin-top:0;display:flex;flex-direction:column">
            <div style="height:5px;background:<?= e((string) $profile['accent_color']) ?>"></div>
            <div class="card__body" style="flex:1">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:.5rem">
                    <div>
                        <span class="badge"><?= e((string) $profile['template']) ?></span>
                        <?php if ((int) $profile['is_default'] === 1): ?><span class="badge badge--accent">Default</span><?php endif; ?>
                        <?php if ((int) $profile['is_public'] !== 1): ?><span class="badge badge--warning">Private</span><?php endif; ?>
                    </div>
                </div>
                <h3 style="margin-top:.6rem"><?= e((string) $profile['name']) ?></h3>
                <p class="form-hint" style="margin:.3rem 0 .8rem"><?= e(truncate_text((string) ($profile['headline'] ?? ''), 110)) ?></p>
                <div class="pill-row">
                    <span class="chip"><?= icon('calendar') ?> <?= e(format_date($profile['updated_at'] ?? $profile['created_at'], 'd M Y')) ?></span>
                    <span class="chip"><?= icon('download') ?> <?= number_format((int) $profile['downloads']) ?></span>
                    <span class="chip"><?= icon('eye') ?> <?= number_format((int) $profile['views']) ?></span>
                </div>
            </div>
            <div class="card__foot" style="flex-wrap:wrap;justify-content:space-between">
                <div style="display:flex;gap:.3rem">
                    <a class="btn btn--sm btn--ghost" href="<?= e(url('cv/' . $profile['slug'])) ?>" target="_blank" rel="noopener" title="Public CV"><?= icon('eye') ?></a>
                    <a class="btn btn--sm btn--ghost" href="<?= e(url('admin/cvs/pdf/' . (int) $profile['id'])) ?>" title="Download PDF"><?= icon('download') ?></a>
                </div>
                <a class="btn btn--sm btn--navy" href="<?= e(url('admin/cvs/edit/' . (int) $profile['id'])) ?>"><?= icon('edit') ?> Edit</a>
            </div>
        </article>
    <?php endforeach; ?>
</div>
<?php if ($profiles === []): ?>
    <div class="card"><div class="empty-state"><h3>No CV versions yet</h3><p>Create a version for each role you apply to.</p>
        <a class="btn btn--primary" href="<?= e(url('admin/cvs/create')) ?>"><?= icon('plus') ?> Create CV version</a></div></div>
<?php endif; ?>

<div class="card">
    <div class="card__head"><h3>Template presets</h3></div>
    <div class="card__body">
        <div class="grid-3" style="gap:.8rem">
            <?php foreach ($templates as $template): ?>
                <div class="card card--flat" style="margin:0;padding:.9rem 1rem">
                    <div style="display:flex;align-items:center;gap:.6rem">
                        <span style="width:34px;height:44px;border-radius:5px;background:<?= e((string) $template['accent_color']) ?>;display:grid;place-items:center;color:#fff"><?= icon('file-text') ?></span>
                        <div>
                            <strong><?= e((string) $template['name']) ?></strong>
                            <div class="form-hint"><?= e((string) ($template['description'] ?? '')) ?></div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
