<?php
/**
 * CV PDF template (Dompdf-safe XHTML: no flex/grid, table-free layout,
 * inline styles only, system fonts with DejaVu fallback).
 *
 * @var array $data {cv, master, sections, social, generated_at}
 */
$cv = $data['cv'];
$master = $data['master'];
$sections = $data['sections'];
$social = $data['social'];
$accent = preg_match('/^#[0-9a-fA-F]{3,6}$/', (string) $cv['accent_color']) ? (string) $cv['accent_color'] : '#1d4ed8';
$template = (string) $cv['template'];
$compact = $template === 'compact';
$classic = $template === 'classic';
$font = $classic ? "'DejaVu Serif', Georgia, serif" : "'DejaVu Sans', Arial, Helvetica, sans-serif";
$baseSize = $compact ? '9.4pt' : '10pt';
$muted = '#5b6b82';
$ink = '#0f172a';
$navy = '#0b2545';

$dateRange = static function (?string $start, ?string $end, bool $current): string {
    $fmt = static function (?string $d): string {
        if (!$d) { return ''; }
        try { return (new DateTimeImmutable($d))->format('M Y'); } catch (Throwable) { return ''; }
    };
    $from = $fmt($start);
    $to = $current ? 'Present' : $fmt($end);
    if ($from !== '' && $to !== '') { return $from . ' – ' . $to; }
    return $from !== '' ? $from : $to;
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?= e($cv['name']) ?></title>
<style>
    @page { margin: <?= $compact ? '12mm 12mm' : '15mm 15mm' ?>; }
    * { box-sizing: border-box; }
    body { font-family: <?= $font ?>; font-size: <?= $baseSize ?>; color: <?= $ink ?>; line-height: 1.45; margin: 0; }
    h1, h2, h3 { margin: 0; font-weight: 700; color: <?= $navy ?>; }
    p { margin: 0 0 5px; }
    ul { margin: 4px 0 0; padding-left: 14px; }
    li { margin-bottom: 2px; }
    a { color: <?= $accent ?>; text-decoration: none; }
    .header { border-bottom: 2.5px solid <?= $accent ?>; padding-bottom: 10px; margin-bottom: 14px; }
    .name { font-size: 21pt; letter-spacing: -0.4px; line-height: 1.1; }
    .title { font-size: 11pt; color: <?= $accent ?>; font-weight: 700; margin-top: 3px; }
    .positioning { font-size: 9pt; color: <?= $muted ?>; margin-top: 3px; }
    .contact { font-size: 8.6pt; color: <?= $muted ?>; margin-top: 6px; }
    .contact span { margin-right: 10px; }
    .section { margin-bottom: 13px; }
    .section-title { font-size: 9.5pt; text-transform: uppercase; letter-spacing: 1.1px; color: <?= $accent ?>; font-weight: 700;
        border-bottom: 1px solid #dbe4f1; padding-bottom: 3px; margin-bottom: 7px; }
    .item { margin-bottom: 8px; page-break-inside: avoid; }
    .item-head { width: 100%; }
    .item-title { font-weight: 700; font-size: 10pt; color: <?= $navy ?>; }
    .item-sub { color: <?= $accent ?>; font-size: 9.4pt; font-weight: 600; }
    .item-date { font-size: 8.4pt; color: <?= $muted ?>; white-space: nowrap; }
    .item-body { font-size: 9.2pt; color: #334155; margin-top: 3px; }
    .chip { display: inline-block; background: #eef4ff; color: <?= $navy ?>; border: 1px solid #dbe4f1;
        border-radius: 9px; padding: 1px 7px; font-size: 8.2pt; margin: 0 3px 3px 0; }
    .two-col { width: 100%; }
    .col-left { width: 68%; vertical-align: top; }
    .col-right { width: 30%; vertical-align: top; padding-left: 12px; }
    .summary { font-size: 9.4pt; color: #334155; }
    .footer-note { font-size: 7.6pt; color: #94a3b8; margin-top: 14px; border-top: 1px solid #e2e8f0; padding-top: 5px; }
    .keep { page-break-inside: avoid; }
    <?php if ($compact): ?>
    .section { margin-bottom: 10px; }
    .item { margin-bottom: 6px; }
    <?php endif; ?>
</style>
</head>
<body>
<div class="header">
    <div class="name"><?= e($master['full_name'] ?? '') ?></div>
    <div class="title"><?= e($cv['headline'] ?: ($master['professional_title'] ?? '')) ?></div>
    <?php if (!empty($master['positioning'])): ?>
        <div class="positioning"><?= e($master['positioning']) ?></div>
    <?php endif; ?>
    <div class="contact">
        <?php if (!empty($master['email'])): ?><span><?= e($master['email']) ?></span><?php endif; ?>
        <?php if (!empty($master['phone'])): ?><span><?= e($master['phone']) ?></span><?php endif; ?>
        <?php if (!empty($master['location'])): ?><span><?= e($master['location']) ?></span><?php endif; ?>
        <?php foreach ($social as $s): ?>
            <?php if (str_starts_with((string) $s['url'], 'http')): ?><span><?= e($s['label']) ?>: <?= e(preg_replace('#^https?://(www\.)?#', '', (string) $s['url'])) ?></span><?php endif; ?>
        <?php endforeach; ?>
    </div>
</div>

<?php foreach ($sections as $section): ?>
    <?php if (empty($section['items']) && !($section['type'] === 'summary')) { continue; } ?>
    <div class="section">
        <div class="section-title"><?= e($section['title']) ?></div>
        <?php if ($section['type'] === 'summary'): ?>
            <div class="summary"><?= content_html((string) ($cv['summary'] ?: ($master['summary'] ?? ''))) ?></div>
        <?php elseif ($section['type'] === 'skills'): ?>
            <?php foreach ($section['items'] as $skill): ?>
                <span class="chip"><?= e($skill['name'] ?? '') ?></span>
            <?php endforeach; ?>
        <?php elseif ($section['type'] === 'experience'): ?>
            <?php foreach ($section['items'] as $item): ?>
                <div class="item keep">
                    <div class="item-title"><?= e($item['role'] ?? '') ?></div>
                    <div class="item-sub"><?= e($item['company'] ?? '') ?>
                        <?php if (!empty($item['location'])): ?><span style="color:<?= $muted ?>;font-weight:400"> · <?= e($item['location']) ?></span><?php endif; ?>
                    </div>
                    <?php $range = $dateRange($item['start_date'] ?? null, $item['end_date'] ?? null, (bool) ($item['is_current'] ?? false)); ?>
                    <?php if ($range !== ''): ?><div class="item-date"><?= e($range) ?></div><?php endif; ?>
                    <?php if (!empty($item['summary'])): ?><div class="item-body"><?= e($item['summary']) ?></div><?php endif; ?>
                    <?php if (!empty($item['highlights'])): ?>
                        <ul class="item-body">
                            <?php foreach (array_slice((array) $item['highlights'], 0, $compact ? 3 : 5) as $highlight): ?>
                                <li><?= e((string) $highlight) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php elseif ($section['type'] === 'education'): ?>
            <?php foreach ($section['items'] as $item): ?>
                <div class="item keep">
                    <div class="item-title"><?= e($item['qualification'] ?? '') ?></div>
                    <div class="item-sub"><?= e($item['institution'] ?? '') ?></div>
                    <div class="item-date"><?= e(trim(($item['start_year'] ?? '') . ' – ' . ($item['end_year'] ?? ''), ' –')) ?></div>
                    <?php if (!empty($item['description'])): ?><div class="item-body"><?= e($item['description']) ?></div><?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php elseif ($section['type'] === 'projects'): ?>
            <?php foreach ($section['items'] as $item): ?>
                <div class="item keep">
                    <div class="item-title"><?= e($item['title'] ?? '') ?></div>
                    <?php if (!empty($item['organization'])): ?><div class="item-date"><?= e($item['organization']) ?></div><?php endif; ?>
                    <?php if (!empty($item['short_description'])): ?><div class="item-body"><?= e(truncate_text((string) $item['short_description'], 220)) ?></div><?php endif; ?>
                    <?php if (!empty($item['technologies'])): ?>
                        <div class="item-body" style="color:<?= $muted ?>;font-size:8.6pt"><?= e($item['technologies']) ?></div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php elseif ($section['type'] === 'certifications'): ?>
            <?php foreach ($section['items'] as $item): ?>
                <div class="item keep">
                    <div class="item-title"><?= e($item['name'] ?? '') ?></div>
                    <div class="item-sub"><?= e($item['issuer'] ?? '') ?></div>
                    <div class="item-date"><?= e(format_date($item['issue_date'] ?? null)) ?></div>
                </div>
            <?php endforeach; ?>
        <?php elseif ($section['type'] === 'achievements'): ?>
            <?php foreach ($section['items'] as $item): ?>
                <div class="item keep">
                    <div class="item-title"><?= e($item['title'] ?? '') ?></div>
                    <?php if (!empty($item['issuer'])): ?><div class="item-date"><?= e($item['issuer']) ?></div><?php endif; ?>
                    <?php if (!empty($item['description'])): ?><div class="item-body"><?= e($item['description']) ?></div><?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php elseif ($section['type'] === 'languages'): ?>
            <div class="summary"><?= e((string) ($master['languages'] ?? '')) ?></div>
        <?php else: ?>
            <?php if (!empty($section['content'])): ?>
                <div class="summary"><?= content_html((string) $section['content']) ?></div>
            <?php endif; ?>
            <?php foreach ($section['items'] as $item): ?>
                <div class="item keep">
                    <?php if (!empty($item['custom_title'])): ?><div class="item-title"><?= e($item['custom_title']) ?></div><?php endif; ?>
                    <?php if (!empty($item['custom_subtitle'])): ?><div class="item-sub"><?= e($item['custom_subtitle']) ?></div><?php endif; ?>
                    <?php if (!empty($item['custom_body'])): ?><div class="item-body"><?= nl2br(e($item['custom_body'])) ?></div><?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
<?php endforeach; ?>

<div class="footer-note">
    <?= e($cv['name']) ?> — generated <?= e($data['generated_at'] ?? date('Y-m-d')) ?>.
    <?php if (!empty($master['full_name'])): ?><?= e($master['full_name']) ?> · <?= e((string) ($master['professional_title'] ?? '')) ?><?php endif; ?>
</div>
</body>
</html>
