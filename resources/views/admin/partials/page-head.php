<?php
/**
 * @var array  $head   ['title','subtitle','actions' => [['label','url','icon','variant','attrs']], 'badge']
 * @var string $title
 */
$head = $head ?? ['title' => $title ?? ''];
$actions = $head['actions'] ?? [];
?>
<div class="page-head">
    <div>
        <?php if (!empty($head['badge'])): ?><span class="badge badge--accent" style="margin-bottom:.5rem"><?= e($head['badge']) ?></span><?php endif; ?>
        <h2><?= e($head['title'] ?? $title ?? '') ?></h2>
        <?php if (!empty($head['subtitle'])): ?><p><?= e($head['subtitle']) ?></p><?php endif; ?>
    </div>
    <?php if ($actions !== []): ?>
        <div class="page-head__actions">
            <?php foreach ($actions as $action): ?>
                <?php $attrs = $action['attrs'] ?? ''; ?>
                <a class="btn btn--<?= e($action['variant'] ?? 'primary') ?><?= !empty($action['small']) ? ' btn--sm' : '' ?>" href="<?= e($action['url'] ?? '#') ?>" <?= $attrs !== '' ? $attrs : '' ?>>
                    <?php if (!empty($action['icon'])): ?><?= icon($action['icon']) ?><?php endif; ?>
                    <?= e($action['label']) ?>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
