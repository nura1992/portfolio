<?php
/** @var array $roles $role $groups $assigned $head */
require __DIR__ . '/../partials/page-head.php';
$isSuper = $role !== null && (string) $role['slug'] === 'super-admin';
?>
<div class="card" style="margin-bottom:1.1rem">
    <div class="card__body" style="display:flex;gap:.5rem;flex-wrap:wrap">
        <?php foreach ($roles as $item): ?>
            <a class="btn btn--sm <?= (int) $item['id'] === (int) ($role['id'] ?? 0) ? 'btn--navy' : 'btn--ghost' ?>" href="<?= e(url('admin/roles?role=' . (int) $item['id'])) ?>">
                <?= e((string) $item['name']) ?>
                <span class="badge"><?= (int) $item['user_count'] ?> users</span>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<?php if ($role !== null): ?>
<form method="post" action="<?= e(url('admin/roles?role=' . (int) $role['id'])) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="role_id" value="<?= (int) $role['id'] ?>">
    <div class="card" style="margin-bottom:1.1rem">
        <div class="card__head">
            <div><h3><?= e((string) $role['name']) ?></h3><span class="form-hint"><?= e((string) ($role['description'] ?? '')) ?></span></div>
            <span class="badge"><?= (int) $role['permission_count'] ?> permissions</span>
        </div>
    </div>

    <?php if ($isSuper): ?>
        <div class="card"><div class="card__body"><p class="text-muted" style="margin:0">The Super Admin role always holds every permission and cannot be edited.</p></div></div>
    <?php else: ?>
        <div class="grid-2" style="grid-template-columns:repeat(auto-fit,minmax(300px,1fr));align-items:start">
            <?php foreach ($groups as $groupName => $permissions): ?>
                <div class="card" style="margin-top:0">
                    <div class="card__head"><h3><?= e(ucfirst((string) $groupName)) ?></h3></div>
                    <div class="card__body">
                        <?php foreach ($permissions as $permission): ?>
                            <label class="switch" style="justify-content:flex-start;gap:.6rem;padding:.3rem 0">
                                <input type="checkbox" name="permissions[]" value="<?= (int) $permission['id'] ?>" style="accent-color:var(--accent)"
                                    <?= isset($assigned[(int) $permission['id']]) ? 'checked' : '' ?>>
                                <span>
                                    <strong style="display:block;font-size:.86rem"><?= e((string) $permission['name']) ?></strong>
                                    <span class="form-hint"><?= e((string) ($permission['description'] ?? $permission['slug'])) ?></span>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="card"><div class="card__foot" style="justify-content:flex-end"><button class="btn btn--primary" type="submit"><?= icon('check') ?> Save permissions</button></div></div>
    <?php endif; ?>
</form>
<?php endif; ?>
