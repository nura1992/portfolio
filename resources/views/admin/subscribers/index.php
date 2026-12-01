<?php
/** @var array $subscribers $pagination $search $active $head */
require __DIR__ . '/../partials/page-head.php';
?>
<div class="grid-2" style="grid-template-columns:minmax(280px,1fr) minmax(0,2fr);align-items:start">
    <div class="card" style="margin-top:0">
        <div class="card__head"><h3>Add subscriber</h3><span class="badge"><?= number_format($active) ?> active</span></div>
        <form method="post" action="<?= e(url('admin/subscribers')) ?>">
            <?= csrf_field() ?><input type="hidden" name="_action" value="add">
            <div class="card__body">
                <div class="form-grid" style="grid-template-columns:1fr">
                    <div class="form-field"><label for="email">Email</label><input class="input" type="email" id="email" name="email" required></div>
                    <div class="form-field"><label for="name">Name (optional)</label><input class="input" id="name" name="name"></div>
                </div>
            </div>
            <div class="card__foot"><button class="btn btn--primary" type="submit"><?= icon('plus') ?> Add</button></div>
        </form>
    </div>

    <div class="card" style="margin-top:0">
        <div class="card__head">
            <form method="get" action="<?= e(url('admin/subscribers')) ?>">
                <input class="input" type="search" name="q" value="<?= e($search) ?>" placeholder="Search subscribers…" style="width:220px">
            </form>
            <span class="badge"><?= number_format((int) $pagination['total']) ?> total</span>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Email</th><th>Name</th><th>Status</th><th>Subscribed</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($subscribers as $subscriber): ?>
                    <tr>
                        <td><strong><?= e((string) $subscriber['email']) ?></strong></td>
                        <td><?= e((string) ($subscriber['name'] ?? '—')) ?></td>
                        <td><span class="badge badge--<?= (string) $subscriber['status'] === 'subscribed' ? 'success' : '' ?>"><?= e(ucfirst((string) $subscriber['status'])) ?></span></td>
                        <td class="text-muted"><?= e(format_date($subscriber['created_at'], 'd M Y')) ?></td>
                        <td class="text-right">
                            <div class="table__actions">
                                <form method="post" action="<?= e(url('admin/subscribers')) ?>">
                                    <?= csrf_field() ?><input type="hidden" name="_action" value="status"><input type="hidden" name="id" value="<?= (int) $subscriber['id'] ?>">
                                    <input type="hidden" name="status" value="<?= (string) $subscriber['status'] === 'subscribed' ? 'unsubscribed' : 'subscribed' ?>">
                                    <button class="btn btn--sm btn--ghost" type="submit"><?= (string) $subscriber['status'] === 'subscribed' ? 'Unsubscribe' : 'Resubscribe' ?></button>
                                </form>
                                <form method="post" action="<?= e(url('admin/subscribers')) ?>" onsubmit="return confirm('Delete this subscriber?')">
                                    <?= csrf_field() ?><input type="hidden" name="_action" value="delete"><input type="hidden" name="id" value="<?= (int) $subscriber['id'] ?>">
                                    <button class="btn btn--sm btn--danger" type="submit"><?= icon('trash') ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($subscribers === []): ?><tr><td colspan="5" class="table-empty">No subscribers yet.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
