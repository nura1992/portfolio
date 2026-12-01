<?php
/** @var array $values $keys $sitemapUrl $robotsUrl $pagesMissingMeta $postsMissingMeta $head */
require __DIR__ . '/../partials/page-head.php';
$groups = [];
foreach ($keys as $key => $meta) { $groups[$meta['group'] ?? 'General'][$key] = $meta; }
?>
<div class="grid-2" style="grid-template-columns:minmax(0,1.5fr) minmax(300px,1fr);align-items:start">
    <form method="post" action="<?= e(url('admin/seo')) ?>" data-guard>
        <?= csrf_field() ?>
        <div style="display:grid;gap:1.1rem">
            <?php foreach ($groups as $groupName => $groupKeys): ?>
                <div class="card" style="margin-top:0">
                    <div class="card__head"><h3><?= e($groupName) ?></h3></div>
                    <div class="card__body">
                        <div class="form-grid" style="grid-template-columns:1fr">
                            <?php foreach ($groupKeys as $key => $meta):
                                $field = ['name' => $key, 'label' => $meta['label'], 'value' => $values[$key] ?? '', 'hint' => $meta['hint'] ?? ''];
                                if (in_array($key, ['seo.description', 'seo.og_image', 'seo.keywords'], true)) { $field['type'] = 'textarea'; $field['rows'] = 2; }
                                require __DIR__ . '/../partials/field.php';
                            endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            <div class="card"><div class="card__foot"><button class="btn btn--primary" type="submit"><?= icon('check') ?> Save SEO settings</button></div></div>
        </div>
    </form>

    <div style="display:grid;gap:1.1rem">
        <div class="card" style="margin-top:0">
            <div class="card__head"><h3>Search preview</h3></div>
            <div class="card__body">
                <div style="font-size:.8rem;color:#1a0dab;line-height:1.3"><?= e(($values['seo.default_title'] ?? '') ?: (string) setting('site.name', 'Nura')) ?><?= e((string) ($values['seo.title_suffix'] ?? '')) ?><div style="color:#006621;font-size:.75rem"><?= e(url('/')) ?></div></div>
                <p style="font-size:.82rem;color:#545454;margin:.3rem 0 0"><?= e(truncate_text((string) ($values['seo.description'] ?? ''), 165)) ?></p>
            </div>
        </div>

        <div class="card" style="margin-top:0">
            <div class="card__head"><h3>Generated files</h3></div>
            <div class="card__body" style="display:grid;gap:.5rem">
                <a class="btn btn--ghost btn--sm" href="<?= e($sitemapUrl) ?>" target="_blank" rel="noopener"><?= icon('external') ?> sitemap.xml</a>
                <a class="btn btn--ghost btn--sm" href="<?= e($robotsUrl) ?>" target="_blank" rel="noopener"><?= icon('external') ?> robots.txt</a>
            </div>
        </div>

        <?php if ($pagesMissingMeta !== [] || $postsMissingMeta !== []): ?>
            <div class="card" style="margin-top:0">
                <div class="card__head"><h3>Missing meta descriptions</h3></div>
                <div class="card__body">
                    <?php foreach ($pagesMissingMeta as $page): ?>
                        <a href="<?= e(url('admin/pages/edit/' . (int) $page['id'])) ?>" style="display:block;padding:.35rem 0" class="form-hint">Page: <?= e((string) $page['title']) ?></a>
                    <?php endforeach; ?>
                    <?php foreach ($postsMissingMeta as $post): ?>
                        <a href="<?= e(url('admin/blog/edit/' . (int) $post['id'])) ?>" style="display:block;padding:.35rem 0" class="form-hint">Post: <?= e((string) $post['title']) ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
