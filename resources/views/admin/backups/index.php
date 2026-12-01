<?php
/** @var array $backups $stored $head */
require __DIR__ . '/../partials/page-head.php';
?>
<div class="grid-2" style="grid-template-columns:minmax(0,1fr) minmax(320px,1.4fr);align-items:start">
    <div class="card" style="margin-top:0">
        <div class="card__head"><h3>Create a backup</h3></div>
        <div class="card__body">
            <p class="form-hint" style="margin-top:0">A full SQL dump of every table is written to <code>storage/backups/</code>. Nothing is deleted automatically beyond the last 15 files.</p>
            <form method="post" action="<?= e(url('admin/backups')) ?>">
                <?= csrf_field() ?><input type="hidden" name="_action" value="create">
                <button class="btn btn--primary w-100" type="submit"><?= icon('database') ?> Create backup now</button>
            </form>
            <form method="post" action="<?= e(url('admin/backups')) ?>" style="margin-top:.6rem">
                <?= csrf_field() ?><input type="hidden" name="_action" value="prune"><input type="hidden" name="keep" value="15">
                <button class="btn btn--ghost w-100" type="submit"><?= icon('trash') ?> Prune to last 15</button>
            </form>
        </div>
    </div>
    <div class="card" style="margin-top:0">
        <div class="card__head"><h3>Restore</h3><span class="badge badge--warning">Destructive</span></div>
        <div class="card__body">
            <p class="form-hint" style="margin-top:0">Restoring wipes the live database and replaces it with the dump. A safety backup is taken automatically before restoring.</p>
            <form method="post" action="<?= e(url('admin/backups')) ?>" onsubmit="return confirm('Replace the live database with this snapshot?')">
                <?= csrf_field() ?><input type="hidden" name="_action" value="restore">
                <div class="form-field">
                    <label for="backup_file">Backup file</label>
                    <select class="select" id="backup_file" name="filename" required>
                        <?php foreach ($backups as $backup): ?>
                            <?php if ($stored[$backup['filename']] ?? null): ?>
                                <option value="<?= e((string) $backup['filename']) ?>"><?= e((string) $backup['filename']) ?> — <?= e(format_date((string) $backup['created_at'], 'd M Y H:i')) ?></option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-field">
                    <label for="confirmation">Type RESTORE to confirm</label>
                    <input class="input" id="confirmation" name="confirmation" placeholder="RESTORE" autocomplete="off">
                </div>
                <button class="btn btn--danger" type="submit"><?= icon('history') ?> Restore database</button>
            </form>
        </div>
    </div>
</div>

<div class="card">
    <div class="card__head"><h3>History</h3><span class="badge"><?= count($backups) ?> backups</span></div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>File</th><th>Size</th><th>Rows</th><th>Type</th><th>Created</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($backups as $backup): ?>
                <tr>
                    <td><strong><?= e((string) $backup['filename']) ?></strong>
                        <?php if (($stored[$backup['filename']] ?? null) === null): ?><span class="badge badge--danger">missing</span><?php endif; ?>
                    </td>
                    <td><?= number_format((int) $backup['size_bytes'] / 1024, 0) ?> KB</td>
                    <td><?= number_format((int) $backup['rows_count']) ?></td>
                    <td><span class="badge"><?= e((string) $backup['type']) ?></span></td>
                    <td class="text-muted"><?= e(format_date((string) $backup['created_at'], 'd M Y H:i')) ?><?= !empty($backup['created_by_name']) ? ' · ' . e((string) $backup['created_by_name']) : '' ?></td>
                    <td class="text-right">
                        <div class="table__actions">
                            <?php if (($stored[$backup['filename']] ?? null) !== null): ?>
                                <a class="btn btn--sm btn--ghost" href="<?= e(url('admin/backups/download/' . rawurlencode((string) $backup['filename']))) ?>" title="Download"><?= icon('download') ?></a>
                            <?php endif; ?>
                            <form method="post" action="<?= e(url('admin/backups')) ?>" onsubmit="return confirm('Delete this backup file?')">
                                <?= csrf_field() ?><input type="hidden" name="_action" value="delete"><input type="hidden" name="filename" value="<?= e((string) $backup['filename']) ?>">
                                <button class="btn btn--sm btn--danger" type="submit"><?= icon('trash') ?></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($backups === []): ?><tr><td colspan="6" class="table-empty">No backups yet — create the first one now.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
