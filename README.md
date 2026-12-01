# Nura — Portfolio & CMS

A portfolio and content management system for a fullstack/product engineer:
project case studies, a blog, a CV builder that exports PDFs, and a complete
admin dashboard.

- **No framework.** ~22 small core classes; `vendor/` only carries Dompdf.
- **No build step.** Hand-written CSS/JS with design tokens.
- **MySQL** schema with 48 tables, permissions, revisions, analytics and backups.
- **Runs anywhere PHP 8.1+** and MySQL 5.7+ run.

## Install

```bash
# 1. Create a database and user, point the document root at /public
# 2. Make storage/ and public/uploads/ writable
# 3. Visit /install.php and follow the wizard (creates the super admin)
# 4. Sign in at /admin/login
```

Full instructions: [`docs/installation.md`](docs/installation.md).

## Documentation

| Document | Contents |
| --- | --- |
| [docs/installation.md](docs/installation.md) | Requirements, wizard, manual setup, config reference |
| [docs/architecture.md](docs/architecture.md) | Directory layout, request lifecycle, core classes, security model |
| [docs/admin-guide.md](docs/admin-guide.md) | Every dashboard screen |
| [docs/content-guide.md](docs/content-guide.md) | Pages, sections, projects, blog, CVs, media, SEO checklist |
| [docs/deployment.md](docs/deployment.md) | Hardening, backups, updates, troubleshooting |

## Layout

```
admin/        dashboard front controller (/admin/{screen}/{action}/{param})
controllers/  Public/ and Admin/ controllers
core/         framework-free runtime
database/     schema.sql + seed.sql
includes/     bootstrap, helpers, icons, admin gate
public/       document root (index.php, assets, uploads)
resources/    views (layouts, sections, admin screens)
routes/       web.php, admin.php
services/     CMS, CV, uploads, revisions, analytics, backups, theme
storage/      logs, cache, sessions, backups
```

## License

Proprietary — all rights reserved.
