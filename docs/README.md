# Nura Portfolio & CMS — documentation

A dependency-light PHP 8.1+ portfolio + CMS built on a small custom core.
No framework, no build step; Dompdf is the only third-party runtime library
(vendored under `vendor/`).

## Contents

| Document | What it covers |
| --- | --- |
| [installation.md](installation.md) | Server requirements, install wizard, manual setup, config |
| [architecture.md](architecture.md) | Directory layout, request lifecycle, core classes |
| [admin-guide.md](admin-guide.md) | Every dashboard screen and what it does |
| [content-guide.md](content-guide.md) | Writing pages, sections, projects, posts, CVs |
| [deployment.md](deployment.md) | Hardening, backups, updates, troubleshooting |

## Quick start

```bash
# 1. Point your document root at /public (recommended) or the project root
# 2. Create a MySQL database and user
# 3. Copy the project to the server, ensure storage/ and public/uploads/ writable
# 4. Visit https://your-domain/install.php and follow the wizard
# 5. Sign in at /admin/login
```

The installer writes `config/config.local.php` (database credentials + APP_KEY)
and `install.lock`. Delete `install.php` afterwards.
