<?php
/**
 * Central application configuration.
 *
 * Sensible defaults are defined here. Machine specific and secret values
 * (database credentials, SMTP passwords, APP_KEY, ...) must live in the
 * untracked file /config/config.local.php which is merged over these defaults
 * at runtime. That file is created by the installer or by hand — it is never
 * committed to version control.
 *
 * @package NuraPortfolio
 */

declare(strict_types=1);

$basePath = dirname(__DIR__);

/** @var array<string, mixed> $config */
$config = [
    'app' => [
        'name'        => 'Nura — Fullstack & Product Engineer',
        'short_name'  => 'Nura Portfolio',
        'env'         => 'production',           // production | development
        'debug'       => false,
        'url'         => '',                     // e.g. https://nura.example.com (auto-detected when empty)
        'timezone'    => 'Africa/Lagos',
        'locale'      => 'en',
        'installed'   => false,                  // set to true after install.php completed
        'version'     => '1.0.0',
    ],

    'database' => [
        'driver'   => 'mysql',
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'name'     => 'nura_portfolio',
        'user'     => 'nura_portfolio',
        'password' => '',
        'charset'  => 'utf8mb4',
        'collation'=> 'utf8mb4_unicode_ci',
        'prefix'   => '',
    ],

    'security' => [
        // A random 64 character string. If empty, storage/app.key is generated.
        'app_key'           => '',
        'session_name'      => 'nura_sid',
        'session_lifetime'  => 7200,             // seconds of inactivity
        'session_secure'    => 'auto',           // auto | true | false
        'csrf_token_name'   => '_token',
        'password_algo'     => PASSWORD_DEFAULT,
        'password_options'  => ['cost' => 12],
        'max_login_attempts'=> 5,
        'lockout_minutes'   => 15,
        'trusted_proxies'   => [],               // e.g. ['10.0.0.1']
        'allowed_upload_mime' => [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'image/gif'  => 'gif',
            'image/svg+xml' => 'svg',
            'application/pdf' => 'pdf',
            'application/zip' => 'zip',
            'text/plain' => 'txt',
            'application/msword' => 'doc',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        ],
        'max_upload_bytes'  => 8 * 1024 * 1024,
    ],

    'paths' => [
        'root'      => $basePath,
        'app'       => $basePath . '/includes',
        'storage'   => $basePath . '/storage',
        'uploads'   => $basePath . '/public/uploads',
        'views'     => $basePath . '/resources/views',
        'vendor'    => $basePath . '/vendor',
        'database'  => $basePath . '/database',
    ],

    'mail' => [
        'driver'     => 'mail',                  // mail | smtp | log
        'from_email' => 'no-reply@example.com',
        'from_name'  => 'Nura Portfolio',
        'smtp' => [
            'host' => 'smtp.example.com',
            'port' => 587,
            'user' => '',
            'pass' => '',
            'secure' => 'tls',
        ],
    ],

    'uploads' => [
        'max_width'   => 2400,                   // images are down-scaled on upload
        'thumb_width' => 640,
        'quality'     => 82,
    ],

    'cache' => [
        'enabled' => true,
        'ttl'     => 300,
    ],
];

$localFile = __DIR__ . '/config.local.php';
if (is_file($localFile)) {
    $local = require $localFile;
    if (is_array($local)) {
        $config = array_replace_recursive($config, $local);
    }
}

return $config;
