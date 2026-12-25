#!/usr/bin/env bash
# Builds the committed code locally and uploads it to Hostinger.
# Copy .deploy.env.example to .deploy.env and fill it in first.
set -euo pipefail
cd "$(dirname "$0")"

[ -f .deploy.env ] || { echo "Missing .deploy.env, see .deploy.env.example"; exit 1; }
source .deploy.env
: "${DEPLOY_HOST:?}" "${DEPLOY_PORT:?}" "${DEPLOY_USER:?}" "${DEPLOY_KEY:?}" "${DEPLOY_DOMAIN:?}" "${DEPLOY_PHP:?}" "${COMPOSER:?}"
[[ "$DEPLOY_DOMAIN" =~ ^[a-z0-9.-]+$ ]] || { echo "DEPLOY_DOMAIN must be a plain domain name"; exit 1; }
[ -z "$(git status --porcelain)" ] || { echo "Commit your changes first"; exit 1; }

on_server() {
    ssh -i "$DEPLOY_KEY" -p "$DEPLOY_PORT" -o IdentitiesOnly=yes -o BatchMode=yes \
        -o StrictHostKeyChecking=yes -o ConnectTimeout=15 "$DEPLOY_USER@$DEPLOY_HOST" "$@"
}

build=$(mktemp -d)
trap 'rm -rf "$build"' EXIT

echo "Building $(git rev-parse --short HEAD)"
git archive HEAD | tar -x -C "$build"
(cd "$build" && $COMPOSER install --no-dev --optimize-autoloader --no-interaction --quiet) & composer_job=$!
(cd "$build" && npm ci --ignore-scripts --no-audit --no-fund --silent && npm run build --silent > /dev/null) & assets_job=$!
wait "$composer_job"
wait "$assets_job"
[ -f "$build/public/build/manifest.json" ]
[ -f "$build/vendor/autoload.php" ]

# The public folder is served from public_html, beside the app folder.
sed -i "s#__DIR__.'/../#__DIR__.'/../app/#; s#^\$app->handleRequest#\$app->usePublicPath(__DIR__);\n\n&#" "$build/public/index.php"
grep -q 'usePublicPath' "$build/public/index.php"

echo "Uploading"
tar -cz -C "$build" app artisan bootstrap composer.json config lang public resources/views routes storage vendor \
    | on_server "set -e; cd ~/domains/'$DEPLOY_DOMAIN'; rm -rf app-new; mkdir app-new; tar -xz --no-same-permissions -C app-new"

echo "Activating"
on_server bash -s -- "$DEPLOY_DOMAIN" "$DEPLOY_PHP" <<'REMOTE'
set -euo pipefail
domain=$1
php=$2
cd ~/domains/"$domain"

mkdir -p backups
chmod 700 backups
cp -a public_html "backups/public_html-$(date +%Y%m%d-%H%M%S)"

if [ -f app/.env ]; then
    cp -p app/.env app-new/.env
else
    (umask 077; cat > app-new/.env <<ENV
APP_NAME=morocco-business-kit
APP_ENV=production
APP_KEY=base64:$(head -c 32 /dev/urandom | base64)
APP_DEBUG=false
APP_URL=https://$domain
LOG_LEVEL=error
CACHE_STORE=file
ENV
    )
fi

"$php" app-new/artisan --version < /dev/null

rm -rf app-previous
[ ! -d app ] || mv app app-previous
mv app-new app
"$php" app/artisan optimize --quiet < /dev/null
rsync -a --delete --exclude=.well-known app/public/ public_html/
REMOTE

echo "Live at https://$DEPLOY_DOMAIN"
