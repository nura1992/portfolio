<section class="section" style="min-height:70vh;display:grid;place-items:center">
    <div class="container--narrow text-center">
        <div class="card" style="padding:3rem">
            <div class="card__icon" style="margin-inline:auto"><?= icon('settings') ?></div>
            <h1 style="font-size:2rem">Website setup required</h1>
            <p class="text-muted">The CMS is installed but the home page has not been created yet. Sign in to the dashboard and create your first page, or run the seeder.</p>
            <div class="btn-row" style="justify-content:center">
                <a class="btn btn--primary" href="<?= e(url('admin/login')) ?>"><?= icon('lock') ?> Open dashboard</a>
            </div>
        </div>
    </div>
</section>
