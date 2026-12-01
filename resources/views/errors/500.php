<?php $debugInfo = $exception ?? null; ?>
<section class="page-header" style="min-height:44vh;display:grid;place-items:center">
    <div class="container page-header__inner" style="text-align:center;max-width:700px">
        <span class="eyebrow" style="justify-content:center">Error 500</span>
        <h1>Something went wrong</h1>
        <p><?= e($message ?? 'An unexpected error occurred. The team has been notified and we are looking into it.') ?></p>
        <div class="btn-row" style="margin-top:1.8rem;justify-content:center">
            <a class="btn btn--white" href="<?= e(url('/')) ?>"><?= icon('home') ?> Back to home</a>
        </div>
    </div>
</section>
<?php if ($debugInfo instanceof Throwable): ?>
<section class="section">
    <div class="container--narrow">
        <div class="alert alert--error" style="display:block">
            <strong><?= e(get_class($debugInfo)) ?>:</strong> <?= e($debugInfo->getMessage()) ?>
            <div class="form-hint" style="margin-top:.5rem"><?= e($debugInfo->getFile()) ?>:<?= (int) $debugInfo->getLine() ?></div>
            <pre style="overflow:auto;font-size:.78rem;margin-top:1rem;background:#fff;padding:1rem;border-radius:8px"><?= e($debugInfo->getTraceAsString()) ?></pre>
        </div>
    </div>
</section>
<?php endif; ?>
