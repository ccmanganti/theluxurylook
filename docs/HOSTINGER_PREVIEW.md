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

The script may run through SSH or Hostinger File Manager's built-in Terminal.
This installation uses the built-in Terminal because direct SSH is unavailable
from the development environment. No cron job was created. Hostinger limits
custom cron commands to 255 characters; do not paste a long bootstrap command.
A lock prevents concurrent runs. `attempted` prevents
automatic retries after a failure; `complete` prevents repeated installations.
If a temporary control-panel job is used, remove it after verification. Never print `.env`, private
keys, session data, or credentials in deployment output.

Application path: `~/domains/DOMAIN/tll-deployment/application`.
Deployment log: `~/domains/DOMAIN/tll-deployment/install.log`.
Health endpoint: `/up`. CMS sign-in: `/admin`.
Uploaded media: `~/domains/DOMAIN/tll-media`, linked from both
`public_html/storage` and the application's public storage disk.

Public web directories must be 755 and public files 644 for LiteSpeed to serve
them. The initial private 027 umask produced a 750 public root and a 404 health
response; correcting only public-file permissions restored HTTP 200. Application
source and logs remain in the private 750 deployment directory; `.env` and the
SQLite database remain 600. Hostinger's restricted shell also lacks `/dev/fd`,
so the installer logs directly to a file without Bash process substitution.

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

Verified December 3, 2026 (Asia/Manila):

- HTTPS homepage, `/up`, `/admin/login`, `/portfolio`, `/blog`: HTTP 200.
- All local CSS, JS, font and Livewire assets referenced by the homepage and
  login returned HTTP 200.
- Homepage and Filament login rendered correctly in a browser; no failed loaded
  images were detected on the Journal page.
- All migrations ran. Database contains 54 projects and 15 articles.
- HTML responses carry `X-Robots-Tag: noindex, nofollow, noarchive`.
- `/.env` is blocked with 403. Database, vendor and deployment-log web paths
  return 404.
- Hostinger supplies its own `/robots.txt` on temporary domains (Googlebot
  disallowed, other agents allowed). Laravel's `/index.php/robots.txt` disallows
  all agents. Preserve the verified HTML noindex headers regardless of the
  provider's robots override.
- Source revision `7c5f375a91d80be449af519c135ffb8671a0a0c1` passed the Laravel
  and URL inventory CI workflow. Public permissions and media-path corrections
  were applied directly and backported to the deployment script.

Administrator creation is pending the owner's private password entry. No
default password was created. Authenticated editing, upload and private-preview
browser checks remain pending until the administrator exists.

## Editor feedback release
The initial deployment script is not an upgrade mechanism. For the editor-feedback update, use the dedicated scripts/update_hostinger_editor.sh with the reviewed commit hash. It verifies the isolated temporary installation, makes an SQLite snapshot, fetches the exact source revision, applies the non-destructive migration, refreshes configuration and verifies the site. It does not reseed, regenerate credentials, touch other sites or replace the media directory. The updater attempts to apply a scoped PHP upload configuration block to the public .htaccess and restores the previous file if the health check fails. Verify the effective values in hPanel: upload_max_filesize at least 32M, post_max_size at least 64M, max_file_uploads 100, memory_limit 256M or higher and max_execution_time/max_input_time at least 120, within plan limits. The Livewire limit is 30 MB, private temporary files are cleaned up, and uploads are queued individually.

## Verified compact CMS deployment
The original updater checked only HTTP 200 and did not synchronize the separate web root. The revised updater copies public assets, clears Laravel/Filament caches and verifies both the X-TLL-CMS-Release response header and the rendered compact theme on /admin/login. It records the new source revision only after the live HTTP check succeeds. The visible dashboard release label is studio-compact-20261203-r2. A missing or older marker after updating indicates an unresolved delivery/cache problem; inspect updater output and clear the temporary website cache/restart PHP in hPanel as available. Do not reinstall or seed an existing installation. PHP worker OPcache is separate from CLI caches. Existing media links, application key, database and account records remain intact.

## Upload caps (December 5, r2)
The updater no longer forces 32M upload_max_filesize, 64M post_max_size or 100 max_file_uploads. It removes only its previously managed TLL EDITOR UPLOADS block and preserves other configuration. Set PHP options to the highest appropriate values available in hPanel if necessary. Gallery uploads adapt to the actual web request limits and transfer one optimized photo at a time. The application's count and image-size validation caps are removed, but plan-level storage, PHP and web server limits cannot be removed by Laravel.
