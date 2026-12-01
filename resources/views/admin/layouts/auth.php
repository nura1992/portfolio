<?php
/** Admin authentication layout (login, password reset). */
$siteName = (string) setting('site.name', 'Nura');
$logoMark = mb_substr($siteName, 0, 1);
$flashSuccess = flash('success');
$flashError = flash('error');
$flashWarning = flash('warning');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title><?= e($title ?? 'Admin') ?> — <?= e($siteName) ?></title>
    <link rel="icon" href="<?= e(media_url(setting('site.favicon', 'assets/img/favicon.svg'))) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
    <style><?= app()->get('theme')->cssVariables() ?></style>
</head>
<body class="auth-body">
<div class="auth-shell">
    <div class="auth-brand">
        <div class="auth-brand__mark"><?= e($logoMark) ?></div>
        <h1><?= e($siteName) ?> <span>Studio</span></h1>
        <p>The complete management platform behind the portfolio — pages, sections, projects, CVs and analytics.</p>
        <ul class="auth-feature">
            <li><?= icon('layers') ?> Visual section editor</li>
            <li><?= icon('file-text') ?> Multi-version CV builder</li>
            <li><?= icon('activity') ?> Built-in analytics</li>
            <li><?= icon('shield') ?> Roles, permissions &amp; audit log</li>
        </ul>
        <a class="auth-back" href="<?= e(url('/')) ?>"><?= icon('arrow-right') ?> Back to website</a>
    </div>
    <div class="auth-panel">
        <div class="auth-card">
            <?php if ($flashSuccess): ?>
                <div class="alert alert--success"><?= icon('check') ?><span><?= e($flashSuccess[0]) ?></span></div>
            <?php endif; ?>
            <?php if ($flashWarning): ?>
                <div class="alert alert--warning"><?= icon('help') ?><span><?= e($flashWarning[0]) ?></span></div>
            <?php endif; ?>
            <?php if ($flashError): ?>
                <div class="alert alert--error"><?= icon('close') ?><span><?= e($flashError[0]) ?></span></div>
            <?php endif; ?>
            <?= $content ?>
        </div>
        <p class="auth-foot">&copy; <?= date('Y') ?> <?= e($siteName) ?>. Secured admin area.</p>
    </div>
</div>
</body>
</html>
