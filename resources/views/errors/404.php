<?php $app = app(); ?>
<section class="page-header" style="min-height:46vh;display:grid;place-items:center">
    <div class="container page-header__inner" style="text-align:center;max-width:640px">
        <span class="eyebrow" style="justify-content:center">Error 404</span>
        <h1>Page not found</h1>
        <p><?= e($message ?? 'The page you are looking for does not exist or has been moved.') ?></p>
        <div class="btn-row" style="margin-top:1.8rem;justify-content:center">
            <a class="btn btn--white" href="<?= e(url('/')) ?>"><?= icon('home') ?> Back to home</a>
            <a class="btn btn--outline-light" href="<?= e(url('projects')) ?>">View projects</a>
        </div>
    </div>
</section>
<section class="section">
    <div class="container--narrow text-center">
        <h2>Looking for something specific?</h2>
        <p class="text-muted">Try the project portfolio, professional experience or download the latest CV.</p>
        <div class="pill-row" style="justify-content:center">
            <a class="pill" href="<?= e(url('about')) ?>">About me</a>
            <a class="pill" href="<?= e(url('experience')) ?>">Experience</a>
            <a class="pill" href="<?= e(url('skills')) ?>">Skills</a>
            <a class="pill" href="<?= e(url('services')) ?>">Services</a>
            <a class="pill" href="<?= e(url('blog')) ?>">Blog</a>
            <a class="pill" href="<?= e(url('contact')) ?>">Contact</a>
        </div>
    </div>
</section>
