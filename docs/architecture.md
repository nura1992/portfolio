# Architecture

```
portfolio/
├── admin/index.php          Dashboard front controller (/admin/{screen}/{action}/{param})
├── api/                     Reserved for JSON endpoints
├── config/config.php        Defaults (config.local.php is merged over it)
├── controllers/
│   ├── Public/              Web-facing controllers (home, blog, projects, cv, contact…)
│   └── Admin/               Dashboard controllers (one per screen)
├── core/                    Framework-free runtime (~22 classes)
├── database/                schema.sql (48 tables) + seed.sql
├── docs/                    This documentation
├── includes/                bootstrap.php, admin.php, helpers.php, icons.php
├── models/                  Reserved for richer domain models
├── public/                  Document root: index.php, .htaccess, assets/, uploads/
├── resources/views/         PHP templates (public layouts, sections, admin)
├── routes/web.php           Public routes; routes/admin.php handles login/logout
├── services/                CMS, CV, uploads, revisions, analytics, backups, theme
├── storage/                 Logs, cache, sessions, backups, Dompdf temp
└── tools/dev/               Optional live-reload runner (Node)
```

## Request lifecycle (public)

1. `public/index.php` defines `PUBLIC_SITE`, requires `includes/bootstrap.php`.
2. `Core\App::boot()` loads config (+ local overrides), installs error
   handlers, an SPL autoloader (`Core\`, `Models\`, `Services\`, `Controllers\`),
   and registers container services (config, log, db, request, response, view,
   security, sanitizer, session, auth, settings, translator, router, mailer,
   cache, audit).
3. `routes/web.php` registers routes on `Core\Router`; controllers are invoked
   via `"Class@method"` strings so nothing is instantiated until matched.
4. Middleware tags: `csrf`, `can:<slug>`, `admin`, `super-admin`,
   `guest-admin`.
5. The response is rendered with `Core\View`, which resolves templates from
   `resources/views/` and shares layout variables.

## Request lifecycle (admin)

```
/admin/projects/edit/12
  → admin/index.php
      require includes/admin.php   (session + auth gate + nav helpers)
      segments → screen=projects, action=edit, param=12
      screen registry → [ProjectsController, projects.view]
      can('projects.view') check
      new ProjectsController()->boot([...])->edit('12')
          → $this->page('projects/form', $data, $head, $breadcrumbs)
              → resources/views/admin/layouts/app.php + the screen view
```

Screens are listed in `$screens` inside `admin/index.php`; each entry maps a
URL segment to a controller class and a required permission (`null` = any
signed-in user). Mutating actions call `guardMutation($permission)` which
verifies the HTTP verb, CSRF token and permission before touching data.

## Core classes

| Class | Responsibility |
| --- | --- |
| `App` | Singleton container, config, error handling, URLs, caching helpers |
| `Config` | Dot-notation repository, deep-merged with `config.local.php` |
| `Database` | PDO wrapper: `select/first/scalar/insert/update/delete/runScript`, transactions, optional JS bridge for the sandbox |
| `QueryBuilder` | Small fluent builder used by list screens |
| `Request` / `Response` | Superglobal wrappers, JSON/HTML/PDF/file responses |
| `Router` | Method + placeholder routing, groups, middleware, named routes |
| `Security` | CSRF, password hashing/verification, encryption, rate limits |
| `Auth` | Login, remember-me, permissions, password-change enforcement |
| `Session` | Session bootstrap, flash messages, old input, errors |
| `Validator` | Rule-string validation (`required|max:190|in:…`) |
| `Sanitizer` | HTML/attribute cleaning |
| `View` | Template rendering + layout, shared data, escaping helpers |
| `Settings` | Key/value settings with per-request memoisation |
| `Audit` | Writes to `activity_logs` |
| `Mailer` | `mail`/`smtp`/`log` drivers |
| `Cache` | File cache with TTL and tag-free flushing |
| `Translator` | `translations` table lookups with fallback |
| `AdminController` | Auth-aware base for dashboard screens (`page`, `guardMutation`, `audit`, `snapshot`, `formState`) |
| `AdminModule` | Declarative CRUD base: list/search/paginate, create/edit/delete/toggle/reorder |

## Services

| Service | Responsibility |
| --- | --- |
| `CmsService` | Pages, sections, nav menus, rendering helpers |
| `CvService` | CV profiles, build context, HTML/PDF rendering, download tracking |
| `UploadService` | Validated uploads, thumbnails, replace/delete |
| `ImageProcessor` | Resize/crop/thumbnail generation with GD |
| `RevisionService` | Snapshots + restore for any mapped table |
| `BackupService` | SQL dumps, restore with `RESTORE` confirmation, pruning |
| `AnalyticsService` | Privacy-friendly page views (hashed IPs), summaries, series |
| `ThemeService` | CSS variables from settings |
| `SectionRegistry` | 30 section types rendered by `resources/views/sections/*` |

## Database

48 tables grouped as: users/roles/permissions, settings/SEO, CMS pages,
profile & CV content, projects, skills, education, blog, media, messages,
revisions, analytics, navigation, newsletter, FAQs, services, testimonials,
backups, meta. See `database/schema.sql` — it is the single source of truth
for column names; controllers and views are written against it.

## Security model

- Passwords: `password_hash()` with configurable cost (12), rehash on login.
- Sessions: HttpOnly cookies, regenerated on login, `secure` auto-detected.
- CSRF: hidden `_token` field on every POST; `csrf` middleware on public
  forms, `guardMutation()` inside admin actions.
- RBAC: `roles` → `role_permissions` → `permissions` (46 slugs). Super admin
  short-circuits every check. Screens and buttons are both gated.
- Uploads: MIME allow-list, size cap, extension sanitising, images re-encoded.
- Audit: every mutation writes `activity_logs`, every save may write a
  `revisions` snapshot.
