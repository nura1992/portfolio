<?php
/**
 * Admin dashboard layout.
 *
 * @var string $content
 * @var string $active      Sidebar key of the current screen
 * @var string $title
 * @var array  $breadcrumbs [ ['label' => 'Pages', 'url' => 'admin/pages'], ... ]
 */
$siteName = (string) setting('site.name', 'Nura');
$currentUser = $currentUser ?? auth()->user();
$userInitials = '';
foreach (array_slice(preg_split('/\s+/', trim((string) ($currentUser['name'] ?? 'Admin'))) ?: [], 0, 2) as $part) {
    $userInitials .= mb_strtoupper(mb_substr($part, 0, 1));
}
$nav = admin_visible_nav();
$badges = admin_badges();
$active = $active ?? '';
$title = $title ?? 'Dashboard';
$breadcrumbs = $breadcrumbs ?? [];
$flashSuccess = flash('success');
$flashError = flash('error');
$flashWarning = flash('warning');
$flashInfo = flash('info');
$permissions = auth()->permissions();
$isSuperAdmin = in_array('*', $permissions, true);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($title) ?> — <?= e($siteName) ?> Admin</title>
    <link rel="icon" href="<?= e(media_url(setting('site.favicon', 'assets/img/favicon.svg'))) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
    <style><?= app()->get('theme')->cssVariables() ?></style>
</head>
<body class="admin-body">
<a class="skip-link" href="#admin-main">Skip to content</a>

<aside class="sidebar" id="sidebar">
    <div class="sidebar__head">
        <a class="brand" href="<?= e(url('/')) ?>" target="_blank" rel="noopener">
            <span class="brand__mark"><?= e(mb_substr($siteName, 0, 1)) ?></span>
            <span class="brand__text"><?= e($siteName) ?><small>Admin studio</small></span>
        </a>
        <button class="sidebar__close" type="button" data-sidebar-close aria-label="Close menu"><?= icon('close') ?></button>
    </div>

    <nav class="sidebar__nav" aria-label="Admin navigation">
        <?php foreach ($nav as $group): ?>
            <div class="sidebar__group">
                <div class="sidebar__label"><?= e($group['label']) ?></div>
                <?php foreach ($group['items'] as $item): ?>
                    <?php $isActive = $active === $item['key']; $badge = $badges[$item['key']] ?? 0; ?>
                    <a class="sidebar__link<?= $isActive ? ' is-active' : '' ?>" href="<?= e(url($item['url'])) ?>">
                        <?= icon($item['icon']) ?>
                        <span><?= e($item['label']) ?></span>
                        <?php if ($badge > 0): ?><span class="sidebar__badge"><?= (int) $badge ?></span><?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar__foot">
        <a class="sidebar__link" href="<?= e(url('/')) ?>" target="_blank" rel="noopener"><?= icon('external') ?><span>View website</span></a>
        <form method="post" action="<?= e(url('admin/logout')) ?>">
            <?= csrf_field() ?>
            <button class="sidebar__link" type="submit"><?= icon('logout') ?><span>Sign out</span></button>
        </form>
    </div>
</aside>
<div class="sidebar-backdrop" data-sidebar-close hidden></div>

<div class="admin-shell">
    <header class="topbar">
        <div class="topbar__left">
            <button class="topbar__burger" type="button" data-sidebar-open aria-label="Open menu"><?= icon('menu') ?></button>
            <div>
                <div class="topbar__crumb">
                    <a href="<?= e(url('admin')) ?>">Dashboard</a>
                    <?php foreach ($breadcrumbs as $crumb): ?>
                        <span>/</span>
                        <?php if (!empty($crumb['url'])): ?><a href="<?= e(url($crumb['url'])) ?>"><?= e($crumb['label']) ?></a>
                        <?php else: ?><span class="is-current"><?= e($crumb['label']) ?></span><?php endif; ?>
                    <?php endforeach; ?>
                </div>
                <h1 class="topbar__title"><?= e($title) ?></h1>
            </div>
        </div>
        <div class="topbar__right">
            <form class="topbar__search" role="search" method="get" action="<?= e(url('admin/search')) ?>">
                <?= icon('search') ?>
                <input type="search" name="q" placeholder="Search content…" value="<?= e((string) (app()->request()->query('q') ?? '')) ?>" aria-label="Search content">
            </form>
            <a class="topbar__icon" href="<?= e(url('admin/messages')) ?>" aria-label="Messages" title="Messages">
                <?= icon('inbox') ?>
                <?php if (($badges['messages'] ?? 0) > 0): ?><span class="dot"></span><?php endif; ?>
            </a>
            <a class="topbar__icon" href="<?= e(url('/')) ?>" target="_blank" rel="noopener" aria-label="View site" title="View website"><?= icon('external') ?></a>
            <div class="user-menu" data-menu>
                <button class="user-menu__btn" type="button" data-menu-toggle>
                    <span class="avatar"><?= e($userInitials) ?></span>
                    <span class="user-menu__name"><?= e((string) ($currentUser['name'] ?? 'Administrator')) ?><small><?= e((string) ($currentUser['role_name'] ?? 'Admin')) ?></small></span>
                    <?= icon('chevron-down') ?>
                </button>
                <div class="menu" data-menu-panel hidden>
                    <a href="<?= e(url('admin/profile/account')) ?>"><?= icon('user') ?> My account</a>
                    <a href="<?= e(url('admin/users')) ?>"><?= icon('users') ?> Admin users</a>
                    <a href="<?= e(url('admin/settings')) ?>"><?= icon('settings') ?> Settings</a>
                    <form method="post" action="<?= e(url('admin/logout')) ?>"><?= csrf_field() ?><button type="submit"><?= icon('logout') ?> Sign out</button></form>
                </div>
            </div>
        </div>
    </header>

    <main class="admin-main" id="admin-main">
        <?php foreach ([['success', $flashSuccess], ['error', $flashError], ['warning', $flashWarning], ['info', $flashInfo]] as [$type, $messages]): ?>
            <?php if (!empty($messages)): ?>
                <?php foreach ($messages as $message): ?>
                    <div class="alert alert--<?= $type ?> alert--dismissible" data-dismiss>
                        <?= icon($type === 'success' ? 'check' : ($type === 'error' ? 'close' : 'help')) ?>
                        <span><?= e((string) $message) ?></span>
                        <button type="button" aria-label="Dismiss"><?= icon('close') ?></button>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        <?php endforeach; ?>

        <?= $content ?>
    </main>

    <footer class="admin-foot">
        <span>&copy; <?= date('Y') ?> <?= e($siteName) ?> · Admin studio v<?= e((string) config('app.version', '1.0.0')) ?></span>
        <span>Signed in as <?= e((string) ($currentUser['email'] ?? '')) ?><?= $isSuperAdmin ? ' · Super Admin' : '' ?></span>
    </footer>
</div>

<div class="toast-stack" id="toasts"></div>
<script src="<?= e(asset('js/admin.js')) ?>" defer></script>
</body>
</html>
