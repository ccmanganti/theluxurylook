#!/usr/bin/env bash
# One-time installation into a NEW Hostinger temporary website only.
set -Eeuo pipefail
umask 027

domain=${1:?Pass the exact Hostinger temporary domain}
revision=${2:?Pass the reviewed full source commit SHA}
[[ "$domain" =~ ^[a-z0-9-]+\.hostingersite\.com$ ]] || { echo 'Temporary domains only.' >&2; exit 1; }
[[ "$revision" =~ ^[a-f0-9]{40}$ ]] || { echo 'A full commit SHA is required.' >&2; exit 1; }
site="$HOME/domains/$domain"
[[ -d "$site/public_html" ]] || { echo 'Website directory does not exist.' >&2; exit 1; }
state="$site/tll-deployment"
mkdir -p "$state"
exec 9>"$state/install.lock"
flock -n 9 || exit 0
[[ ! -f "$state/complete" ]] || exit 0
# A failed run requires deliberate inspection before retrying.
[[ ! -f "$state/attempted" ]] || exit 0
touch "$state/attempted"
echo "Installation output: $state/install.log"
# Hostinger's restricted shell does not always expose /dev/fd for process
# substitution. Write directly to a private log instead of piping through tee.
exec >> "$state/install.log" 2>&1
trap 'echo "Deployment failed at line $LINENO. Existing public files are retained; inspect this log before retrying."' ERR
echo "Installing The Luxury Look preview at $domain from $revision"

# Refuse to overwrite an existing application. Hostinger's new-site placeholder
# is retained in a dated backup during the switch.
if find "$site/public_html" -mindepth 1 -maxdepth 1 ! -name default.php ! -name index.html ! -name .htaccess ! -name .well-known -print -quit | read -r unexpected; then
    echo 'Public directory contains more than a new-site placeholder. Refusing installation.' >&2
    exit 1
fi
php_bin=$(command -v php)
if [[ -x /opt/alt/php83/usr/bin/php ]]; then php_bin=/opt/alt/php83/usr/bin/php; fi
"$php_bin" -r 'if (PHP_VERSION_ID < 80300) {fwrite(STDERR,"PHP 8.3 or newer is required.\n"); exit(1);} foreach (["mbstring","pdo_sqlite","intl","fileinfo","dom","gd"] as $e) {if (!extension_loaded($e)) {fwrite(STDERR,"Missing PHP extension: $e\n"); exit(1);}} echo "PHP ".PHP_VERSION." prerequisites verified.\n";'
composer_bin=$(command -v composer2 || command -v composer)
app="$state/application"
mkdir -p "$app"
git -C "$app" init -q
git -C "$app" remote add origin https://github.com/ccmanganti/theluxurylook.git
git -C "$app" fetch --quiet --depth 1 origin "$revision"
git -C "$app" checkout --quiet --detach FETCH_HEAD
[[ $(git -C "$app" rev-parse HEAD) == "$revision" ]]
cd "$app"

# All application source, credentials, SQLite records and logs are outside
# public_html. No administrative password or API key is written to the log.
cp .env.example .env
export TLL_DEPLOY_URL="https://$domain" TLL_DEPLOY_APP="$app"
"$php_bin" <<'PHP'
<?php
$path = getenv('TLL_DEPLOY_APP').'/.env';
$env = file_get_contents($path);
$values = [
    'APP_ENV'=>'production', 'APP_DEBUG'=>'false',
    'APP_KEY'=>'base64:'.base64_encode(random_bytes(32)),
    'APP_URL'=>getenv('TLL_DEPLOY_URL'),
    'DB_CONNECTION'=>'sqlite',
    'DB_DATABASE'=>getenv('TLL_DEPLOY_APP').'/database/database.sqlite',
    'SITE_LAUNCH_READY'=>'false', 'SITE_ALLOW_PREVIEW'=>'true',
    'SITE_INDEX_NEW_PAGES'=>'false', 'SESSION_SECURE_COOKIE'=>'true',
    'MAIL_MAILER'=>'log', 'LOG_LEVEL'=>'warning',
];
foreach ($values as $key=>$value) {
    $line=$key.'="'.$value.'"';
    if (preg_match('/^'.preg_quote($key,'/').'=/m', $env)) {
        $env=preg_replace('/^'.preg_quote($key,'/').'=.*$/m', $line, $env);
    } else {$env.="\n".$line."\n";}
}
file_put_contents($path, $env);
chmod($path,0600);
PHP
touch database/database.sqlite
chmod 600 database/database.sqlite
mkdir -p storage/app/public storage/app/private storage/framework/{cache/data,sessions,views} storage/logs bootstrap/cache
"$php_bin" "$composer_bin" install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-progress
"$php_bin" artisan migrate --force
"$php_bin" artisan db:seed --force
"$php_bin" artisan filament:assets
"$php_bin" artisan optimize:clear
"$php_bin" artisan config:cache
"$php_bin" artisan view:cache

stage="$state/public-ready"
mkdir "$stage"
cp -a public/. "$stage/"
printf 'User-agent: *\nDisallow: /\n' > "$stage/robots.txt"
# LiteSpeed serves media outside PHP; keep its directory separate from the
# private application tree so the latter can retain restrictive permissions.
media="$site/tll-media"
[[ ! -e "$media" ]] || { echo 'Media directory already exists.' >&2; exit 1; }
mv "$app/storage/app/public" "$media"
ln -s "$media" "$app/storage/app/public"
ln -s "$media" "$stage/storage"
if [[ -d "$site/public_html/.well-known" ]]; then cp -a "$site/public_html/.well-known" "$stage/"; fi
cat > "$stage/index.php" <<'PHP'
<?php
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
define('LARAVEL_START', microtime(true));
$base=dirname(__DIR__).'/tll-deployment/application';
if (file_exists($maintenance=$base.'/storage/framework/maintenance.php')) {require $maintenance;}
require $base.'/vendor/autoload.php';
/** @var Application $app */
$app=require_once $base.'/bootstrap/app.php';
$app->usePublicPath(__DIR__);
$app->handleRequest(Request::capture());
PHP
# Do not allow uploaded PHP-like files to execute.
cat > storage/app/public/.htaccess <<'HTACCESS'
Options -Indexes
<FilesMatch "\.(php[0-9]?|phtml|phar)(\.|$)">
    Require all denied
</FilesMatch>
HTACCESS
chmod 755 "$media"
chmod 644 "$media/.htaccess"
# The PHP worker runs as the account owner but LiteSpeed needs standard read
# and traversal permissions for the public web root. Private source stays 750.
find "$stage" -type d -exec chmod 755 {} +
find "$stage" -type f -exec chmod 644 {} +
"$php_bin" -l "$stage/index.php"
printf '%s\n' "$revision" > "$state/source-revision"
mv "$site/public_html" "$state/original-public"
if ! mv "$stage" "$site/public_html"; then
    mv "$state/original-public" "$site/public_html"
    echo 'Public-directory switch failed; restored original.' >&2
    exit 1
fi
if ! curl --fail --silent --show-error --retry 3 --retry-delay 2 "https://$domain/up" -o "$state/health-response.html"; then
    mv "$site/public_html" "$state/failed-public"
    mv "$state/original-public" "$site/public_html"
    echo 'Health verification failed; restored original public directory.' >&2
    exit 1
fi
touch "$state/complete"
echo "DEPLOYMENT COMPLETE: https://$domain"
echo "CMS login: https://$domain/admin"
echo 'No admin password has been generated. Create an administrator through the interactive CLI before handing editor access to anyone.'
echo 'Remove the one-time control-panel job now. The completed marker prevents repeated installation.'
