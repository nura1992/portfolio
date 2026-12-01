<?php
/** @var array $profile $section $available $selectedIds $head */
require __DIR__ . '/../partials/page-head.php';
?>
<form method="post" action="<?= e(url('admin/cvs/items/' . (int) $section['id'])) ?>">
    <?= csrf_field() ?>
    <div class="card" style="margin-top:0">
        <div class="card__head">
            <h3><?= e((string) $section['title']) ?></h3>
            <div style="display:flex;gap:.5rem">
                <button class="btn btn--sm btn--ghost" type="button" onclick="document.querySelectorAll('input[name=\'selected[]\']').forEach(c=>c.checked=true)">Select all</button>
                <button class="btn btn--sm btn--ghost" type="button" onclick="document.querySelectorAll('input[name=\'selected[]\']').forEach(c=>c.checked=false)">Clear</button>
            </div>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th style="width:50px"></th><th>Record</th><th>Details</th></tr></thead>
                <tbody>
                <?php foreach ($available as $record): ?>
                    <tr>
                        <td><input type="checkbox" name="selected[]" value="<?= (int) $record['id'] ?>" style="accent-color:var(--accent);width:17px;height:17px"<?= in_array((int) $record['id'], $selectedIds, true) ? ' checked' : '' ?>></td>
                        <td><strong><?= e((string) $record['title']) ?></strong><div class="form-hint"><?= e((string) ($record['subtitle'] ?? '')) ?></div></td>
                        <td class="text-muted"><?= e(truncate_text((string) ($record['meta'] ?? ''), 60)) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($available === []): ?><tr><td colspan="3" class="table-empty">No records of this type exist yet.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="card__foot">
            <a class="btn btn--ghost" href="<?= e(url('admin/cvs/sections/' . (int) $profile['id'])) ?>">Cancel</a>
            <button class="btn btn--primary" type="submit"><?= icon('check') ?> Save selection</button>
        </div>
    </div>
</form>
