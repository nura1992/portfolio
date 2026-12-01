<?php
/** @var array $users $pagination $search $head */
require __DIR__ . '/../partials/page-head.php';
?>
<div class="card" style="margin-bottom:1.1rem">
    <div class="card__body">
        <form method="get" action="<?= e(url('admin/users')) ?>" style="display:flex;gap:.5rem">
            <input class="input" style="width:260px" type="search" name="q" value="<?= e($search) ?>" placeholder="Search by name or email…">
            <button class="btn btn--ghost btn--sm" type="submit"><?= icon('search') ?> Search</button>
        </form>
    </div>
</div>
<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>User</th><th>Role</th><th>Status</th><th>Last sign-in</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($users as $user): ?>
                <tr>
                    <td>
                        <div class="table__title">
                            <span class="avatar avatar--sm"><?= e(mb_strtoupper(mb_substr((string) $user['name'], 0, 1))) ?></span>
                            <span>
                                <strong><?= e((string) $user['name']) ?><?= (int) $user['id'] === (int) (auth()->id() ?? 0) ? ' (you)' : '' ?></strong>
                                <small><?= e((string) $user['email']) ?><?= !empty($user['job_title']) ? ' · ' . e((string) $user['job_title']) : '' ?></small>
                            </span>
                        </div>
                    </td>
                    <td><span class="badge"><?= e((string) ($user['role_name'] ?? '—')) ?></span><?php if ((int) $user['is_super_admin'] === 1): ?><span class="badge badge--accent">Super</span><?php endif; ?></td>
                    <td><span class="badge badge--<?= (int) $user['is_active'] === 1 ? 'success' : 'danger' ?> badge--dot"><?= (int) $user['is_active'] === 1 ? 'Active' : 'Disabled' ?></span></td>
                    <td class="text-muted"><?= $user['last_login_at'] ? e(format_date((string) $user['last_login_at'], 'd M Y H:i')) : 'Never' ?></td>
                    <td class="text-right">
                        <div class="table__actions">
                            <?php if (can('users.update')): ?><a class="btn btn--sm btn--navy" href="<?= e(url('admin/users/edit/' . (int) $user['id'])) ?>"><?= icon('edit') ?> Edit</a><?php endif; ?>
                            <?php if (can('users.delete') && (int) $user['id'] !== (int) (auth()->id() ?? 0)): ?>
                                <form method="post" action="<?= e(url('admin/users/delete/' . (int) $user['id'])) ?>" onsubmit="return confirm('Delete this user?')">
                                    <?= csrf_field() ?><button class="btn btn--sm btn--danger" type="submit"><?= icon('trash') ?></button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($users === []): ?><tr><td colspan="5" class="table-empty">No users match that search.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
