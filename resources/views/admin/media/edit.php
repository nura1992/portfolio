<?php
/** @var array $media $head */
require __DIR__ . '/../partials/page-head.php';
?>
<div class="grid-2" style="align-items:start">
    <div class="card" style="margin-top:0">
        <div class="card__body" style="display:grid;place-items:center;background:var(--surface-3);min-height:280px">
            <?php if (str_starts_with((string) $media['mime_type'], 'image/')): ?>
                <img src="<?= e(media_url((string) $media['path'])) ?>" alt="" style="max-height:380px;border-radius:10px">
            <?php else: ?>
                <div class="empty-state"><?= icon('file-text') ?><p><?= e((string) $media['mime_type']) ?></p></div>
            <?php endif; ?>
        </div>
        <div class="card__foot" style="justify-content:space-between">
            <button class="btn btn--ghost btn--sm" type="button" data-copy="<?= e((string) $media['path']) ?>"><?= icon('copy') ?> Copy path</button>
            <a class="btn btn--ghost btn--sm" href="<?= e(media_url((string) $media['path'])) ?>" target="_blank" rel="noopener"><?= icon('external') ?> Open file</a>
        </div>
    </div>

    <div class="card" style="margin-top:0">
        <div class="card__head"><h3>File details</h3></div>
        <form method="post" action="<?= e(url('admin/media/edit/' . (int) $media['id'])) ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="card__body">
                <dl class="kv" style="margin-bottom:1.1rem">
                    <dt>Original name</dt><dd style="font-weight:500"><?= e((string) $media['original_name']) ?></dd>
                    <dt>Path</dt><dd style="font-weight:500;word-break:break-all"><?= e((string) $media['path']) ?></dd>
                    <dt>Type</dt><dd style="font-weight:500"><?= e((string) $media['mime_type']) ?></dd>
                    <dt>Dimensions</dt><dd style="font-weight:500"><?= $media['width'] ? (int) $media['width'] . ' × ' . (int) $media['height'] : '—' ?></dd>
                    <dt>Size</dt><dd style="font-weight:500"><?= number_format((int) $media['size_bytes'] / 1024, 0) ?> KB</dd>
                </dl>
                <div class="form-grid" style="grid-template-columns:1fr">
                    <?php foreach ([
                        ['name' => 'alt_text', 'label' => 'Alt text', 'value' => $media['alt_text'] ?? '', 'hint' => 'Describe the image for screen readers and SEO.'],
                        ['name' => 'caption', 'label' => 'Caption', 'value' => $media['caption'] ?? ''],
                        ['name' => 'folder', 'label' => 'Folder', 'value' => $media['folder'] ?? 'general'],
                    ] as $field) { require __DIR__ . '/../partials/field.php'; } ?>
                    <div class="form-field">
                        <label for="replacement">Replace file (optional)</label>
                        <input class="input" type="file" id="replacement" name="replacement" accept="image/*,application/pdf">
                        <span class="form-hint">Keeps the same media record and path references update automatically.</span>
                    </div>
                </div>
            </div>
            <div class="card__foot">
                <?php if (can('media.delete')): ?>
                    <button class="btn btn--danger" type="submit" formaction="<?= e(url('admin/media/delete/' . (int) $media['id'])) ?>" formmethod="post"
                            onclick="return confirm('Delete this file permanently?')"><?= icon('trash') ?> Delete</button>
                <?php endif; ?>
                <button class="btn btn--primary" type="submit"><?= icon('check') ?> Save</button>
            </div>
        </form>
    </div>
</div>
