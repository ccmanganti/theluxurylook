# Hostinger PHP preview

Target: `https://united-chocolate-hamster-06.hostingersite.com`.
Hostinger provisioned this dedicated PHP 8.3 website on December 3, 2026 (Asia/Manila).

The production domain remains on its existing host. This temporary installation
keeps `SITE_LAUNCH_READY=false`, `SITE_INDEX_NEW_PAGES=false`, HTTPS-only session
cookies, debug disabled, and email delivery in log mode. It is not a production
launch or a completed editorial/SEO migration.

## First installation

`scripts/deploy_hostinger_preview.sh DOMAIN SOURCE_SHA` accepts only a
`hostingersite.com` domain and a full reviewed source commit. It refuses an
existing application, keeps a copy of the new-site placeholder, and installs
Laravel and Filament outside `public_html`. Only public assets and a front
controller are served. The preview uses a private SQLite database, file-backed
sessions/cache, and synchronous jobs. Composer resolves and stores the installed
dependency versions on the server; the repository currently has no lockfile.

The script may run through SSH or a temporary Hostinger custom cron command when
SSH is unavailable. A lock prevents concurrent runs. `attempted` prevents
automatic retries after a failure; `complete` prevents repeated installations.
Remove the control-panel job after verification. Never print `.env`, private
keys, session data, or credentials in deployment output.

Application path: `~/domains/DOMAIN/tll-deployment/application`.
Deployment log: `~/domains/DOMAIN/tll-deployment/install.log`.
Health endpoint: `/up`. CMS sign-in: `/admin`.

Inspect failed logs before retrying; do not remove `attempted` blindly. The
installer is intentionally for a new website, not for subsequent releases.
Back up the database and `storage/app/public` before any later deployment.

## Administrator access

No default administrator or public setup endpoint is installed. From the
application directory, run `php artisan make:filament-user` interactively using
the owner's chosen credentials, then grant `is_admin` deliberately as described
in README.md. Do not put an admin password in a cron command, repository, URL,
build artifact or deployment log.

## Verification

Verify the HTTPS homepage, `/up`, `/admin/login`, representative portfolio and
Journal pages, public CSS/JS and Filament assets. The preview must return
`X-Robots-Tag: noindex, nofollow, noarchive`, deny crawlers in `/robots.txt`, and
return 404 for `.env`, database, vendor and other private application paths.
After an administrator exists, verify editing, uploads and private previews.
