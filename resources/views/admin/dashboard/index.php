<?php
/** @var array $kpis $recentMessages $recentPosts $recentActivity $topPages $series $quickLinks $devices $head */
require __DIR__ . '/../partials/page-head.php';
$greeting = (int) date('G') < 12 ? 'Good morning' : ((int) date('G') < 17 ? 'Good afternoon' : 'Good evening');
$firstName = explode(' ', trim((string) (auth()->user()['name'] ?? 'there')))[0];
?>
<div class="card" style="background:linear-gradient(120deg,var(--navy) 0%,#123a6b 55%,#1d4ed8 130%);border:0;color:#fff;margin-bottom:1.2rem;overflow:hidden;position:relative">
    <div class="card__body" style="display:flex;justify-content:space-between;align-items:center;gap:1.5rem;flex-wrap:wrap;padding:1.5rem 1.6rem">
        <div style="position:relative;z-index:1">
            <div style="font-size:.72rem;letter-spacing:.16em;text-transform:uppercase;color:#93c5fd;font-weight:700"><?= e($greeting) ?>, <?= e($firstName) ?></div>
            <h2 style="color:#fff;font-size:1.5rem;margin:.35rem 0 .4rem">Your site is live and collecting data.</h2>
            <p style="margin:0;color:rgba(255,255,255,.72);font-size:.9rem;max-width:560px">
                <?= (int) $kpis['unread'] ?> unread message<?= (int) $kpis['unread'] === 1 ? '' : 's' ?>,
                <?= (int) $kpis['comments_pending'] ?> comment<?= (int) $kpis['comments_pending'] === 1 ? '' : 's' ?> awaiting moderation,
                and <?= (int) $kpis['subscribers'] ?> newsletter subscriber<?= (int) $kpis['subscribers'] === 1 ? '' : 's' ?>.
            </p>
        </div>
        <div style="position:relative;z-index:1;text-align:right">
            <div style="font-family:var(--font-heading);font-size:2.4rem;font-weight:700;line-height:1"><?= number_format((int) $kpis['today']) ?></div>
            <div style="font-size:.8rem;color:rgba(255,255,255,.7)">views today · <?= number_format((int) $kpis['yesterday']) ?> yesterday</div>
        </div>
    </div>
</div>

<div class="stat-grid">
    <?php
    $cards = [
        ['Views (30 days)', number_format((int) $kpis['views']), 'activity', number_format((int) $kpis['today']) . ' today'],
        ['Unique visitors', number_format((int) $kpis['visitors']), 'users', 'Last 30 days'],
        ['Published projects', number_format((int) $kpis['projects']), 'folder', 'Portfolio items live'],
        ['Blog posts', number_format((int) $kpis['posts']), 'edit', number_format((int) $kpis['comments_pending']) . ' comments pending'],
        ['Unread messages', number_format((int) $kpis['unread']), 'inbox', number_format((int) $kpis['messages']) . ' total'],
        ['CV downloads', number_format((int) $kpis['cv_downloads']), 'download', 'All versions'],
        ['Media items', number_format((int) $kpis['media']), 'image', 'In the library'],
        ['Newsletter', number_format((int) $kpis['subscribers']), 'send', 'Active subscribers'],
    ];
    foreach ($cards as [$label, $value, $icon, $meta]): ?>
        <div class="stat-card">
            <div class="stat-card__icon"><?= icon($icon) ?></div>
            <div class="stat-card__label"><?= e($label) ?></div>
            <div class="stat-card__value"><?= e($value) ?></div>
            <div class="stat-card__meta"><?= e($meta) ?></div>
        </div>
    <?php endforeach; ?>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card__head">
            <h3>Traffic — last 30 days</h3>
            <span class="badge badge--success badge--dot"><?= number_format((int) $kpis['visitors']) ?> unique</span>
        </div>
        <div class="card__body">
            <div class="mini-chart" role="img" aria-label="Daily page views for the last 30 days">
                <?php foreach ($series as $point): ?>
                    <?php $height = max(4, (int) round(((int) $point['views'] / $maxViews) * 100)); ?>
                    <div class="mini-chart__bar" style="height:<?= $height ?>%" title="<?= e($point['date']) ?>: <?= (int) $point['views'] ?> views"></div>
                <?php endforeach; ?>
            </div>
            <div style="display:flex;justify-content:space-between;font-size:.72rem;color:var(--muted);margin-top:.5rem">
                <span><?= e(format_date($series[0]['date'] ?? null, 'd M')) ?></span>
                <span>Today</span>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card__head"><h3>Quick actions</h3></div>
        <div class="card__body" style="display:grid;grid-template-columns:1fr 1fr;gap:.6rem">
            <?php foreach ($quickLinks as $link): ?>
                <a class="btn btn--ghost" style="justify-content:flex-start" href="<?= e(url($link['url'])) ?>"><?= icon($link['icon']) ?> <?= e($link['label']) ?></a>
            <?php endforeach; ?>
        </div>
        <div class="card__head" style="border-top:1px solid var(--border);border-bottom:0">
            <h3>Top pages</h3>
            <a class="btn btn--sm btn--ghost" href="<?= e(url('admin/analytics')) ?>">Details</a>
        </div>
        <div class="table-wrap">
            <table class="table table--compact">
                <tbody>
                <?php foreach (array_slice($topPages, 0, 5) as $page): ?>
                    <tr>
                        <td><strong><?= e($page['path']) ?></strong></td>
                        <td class="text-right"><span class="badge"><?= number_format((int) $page['views']) ?> views</span></td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($topPages === []): ?><tr><td class="table-empty">Analytics will appear once visitors arrive.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="grid-2" style="margin-top:1.1rem">
    <div class="card">
        <div class="card__head">
            <h3>Latest messages</h3>
            <a class="btn btn--sm btn--ghost" href="<?= e(url('admin/messages')) ?>">All messages</a>
        </div>
        <div class="table-wrap">
            <table class="table">
                <tbody>
                <?php foreach ($recentMessages as $message): ?>
                    <tr>
                        <td>
                            <div class="table__title">
                                <span class="avatar avatar-sm"><?= e(mb_strtoupper(mb_substr((string) $message['name'], 0, 1))) ?></span>
                                <span>
                                    <strong><?= e((string) $message['name']) ?></strong>
                                    <small><?= e(truncate_text((string) $message['subject'], 42)) ?></small>
                                </span>
                            </div>
                        </td>
                        <td><?= e(format_date($message['created_at'], 'd M')) ?></td>
                        <td class="text-right">
                            <?php if ((string) $message['status'] === 'unread'): ?><span class="badge badge--accent">New</span>
                            <?php else: ?><span class="badge"><?= e(ucfirst((string) $message['status'])) ?></span><?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($recentMessages === []): ?><tr><td class="table-empty">No messages yet.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card__head"><h3>Recent activity</h3><a class="btn btn--sm btn--ghost" href="<?= e(url('admin/activity')) ?>">Full log</a></div>
        <div class="card__body" style="display:grid;gap:.75rem">
            <?php foreach ($recentActivity as $log): ?>
                <div style="display:flex;gap:.7rem;align-items:flex-start">
                    <span class="stat-card__icon" style="position:static;width:30px;height:30px;border-radius:9px;flex:none"><?= icon('activity') ?></span>
                    <div style="min-width:0">
                        <div style="font-size:.85rem;font-weight:600"><?= e(ucfirst(str_replace(['.', '_'], [' ', ' '], (string) $log['action']))) ?>
                            <?php if (!empty($log['subject_type'])): ?><span class="text-muted" style="font-weight:400">· <?= e((string) $log['subject_type']) ?><?= $log['subject_id'] ? ' #' . (int) $log['subject_id'] : '' ?></span><?php endif; ?>
                        </div>
                        <div class="form-hint"><?= e((string) ($log['user_name'] ?? 'System')) ?> · <?= e(format_date($log['created_at'], 'd M Y H:i')) ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if ($recentActivity === []): ?><p class="text-muted" style="margin:0">No activity recorded yet.</p><?php endif; ?>
        </div>
    </div>
</div>

<div class="card" style="margin-top:1.1rem">
    <div class="card__head"><h3>Recently updated content</h3><a class="btn btn--sm btn--ghost" href="<?= e(url('admin/blog')) ?>">Manage blog</a></div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Post</th><th>Category</th><th>Status</th><th>Updated</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($recentPosts as $post): ?>
                <tr>
                    <td><strong><?= e((string) $post['title']) ?></strong></td>
                    <td><?= e((string) ($post['category_name'] ?? '—')) ?></td>
                    <td><?= e(ucfirst((string) $post['status'])) ?></td>
                    <td><?= e(format_date($post['updated_at'], 'd M Y')) ?></td>
                    <td class="text-right"><a class="btn btn--sm btn--ghost" href="<?= e(url('admin/blog/edit/' . (int) $post['id'])) ?>"><?= icon('edit') ?> Edit</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($recentPosts === []): ?><tr><td colspan="5" class="table-empty">No posts yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
