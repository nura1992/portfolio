<?php
/** @var array $logs $pagination $actions $users $dayCounts $action $userId $search $head */
require __DIR__ . '/../partials/page-head.php';
$max = max(1, ...array_values($dayCounts ?: [1]));
?>
<div class="card" style="margin-bottom:1.1rem">
    <div class="card__body">
        <div style="display:flex;align-items:flex-end;gap:3px;height:56px">
            <?php for ($i = 13; $i >= 0; $i--): $day = date('Y-m-d', strtotime('-' . $i . ' days')); $count = (int) ($dayCounts[$day] ?? 0); ?>
                <div title="<?= e($day) ?>: <?= $count ?> events" style="flex:1;height:<?= max(4, (int) round($count / $max * 100)) ?>%;background:<?= $count > 0 ? 'var(--accent)' : 'var(--border)' ?>;border-radius:4px 4px 0 0;min-height:4px"></div>
            <?php endfor; ?>
        </div>
        <div class="form-hint" style="margin-top:.4rem">Events per day, last 14 days</div>
    </div>
</div>

<div class="card" style="margin-bottom:1.1rem">
    <div class="card__body">
        <form method="get" action="<?= e(url('admin/activity')) ?>" style="display:flex;gap:.5rem;flex-wrap:wrap">
            <select class="select" name="action" style="width:170px">
                <option value="">All actions</option>
                <?php foreach ($actions as $option): ?><option value="<?= e($option) ?>"<?= $action === $option ? ' selected' : '' ?>><?= e($option) ?></option><?php endforeach; ?>
            </select>
            <select class="select" name="user" style="width:180px">
                <option value="0">All users</option>
                <?php foreach ($users as $u): ?><option value="<?= (int) $u['id'] ?>"<?= $userId === (int) $u['id'] ? ' selected' : '' ?>><?= e((string) $u['name']) ?></option><?php endforeach; ?>
            </select>
            <input class="input" type="search" name="q" value="<?= e($search) ?>" placeholder="Search subject or IP…" style="width:220px">
            <button class="btn btn--ghost btn--sm" type="submit"><?= icon('filter') ?> Filter</button>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table table--compact">
            <thead><tr><th>When</th><th>User</th><th>Action</th><th>Subject</th><th>IP</th></tr></thead>
            <tbody>
            <?php foreach ($logs as $log): ?>
                <tr>
                    <td class="text-muted" style="white-space:nowrap"><?= e(format_date((string) $log['created_at'], 'd M Y H:i')) ?></td>
                    <td><?= e((string) ($log['user_name'] ?? 'System')) ?></td>
                    <td><code style="font-size:.78rem"><?= e((string) $log['action']) ?></code></td>
                    <td class="text-muted"><?= e((string) ($log['subject_type'] ?? '')) ?><?= $log['subject_id'] !== null ? ' #' . (int) $log['subject_id'] : '' ?></td>
                    <td class="text-muted"><code style="font-size:.75rem"><?= e((string) ($log['ip_address'] ?? '—')) ?></code></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($logs === []): ?><tr><td colspan="5" class="table-empty">No activity recorded yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ((int) $pagination['pages'] > 1): ?>
        <div class="card__foot" style="justify-content:center">
            <?php for ($p = 1; $p <= min((int) $pagination['pages'], 20); $p++): ?>
                <a class="btn btn--sm <?= $p === (int) $pagination['page'] ? 'btn--navy' : 'btn--ghost' ?>" href="<?= e(admin_url('admin/activity', array_filter(['action' => $action, 'user' => $userId ?: null, 'q' => $search, 'page' => $p]))) ?>"><?= $p ?></a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</div>
