<?php
/** @var array $messages $pagination $counts $status $search $head */
require __DIR__ . '/../partials/page-head.php';
?>
<div class="card" style="margin-bottom:1.1rem">
    <div class="card__body" style="display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap;align-items:center">
        <div class="pill-row">
            <a class="btn btn--sm <?= $status === '' ? 'btn--navy' : 'btn--ghost' ?>" href="<?= e(url('admin/messages')) ?>">All</a>
            <?php foreach (['new' => 'New', 'read' => 'Read', 'replied' => 'Replied', 'archived' => 'Archived', 'spam' => 'Spam'] as $value => $label): ?>
                <a class="btn btn--sm <?= $status === $value ? 'btn--navy' : 'btn--ghost' ?>" href="<?= e(url('admin/messages?status=' . $value)) ?>"><?= e($label) ?> <span class="badge"><?= (int) ($counts[$value] ?? 0) ?></span></a>
            <?php endforeach; ?>
        </div>
        <div style="display:flex;gap:.5rem">
            <form method="get" action="<?= e(url('admin/messages')) ?>">
                <input class="input" type="search" name="q" value="<?= e($search) ?>" placeholder="Search messages…" style="width:220px">
            </form>
            <a class="btn btn--ghost btn--sm" href="<?= e(url('admin/messages/export')) ?>"><?= icon('download') ?> CSV</a>
        </div>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <tbody>
            <?php foreach ($messages as $message): ?>
                <tr style="<?= (string) $message['status'] === 'new' ? 'background:var(--accent-wash)' : '' ?>">
                    <td style="width:40px">
                        <form method="post" action="<?= e(url('admin/messages/update/' . (int) $message['id'])) ?>">
                            <?= csrf_field() ?><input type="hidden" name="message_action" value="star">
                            <button class="btn btn--icon btn--ghost btn--sm" type="submit" title="Star" style="color:<?= (int) $message['is_starred'] === 1 ? '#d97706' : 'var(--muted)' ?>"><?= icon('star') ?></button>
                        </form>
                    </td>
                    <td>
                        <a href="<?= e(url('admin/messages/show/' . (int) $message['id'])) ?>" style="color:inherit">
                            <div style="display:flex;align-items:center;gap:.6rem">
                                <?php if ((string) $message['status'] === 'new'): ?><span style="width:8px;height:8px;border-radius:50%;background:var(--accent);flex:none"></span><?php endif; ?>
                                <div>
                                    <strong><?= e((string) $message['name']) ?></strong>
                                    <span class="form-hint">— <?= e((string) ($message['subject'] ?: 'No subject')) ?></span>
                                    <div class="form-hint"><?= e(truncate_text((string) $message['message'], 110)) ?></div>
                                </div>
                            </div>
                        </a>
                    </td>
                    <td class="text-muted" style="width:120px"><?= e(format_date($message['created_at'], 'd M Y')) ?></td>
                    <td style="width:110px">
                        <span class="badge badge--<?= (string) $message['status'] === 'new' ? 'accent' : ((string) $message['status'] === 'replied' ? 'success' : '') ?>"><?= e(ucfirst((string) $message['status'])) ?></span>
                    </td>
                    <td style="width:80px" class="text-right">
                        <a class="btn btn--sm btn--navy" href="<?= e(url('admin/messages/show/' . (int) $message['id'])) ?>"><?= icon('eye') ?></a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($messages === []): ?><tr><td class="table-empty">No messages here.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
