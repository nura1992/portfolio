<?php
/** @var array $pageRow $registry $head */
require __DIR__ . '/../partials/page-head.php';
$groups = [];
foreach ($registry as $type => $def) {
    $groups[$def['group']][$type] = $def;
}
?>
<form method="post" action="<?= e(url('admin/sections/create?page=' . (int) $pageRow['id'])) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="page_id" value="<?= (int) $pageRow['id'] ?>">
    <?php foreach ($groups as $groupName => $types): ?>
        <div class="card">
            <div class="card__head"><h3><?= e($groupName) ?></h3></div>
            <div class="card__body">
                <div class="grid-3" style="gap:.9rem">
                    <?php foreach ($types as $type => $def): ?>
                        <label class="card" style="margin:0;cursor:pointer;padding:1rem;display:flex;gap:.8rem;align-items:flex-start;transition:all .2s" onmouseover="this.style.borderColor='var(--accent)'" onmouseout="if(!this.querySelector('input').checked)this.style.borderColor='var(--border)'">
                            <input type="radio" name="type" value="<?= e($type) ?>" style="margin-top:.25rem;accent-color:var(--accent)" required onchange="this.closest('.card__body').querySelectorAll('.card').forEach(c=>c.style.borderColor='var(--border)');this.closest('.card').style.borderColor='var(--accent)'">
                            <span>
                                <span style="display:flex;align-items:center;gap:.45rem;font-weight:700;font-size:.9rem;color:var(--navy)"><?= icon($def['icon']) ?> <?= e($def['label']) ?></span>
                                <span class="form-hint" style="display:block;margin-top:.3rem"><?= e($def['description']) ?></span>
                                <?php if (!empty($def['items'])): ?><span class="badge" style="margin-top:.4rem">Custom items</span><?php endif; ?>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    <div class="form-actions">
        <a class="btn btn--ghost" href="<?= e(url('admin/sections?page=' . (int) $pageRow['id'])) ?>">Cancel</a>
        <button class="btn btn--primary" type="submit"><?= icon('plus') ?> Add section</button>
    </div>
</form>
