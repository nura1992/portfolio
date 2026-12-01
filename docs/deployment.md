# Deployment & operations

## Hardening checklist

- [ ] `app.env = production`, `app.debug = false`
- [ ] Document root points at `public/` (or root `.htaccess` blocks sources)
- [ ] `install.php` deleted after setup; `install.lock` present
- [ ] HTTPS enforced; `security.session_secure` left at `auto`
- [ ] `config/config.local.php` outside version control, `chmod 640`
- [ ] `storage/` and `public/uploads/` writable by PHP, not world-readable
- [ ] Unique super-admin password; 2FA at the reverse proxy if required
- [ ] Automated database backups (see below) plus off-site copies
- [ ] Error display off; inspect `storage/logs/`
- [ ] `public/uploads/.htaccess` disables PHP execution

## Backups

**In-app:** System → Backups → *Create backup now*. Dumps are written to
`storage/backups/backup-YYYYmmdd-His-xxxx.sql`. Restore requires typing
`RESTORE`; a safety dump is created first.

**Server cron (recommended):**

```bash
# daily at 03:15, keep 14 days, upload off-site
15 3 * * * mysqldump --single-transaction --quick nura_portfolio \
  | gzip > /var/backups/nura/nura-$(date +\%F).sql.gz
20 3 * * * find /var/backups/nura -name '*.sql.gz' -mtime +14 -delete
```

## Updates

1. Take a backup and download it.
2. Pull the new files over the old ones (keep `config/config.local.php`,
   `public/uploads/`, `storage/`, `install.lock`).
3. If `database/schema.sql` gained tables/columns, apply the delta manually —
   there is no automatic migration runner; the schema is idempotent for
   *new* tables only.
4. Flush caches: any content save does it automatically; otherwise delete
   `storage/cache/*`.

## Performance

- No build step: CSS/JS are hand-written in `public/assets/`.
- Page-level caching is file-based (`storage/cache/`), keyed by URL.
- Images are resized on upload; serve them with long cache headers at the
  edge.
- Use OPcache and HTTP/2 at the server level.

## Logs

| File | Contents |
| --- | --- |
| `storage/logs/php-error.log` | PHP notices, warnings, fatals |
| `storage/logs/app-YYYY-MM-DD.log` | Application log (warnings, errors) |
| Admin → Activity log | Who did what, when, from which IP |

## Troubleshooting

| Symptom | Fix |
| --- | --- |
| Redirected to `/install.php` | `install.lock` missing or `app.installed` false in `config.local.php` |
| 500 on every page | Check `storage/logs/php-error.log`; usually a missing PDO extension or unwritable `storage/` |
| Uploads fail | Check `public/uploads/` permissions and `security.max_upload_bytes` vs. `upload_max_filesize` |
| PDF download 500s | `vendor/dompdf` missing, or `storage/dompdf` unwritable |
| Login loop | Cookies blocked / session path unwritable; verify `storage/sessions` |
| Stale content after restore | Delete `storage/cache/*` and reload |
| `/admin` 404 | Apache `AllowOverride` disabled, or Nginx missing the `/admin` location block |
| Images broken after moving hosts | `app.url` in `config.local.php` still points to the old domain |

## Security notes

- The app never stores plaintext passwords and hashes visitor IPs for
  analytics.
- CSRF tokens are per-session and validated on every state-changing request.
- The backup restore endpoint is the most dangerous screen in the product:
  restrict `backup.manage` to super admins, and keep off-site copies.
- Delete unused admin accounts; roles are additive, so review the matrix after
  every team change.
