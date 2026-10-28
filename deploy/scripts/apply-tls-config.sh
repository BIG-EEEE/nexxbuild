#!/usr/bin/env bash
# Install the TLS Nginx site after certificates exist. Run from the repo root.
set -euo pipefail
cd "$(git rev-parse --show-toplevel)"
# shellcheck disable=SC1091
. deploy/deploy.config
KEY="${DEPLOY_KEY:-${DEPLOY_KEY_DEFAULT/#\~/$HOME}}"
TMP="$(mktemp)"
sed "s/__DOMAIN__/$DOMAIN/g" deploy/nginx/nexxbuild-ssl.conf >"$TMP"
scp -i "$KEY" -o BatchMode=yes "$TMP" "$DEPLOY_USER@$DEPLOY_HOST:/tmp/nexxbuild-ssl.conf"
rm -f "$TMP"
ssh -i "$KEY" -o BatchMode=yes "$DEPLOY_USER@$DEPLOY_HOST" 'set -e
  install -m 644 /tmp/nexxbuild-ssl.conf /etc/nginx/sites-available/nexxbuild.conf
  nginx -t && systemctl reload nginx
  echo "TLS site active"'
