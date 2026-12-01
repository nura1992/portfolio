# Development tools

Optional. The application has **no build step** and no Node dependencies.

## Local server

```bash
# requires php-cli 8.1+
php -S 0.0.0.0:8000 -t public tools/dev/router.php
# or
tools/dev/serve.sh 8000
```

`router.php` serves static files from `public/`, forwards `/admin/*` to
`admin/index.php` (mirroring the production `.htaccess`) and sends everything
else to `public/index.php`.

## Linting

```bash
find . -name '*.php' -not -path './vendor/*' -print0 | xargs -0 -n1 php -l
```

## Database reset

```bash
mysql -u root nura_portfolio < database/schema.sql
mysql -u root nura_portfolio < database/seed.sql
# then re-run /install.php or create a user manually (see docs/installation.md)
```
