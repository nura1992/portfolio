<?php
/**
 * One-click installer.
 *
 * Visit /install.php (or let the front controller redirect here) on a fresh
 * deployment. Steps:
 *   1. Environment check (PHP version, extensions, writable paths)
 *   2. Database credentials + site identity
 *   3. Schema + seed import
 *   4. Super-admin account creation
 *   5. Writes /config/config.local.php and /install.lock
 *
 * Delete install.php after a successful install (or keep install.lock).
 *
 * @package NuraPortfolio
 */

declare(strict_types=1);

define('BASE_PATH', __DIR__);
define('PUBLIC_DIR', BASE_PATH . '/public');

$lockFile = BASE_PATH . '/install.lock';
if (is_file($lockFile)) {
    http_response_code(403);
    echo '<!doctype html><meta charset="utf-8"><title>Already installed</title>'
        . '<body style="font:16px/1.6 system-ui;max-width:640px;margin:12vh auto;padding:0 24px;color:#0f172a">'
        . '<h1 style="color:#0b2545">Already installed</h1>'
        . '<p>This site is already installed. Delete <code>install.lock</code> in the project root if you really need to reinstall — that will erase everything.</p>'
        . '<p><a href="' . htmlspecialchars(($_SERVER['REQUEST_SCHEME'] ?? 'https') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost'), ENT_QUOTES) . '/admin/login">Go to the admin login →</a></p>';
    exit;
}

require BASE_PATH . '/includes/helpers.php';
if (is_file(BASE_PATH . '/core/mb_polyfill.php')) {
    require BASE_PATH . '/core/mb_polyfill.php';
}

$errors = [];
$step = (string) ($_POST['step'] ?? 'form');
$old = [
    'db_host' => $_POST['db_host'] ?? '127.0.0.1',
    'db_port' => $_POST['db_port'] ?? '3306',
    'db_name' => $_POST['db_name'] ?? '',
    'db_user' => $_POST['db_user'] ?? '',
    'db_pass' => $_POST['db_pass'] ?? '',
    'site_name' => $_POST['site_name'] ?? '',
    'site_url' => $_POST['site_url'] ?? ((($_SERVER['REQUEST_SCHEME'] ?? 'https') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost'))),
    'admin_name' => $_POST['admin_name'] ?? '',
    'admin_email' => $_POST['admin_email'] ?? '',
];

$checks = [
    'PHP 8.1+' => version_compare(PHP_VERSION, '8.1.0', '>='),
    'PDO extension' => extension_loaded('pdo'),
    'PDO MySQL' => in_array('mysql', PDO::getAvailableDrivers(), true),
    'mbstring (or polyfill)' => true,
    'JSON' => extension_loaded('json'),
    'GD (image resizing)' => extension_loaded('gd'),
    'openssl' => extension_loaded('openssl'),
    'config/ writable' => is_writable(BASE_PATH . '/config'),
    'storage/ writable' => is_writable(BASE_PATH . '/storage'),
    'public/uploads/ writable' => is_writable(BASE_PATH . '/public/uploads'),
    'vendor/ present (Dompdf)' => is_dir(BASE_PATH . '/vendor/dompdf'),
    'schema.sql present' => is_file(BASE_PATH . '/database/schema.sql'),
    'seed.sql present' => is_file(BASE_PATH . '/database/seed.sql'),
];

if ($step === 'install' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!empty($checks) && in_array(false, [ $checks['config/ writable'], $checks['storage/ writable'], $checks['public/uploads/ writable'], $checks['schema.sql present'], $checks['seed.sql present'] ], true)) {
        $errors[] = 'Fix the environment checks before installing.';
    }
    foreach (['db_name', 'db_user', 'site_name', 'admin_name', 'admin_email', 'admin_pass', 'admin_pass_confirm'] as $required) {
        if (trim((string) ($_POST[$required] ?? '')) === '') {
            $errors[] = 'All fields marked * are required.';
            break;
        }
    }
    if (!filter_var((string) ($_POST['admin_email'] ?? ''), FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid admin email address.';
    }
    if (strlen((string) ($_POST['admin_pass'] ?? '')) < 10) {
        $errors[] = 'The admin password must be at least 10 characters.';
    }
    if ((string) ($_POST['admin_pass'] ?? '') !== (string) ($_POST['admin_pass_confirm'] ?? '')) {
        $errors[] = 'The two admin passwords do not match.';
    }

    if ($errors === []) {
        try {
            $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $_POST['db_host'], $_POST['db_port'], $_POST['db_name']);
            $pdo = new PDO($dsn, (string) $_POST['db_user'], (string) $_POST['db_pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);

            // --- schema ---------------------------------------------------
            $schema = (string) file_get_contents(BASE_PATH . '/database/schema.sql');
            $pdo->exec($schema);
            $seed = (string) file_get_contents(BASE_PATH . '/database/seed.sql');
            $pdo->exec($seed);

            // --- super admin ---------------------------------------------
            $appKey = bin2hex(random_bytes(32));
            $passwordHash = password_hash((string) $_POST['admin_pass'], PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO users (role_id, name, email, password, is_active, created_at) VALUES (1, ?, ?, ?, 1, NOW())');
            $stmt->execute([(string) $_POST['admin_name'], strtolower((string) $_POST['admin_email']), $passwordHash]);

            $pdo->prepare('UPDATE profiles SET full_name = ?, email = ? WHERE id = 1')
                ->execute([(string) $_POST['admin_name'], strtolower((string) $_POST['admin_email'])]);

            // --- settings ------------------------------------------------
            $settings = [
                'site.name' => (string) $_POST['site_name'],
                'site.full_name' => (string) $_POST['admin_name'],
                'site.email' => strtolower((string) $_POST['admin_email']),
                'seo.default_title' => (string) $_POST['site_name'],
            ];
            $stmt = $pdo->prepare('INSERT INTO settings (`key`, `value`, `type`, `group`, `created_at`) VALUES (?, ?, "string", "general", NOW()) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)');
            foreach ($settings as $key => $value) {
                $stmt->execute([$key, $value]);
            }

            // --- local config --------------------------------------------
            $config = "<?php\n"
                . "/** Generated by install.php — do not commit this file. */\n"
                . "return [\n"
                . "    'app' => [\n"
                . "        'name' => " . var_export((string) $_POST['site_name'], true) . ",\n"
                . "        'url' => " . var_export(rtrim((string) $_POST['site_url'], '/'), true) . ",\n"
                . "        'installed' => true,\n"
                . "    ],\n"
                . "    'database' => [\n"
                . "        'host' => " . var_export((string) $_POST['db_host'], true) . ",\n"
                . "        'port' => " . var_export((string) $_POST['db_port'], true) . ",\n"
                . "        'name' => " . var_export((string) $_POST['db_name'], true) . ",\n"
                . "        'user' => " . var_export((string) $_POST['db_user'], true) . ",\n"
                . "        'password' => " . var_export((string) $_POST['db_pass'], true) . ",\n"
                . "    ],\n"
                . "    'security' => ['app_key' => " . var_export($appKey, true) . "],\n"
                . "];\n";
            if (file_put_contents(BASE_PATH . '/config/config.local.php', $config) === false) {
                throw new RuntimeException('Could not write config/config.local.php');
            }
            file_put_contents($lockFile, 'Installed ' . date('c') . PHP_EOL);
            $step = 'done';
        } catch (Throwable $e) {
            $errors[] = 'Installation failed: ' . $e->getMessage();
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Install — Nura Portfolio</title>
<style>
:root{--navy:#0b2545;--blue:#2563eb;--text:#0f172a;--muted:#5b6b82;--border:#dbe4f1;--surface:#f5f8fd}
*{box-sizing:border-box}
body{margin:0;font:16px/1.6 Inter,system-ui,-apple-system,sans-serif;color:var(--text);background:var(--surface);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:32px 16px}
.card{background:#fff;border:1px solid var(--border);border-radius:20px;box-shadow:0 24px 60px -30px rgba(11,37,69,.35);width:100%;max-width:820px;overflow:hidden}
.head{background:linear-gradient(135deg,var(--navy),#123a6b);color:#fff;padding:28px 32px}
.head h1{margin:0;font-size:1.55rem;letter-spacing:-.02em}
.head p{margin:6px 0 0;color:#c7d7ef;font-size:.92rem}
.body{padding:28px 32px 32px}
h2{font-size:.78rem;text-transform:uppercase;letter-spacing:.14em;color:var(--muted);margin:26px 0 12px}
h2:first-child{margin-top:0}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.grid.three{grid-template-columns:repeat(3,1fr)}
label{display:block;font-size:.82rem;font-weight:600;margin-bottom:6px}
input{width:100%;padding:11px 13px;border:1px solid var(--border);border-radius:10px;font:inherit;font-size:.9rem;background:#fff}
input:focus{outline:2px solid rgba(37,99,235,.25);border-color:var(--blue)}
.checks{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.check{display:flex;align-items:center;gap:9px;font-size:.85rem;padding:9px 12px;border-radius:9px;border:1px solid var(--border);background:#fff}
.check.bad{background:#fef2f2;border-color:#fecaca;color:#991b1b}
.dot{width:9px;height:9px;border-radius:50%;background:#16a34a;flex:none}
.bad .dot{background:#dc2626}
.btn{display:inline-block;background:var(--blue);color:#fff;border:0;border-radius:11px;padding:13px 24px;font:inherit;font-weight:600;cursor:pointer;margin-top:8px}
.btn:hover{background:#1d4ed8}
.alert{border-radius:10px;padding:12px 16px;font-size:.86rem;margin-bottom:18px}
.alert.err{background:#fef2f2;border:1px solid #fecaca;color:#991b1b}
.done{text-align:center;padding:14px 0 6px}
.done .tick{width:64px;height:64px;border-radius:50%;background:#dcfce7;color:#15803d;display:grid;place-items:center;margin:0 auto 16px;font-size:2rem}
.muted{color:var(--muted);font-size:.84rem}
a{color:var(--blue)}
@media(max-width:640px){.grid,.grid.three,.checks{grid-template-columns:1fr}.body{padding:20px}.head{padding:22px}}
</style>
</head>
<body>
<div class="card">
    <div class="head">
        <h1>Nura Portfolio &amp; CMS</h1>
        <p>Installer — sets up the database, admin account and configuration.</p>
    </div>
    <div class="body">
        <?php if ($step === 'done'): ?>
            <div class="done">
                <div class="tick">✓</div>
                <h2 style="color:var(--text);font-size:1.25rem;text-transform:none;letter-spacing:0">Installation complete</h2>
                <p class="muted">Your site is live and the admin account is ready.<br>For security, delete <code>install.php</code> from the server now.</p>
                <p><a class="btn" style="text-decoration:none" href="<?= htmlspecialchars(($_SERVER['REQUEST_SCHEME'] ?? 'https') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost'), ENT_QUOTES) ?>/admin/login">Open the admin dashboard →</a></p>
            </div>
        <?php else: ?>
            <?php foreach ($errors as $error): ?><div class="alert err"><?= htmlspecialchars($error, ENT_QUOTES) ?></div><?php endforeach; ?>

            <h2>Environment</h2>
            <div class="checks">
                <?php foreach ($checks as $label => $ok): ?>
                    <div class="check <?= $ok ? '' : 'bad' ?>"><span class="dot"></span><?= htmlspecialchars($label, ENT_QUOTES) ?></div>
                <?php endforeach; ?>
            </div>

            <form method="post" action="install.php">
                <input type="hidden" name="step" value="install">
                <h2>Database</h2>
                <div class="grid three">
                    <div><label for="db_host">Host *</label><input id="db_host" name="db_host" value="<?= htmlspecialchars((string) $old['db_host'], ENT_QUOTES) ?>" required></div>
                    <div><label for="db_port">Port *</label><input id="db_port" name="db_port" value="<?= htmlspecialchars((string) $old['db_port'], ENT_QUOTES) ?>" required></div>
                    <div><label for="db_name">Database name *</label><input id="db_name" name="db_name" value="<?= htmlspecialchars((string) $old['db_name'], ENT_QUOTES) ?>" required></div>
                </div>
                <div class="grid" style="margin-top:14px">
                    <div><label for="db_user">Database user *</label><input id="db_user" name="db_user" value="<?= htmlspecialchars((string) $old['db_user'], ENT_QUOTES) ?>" required></div>
                    <div><label for="db_pass">Database password</label><input id="db_pass" type="password" name="db_pass" value="<?= htmlspecialchars((string) $old['db_pass'], ENT_QUOTES) ?>"></div>
                </div>

                <h2>Site</h2>
                <div class="grid">
                    <div><label for="site_name">Site name *</label><input id="site_name" name="site_name" value="<?= htmlspecialchars((string) $old['site_name'], ENT_QUOTES) ?>" placeholder="Nura — Fullstack Engineer" required></div>
                    <div><label for="site_url">Site URL *</label><input id="site_url" name="site_url" value="<?= htmlspecialchars((string) $old['site_url'], ENT_QUOTES) ?>" required></div>
                </div>

                <h2>Super-admin account</h2>
                <div class="grid">
                    <div><label for="admin_name">Full name *</label><input id="admin_name" name="admin_name" value="<?= htmlspecialchars((string) $old['admin_name'], ENT_QUOTES) ?>" required></div>
                    <div><label for="admin_email">Email *</label><input id="admin_email" type="email" name="admin_email" value="<?= htmlspecialchars((string) $old['admin_email'], ENT_QUOTES) ?>" required></div>
                </div>
                <div class="grid" style="margin-top:14px">
                    <div><label for="admin_pass">Password * (10+ characters)</label><input id="admin_pass" type="password" name="admin_pass" minlength="10" required></div>
                    <div><label for="admin_pass_confirm">Confirm password *</label><input id="admin_pass_confirm" type="password" name="admin_pass_confirm" minlength="10" required></div>
                </div>

                <button class="btn" type="submit">Install →</button>
                <p class="muted" style="margin-top:14px">Existing tables with the same names are reused, not dropped. Import a fresh database for a clean install.</p>
            </form>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
