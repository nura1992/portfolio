<?php
/**
 * Online CV preview.
 *
 * @var array $cv       CV profile row
 * @var array $master   Primary profile row
 * @var array $sections Assembled CV sections
 * @var array $social   Public social links
 */
$cvProfile = $cv;
$sectionRange = static function (array $item): string {
    return date_range($item['start_date'] ?? null, $item['end_date'] ?? null, (bool) ($item['is_current'] ?? false));
};
$yearRange = static function (array $item): string {
    $from = trim((string) ($item['start_year'] ?? ''));
    $to = trim((string) ($item['end_year'] ?? ''));
    if ($from !== '' && $to !== '') {
        return $from . ' – ' . $to;
    }
    return $from !== '' ? $from : $to;
};
?>
<section class="page-header">
    <div class="container page-header__inner" style="max-width:920px">
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="<?= e(url('/')) ?>">Home</a><span class="sep">/</span>
            <a href="<?= e(url('cv')) ?>">CV</a><span class="sep">/</span>
            <span aria-current="page"><?= e($cvProfile['name']) ?></span>
        </nav>
        <span class="eyebrow"><?= e((string) setting('site.positioning', '')) ?></span>
        <h1><?= e((string) ($master['full_name'] ?? '')) ?></h1>
        <p><?= e((string) ($master['professional_title'] ?? '')) ?><?php if (!empty($cvProfile['headline'])): ?> — <?= e((string) $cvProfile['headline']) ?><?php endif; ?></p>
        <div class="btn-row" style="margin-top:1.6rem">
            <a class="btn btn--white" href="<?= e(url('cv/' . $cvProfile['slug'] . '/download')) ?>"><?= icon('download') ?> Download PDF</a>
            <a class="btn btn--outline-light" href="<?= e(url('cv/' . $cvProfile['slug'] . '/preview')) ?>" target="_blank" rel="noopener"><?= icon('eye') ?> Open PDF in new tab</a>
            <button class="btn btn--outline-light" type="button" data-print><?= icon('file-text') ?> Print</button>
            <a class="btn btn--outline-light" href="<?= e(url('cv')) ?>">All CV versions</a>
        </div>
    </div>
</section>

<section class="section">
    <div class="container" style="max-width:920px">
        <div class="card cv-sheet" style="padding:clamp(1.5rem,4vw,3rem)">
            <div class="cv-sheet__head">
                <?php if (!empty($master['photo'])): ?>
                    <img class="cv-sheet__photo" src="<?= e(media_url((string) $master['photo'])) ?>" alt="<?= e((string) ($master['full_name'] ?? '')) ?>">
                <?php endif; ?>
                <div style="flex:1;min-width:220px">
                    <h2 style="margin:0 0 .3rem"><?= e((string) ($master['full_name'] ?? '')) ?></h2>
                    <div style="color:var(--accent);font-weight:600"><?= e((string) ($master['professional_title'] ?? '')) ?></div>
                    <?php if (!empty($master['positioning'])): ?><div class="form-hint" style="margin-top:.35rem"><?= e((string) $master['positioning']) ?></div><?php endif; ?>
                    <div class="form-hint" style="margin-top:.6rem;display:flex;gap:.35rem 1rem;flex-wrap:wrap">
                        <?php if (!empty($master['email'])): ?><span><?= icon('mail') ?> <?= e((string) $master['email']) ?></span><?php endif; ?>
                        <?php if (!empty($master['phone'])): ?><span><?= icon('phone') ?> <?= e((string) $master['phone']) ?></span><?php endif; ?>
                        <?php if (!empty($master['location'])): ?><span><?= icon('map-pin') ?> <?= e((string) $master['location']) ?></span><?php endif; ?>
                        <?php foreach ($social as $link): ?>
                            <?php if (empty($link['url']) || (int) ($link['is_visible'] ?? 1) !== 1) continue; ?>
                            <a href="<?= e((string) $link['url']) ?>" target="_blank" rel="noopener"><?= icon((string) ($link['icon'] ?: 'link')) ?> <?= e((string) $link['label']) ?></a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <?php foreach ($sections as $section): ?>
                <?php
                $type = (string) $section['type'];
                if ($type === 'summary') {
                    $body = trim((string) ($cvProfile['summary'] ?: ($master['summary'] ?? '')));
                    if ($body === '') { continue; }
                } elseif (empty($section['items'])) {
                    continue;
                }
                ?>
                <div class="cv-sheet__section">
                    <h3 class="cv-sheet__title"><?= e((string) $section['title']) ?></h3>

                    <?php if ($type === 'summary'): ?>
                        <div class="prose" style="font-size:.95rem"><?= content_html((string) ($cvProfile['summary'] ?: ($master['summary'] ?? ''))) ?></div>
                    <?php elseif ($type === 'skills'): ?>
                        <div class="pill-row">
                            <?php foreach ($section['items'] as $item): ?>
                                <span class="pill"><?= e((string) ($item['name'] ?? '')) ?><?php if (!empty($item['proficiency'])): ?> <small style="opacity:.6">· <?= e((string) $item['proficiency']) ?></small><?php endif; ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php elseif ($type === 'experience'): ?>
                        <?php foreach ($section['items'] as $item): ?>
                            <div class="cv-entry">
                                <div class="cv-entry__head">
                                    <div>
                                        <strong><?= e((string) ($item['role'] ?? '')) ?></strong>
                                        <div style="color:var(--accent);font-weight:600;font-size:.92rem">
                                            <?= e((string) ($item['company'] ?? '')) ?><?php if (!empty($item['location'])): ?> · <?= e((string) $item['location']) ?><?php endif; ?>
                                        </div>
                                    </div>
                                    <span class="form-hint"><?= e($sectionRange($item)) ?></span>
                                </div>
                                <?php if (!empty($item['summary'])): ?><p style="font-size:.93rem;margin:.5rem 0 0"><?= e((string) $item['summary']) ?></p><?php endif; ?>
                                <?php if (!empty($item['highlights'])): ?>
                                    <ul class="checklist" style="margin-top:.6rem">
                                        <?php foreach ((array) $item['highlights'] as $highlight): ?>
                                            <li><span class="ic"><?= icon('check') ?></span><span><?= e((string) $highlight) ?></span></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php elseif ($type === 'projects'): ?>
                        <div class="grid grid--2">
                            <?php foreach ($section['items'] as $item): ?>
                                <div class="card card--flat" style="padding:1rem 1.1rem">
                                    <strong><?= e((string) ($item['title'] ?? '')) ?></strong>
                                    <?php if (!empty($item['organization'])): ?><div class="form-hint"><?= e((string) $item['organization']) ?></div><?php endif; ?>
                                    <?php if (!empty($item['short_description'])): ?><p style="font-size:.9rem;margin:.4rem 0 0"><?= e(truncate_text((string) $item['short_description'], 180)) ?></p><?php endif; ?>
                                    <?php $tech = tag_list((string) ($item['technologies'] ?? ''), 6); ?>
                                    <?php if ($tech !== []): ?><div class="pill-row" style="margin-top:.6rem"><?php foreach ($tech as $chip): ?><span class="pill"><?= e($chip) ?></span><?php endforeach; ?></div><?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php elseif ($type === 'education'): ?>
                        <?php foreach ($section['items'] as $item): ?>
                            <div class="cv-entry">
                                <div class="cv-entry__head">
                                    <div>
                                        <strong><?= e((string) ($item['qualification'] ?? '')) ?></strong>
                                        <div style="color:var(--accent);font-weight:600;font-size:.92rem"><?= e((string) ($item['institution'] ?? '')) ?></div>
                                    </div>
                                    <span class="form-hint"><?= e($yearRange($item)) ?></span>
                                </div>
                                <?php if (!empty($item['description'])): ?><p style="font-size:.92rem;margin:.4rem 0 0"><?= e((string) $item['description']) ?></p><?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php elseif ($type === 'certifications' || $type === 'achievements'): ?>
                        <ul class="checklist">
                            <?php foreach ($section['items'] as $item): ?>
                                <li><span class="ic"><?= icon('award') ?></span><span><strong><?= e((string) ($item['name'] ?? $item['title'] ?? '')) ?></strong> — <?= e((string) ($item['issuer'] ?? '')) ?><?php if (!empty($item['issue_date'])): ?> <span class="form-hint">(<?= e(format_date((string) $item['issue_date'])) ?>)</span><?php endif; ?></span></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php elseif ($type === 'languages'): ?>
                        <div class="pill-row">
                            <?php foreach (array_filter(array_map('trim', explode(',', (string) ($master['languages'] ?? '')))) as $language): ?><span class="pill"><?= e($language) ?></span><?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <?php if (!empty($section['content'])): ?><div class="prose" style="font-size:.94rem"><?= content_html((string) $section['content']) ?></div><?php endif; ?>
                        <?php foreach ($section['items'] as $item): ?>
                            <div class="cv-entry">
                                <?php if (!empty($item['custom_title'])): ?><strong><?= e((string) $item['custom_title']) ?></strong><?php endif; ?>
                                <?php if (!empty($item['custom_subtitle'])): ?><div class="form-hint"><?= e((string) $item['custom_subtitle']) ?></div><?php endif; ?>
                                <?php if (!empty($item['custom_body'])): ?><p style="font-size:.93rem;margin:.4rem 0 0"><?= nl2br_e((string) $item['custom_body']) ?></p><?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <p class="text-center form-hint" style="margin-top:1.5rem">
            This online CV is generated from live CMS data. Use <strong>Download PDF</strong> for a formatted copy.
        </p>
    </div>
</section>
