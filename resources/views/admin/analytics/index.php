<?php
/** @var array $summary $series $topPages $topPosts $downloads $referrers $range $head */
require __DIR__ . '/../partials/page-head.php';
$max = 1;
foreach ($series as $point) { $max = max($max, (int) $point['views']); }
$delta = (int) ($summary['yesterday'] ?? 0) > 0
    ? round(((int) ($summary['today'] ?? 0) - (int) $summary['yesterday']) / max(1, (int) $summary['yesterday']) * 100)
    : null;
?>
<div class="grid-3" style="grid-template-columns:repeat(auto-fit,minmax(190px,1fr));margin-bottom:1.1rem">
    <?php foreach ([
        ['label' => 'Views (' . $range . 'd)', 'value' => number_format((int) ($summary['total_views'] ?? 0)), 'icon' => 'eye'],
        ['label' => 'Unique visitors', 'value' => number_format((int) ($summary['unique_visitors'] ?? 0)), 'icon' => 'users'],
        ['label' => 'Today', 'value' => number_format((int) ($summary['today'] ?? 0)) . ($delta !== null ? ' (' . ($delta >= 0 ? '+' : '') . $delta . '%)' : ''), 'icon' => 'activity'],
        ['label' => 'All-time views', 'value' => number_format((int) ($summary['total_views_all'] ?? 0)), 'icon' => 'grid'],
    ] as $stat): ?>
        <div class="card" style="margin:0">
            <div class="card__body" style="display:flex;align-items:center;gap:.9rem">
                <span style="width:42px;height:42px;border-radius:12px;background:var(--accent-wash);color:var(--accent);display:grid;place-items:center;flex:none"><?= icon($stat['icon']) ?></span>
                <div><div class="form-hint" style="margin:0"><?= e($stat['label']) ?></div><strong style="font-size:1.35rem;letter-spacing:-.02em"><?= e($stat['value']) ?></strong></div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="card" style="margin-bottom:1.1rem">
    <div class="card__head"><h3>Traffic</h3><span class="badge"><?= $range ?> days</span></div>
    <div class="card__body">
        <div style="display:flex;align-items:flex-end;gap:2px;height:150px">
            <?php foreach ($series as $point): ?>
                <div title="<?= e((string) $point['date']) ?>: <?= (int) $point['views'] ?> views"
                     style="flex:1;min-height:3px;height:<?= max(2, (int) round((int) $point['views'] / $max * 100)) ?>%;background:linear-gradient(180deg,var(--accent),var(--accent-soft));border-radius:3px 3px 0 0"></div>
            <?php endforeach; ?>
        </div>
        <div style="display:flex;justify-content:space-between" class="form-hint"><span><?= e((string) ($series[0]['date'] ?? '')) ?></span><span><?= e((string) (end($series)['date'] ?? '')) ?></span></div>
    </div>
</div>

<div class="grid-2" style="align-items:start">
    <div style="display:grid;gap:1.1rem">
        <div class="card" style="margin:0">
            <div class="card__head"><h3>Top pages</h3></div>
            <div class="table-wrap"><table class="table table--compact">
                <tbody>
                <?php foreach ($topPages as $page): ?>
                    <tr><td style="word-break:break-all"><?= e((string) $page['path']) ?></td><td class="text-right"><?= number_format((int) $page['hits']) ?></td></tr>
                <?php endforeach; ?>
                <?php if ($topPages === []): ?><tr><td class="table-empty">No traffic recorded yet.</td></tr><?php endif; ?>
                </tbody>
            </table></div>
        </div>
        <div class="card" style="margin:0">
            <div class="card__head"><h3>CV downloads</h3></div>
            <div class="table-wrap"><table class="table table--compact">
                <tbody>
                <?php foreach ($downloads as $row): ?>
                    <tr><td><?= e((string) ($row['name'] ?? 'CV #' . $row['cv_profile_id'])) ?></td><td class="text-right"><?= number_format((int) $row['c']) ?></td></tr>
                <?php endforeach; ?>
                <?php if ($downloads === []): ?><tr><td class="table-empty">No downloads yet.</td></tr><?php endif; ?>
                </tbody>
            </table></div>
        </div>
    </div>

    <div style="display:grid;gap:1.1rem">
        <div class="card" style="margin:0">
            <div class="card__head"><h3>Popular posts</h3></div>
            <div class="table-wrap"><table class="table table--compact">
                <tbody>
                <?php foreach ($topPosts as $post): ?>
                    <tr>
                        <td><a href="<?= e(url('blog/' . $post['slug'])) ?>" target="_blank" rel="noopener"><?= e(truncate_text((string) $post['title'], 50)) ?></a></td>
                        <td class="text-right"><?= number_format((int) $post['views']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($topPosts === []): ?><tr><td class="table-empty">No published posts.</td></tr><?php endif; ?>
                </tbody>
            </table></div>
        </div>
        <div class="card" style="margin:0">
            <div class="card__head"><h3>Devices</h3></div>
            <div class="card__body">
                <?php foreach (($summary['devices'] ?? []) as $device): ?>
                    <div style="display:flex;justify-content:space-between;padding:.3rem 0"><span class="form-hint" style="margin:0"><?= e(ucfirst((string) $device['device'])) ?></span><strong><?= number_format((int) $device['views']) ?></strong></div>
                <?php endforeach; ?>
                <?php if (($summary['devices'] ?? []) === []): ?><p class="text-muted" style="margin:0">No data.</p><?php endif; ?>
            </div>
        </div>
        <div class="card" style="margin:0">
            <div class="card__head"><h3>Referrers</h3></div>
            <div class="card__body">
                <?php foreach ($referrers as $ref): ?>
                    <div style="display:flex;justify-content:space-between;gap:.6rem;padding:.3rem 0">
                        <span class="form-hint" style="margin:0;word-break:break-all"><?= e(truncate_text((string) $ref['referrer'], 42)) ?></span>
                        <strong><?= number_format((int) $ref['c']) ?></strong>
                    </div>
                <?php endforeach; ?>
                <?php if ($referrers === []): ?><p class="text-muted" style="margin:0">No external referrals.</p><?php endif; ?>
            </div>
        </div>
    </div>
</div>
