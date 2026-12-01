# Installation

## Requirements

| Requirement | Notes |
| --- | --- |
| PHP **8.1+** | 8.2/8.3 recommended. `strict_types` is on everywhere. |
| MySQL **5.7+** / MariaDB **10.3+** | InnoDB, `utf8mb4_unicode_ci`. |
| Extensions | `pdo_mysql`, `json`, `openssl`, `mbstring` (polyfill bundled), `gd` (image resizing), `fileinfo` |
| Web server | Apache with `mod_rewrite` (+ `mod_headers`), or Nginx with the snippet below |
| Write access | `config/`, `storage/` (and its subfolders), `public/uploads/` |

Dompdf ships in `vendor/` for CV PDF generation. If `vendor/` is missing,
download the release archive again or run `composer install` (a
`composer.json` is not required by the app itself; only `vendor/autoload.php`
is used when present).

## Document root

Two supported layouts:

1. **Recommended — document root = `/public`.**
   `public/.htaccess` rewrites unknown paths to `public/index.php` and forwards
   `/admin/*` to `../admin/index.php`.
2. **Document root = project root.** The root `.htaccess` (if you add one)
   must send everything to `public/index.php`. The bundled `public/.htaccess`
   also denies direct access to `app/`, `config/`, `database/`, `includes/`,
   `resources/`, `routes/`, `services/`, `storage/`, `tools/`, `vendor/`,
   `core/`, `controllers/` when the project root is exposed.

### Nginx

```nginx
server {
    listen 80;
    server_name example.com;
    root /var/www/nura/public;

    index index.php;

    location / { try_files $uri $uri/ /index.php?$query_string; }

    location ^~ /admin {
        try_files $uri /admin/index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
    }

    location ~* /(storage|config|database|vendor)/ { deny all; }
}
```

With Nginx, `/admin` must be reachable directly as a physical directory next
to `public/`. `admin/index.php` derives the screen from the URL path, so the
`/admin` prefix must be preserved (do **not** rewrite it away).

## Install wizard

1. Visit `https://your-domain/install.php`.
2. Environment checks must be green.
3. Enter database credentials, site name/URL and the super-admin account.
4. The wizard imports `database/schema.sql` + `database/seed.sql`, creates the
   super-admin, writes `config/config.local.php` and `install.lock`.
5. Delete `install.php`.

Existing tables are reused (`CREATE TABLE IF NOT EXISTS`); seed rows are
inserted with `ON DUPLICATE KEY UPDATE` or ignored, so re-running against a
live database is safe but not a substitute for a backup.

## Manual setup

```sql
CREATE DATABASE nura_portfolio CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'nura'@'localhost' IDENTIFIED BY 'strong-password';
GRANT ALL PRIVILEGES ON nura_portfolio.* TO 'nura'@'localhost';
```

```bash
mysql -u nura -p nura_portfolio < database/schema.sql
mysql -u nura -p nura_portfolio < database/seed.sql
```

Create `config/config.local.php`:

```php
<?php
return [
    'app' => ['url' => 'https://example.com', 'installed' => true],
    'database' => [
        'host' => '127.0.0.1', 'port' => '3306',
        'name' => 'nura_portfolio', 'user' => 'nura', 'password' => 'strong-password',
    ],
    'security' => ['app_key' => 'paste 64 random hex chars'],
];
```

Then create the first user (the seed ships **no** user rows):

```php
php -r '
require "includes/bootstrap.php";
app()->db()->insert("users", [
    "role_id" => 1, "name" => "Nura", "email" => "you@example.com",
    "password_hash" => password_hash("a-long-password", PASSWORD_DEFAULT),
    "is_active" => 1, "is_super_admin" => 1,
]);'
touch install.lock
```

## Configuration reference

`config/config.php` holds defaults; `config/config.local.php` is merged over
it recursively and is git-ignored.

| Key | Purpose |
| --- | --- |
| `app.env` / `app.debug` | `development` shows stack traces; keep `production`/`false` live |
| `app.url` | Canonical base URL used by `url()`; auto-detected when empty |
| `app.timezone` | Defaults to `Africa/Lagos` |
| `database.*` | PDO DSN parts |
| `security.app_key` | 64-char key for signing; auto-generated to `storage/app.key` if empty |
| `security.session_*` | Cookie name, lifetime, secure flag |
| `security.max_login_attempts` / `lockout_minutes` | Brute-force lockout |
| `security.allowed_upload_mime` / `max_upload_bytes` | Upload allow-list (8 MB default) |
| `paths.*` | Filesystem locations |
| `mail.*` | `driver` = `mail` \| `smtp` \| `log`, from address, SMTP host/port/user/pass |

Site content (name, contact details, SEO defaults, theme colours) lives in the
`settings` table and is edited under **Settings** and **Theme** in the admin.
