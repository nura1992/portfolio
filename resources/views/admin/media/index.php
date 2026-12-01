<?php
/** @var array $media $pagination $folders $search $folder $totalBytes $head */
require __DIR__ . '/../partials/page-head.php';
$kb = round($totalBytes / 1024 / 1024, 1);
$isImage = static fn (array $m): bool => str_starts_with((string) $m['mime_type'], 'image/');
?>
<div class="card" style="margin-bottom:1.1rem">
    <div class="card__head">
        <h3>Upload</h3>
        <span class="badge"><?= number_format($kb, 1) ?> MB used · <?= (int) $pagination['total'] ?> files</span>
    </div>
    <form method="post" action="<?= e(url('admin/media')) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="card__body" style="display:grid;grid-template-columns:minmax(0,2fr) minmax(180px,1fr) auto;gap:1rem;align-items:end">
            <div class="form-field">
                <label for="files">Choose files</label>
                <input class="input" type="file" id="files" name="files[]" multiple accept="image/*,application/pdf" data-file-label="files_label">
                <span class="form-hint" id="files_label">Images (JPG, PNG, WebP, GIF, SVG) and PDF · max 8 MB each</span>
            </div>
            <div class="form-field">
                <label for="folder">Folder</label>
                <input class="input" type="text" id="folder" name="folder" value="general" list="folder-list">
                <datalist id="folder-list">
                    <?php foreach ($folders as $option): ?><option value="<?= e($option) ?>"><?php endforeach; ?>
                </datalist>
            </div>
            <button class="btn btn--primary" type="submit"><?= icon('upload') ?> Upload</button>
        </div>
    </form>
</div>

<div class="card" style="margin-bottom:1.1rem">
    <div class="card__body" style="display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap;align-items:center">
        <form method="get" action="<?= e(url('admin/media')) ?>" style="display:flex;gap:.5rem;flex-wrap:wrap">
            <input class="input" style="width:240px" type="search" name="q" value="<?= e($search) ?>" placeholder="Search files or alt text…">
            <select class="select" style="width:170px" name="folder">
                <option value="">All folders</option>
                <?php foreach ($folders as $option): ?><option value="<?= e($option) ?>"<?= $folder === $option ? ' selected' : '' ?>><?= e($option) ?></option><?php endforeach; ?>
            </select>
            <button class="btn btn--ghost btn--sm" type="submit"><?= icon('search') ?> Search</button>
        </form>
        <span class="form-hint">Click a thumbnail to copy its media path.</span>
    </div>
</div>

<?php if ($media === []): ?>
    <div class="card"><div class="empty-state"><h3>No media yet</h3><p>Upload images above to use across the site.</p></div></div>
<?php else: ?>
    <div class="grid-3" style="grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:.9rem">
        <?php foreach ($media as $item): ?>
            <figure class="card" style="margin:0;overflow:hidden">
                <div style="aspect-ratio:4/3;background:var(--surface-3);display:grid;place-items:center;overflow:hidden">
                    <?php if ($isImage($item)): ?>
                        <img src="<?= e(media_url((string) ($item['thumbnail_path'] ?: $item['path']))) ?>" alt="<?= e((string) ($item['alt_text'] ?? '')) ?>" style="width:100%;height:100%;object-fit:cover" loading="lazy">
                    <?php else: ?>
                        <div style="color:var(--muted)"><?= icon('file-text', 'icon') ?><div class="form-hint" style="text-align:center"><?= e(strtoupper((string) $item['extension'])) ?></div></div>
                    <?php endif; ?>
                </div>
                <figcaption style="padding:.6rem .7rem">
                    <div style="font-size:.8rem;font-weight:600;word-break:break-word"><?= e(truncate_text((string) $item['original_name'], 28)) ?></div>
                    <div class="form-hint"><?= e((string) $item['folder']) ?> · <?= e(strtoupper((string) $item['extension'])) ?></div>
                    <div style="display:flex;gap:.25rem;margin-top:.45rem">
                        <button class="btn btn--icon btn--ghost btn--sm" type="button" data-copy="<?= e((string) $item['path']) ?>" title="Copy path"><?= icon('copy') ?></button>
                        <a class="btn btn--icon btn--ghost btn--sm" href="<?= e(url('admin/media/edit/' . (int) $item['id'])) ?>" title="Edit"><?= icon('edit') ?></a>
                        <a class="btn btn--icon btn--ghost btn--sm" href="<?= e(media_url((string) $item['path'])) ?>" target="_blank" rel="noopener" title="Open"><?= icon('external') ?></a>
                        <?php if (can('media.delete')): ?>
                            <form method="post" action="<?= e(url('admin/media/delete/' . (int) $item['id'])) ?>" onsubmit="return confirm('Delete this file permanently?')">
                                <?= csrf_field() ?>
                                <button class="btn btn--icon btn--ghost btn--sm" type="submit" title="Delete"><?= icon('trash') ?></button>
                            </form>
                        <?php endif; ?>
                    </div>
                </figcaption>
            </figure>
        <?php endforeach; ?>
    </div>
    <?php if ((int) $pagination['pages'] > 1): ?>
        <div class="card"><div class="card__foot" style="justify-content:center">
            <?php for ($p = 1; $p <= (int) $pagination['pages']; $p++): ?>
                <a class="btn btn--sm <?= $p === (int) $pagination['page'] ? 'btn--navy' : 'btn--ghost' ?>" href="<?= e(admin_url('admin/media', array_filter(['q' => $search, 'folder' => $folder, 'page' => $p]))) ?>"><?= $p ?></a>
            <?php endfor; ?>
        </div></div>
    <?php endif; ?>
<?php endif; ?>
