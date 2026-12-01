<?php
/**
 * Generic module list (rendered by AdminModule subclasses that don't override).
 *
 * @var array  $rows $pagination $columns $fields $filters $moduleKey $search $head
 * @var string $singular $plural $permissionPrefix
 */
require __DIR__ . '/../partials/page-head.php';
$permissionPrefix = $permissionPrefix ?? $moduleKey;
$toggles = $toggles ?? [];

$cell = static function (array $row, string $column, array $config): string {
    if (isset($config['callback']) && is_callable($config['callback'])) {
        return (string) $config['callback']($row);
    }
    $value = $row[$config['col'] ?? $column] ?? null;
    return match ($config['type'] ?? 'text') {
        'image' => '<img class="table__thumb" src="' . e(media_url((string) $value, 'assets/img/placeholder.svg')) . '" alt="" loading="lazy">',
        'bool' => (int) $value === 1 ? '<span class="badge badge--success badge--dot">Yes</span>' : '<span class="badge">No</span>',
        'date' => $value ? '<span class="text-muted">' . e(format_date((string) $value, 'd M Y')) . '</span>' : '<span class="text-muted">—</span>',
        'number' => '<strong>' . number_format((int) $value) . '</strong>',
        'color' => $value ? '<span class="chip"><span style="width:12px;height:12px;border-radius:50%;background:' . e((string) $value) . ';display:inline-block"></span> ' . e((string) $value) . '</span>' : '—',
        'link' => $value ? '<a href="' . e((string) $value) . '" target="_blank" rel="noopener">' . e(truncate_text((string) $value, 30)) . '</a>' : '—',
        'status' => '<span class="badge">' . e(ucfirst((string) $value)) . '</span>',
        'badge' => '<span class="badge">' . e((string) $value) . '</span>',
        default => '<span title="' . e((string) $value) . '">' . e(truncate_text((string) $value, 70)) . '</span>',
    };
};
$primaryKey = array_key_first($columns);
$primary = $columns[$primaryKey] ?? ['label' => 'Item'];
?>
<div class="card">
    <div class="card__head">
        <form method="get" action="<?= e(url('admin/' . $moduleKey)) ?>" style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center">
            <input class="input" style="width:250px" type="search" name="q" value="<?= e($search) ?>" placeholder="Search <?= e($plural) ?>…">
            <button class="btn btn--ghost btn--sm" type="submit"><?= icon('search') ?> Search</button>
            <?php if ($search !== ''): ?><a class="btn btn--sm" href="<?= e(url('admin/' . $moduleKey)) ?>">Reset</a><?php endif; ?>
        </form>
        <span class="badge"><?= number_format((int) $pagination['total']) ?> total</span>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr>
                <?php foreach ($columns as $config): ?><th><?= e($config['label']) ?></th><?php endforeach; ?>
                <th style="width:200px"></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <?php foreach ($columns as $key => $config): ?>
                        <td>
                            <?php if ($key === $primaryKey): ?>
                                <div class="table__title">
                                    <?php if (($config['type'] ?? 'text') === 'image'): ?>
                                        <?= $cell($row, (string) $key, $config) ?>
                                    <?php else: ?>
                                        <span class="stat-card__icon" style="position:static;width:36px;height:36px;border-radius:10px;flex:none"><?= icon((string) ($singularIcon ?? 'sparkles')) ?></span>
                                    <?php endif; ?>
                                    <span>
                                        <strong><?= e(truncate_text((string) ($row[$config['col'] ?? $key] ?? ''), 60)) ?></strong>
                                        <small><?= e(truncate_text(strip_tags((string) ($row['summary'] ?? $row['short_description'] ?? $row['excerpt'] ?? $row['description'] ?? $row['headline'] ?? '')), 64)) ?></small>
                                    </span>
                                </div>
                            <?php else: ?>
                                <?= $cell($row, (string) $key, $config) ?>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <td>
                        <div class="table__actions">
                            <?php foreach ($toggles as $column => $meta): ?>
                                <form method="post" action="<?= e(url('admin/' . $moduleKey . '/toggle/' . (int) $row['id'] . '?column=' . $column)) ?>">
                                    <?= csrf_field() ?>
                                    <button class="btn btn--sm btn--ghost" type="submit" title="<?= (int) $row[$column] === 1 ? 'Hide' : 'Show' ?>"><?= icon((int) $row[$column] === 1 ? 'eye' : 'lock') ?></button>
                                </form>
                            <?php endforeach; ?>
                            <?php if (can($permissionPrefix . '.manage')): ?>
                                <a class="btn btn--sm btn--navy" href="<?= e(url('admin/' . $moduleKey . '/edit/' . (int) $row['id'])) ?>"><?= icon('edit') ?> Edit</a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($rows === []): ?>
                <tr><td colspan="<?= count($columns) + 1 ?>" class="table-empty">No <?= e($plural) ?> yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ((int) $pagination['pages'] > 1): ?>
        <div class="card__foot" style="justify-content:space-between;align-items:center">
            <span class="form-hint">Page <?= (int) $pagination['page'] ?> of <?= (int) $pagination['pages'] ?> · <?= (int) $pagination['total'] ?> records</span>
            <div style="display:flex;gap:.4rem">
                <?php for ($p = 1; $p <= (int) $pagination['pages']; $p++): ?>
                    <?php if ($p === 1 || $p === (int) $pagination['pages'] || abs($p - (int) $pagination['page']) <= 2): ?>
                        <a class="btn btn--sm <?= $p === (int) $pagination['page'] ? 'btn--navy' : 'btn--ghost' ?>" href="<?= e(admin_url('admin/' . $moduleKey, array_filter(['q' => $search, 'page' => $p]))) ?>"><?= $p ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
