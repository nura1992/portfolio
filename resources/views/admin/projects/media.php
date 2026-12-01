<?php
/** @var array $project $media $editing $head */
require __DIR__ . '/../partials/page-head.php';
$action = url('admin/projects/media/' . (int) $project['id']);
?>
<div class="grid-2" style="grid-template-columns:minmax(0,1fr) minmax(0,1.3fr);align-items:start">
    <div class="card" style="margin-top:0">
        <div class="card__head"><h3><?= $editing ? 'Edit media' : 'Add media' ?></h3>
            <?php if ($editing): ?><a class="btn btn--sm btn--ghost" href="<?= e($action) ?>"><?= icon('plus') ?> New</a><?php endif; ?>
        </div>
        <form method="post" action="<?= e($action) ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="media_action" value="save">
            <input type="hidden" name="media_id" value="<?= (int) ($editing['id'] ?? 0) ?>">
            <div class="card__body">
                <div class="form-grid" style="grid-template-columns:1fr">
                    <div class="form-field">
                        <label for="image">Upload image</label>
                        <input class="input" type="file" id="image" name="image" accept="image/*" data-file-label="image_label">
                        <span class="form-hint" id="image_label">No file selected — JPG, PNG, WebP or GIF, max 8 MB</span>
                    </div>
                    <?php foreach ([
                        ['name' => 'path', 'label' => '…or media path', 'value' => $editing['path'] ?? '', 'placeholder' => 'uploads/projects/2024/06/shot.png'],
                        ['name' => 'type', 'label' => 'Type', 'type' => 'select', 'value' => $editing['type'] ?? 'gallery', 'options' => ['gallery' => 'Gallery', 'screenshot' => 'Screenshot', 'document' => 'Document', 'logo' => 'Logo']],
                        ['name' => 'caption', 'label' => 'Caption', 'value' => $editing['caption'] ?? ''],
                        ['name' => 'alt_text', 'label' => 'Alt text (accessibility)', 'value' => $editing['alt_text'] ?? ''],
                        ['name' => 'sort_order', 'label' => 'Order', 'type' => 'number', 'value' => $editing['sort_order'] ?? 0],
                    ] as $field) { require __DIR__ . '/../partials/field.php'; } ?>
                </div>
            </div>
            <div class="card__foot"><button class="btn btn--primary" type="submit"><?= icon('upload') ?> <?= $editing ? 'Save media' : 'Add media' ?></button></div>
        </form>
    </div>

    <div class="card" style="margin-top:0">
        <div class="card__head"><h3>Gallery (<?= count($media) ?>)</h3></div>
        <div class="card__body">
            <div class="grid-3" style="gap:.8rem">
                <?php foreach ($media as $item): ?>
                    <figure style="margin:0;border:1px solid var(--border);border-radius:12px;overflow:hidden;background:#fff">
                        <img src="<?= e(media_url((string) $item['path'])) ?>" alt="<?= e((string) ($item['alt_text'] ?? '')) ?>" style="width:100%;aspect-ratio:16/10;object-fit:cover">
                        <figcaption style="padding:.55rem .65rem">
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:.35rem">
                                <span class="badge"><?= e((string) $item['type']) ?></span>
                                <div style="display:flex;gap:.2rem">
                                    <a class="btn btn--icon btn--ghost btn--sm" href="<?= e($action . '?media=' . (int) $item['id']) ?>" title="Edit"><?= icon('edit') ?></a>
                                    <form method="post" action="<?= e($action) ?>" onsubmit="return confirm('Remove this image?')">
                                        <?= csrf_field() ?><input type="hidden" name="media_action" value="delete"><input type="hidden" name="media_id" value="<?= (int) $item['id'] ?>">
                                        <button class="btn btn--icon btn--ghost btn--sm" type="submit" title="Delete"><?= icon('trash') ?></button>
                                    </form>
                                </div>
                            </div>
                            <?php if (!empty($item['caption'])): ?><p class="form-hint" style="margin:.35rem 0 0"><?= e(truncate_text((string) $item['caption'], 50)) ?></p><?php endif; ?>
                        </figcaption>
                    </figure>
                <?php endforeach; ?>
            </div>
            <?php if ($media === []): ?><div class="empty-state"><h3>No gallery images</h3><p>Upload a screenshot or paste a path.</p></div><?php endif; ?>
        </div>
    </div>
</div>
