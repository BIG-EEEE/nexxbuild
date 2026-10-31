#!/usr/bin/env bash
# Installs a CMS release on the server. Runs ON the server as root:
#   deploy-cms.sh /path/to/release.tar
# The tar holds the contents of backend/ (git archive) plus the built public/build assets.
#
# Layout (docs/M5-DEPLOYMENT-PLAN.md):
#   /srv/nexxbuild-cms/releases/<timestamp>   code, owned by root, read-only for the CMS user
#   /srv/nexxbuild-cms/shared/.env            settings and secrets (mode 600, CMS user)
#   /srv/nexxbuild-cms/shared/storage         uploads, sessions, cache, logs (writable by the CMS user)
#   /srv/nexxbuild-cms/current                symlink to the live release (swapped atomically)
# Database migrations are additive. Nothing here touches Nginx, DNS or the public website.
set -euo pipefail

TAR=${1:?usage: deploy-cms.sh /path/to/release.tar}
ROOT=/srv/nexxbuild-cms
SHARED=$ROOT/shared
CMSUSER=nexxbuild-cms
STAMP=$(date -u +%Y%m%dT%H%M%SZ)
REL=$ROOT/releases/$STAMP
run() { runuser -u "$CMSUSER" -- "$@"; }

echo "== settings file"
if [ ! -f "$SHARED/.env" ]; then
  for need in db.credentials mail.env; do
    [ -f "$SHARED/$need" ] || { echo "missing $SHARED/$need"; exit 1; }
  done
  umask 077
  {
    echo 'APP_NAME="NexxBuild CMS"'
    echo 'APP_ENV=production'
    echo 'APP_DEBUG=false'
    echo 'APP_URL=https://admin.nexxbuild.org'
    echo "APP_KEY=base64:$(php -r 'echo base64_encode(random_bytes(32));')"
    echo 'APP_VERSION=1.0.0'
    echo 'APP_LOCALE=en'
    echo 'APP_FALLBACK_LOCALE=en'
    echo 'BCRYPT_ROUNDS=12'
    echo 'CMS_HEADLESS=true'
    echo 'DEMO_MODE=false'
    echo 'LOG_CHANNEL=daily'
    echo 'LOG_LEVEL=warning'
    echo 'CACHE_STORE=file'
    echo 'SESSION_DRIVER=file'
    echo 'SESSION_LIFETIME=120'
    echo 'SESSION_SECURE_COOKIE=true'
    echo 'SESSION_SAME_SITE=lax'
    # Sign-in codes are sent inside the request; the database queue would delay them by up to a minute.
    echo 'QUEUE_CONNECTION=sync'
    echo 'FILESYSTEM_DISK=public'
    echo 'FRONTEND_SITE_URL=https://nexxbuild.org'
    # The website refresh link stays off until the website reads content from the CMS.
    echo 'FRONTEND_REVALIDATE_URL='
    echo 'FRONTEND_REVALIDATE_SECRET='
    cat "$SHARED/db.credentials"
    cat "$SHARED/mail.env"
  } > "$SHARED/.env"
  chown "$CMSUSER:$CMSUSER" "$SHARED/.env"
  chmod 600 "$SHARED/.env"
  umask 022   # the restrictive umask is for the secrets file only, not for everything created after it
  echo "created $SHARED/.env (mode 600, contents not shown)"
else
  echo "kept existing $SHARED/.env"
fi

echo "== unpack release $STAMP"
mkdir -p "$REL"
tar -xf "$TAR" -C "$REL"
cd "$REL"
# Development and source files that do not belong on a server.
rm -rf tests docs resources/js phpunit.xml phpstan.neon package.json package-lock.json vite.config.ts tsconfig.json eslint.config.js .prettierrc.json .editorconfig
[ -f public/build/manifest.json ] || { echo "release has no public/build/manifest.json"; exit 1; }

echo "== shared storage and links"
for d in app/public app/private framework/cache/data framework/sessions framework/views logs; do
  install -d -o "$CMSUSER" -g "$CMSUSER" -m 0750 "$SHARED/storage/$d"
done
# install -d only sets the owner of the LAST directory, so set the whole tree explicitly.
chown -R "$CMSUSER:$CMSUSER" "$SHARED/storage"
find "$SHARED/storage" -type d -exec chmod 750 {} +
# Nginx (www-data) must be able to read uploaded files under storage/app/public, and nothing else.
NGINX_GROUP=$(awk '/^user /{gsub(";","",$2);print $2}' /etc/nginx/nginx.conf)
NGINX_GROUP=${NGINX_GROUP:-www-data}
chgrp "$NGINX_GROUP" "$SHARED/storage" "$SHARED/storage/app"
# The whole public tree (uploads and the media library) is readable by Nginx. Folders are setgid, so
# folders and files created later by the CMS keep that group and stay readable.
chgrp -R "$NGINX_GROUP" "$SHARED/storage/app/public"
find "$SHARED/storage/app/public" -type d -exec chmod 2750 {} +
find "$SHARED/storage/app/public" -type f -exec chmod 640 {} +
rm -rf storage
ln -s "$SHARED/storage" storage
ln -sfn "$SHARED/.env" .env
ln -sfn "$SHARED/storage/app/public" public/storage

echo "== dependencies (production only, signature-checked by Composer)"
COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction --no-progress 2>&1 | tail -2

echo "== permissions: code read-only for the CMS user, only bootstrap/cache and storage writable"
chown -R root:"$CMSUSER" "$REL"
find "$REL" -type d -exec chmod 750 {} +
find "$REL" -type f -exec chmod 640 {} +
chmod 750 artisan
# Nginx runs as a different user: it may pass THROUGH the release folder (751) and read public/ (which
# holds only the entry script and built assets), and nothing else. Code, config and .env stay closed.
chmod 751 "$REL"
find "$REL/public" -type d -exec chmod 755 {} +
find "$REL/public" -type f -exec chmod 644 {} +
install -d -o "$CMSUSER" -g "$CMSUSER" -m 0750 "$REL/bootstrap/cache"
chown -R "$CMSUSER:$CMSUSER" "$REL/bootstrap/cache"

echo "== database and caches"
run php artisan migrate --force 2>&1 | tail -3
run php artisan config:cache 2>&1 | tail -1
run php artisan route:cache 2>&1 | tail -1 || echo "route cache skipped"
run php artisan view:cache 2>&1 | tail -1
# The cached configuration holds the database and mail passwords: only the CMS user may read it.
chmod 600 "$REL"/bootstrap/cache/*.php

echo "== switch to the new release"
ln -sfn "$REL" "$ROOT/current.new"
mv -Tf "$ROOT/current.new" "$ROOT/current"
systemctl reload php8.5-fpm

echo "== scheduler: one cron line (the web-triggered fallback is off in headless mode)"
cat > /etc/cron.d/nexxbuild-cms <<CRON
# NexxBuild CMS scheduled tasks. Managed by deploy/cms/deploy-cms.sh.
* * * * * $CMSUSER cd $ROOT/current && /usr/bin/php artisan schedule:run >> /dev/null 2>&1
CRON
chmod 644 /etc/cron.d/nexxbuild-cms

echo "== keep the last 5 releases"
ls -1dt "$ROOT"/releases/* | tail -n +6 | xargs -r rm -rf

echo "released $STAMP"
