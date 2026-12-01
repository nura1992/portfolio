<section class="page-header" style="min-height:46vh;display:grid;place-items:center">
    <div class="container page-header__inner" style="text-align:center;max-width:640px">
        <span class="eyebrow" style="justify-content:center">Error 403</span>
        <h1>Access denied</h1>
        <p><?= e($message ?? 'You do not have permission to access this page.') ?></p>
        <div class="btn-row" style="margin-top:1.8rem;justify-content:center">
            <a class="btn btn--white" href="<?= e(url('/')) ?>"><?= icon('home') ?> Back to home</a>
            <a class="btn btn--outline-light" href="<?= e(url('admin/login')) ?>"><?= icon('lock') ?> Admin sign in</a>
        </div>
    </div>
</section>
