<?php
/** Blog post detail. @var array $post $comments $related */
$cover = media_url((string) ($post['cover_image'] ?? ''), 'assets/img/blog-default.svg');
$tags = tag_list((string) ($post['tags'] ?? ''), 6);
?>
<section class="page-header">
    <div class="container page-header__inner" style="max-width:840px">
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="<?= e(url('/')) ?>">Home</a><span class="sep">/</span>
            <a href="<?= e(url('blog')) ?>">Blog</a><span class="sep">/</span>
            <span aria-current="page"><?= e($post['title']) ?></span>
        </nav>
        <?php if (!empty($post['category_name'])): ?><span class="badge badge--light" style="margin-bottom:.8rem"><?= e($post['category_name']) ?></span><?php endif; ?>
        <h1><?= e($post['title']) ?></h1>
        <div class="post-card__meta" style="color:var(--white-70);margin-top:1rem">
            <span><?= icon('calendar') ?> <?= e(format_date($post['published_at'] ?? null)) ?></span>
            <?php if (!empty($post['reading_minutes'])): ?><span><?= icon('clock') ?> <?= (int) $post['reading_minutes'] ?> min read</span><?php endif; ?>
            <?php if (!empty($post['author_name'])): ?><span><?= icon('users') ?> <?= e($post['author_name']) ?></span><?php endif; ?>
        </div>
    </div>
</section>
<section class="section">
    <div class="container--narrow">
        <img src="<?= e($cover) ?>" alt="<?= e($post['title']) ?>" style="width:100%;border-radius:var(--radius);margin-bottom:2rem" loading="eager">
        <article class="prose" style="font-size:1.04rem"><?= content_html((string) ($post['content'] ?? '')) ?></article>
        <?php if ($tags !== []): ?>
            <div class="pill-row mt-4"><?php foreach ($tags as $tag): ?><span class="pill">#<?= e(trim($tag)) ?></span><?php endforeach; ?></div>
        <?php endif; ?>
        <div class="divider"></div>
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem">
            <a class="link-arrow" href="<?= e(url('blog')) ?>"><?= icon('arrow-right') ?> All articles</a>
            <a class="btn btn--ghost btn--sm" href="<?= e(url('contact')) ?>">Work with me</a>
        </div>

        <?php if ((int) $post['allow_comments'] === 1): ?>
            <div class="mt-4" style="margin-top:3rem">
                <h2 style="font-size:1.5rem">Comments (<?= count($comments) ?>)</h2>
                <?php foreach ($comments as $comment): ?>
                    <div class="card card--flat" style="margin-bottom:.8rem">
                        <div style="display:flex;justify-content:space-between;align-items:center">
                            <strong><?= e($comment['name']) ?></strong>
                            <span class="form-hint"><?= e(format_date($comment['created_at'])) ?></span>
                        </div>
                        <p style="margin:.5rem 0 0"><?= nl2br_e($comment['comment']) ?></p>
                    </div>
                <?php endforeach; ?>
                <?php if ($comments === []): ?><p class="text-muted">No comments yet.</p><?php endif; ?>
                <form class="form-card mt-3" method="post" action="<?= e(url('blog/' . $post['slug'] . '/comment')) ?>">
                    <?= csrf_field() ?>
                    <div class="form-grid">
                        <div class="form-field"><label>Name</label><input class="input" type="text" name="name" required maxlength="120"></div>
                        <div class="form-field"><label>Email (not published)</label><input class="input" type="email" name="email" required maxlength="190"></div>
                        <div class="form-field form-field--full"><label>Comment</label><textarea class="textarea" name="comment" required minlength="5" maxlength="3000"></textarea></div>
                        <div class="form-field form-field--full"><button class="btn btn--primary" type="submit">Post comment <?= icon('send') ?></button></div>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php if ($related !== []): ?>
<section class="section section--muted">
    <div class="container">
        <div class="section-head"><span class="eyebrow">Keep reading</span><h2>Related articles</h2></div>
        <div class="grid grid--3">
            <?php foreach ($related as $item): ?>
                <article class="post-card">
                    <a class="post-card__media" href="<?= e(url('blog/' . $item['slug'])) ?>">
                        <img src="<?= e(media_url((string) ($item['cover_image'] ?? ''), 'assets/img/blog-default.svg')) ?>" alt="<?= e($item['title']) ?>" loading="lazy">
                    </a>
                    <div class="post-card__body">
                        <div class="post-card__meta"><span><?= e(format_date($item['published_at'] ?? null)) ?></span></div>
                        <h3><a href="<?= e(url('blog/' . $item['slug'])) ?>"><?= e($item['title']) ?></a></h3>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>
