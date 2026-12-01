<?php
/**
 * Public site layout.
 *
 * @var string $content  Rendered page HTML
 * @var array  $page     Page row (may be empty for non-CMS routes)
 * @var string $title    Document title
 * @var string $metaDescription
 * @var string $metaKeywords
 * @var string $ogImage
 * @var string $canonical
 * @var string $bodyClass
 * @var string $robots
 */
$siteName = (string) setting('site.name', 'Nura');
$fullName = (string) setting('site.full_name', $siteName);
$positioning = (string) setting('site.positioning', 'Fullstack and Product Engineer');
$header = app()->get('cms')->menu('header');
$footerExplore = app()->get('cms')->menu('footer');
$footerLegal = app()->get('cms')->menu('footer_legal');
$footerServices = app()->get('cms')->menu('footer-services');
$social = app()->settings()->social();
$pageTitle = $title ?? setting('seo.default_title', $siteName);
$suffix = (string) setting('seo.title_suffix', '| ' . $siteName);
if ($suffix !== '' && !str_contains($pageTitle, $suffix)) {
    $pageTitle .= ' ' . $suffix;
}
$metaDescription = $metaDescription ?? setting('seo.description', '');
$metaKeywords = $metaKeywords ?? setting('seo.keywords', '');
$ogImage = media_url($ogImage ?? setting('seo.og_image', 'assets/img/og-default.svg'));
$canonical = $canonical ?? app()->url($currentPath ?? '/');
$robots = $robots ?? setting('seo.robots', 'index,follow');
$favicon = media_url(setting('site.favicon', 'assets/img/favicon.svg'));
$logoMark = mb_substr($fullName, 0, 1);
?>
<!DOCTYPE html>
<html lang="<?= e(setting('site.locale', 'en')) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e(truncate_text($metaDescription, 300)) ?>">
    <?php if ($metaKeywords): ?><meta name="keywords" content="<?= e($metaKeywords) ?>"><?php endif; ?>
    <meta name="robots" content="<?= e($robots) ?>">
    <link rel="canonical" href="<?= e($canonical) ?>">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?= e($siteName) ?>">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e(truncate_text($metaDescription, 200)) ?>">
    <meta property="og:url" content="<?= e($canonical) ?>">
    <?php if ($ogImage): ?><meta property="og:image" content="<?= e($ogImage) ?>"><?php endif; ?>
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= e($pageTitle) ?>">
    <meta name="twitter:description" content="<?= e(truncate_text($metaDescription, 200)) ?>">
    <?php if ($ogImage): ?><meta name="twitter:image" content="<?= e($ogImage) ?>"><?php endif; ?>
    <link rel="icon" href="<?= e($favicon) ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <style><?= app()->get('theme')->cssVariables() ?></style>
    <script type="application/ld+json">
    <?= json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'Person',
        'name' => $fullName,
        'jobTitle' => $positioning,
        'description' => truncate_text(setting('seo.description', ''), 200),
        'url' => app()->url('/'),
        'sameAs' => array_values(array_map(static fn ($s) => $s['url'], array_filter($social, static fn ($s) => str_starts_with((string) $s['url'], 'http')))),
    ], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) ?>
    </script>
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<a class="skip-link" href="#main">Skip to content</a>
<div class="scroll-progress" aria-hidden="true"></div>

<header class="site-header">
    <div class="container site-header__inner">
        <a class="brand" href="<?= e(url('/')) ?>" aria-label="<?= e($siteName) ?> — home">
            <span class="brand__mark" aria-hidden="true"><?= e($logoMark) ?></span>
            <span class="brand__text"><?= e($siteName) ?><small><?= e((string) setting('site.tagline', 'Fullstack Engineer')) ?></small></span>
        </a>
        <nav class="nav" aria-label="Primary">
            <?php foreach (($header['items'] ?? []) as $item): ?>
                <a class="nav__link <?= is_current_url((string) $item['url']) ? 'is-active' : '' ?>"
                   href="<?= e(media_url((string) $item['url'], '/')) ?>"
                   <?= $item['target'] === '_blank' ? 'target="_blank" rel="noopener"' : '' ?>>
                    <?= e($item['label']) ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="header-actions">
            <a class="btn btn--primary btn--sm" href="<?= e(url('cv')) ?>">
                <?= icon('download') ?> Download CV
            </a>
            <button class="nav-toggle" type="button" data-nav-toggle aria-label="Open menu" aria-expanded="false" aria-controls="mobile-nav">
                <?= icon('menu') ?>
            </button>
        </div>
    </div>
</header>

<div class="mobile-nav" id="mobile-nav" role="dialog" aria-modal="true" aria-label="Mobile navigation">
    <div class="mobile-nav__head">
        <a class="brand" href="<?= e(url('/')) ?>" style="color:#fff">
            <span class="brand__mark"><?= e($logoMark) ?></span>
            <span class="brand__text"><?= e($siteName) ?></span>
        </a>
        <button class="mobile-nav__close" type="button" data-nav-close aria-label="Close menu"><?= icon('close') ?></button>
    </div>
    <div class="mobile-nav__links">
        <?php foreach ((app()->get('cms')->menu('mobile')['items'] ?? []) as $item): ?>
            <a href="<?= e(media_url((string) $item['url'], '/')) ?>" class="<?= is_current_url((string) $item['url']) ? 'is-active' : '' ?>"><?= e($item['label']) ?></a>
        <?php endforeach; ?>
    </div>
    <div class="mobile-nav__foot">
        <a class="btn btn--primary" href="<?= e(url('cv')) ?>" style="width:100%"><?= icon('download') ?> Download CV</a>
        <div class="mobile-nav__social">
            <?php foreach ($social as $socialItem): ?>
                <?php if (empty($socialItem['url'])) continue; ?>
                <a href="<?= e($socialItem['url']) ?>" target="_blank" rel="noopener" aria-label="<?= e($socialItem['label'] ?? $socialItem['platform']) ?>" style="width:42px;height:42px;border:1px solid var(--white-20);border-radius:12px;display:grid;place-items:center;color:#fff">
                    <?= icon((string) ($socialItem['icon'] ?? $socialItem['platform'])) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<main id="main">
    <?= $content ?>
</main>

<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div class="footer-brand">
                <a class="brand" href="<?= e(url('/')) ?>">
                    <span class="brand__mark"><?= e($logoMark) ?></span>
                    <span class="brand__text"><?= e($siteName) ?><small><?= e((string) setting('site.tagline', '')) ?></small></span>
                </a>
                <p><?= e((string) setting('site.footer_note', '')) ?></p>
                <div class="footer-social">
                    <?php foreach ($social as $socialItem): ?>
                        <?php if (empty($socialItem['url'])) continue; ?>
                        <a href="<?= e($socialItem['url']) ?>" <?= str_starts_with((string) $socialItem['url'], 'http') ? 'target="_blank" rel="noopener"' : '' ?> aria-label="<?= e($socialItem['label'] ?? $socialItem['platform']) ?>">
                            <?= icon((string) ($socialItem['icon'] ?? $socialItem['platform'])) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="footer">
                <h4>Explore</h4>
                <ul class="footer-links">
                    <?php foreach (($footerExplore['items'] ?? []) as $item): ?>
                        <li><a href="<?= e(media_url((string) $item['url'], '/')) ?>"><?= e($item['label']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="footer">
                <h4>Services</h4>
                <ul class="footer-links">
                    <?php foreach (($footerServices['items'] ?? []) as $item): ?>
                        <li><a href="<?= e(media_url((string) $item['url'], '/')) ?>"><?= e($item['label']) ?></a></li>
                    <?php endforeach; ?>
                    <li><a href="<?= e(url('cv')) ?>">Download CV</a></li>
                </ul>
            </div>
            <div class="footer">
                <h4>Stay in touch</h4>
                <ul class="footer-links" style="margin-bottom:1.2rem">
                    <?php if ($email = setting('site.email')): ?>
                        <li><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></li>
                    <?php endif; ?>
                    <?php if ($phone = setting('site.phone')): ?>
                        <li><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $phone)) ?>"><?= e($phone) ?></a></li>
                    <?php endif; ?>
                    <?php if ($location = setting('site.location')): ?>
                        <li><span style="color:var(--white-70)"><?= e($location) ?></span></li>
                    <?php endif; ?>
                </ul>
                <form class="newsletter-form" action="<?= e(url('newsletter')) ?>" method="post" data-newsletter>
                    <?= csrf_field() ?>
                    <input class="input" type="email" name="email" placeholder="Your email address" required aria-label="Email address">
                    <button class="btn btn--primary btn--sm" type="submit"><?= icon('send') ?></button>
                </form>
                <div class="form-hint" data-newsletter-status hidden style="margin-top:.5rem"></div>
            </div>
        </div>
        <div class="footer-bottom">
            <span>&copy; <?= date('Y') ?> <?= e($fullName) ?>. <?= e((string) setting('site.copyright', 'All rights reserved.')) ?></span>
            <div class="footer-legal">
                <?php foreach (($footerLegal['items'] ?? []) as $item): ?>
                    <a href="<?= e(media_url((string) $item['url'], '/')) ?>"><?= e($item['label']) ?></a>
                <?php endforeach; ?>
                <a href="<?= e(url('/admin')) ?>">Admin</a>
            </div>
        </div>
    </div>
</footer>

<button class="to-top" type="button" aria-label="Back to top"><?= icon('arrow-up') ?></button>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
