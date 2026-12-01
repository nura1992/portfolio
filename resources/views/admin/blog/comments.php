<?php
/** @var array $comments $status $head */
require __DIR__ . '/../partials/page-head.php';
?>
<div class="card">
    <div class="card__head">
        <form method="get" action="<?= e(url('admin/blog/comments')) ?>" style="display:flex;gap:.5rem">
            <select class="select" name="status" style="width:170px" onchange="this.form.submit()">
                <option value="">All comments</option>
                <?php foreach (['pending' => 'Pending', 'approved' => 'Approved', 'spam' => 'Spam'] as $value => $label): ?>
                    <option value="<?= e($value) ?>"<?= $status === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <noscript><button class="btn btn--sm btn--ghost" type="submit">Filter</button></noscript>
        </form>
        <span class="badge"><?= count($comments) ?> shown</span>
    </div>
    <div class="table-wrap">
        <table class="table">
            <tbody>
            <?php foreach ($comments as $comment): ?>
                <tr>
                    <td style="max-width:640px">
                        <div style="display:flex;justify-content:space-between;gap:.6rem;align-items:flex-start">
                            <div>
                                <strong><?= e((string) $comment['name']) ?></strong>
                                <span class="form-hint"><?= e((string) $comment['email']) ?></span>
                            </div>
                            <span class="badge badge--<?= (string) $comment['status'] === 'approved' ? 'success' : ((string) $comment['status'] === 'spam' ? 'danger' : 'warning') ?>"><?= e(ucfirst((string) $comment['status'])) ?></span>
                        </div>
                        <p style="margin:.5rem 0;font-size:.9rem"><?= nl2br_e((string) $comment['comment']) ?></p>
                        <div class="form-hint">on <a href="<?= e(url('blog/' . ($comment['post_slug'] ?? ''))) ?>" target="_blank" rel="noopener"><?= e((string) ($comment['post_title'] ?? 'Deleted post')) ?></a> · <?= e(format_date($comment['created_at'], 'd M Y H:i')) ?> · IP <?= e((string) ($comment['ip_address'] ?? 'unknown')) ?></div>
                    </td>
                    <td style="width:180px">
                        <div style="display:grid;gap:.3rem">
                            <?php foreach (['approve' => ['Approve', 'success'], 'pending' => ['Hold', 'ghost'], 'spam' => ['Spam', 'ghost'], 'delete' => ['Delete', 'danger']] as $action => [$label, $variant]): ?>
                                <form method="post" action="<?= e(url('admin/blog/comments')) ?>"<?= $action === 'delete' ? ' onsubmit="return confirm(\'Delete this comment?\')"' : '' ?>>
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="comment_id" value="<?= (int) $comment['id'] ?>">
                                    <input type="hidden" name="comment_action" value="<?= e($action) ?>">
                                    <button class="btn btn--sm btn--<?= $variant ?> w-100" type="submit"><?= e($label) ?></button>
                                </form>
                            <?php endforeach; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($comments === []): ?><tr><td class="table-empty">No comments to moderate.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
