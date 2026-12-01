<?php
/** Page header with breadcrumbs. @var array $section */
require_once __DIR__ . '/_helpers.php';
$page = $page ?? [];
$crumbs = [['label' => 'Home', 'url' => '/']];
if (!empty($page['title']) && !(int) ($page['is_home'] ?? 0)) {
    $crumbs[] = ['label' => $page['title'], 'url' => $page['slug']];
}
?>
<section class="page-header">
    <div class="container page-header__inner">
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <?php foreach ($crumbs as $i => $crumb): ?>
                <?php if ($i > 0): ?><span class="sep" aria-hidden="true">/</span><?php endif; ?>
                <?php if ($i === count($crumbs) - 1): ?>
                    <span aria-current="page"><?= e($crumb['label']) ?></span>
                <?php else: ?>
                    <a href="<?= e(url(ltrim($crumb['url'], '/'))) ?>"><?= e($crumb['label']) ?></a>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
        <?php if (!empty($section['eyebrow'])): ?><span class="eyebrow"><?= e($section['eyebrow']) ?></span><?php endif; ?>
        <h1><?= e((string) ($section['heading'] ?? ($page['title'] ?? ''))) ?></h1>
        <?php if (!empty($section['subheading'])): ?><p><?= e($section['subheading']) ?></p><?php endif; ?>
    </div>
</section>
