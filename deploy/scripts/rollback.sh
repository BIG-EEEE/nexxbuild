#!/usr/bin/env bash
# Point `current` back at the previous release and restart. Run from the repo root.
set -euo pipefail
cd "$(git rev-parse --show-toplevel)"
# shellcheck disable=SC1091
. deploy/deploy.config
KEY="${DEPLOY_KEY:-${DEPLOY_KEY_DEFAULT/#\~/$HOME}}"
ssh -i "$KEY" -o BatchMode=yes "$DEPLOY_USER@${DEPLOY_HOST}" 'set -e
  prev="$(cat /srv/nexxbuild/.previous-release 2>/dev/null || true)"
  [ -n "$prev" ] && [ -d "$prev" ] || { echo "no previous release recorded" >&2; exit 1; }
  ln -sfn "$prev" /srv/nexxbuild/current.new && mv -Tf /srv/nexxbuild/current.new /srv/nexxbuild/current
  systemctl restart nexxbuild-web
  for i in $(seq 1 30); do curl -fsS http://127.0.0.1:3000/api/health >/dev/null && { echo "rolled back to $prev"; exit 0; }; sleep 1; done
  echo "rollback target did not become healthy" >&2; exit 1'
