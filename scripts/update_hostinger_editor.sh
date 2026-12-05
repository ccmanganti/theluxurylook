#!/usr/bin/env bash
# Update the existing dedicated staging install, retaining its database and media.
set -Eeuo pipefail
umask 027
phase=preflight
trap 'echo "UPDATE FAILED during $phase at line $LINENO. Do not reseed; inspect the output." >&2' ERR
die(){ echo "$*" >&2; exit 1; }
domain=${1:?Pass temporary domain}
revision=${2:?Pass reviewed full commit SHA}
[[ "$domain" == united-chocolate-hamster-06.hostingersite.com ]] || die "Wrong website; refusing to update."
[[ "$revision" =~ ^[a-f0-9]{40}$ ]]
site="$HOME/domains/$domain"
state="$site/tll-deployment"
app="$state/application"
web="$site/public_html"
[[ -f "$state/complete" && -f "$app/artisan" && -f "$app/.env" && -f "$app/database/database.sqlite" ]] || die "Existing Laravel installation not found."
grep -Fq "/tll-deployment/application" "$web/index.php" || die "Public entry point does not target the expected application."
[[ -L "$web/storage" && -L "$app/storage/app/public" ]]
[[ "$(readlink -f "$web/storage")" == "$(readlink -f "$app/storage/app/public")" ]]
exec 9>"$state/editor-update.lock"
flock -n 9
cd "$app"
# The persistent storage symlink intentionally replaces this tracked placeholder.
git update-index --skip-worktree -- storage/app/public/.gitignore
[[ -z "$(git status --porcelain --untracked-files=no)" ]] || { git status --short --untracked-files=no >&2; echo 'Tracked changes exist; inspect before updating.' >&2; exit 1; }
php_bin=/opt/alt/php83/usr/bin/php
[[ -x "$php_bin" ]] || php_bin=$(command -v php)
previous=$(git rev-parse HEAD)
echo "Installed Git revision: $previous"
echo "Requested Git revision: $revision"
phase=fetch
git fetch --quiet --depth 1 origin "$revision"
[[ "$(git rev-parse FETCH_HEAD)" == "$revision" ]]
git diff --quiet "$previous" "$revision" -- storage/app/public/.gitignore || die "Persistent storage placeholder changed; review before checkout."
git diff --quiet "$previous" "$revision" -- composer.json composer.lock || { echo 'Dependencies changed; review Composer before deploying.' >&2; exit 1; }
phase=backup
mkdir -m 700 -p "$state/backups"
backup=$(mktemp -d "$state/backups/editor-XXXXXXXX")
export TLL_BACKUP="$backup/database.sqlite"
"$php_bin" -r '$db=new PDO("sqlite:database/database.sqlite");$db->exec("PRAGMA busy_timeout=10000");$db->exec("VACUUM INTO ".$db->quote(getenv("TLL_BACKUP")));'
chmod 600 "$backup/database.sqlite"
printf '%s\n' "$previous" > "$backup/source-revision"
echo "Private database snapshot: $backup"
"$php_bin" artisan down --retry=30
phase=checkout
git checkout --quiet --detach "$revision"
"$php_bin" artisan optimize:clear
"$php_bin" artisan migrate --force
phase=public-assets
# Check actual storage writability without replacing links or changing owners.
"$php_bin" -r 'require "vendor/autoload.php"; $app=require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); foreach([storage_path("app/private"),storage_path("app/public")] as $dir){if(!is_dir($dir)&&!mkdir($dir,0750,true))exit(1);if(!is_writable($dir)){fwrite(STDERR,"Storage is not writable: ".$dir."\n");exit(1);}} echo "Storage paths writable (CLI).\n";'
"$php_bin" artisan filament:assets
# HTTP serves public_html, not the CLI's application/public. Preserve storage,
# the custom front controller, .htaccess, and provider files.
for dir in assets media css js fonts build vendor; do
    [[ -d "$app/public/$dir" ]] || continue
    [[ ! -L "$app/public/$dir" && ! -L "$web/$dir" ]] || die "Unexpected public asset symlink: $dir"
    mkdir -p "$web/$dir"
    if command -v rsync >/dev/null 2>&1; then
        rsync -r --checksum "$app/public/$dir/" "$web/$dir/"
    else
        cp -a "$app/public/$dir/." "$web/$dir/"
    fi
    find "$web/$dir" -type d -exec chmod 755 {} +
    find "$web/$dir" -type f -exec chmod 644 {} +
done
phase=caches
commands=$("$php_bin" artisan list --raw)
if grep -q '^filament:optimize-clear ' <<< "$commands"; then
    "$php_bin" artisan filament:optimize-clear
fi
"$php_bin" artisan config:cache
"$php_bin" artisan view:cache
expected=$("$php_bin" -r 'require "vendor/autoload.php"; echo App\Support\StudioRelease::VERSION;')
[[ -n "$expected" ]] || die "Missing release identifier."
"$php_bin" artisan up
phase=upload-options
# Hostinger supports per-site PHP options via .htaccess. Preserve the existing
# rewrite rules and any unrelated directives. Roll back this block if the host
# rejects it; the CMS source update is independent of PHP request limits.
cp -p "$web/.htaccess" "$backup/public-htaccess"
"$php_bin" -r '
$file=$argv[1];$old=file_get_contents($file);
$old=preg_replace("~(?:\\r?\\n)?# BEGIN TLL EDITOR UPLOADS.*?# END TLL EDITOR UPLOADS(?:\\r?\\n)?~s","",$old);
$limits="\n# BEGIN TLL EDITOR UPLOADS\nphp_value upload_max_filesize 32M\nphp_value post_max_size 64M\nphp_value max_file_uploads 100\nphp_value max_input_time 180\nphp_value max_execution_time 180\n# END TLL EDITOR UPLOADS\n";
if(file_put_contents($file,rtrim($old)."\n".$limits)===false) exit(1);
' "$web/.htaccess"
chmod 644 "$web/.htaccess"
if ! curl --fail --silent --show-error --retry 2 "https://$domain/up" -o /dev/null; then
    cp -p "$backup/public-htaccess" "$web/.htaccess"
    echo 'Host rejected per-site PHP directives; restored .htaccess. Set PHP options in hPanel instead.' >&2
fi
curl --fail --silent --show-error --retry 2 "https://$domain/up" -o /dev/null
phase=live-release-verification
echo "Expected CMS release: $expected"
for attempt in 1 2 3 4; do
    token="$revision-$attempt-$(date +%s)"
    if curl --fail --silent --show-error --max-time 25 -H 'Cache-Control: no-cache' -H 'Pragma: no-cache' \
        -D "$backup/login-headers" -o "$backup/login-response.html" "https://$domain/admin/login?release=$token"; then
        actual=$(awk 'tolower($1)=="x-tll-cms-release:" {gsub("\r","",$2);print $2}' "$backup/login-headers" | tail -n 1)
        if [[ "$actual" == "$expected" ]] && grep -Fq 'id="tll-studio-compact-style"' "$backup/login-response.html" && grep -Fq "$expected" "$backup/login-response.html"; then
            printf '%s\n' "$revision" > "$state/source-revision"
            rm -f "$backup/login-headers" "$backup/login-response.html"
            echo "VERIFIED LIVE CMS RELEASE: $expected"
            echo "CMS: https://$domain/admin?release=$expected"
            echo 'Existing accounts, database and uploaded media preserved.'
            exit 0
        fi
        echo "Web response release: ${actual:-missing}; expected $expected" >&2
    fi
    sleep 2
done
rm -f "$backup/login-headers" "$backup/login-response.html"
die 'Source updated, but the live web worker did not serve the expected release. Clear the site cache or restart PHP in hPanel and rerun this updater. Do not reinstall or reseed.'
