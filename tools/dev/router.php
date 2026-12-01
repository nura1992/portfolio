<?php
/**
 * Router for PHP's built-in server (development only).
 *
 *   php -S 0.0.0.0:8000 -t public tools/dev/router.php
 *
 * Serves real files from public/ directly, forwards /admin/* to
 * admin/index.php and everything else to public/index.php.
 */

declare(strict_types=1);

$root = dirname(__DIR__, 2);
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

// Real asset?
$file = $root . '/public' . $path;
if ($path !== '/' && is_file($file)) {
    return false;
}

if (preg_match('#^/admin(/|$)#', $path)) {
    $_SERVER['SCRIPT_NAME'] = '/admin/index.php';
    require $root . '/admin/index.php';
    return true;
}

$_SERVER['SCRIPT_NAME'] = '/index.php';
require $root . '/public/index.php';
return true;
