<?php
/** @var array $revisions $pagination $types $type $search $selected $head */
require __DIR__ . '/../partials/page-head.php';
?>
<div class="card" style="margin-bottom:1.1rem">
    <div class="card__body">
        <form method="get" action="<?= e(url('admin/revisions')) ?>" style="display:flex;gap:.5rem;flex-wrap:wrap">
            <select class="select" name="type" style="width:200px">
                <option value="">All content types</option>
                <?php foreach ($types as $option): ?><option value="<?= e($option) ?>"<?= $type === $option ? ' selected' : '' ?>><?= e($option) ?></option><?php endforeach; ?>
            </select>
            <input class="input" type="search" name="q" value="<?= e($search) ?>" placeholder="Search labels…" style="width:240px">
            <button class="btn btn--ghost btn--sm" type="submit"><?= icon('filter') ?> Filter</button>
        </form>
    </div>
</div>

<div class="grid-2" style="grid-template-columns:minmax(0,1.5fr) minmax(280px,1fr);align-items:start">
    <div class="card" style="margin-top:0">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>When</th><th>Content</th><th>Label</th><th>By</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($revisions as $revision): ?>
                    <tr>
                        <td class="text-muted" style="white-space:nowrap"><?= e(format_date((string) $revision['created_at'], 'd M Y H:i')) ?></td>
                        <td><strong><?= e((string) $revision['revisionable_type']) ?></strong> #<?= (int) $revision['revisionable_id'] ?></td>
                        <td><?= e((string) ($revision['label'] ?? '')) ?></td>
                        <td class="text-muted"><?= e((string) ($revision['user_name'] ?? 'System')) ?></td>
                        <td class="text-right">
                            <div class="table__actions">
                                <a class="btn btn--sm btn--ghost" href="<?= e(url('admin/revisions?revision=' . (int) $revision['id'])) ?>"><?= icon('eye') ?> Inspect</a>
                                <form method="post" action="<?= e(url('admin/revisions/restore/' . (int) $revision['id'])) ?>" onsubmit="return confirm('Replace the current content with this snapshot?')">
                                    <?= csrf_field() ?><button class="btn btn--sm btn--navy" type="submit"><?= icon('history') ?> Restore</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($revisions === []): ?><tr><td colspan="5" class="table-empty">No snapshots yet.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card" style="margin-top:0">
        <div class="card__head"><h3>Snapshot</h3></div>
        <div class="card__body">
            <?php if ($selected !== null): ?>
                <div class="form-hint" style="margin-bottom:.6rem"><?= e((string) $selected['revisionable_type']) ?> #<?= (int) $selected['revisionable_id'] ?> · <?= e(format_date((string) $selected['created_at'], 'd M Y H:i')) ?></div>
                <pre style="background:var(--surface-3);padding:.8rem;border-radius:10px;font-size:.72rem;max-height:420px;overflow:auto;margin:0"><?php
                    $decoded = json_decode((string) $selected['snapshot'], true);
                    echo e(json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: (string) $selected['snapshot']);
                ?></pre>
            <?php else: ?>
                <p class="text-muted" style="margin:0">Choose a revision to inspect its stored values.</p>
            <?php endif; ?>
        </div>
    </div>
</div>
