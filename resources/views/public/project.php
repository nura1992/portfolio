<?php
/** Project / case study detail. @var array $project $gallery $related $features */
$cover = media_url((string) ($project['cover_image'] ?? ''), 'assets/img/project-default.svg');
$tags = tag_list((string) ($project['technologies'] ?? ''), 12);
$screenshots = array_values(array_filter($gallery, static fn ($g) => in_array($g['type'], ['screenshot', 'gallery'], true)));
?>
<section class="page-header">
    <div class="container page-header__inner" style="max-width:900px">
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="<?= e(url('/')) ?>">Home</a><span class="sep">/</span>
            <a href="<?= e(url('projects')) ?>">Projects</a><span class="sep">/</span>
            <span aria-current="page"><?= e($project['title']) ?></span>
        </nav>
        <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-bottom:1rem">
            <?php if (!empty($project['category_name'])): ?><span class="badge badge--light"><?= e($project['category_name']) ?></span><?php endif; ?>
            <span class="badge badge--light"><?= e(ucfirst(str_replace('_', ' ', (string) $project['status']))) ?></span>
            <?php if (!empty($project['organization'])): ?><span class="badge badge--light"><?= e($project['organization']) ?></span><?php endif; ?>
        </div>
        <h1><?= e($project['title']) ?></h1>
        <p><?= e((string) ($project['tagline'] ?: $project['short_description'])) ?></p>
        <div class="btn-row" style="margin-top:1.6rem">
            <?php if (!empty($project['live_url'])): ?>
                <a class="btn btn--white" href="<?= e($project['live_url']) ?>" target="_blank" rel="noopener">Visit project <?= icon('external') ?></a>
            <?php endif; ?>
            <?php if (!empty($project['github_url'])): ?>
                <a class="btn btn--outline-light" href="<?= e($project['github_url']) ?>" target="_blank" rel="noopener"><?= icon('github') ?> Source code</a>
            <?php endif; ?>
            <a class="btn btn--outline-light" href="<?= e(url('contact')) ?>">Discuss a similar project</a>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <img src="<?= e($cover) ?>" alt="<?= e($project['title']) ?>" style="width:100%;border-radius:var(--radius);box-shadow:var(--shadow-lg);border:1px solid var(--border)" loading="eager">
        <div class="grid grid--4 mt-4" style="gap:1rem">
            <div class="card card--flat" style="padding:1.2rem"><div class="form-hint">Client</div><strong><?= e((string) ($project['client'] ?: '—')) ?></strong></div>
            <div class="card card--flat" style="padding:1.2rem"><div class="form-hint">My role</div><strong style="font-size:.9rem"><?= e(truncate_text((string) ($project['role'] ?? ''), 60)) ?></strong></div>
            <div class="card card--flat" style="padding:1.2rem"><div class="form-hint">Duration</div><strong><?= e((string) ($project['duration'] ?: '—')) ?></strong></div>
            <div class="card card--flat" style="padding:1.2rem"><div class="form-hint">Status</div><strong style="text-transform:capitalize"><?= e(str_replace('_', ' ', (string) $project['status'])) ?></strong></div>
        </div>

        <div class="split mt-4" style="align-items:flex-start;margin-top:3rem">
            <div>
                <span class="eyebrow">Overview</span>
                <h2>About the project</h2>
                <div class="prose"><?= content_html((string) ($project['description'] ?? '')) ?></div>
            </div>
            <div>
                <?php if (!empty($project['problem_statement'])): ?>
                    <div class="card" style="margin-bottom:1.2rem">
                        <div class="card__icon"><?= icon('search') ?></div>
                        <h3>The problem</h3>
                        <div class="prose" style="font-size:.94rem;color:var(--muted)"><?= content_html((string) $project['problem_statement']) ?></div>
                    </div>
                <?php endif; ?>
                <?php if (!empty($project['solution'])): ?>
                    <div class="card card--navy">
                        <div class="card__icon"><?= icon('rocket') ?></div>
                        <h3>The solution</h3>
                        <div class="prose" style="font-size:.94rem"><?= content_html((string) $project['solution']) ?></div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($features !== []): ?>
            <div class="mt-4" style="margin-top:3.5rem">
                <span class="eyebrow">Key features</span>
                <h2>What the system does</h2>
                <div class="grid grid--2 mt-3">
                    <?php foreach ($features as $feature): ?>
                        <div class="card card--flat" style="padding:1.1rem 1.3rem;display:flex;gap:.8rem;align-items:flex-start">
                            <span class="checklist" style="margin:0"><span class="ic"><?= icon('check') ?></span></span>
                            <span style="font-size:.94rem"><?= e((string) $feature) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($tags !== []): ?>
            <div class="mt-4" style="margin-top:3rem">
                <span class="eyebrow">Stack</span>
                <h2>Technologies used</h2>
                <div class="pill-row"><?php foreach ($tags as $tag): ?><span class="pill"><?= e($tag) ?></span><?php endforeach; ?></div>
            </div>
        <?php endif; ?>

        <?php if ($screenshots !== []): ?>
            <div class="mt-4" style="margin-top:3.5rem">
                <span class="eyebrow">Gallery</span>
                <h2>Screenshots</h2>
                <div class="grid grid--2 mt-3">
                    <?php foreach ($screenshots as $shot): ?>
                        <figure style="margin:0">
                            <img src="<?= e(media_url($shot['path'])) ?>" alt="<?= e((string) ($shot['alt_text'] ?: $project['title'])) ?>" style="border-radius:var(--radius-sm);border:1px solid var(--border);width:100%" loading="lazy">
                            <?php if (!empty($shot['caption'])): ?><figcaption class="form-hint" style="margin-top:.5rem"><?= e($shot['caption']) ?></figcaption><?php endif; ?>
                        </figure>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php if ($related !== []): ?>
<section class="section section--muted">
    <div class="container">
        <div class="section-head"><span class="eyebrow">More work</span><h2>Related projects</h2></div>
        <div class="grid grid--3">
            <?php foreach ($related as $item): ?>
                <article class="project-card">
                    <a class="project-card__media" href="<?= e(url('projects/' . $item['slug'])) ?>">
                        <img src="<?= e(media_url((string) ($item['cover_image'] ?? ''), 'assets/img/project-default.svg')) ?>" alt="<?= e($item['title']) ?>" loading="lazy">
                    </a>
                    <div class="project-card__body">
                        <h3><a href="<?= e(url('projects/' . $item['slug'])) ?>" style="color:inherit"><?= e($item['title']) ?></a></h3>
                        <p><?= e(truncate_text((string) ($item['short_description'] ?? ''), 100)) ?></p>
                        <a class="link-arrow" href="<?= e(url('projects/' . $item['slug'])) ?>">View project <?= icon('arrow-right') ?></a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>
