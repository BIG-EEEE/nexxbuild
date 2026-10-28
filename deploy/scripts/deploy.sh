#!/usr/bin/env bash
# Deploy the committed git HEAD to the NexxBuild VPS. Run from the repo root (Git Bash/WSL/Linux/macOS).
#   deploy/scripts/deploy.sh                 build and activate a new release
#   deploy/scripts/deploy.sh --install-config  also (re)install the systemd unit and Nginx site
set -euo pipefail

cd "$(git rev-parse --show-toplevel)"
# shellcheck disable=SC1091
. deploy/deploy.config
HOST="$DEPLOY_HOST"
KEY="${DEPLOY_KEY:-${DEPLOY_KEY_DEFAULT/#\~/$HOME}}"
SSH=(ssh -i "$KEY" -o BatchMode=yes -o StrictHostKeyChecking=yes "$DEPLOY_USER@$HOST")
SCP=(scp -i "$KEY" -o BatchMode=yes)

if [ -n "$(git status --porcelain frontend deploy)" ]; then
  echo "Uncommitted changes in frontend/ or deploy/. Commit first: only committed code is deployed." >&2
  exit 1
fi

SHA="$(git rev-parse --short HEAD)"
ARCHIVE="$(mktemp -t nexxbuild-XXXXXX.tgz)"
trap 'rm -f "$ARCHIVE"' EXIT
git archive --format=tar.gz --prefix= -o "$ARCHIVE" "HEAD:frontend"
echo "==> uploading $SHA ($(du -h "$ARCHIVE" | cut -f1))"
REMOTE_TGZ="/tmp/nexxbuild-$SHA.tgz"
"${SCP[@]}" "$ARCHIVE" "$DEPLOY_USER@$HOST:$REMOTE_TGZ"
"${SCP[@]}" deploy/scripts/remote-release.sh "$DEPLOY_USER@$HOST:/usr/local/bin/nexxbuild-release"

if [ "${1:-}" = "--install-config" ]; then
  echo "==> installing systemd unit and Nginx site"
  "${SCP[@]}" deploy/systemd/nexxbuild-web.service "$DEPLOY_USER@$HOST:/etc/systemd/system/nexxbuild-web.service"
  "${SCP[@]}" deploy/nginx/nexxbuild.conf "$DEPLOY_USER@$HOST:/tmp/nexxbuild.nginx.conf"
  "${SSH[@]}" 'set -e
    install -m 644 /tmp/nexxbuild.nginx.conf /etc/nginx/sites-available/nexxbuild.conf
    ln -sfn /etc/nginx/sites-available/nexxbuild.conf /etc/nginx/sites-enabled/nexxbuild.conf
    rm -f /etc/nginx/sites-enabled/default
    nginx -t && systemctl reload nginx
    systemctl daemon-reload && systemctl enable nexxbuild-web'
fi

echo "==> building and activating on the server"
"${SSH[@]}" "chmod +x /usr/local/bin/nexxbuild-release && /usr/local/bin/nexxbuild-release $REMOTE_TGZ"

echo "==> verifying through Nginx"
"${SSH[@]}" "curl -fsS -H 'Host: $DOMAIN' http://127.0.0.1/api/health -o /dev/null -w 'nginx -> app: HTTP %{http_code}\n' || true"
echo "deployed $SHA"
