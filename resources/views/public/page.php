<?php
/**
 * Generic CMS page renderer.
 *
 * Every page is rendered from its ordered sections. Each section type has a
 * renderer in resources/views/sections/{type}.php. Unknown types fall back to
 * a rich text renderer so newly created sections never break the page.
 *
 * @var array $page
 * @var array $sections
 */
$sectionFiles = config('paths.views') . '/sections/';
foreach ($sections as $index => $section) {
    $type = preg_replace('/[^a-z0-9_\-]/', '', (string) $section['type']);
    $file = $sectionFiles . $type . '.php';
    if (!is_file($file)) {
        // Generic fallback: heading + body with button
        $file = $sectionFiles . 'rich_text.php';
    }
    echo "\n<!-- section:" . e($type) . " -->\n";
    include $file;
}
?>
