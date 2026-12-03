#!/usr/bin/env bash
# Update the existing dedicated staging install, retaining its database and media.
set -Eeuo pipefail
umask 027
domain=${1:?Pass temporary domain}
revision=${2:?Pass reviewed full commit SHA}
[[ "$domain" == united-chocolate-hamster-06.hostingersite.com ]]
[[ "$revision" =~ ^[a-f0-9]{40}$ ]]
site="$HOME/domains/$domain"
state="$site/tll-deployment"
app="$state/application"
web="$site/public_html"
[[ -f "$state/complete" && -f "$app/artisan" && -f "$app/.env" && -f "$app/database/database.sqlite" ]]
[[ -L "$web/storage" && -L "$app/storage/app/public" ]]
[[ "$(readlink -f "$web/storage")" == "$(readlink -f "$app/storage/app/public")" ]]
exec 9>"$state/editor-update.lock"
flock -n 9
cd "$app"
[[ -z "$(git status --porcelain --untracked-files=no)" ]] || { echo 'Tracked changes exist; inspect before updating.' >&2; exit 1; }
php_bin=/opt/alt/php83/usr/bin/php
[[ -x "$php_bin" ]] || php_bin=$(command -v php)
previous=$(git rev-parse HEAD)
git fetch --quiet --depth 1 origin "$revision"
[[ "$(git rev-parse FETCH_HEAD)" == "$revision" ]]
git diff --quiet "$previous" "$revision" -- composer.json || { echo 'Dependencies changed; review Composer before deploying.' >&2; exit 1; }
backup="$state/backups/editor-$(date +%Y%m%d-%H%M%S)"
mkdir -m 700 -p "$backup"
export TLL_BACKUP="$backup/database.sqlite"
"$php_bin" -r '$db=new PDO("sqlite:database/database.sqlite");$db->exec("PRAGMA busy_timeout=10000");$db->exec("VACUUM INTO ".$db->quote(getenv("TLL_BACKUP")));'
chmod 600 "$backup/database.sqlite"
printf '%s\n' "$previous" > "$backup/source-revision"
echo "Private database snapshot: $backup"
"$php_bin" artisan down --retry=30
trap 'echo "Update stopped. Inspect the error and backup; the application remains in maintenance mode. Do not reseed." >&2' ERR
git checkout --quiet --detach "$revision"
"$php_bin" artisan optimize:clear
"$php_bin" artisan migrate --force
"$php_bin" artisan config:cache
"$php_bin" artisan view:cache
"$php_bin" artisan up
curl --fail --silent --show-error --retry 2 "https://$domain/up" -o /dev/null
curl --fail --silent --show-error --retry 2 "https://$domain/admin/login" -o /dev/null
printf '%s\n' "$revision" > "$state/source-revision"
echo "CMS update deployed: https://$domain/admin"
echo 'Existing database, accounts and media preserved. Verify authenticated upload and deletion in the browser.'
