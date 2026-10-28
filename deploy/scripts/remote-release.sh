#!/usr/bin/env bash
# Runs ON THE SERVER, invoked by deploy.sh. Builds a release from an uploaded source tarball,
# verifies it, then switches `current` atomically. Usage: remote-release.sh <tarball>
set -euo pipefail

APP_DIR=/srv/nexxbuild
SERVICE=nexxbuild-web
TARBALL="$1"
TS="$(date -u +%Y%m%dT%H%M%SZ)"
REL="$APP_DIR/releases/$TS"
PREVIEW_PORT=3199
KEEP=5

mkdir -p "$REL"
tar -xzf "$TARBALL" -C "$REL"
cd "$REL"

echo "==> install and build"
npm ci --no-audit --no-fund
set -a; . /etc/nexxbuild/web.env; set +a
npm run build

echo "==> assemble standalone bundle"
node scripts/assemble-standalone.mjs

echo "==> smoke test on private port $PREVIEW_PORT"
( cd .next/standalone && PORT=$PREVIEW_PORT HOSTNAME=127.0.0.1 node server.js >"$REL/smoke.log" 2>&1 & echo $! >"$REL/smoke.pid" )
ok=0
for _ in $(seq 1 30); do
  if curl -fsS "http://127.0.0.1:$PREVIEW_PORT/api/health" >/dev/null 2>&1; then ok=1; break; fi
  sleep 1
done
kill "$(cat "$REL/smoke.pid")" 2>/dev/null || true
if [ "$ok" -ne 1 ]; then
  echo "smoke test FAILED; release NOT activated. Log:" >&2
  tail -30 "$REL/smoke.log" >&2
  exit 1
fi

echo "==> activate"
chown -R nexxbuild:nexxbuild "$REL"
PREV="$(readlink -f "$APP_DIR/current" 2>/dev/null || true)"
ln -sfn "$REL" "$APP_DIR/current.new"
mv -Tf "$APP_DIR/current.new" "$APP_DIR/current"
systemctl restart "$SERVICE"

echo "==> post-activation health check"
for _ in $(seq 1 30); do
  if curl -fsS "http://127.0.0.1:3000/api/health" >/dev/null 2>&1; then
    echo "healthy: $TS"
    [ -n "$PREV" ] && echo "$PREV" >"$APP_DIR/.previous-release"
    ls -1dt "$APP_DIR"/releases/*/ | tail -n +$((KEEP + 1)) | xargs -r rm -rf
    rm -f "$TARBALL"
    exit 0
  fi
  sleep 1
done

echo "NEW RELEASE UNHEALTHY: rolling back" >&2
if [ -n "$PREV" ] && [ -d "$PREV" ]; then
  ln -sfn "$PREV" "$APP_DIR/current.new" && mv -Tf "$APP_DIR/current.new" "$APP_DIR/current"
  systemctl restart "$SERVICE"
fi
exit 1
