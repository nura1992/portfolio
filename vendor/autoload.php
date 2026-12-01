<?php
/**
 * Minimal PSR-4 autoloader for bundled production dependencies (Dompdf).
 *
 * This project ships its PHP dependencies inside /vendor so it can be uploaded
 * to shared hosting (cPanel) without Composer. If Composer is available, running
 * `composer install` will regenerate the standard loader and this file is replaced
 * by Composer's generated autoloader in that case.
 *
 * Bundled packages:
 *   - dompdf/dompdf               v3.1.4  (MIT)
 *   - dompdf/php-font-lib         v1.0.1  (LGPL-2.1)
 *   - dompdf/php-svg-lib          v1.0.2  (LGPL-2.1)
 *   - masterminds/html5           v2.9.0  (MIT)
 *   - sabberworm/php-css-parser   v8.9.0  (MIT)
 */

declare(strict_types=1);

spl_autoload_register(static function (string $class): void {
    static $prefixes = [
        'Dompdf\\'     => __DIR__ . '/dompdf/dompdf/src/',
        'FontLib\\'    => __DIR__ . '/dompdf/php-font-lib/src/FontLib/',
        'Svg\\'        => __DIR__ . '/dompdf/php-svg-lib/src/Svg/',
        'Masterminds\\' => __DIR__ . '/masterminds/html5/src/',
        'Sabberworm\\CSS\\' => __DIR__ . '/sabberworm/php-css-parser/src/',
    ];

    foreach ($prefixes as $prefix => $baseDir) {
        $len = strlen($prefix);
        if (strncmp($prefix, $class, $len) !== 0) {
            continue;
        }
        $relative = substr($class, $len);
        $file = $baseDir . str_replace('\\', '/', $relative) . '.php';
        if (is_file($file)) {
            require $file;
            return;
        }
    }
});

// Dompdf legacy classmap (Cpdf, FontMetrics, etc.) lives in the package lib/ dir.
spl_autoload_register(static function (string $class): void {
    static $legacy = [
        'Dompdf\\Cpdf'          => __DIR__ . '/dompdf/dompdf/lib/Cpdf.php',
        'Dompdf\\FontMetrics'   => __DIR__ . '/dompdf/dompdf/lib/fonts/FontMetrics.php',
    ];
    if (isset($legacy[$class])) {
        require $legacy[$class];
    }
});
