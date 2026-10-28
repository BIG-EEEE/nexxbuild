#!/usr/bin/env bash
# One-time (idempotent) server preparation. Run as root on the VPS:
#   ssh -i ~/.ssh/nexxbuild_deploy root@<server> 'bash -s' < deploy/scripts/bootstrap-server.sh
# Debian/Ubuntu only. Installs: Node 22 (official tarball, SHA-256 verified), Nginx, Certbot, UFW.
set -euo pipefail

SERVICE_USER=nexxbuild
APP_DIR=/srv/nexxbuild
ENV_DIR=/etc/nexxbuild
NODE_MAJOR=22

[ "$(id -u)" -eq 0 ] || { echo "run as root" >&2; exit 1; }
export DEBIAN_FRONTEND=noninteractive

echo "==> packages"
apt-get update -qq
apt-get install -y -qq nginx certbot python3-certbot-nginx ufw curl ca-certificates xz-utils rsync

echo "==> Node ${NODE_MAJOR} (official tarball, verified)"
if ! /usr/local/bin/node -v 2>/dev/null | grep -q "^v${NODE_MAJOR}\."; then
  base="https://nodejs.org/dist/latest-v${NODE_MAJOR}.x"
  tmp="$(mktemp -d)"
  trap 'rm -rf "$tmp"' EXIT
  curl -fsSL "$base/SHASUMS256.txt" -o "$tmp/SHASUMS256.txt"
  file="$(grep -oE "node-v[0-9.]+-linux-x64\.tar\.xz" "$tmp/SHASUMS256.txt" | head -1)"
  curl -fsSL "$base/$file" -o "$tmp/$file"
  (cd "$tmp" && grep " $file\$" SHASUMS256.txt | sha256sum -c -)
  tar -xJf "$tmp/$file" -C /usr/local --strip-components=1 --no-same-owner
fi
node -v && npm -v

echo "==> service user and directories"
id -u "$SERVICE_USER" >/dev/null 2>&1 || useradd --system --home "$APP_DIR" --shell /usr/sbin/nologin "$SERVICE_USER"
mkdir -p "$APP_DIR/releases" "$ENV_DIR" /var/www/html
chown -R "$SERVICE_USER:$SERVICE_USER" "$APP_DIR"
chmod 750 "$ENV_DIR" && chown root:"$SERVICE_USER" "$ENV_DIR"

if [ ! -f "$ENV_DIR/web.env" ]; then
  cat > "$ENV_DIR/web.env" <<EOF
NODE_ENV=production
HOSTNAME=127.0.0.1
PORT=3000
APP_ENV=production
SITE_URL=https://nexxbuild.org
SHOW_DEV_FIXTURES=false
# API_BASE_URL=       (set in M5 when the Laravel CMS exists)
# REVALIDATE_SECRET=  (set in M5: 32+ random characters)
EOF
  chown root:"$SERVICE_USER" "$ENV_DIR/web.env"; chmod 640 "$ENV_DIR/web.env"
fi

echo "==> firewall (22, 80, 443)"
ufw allow OpenSSH >/dev/null
ufw allow 'Nginx Full' >/dev/null
ufw --force enable >/dev/null
ufw status | head -8

echo "==> done. Next: install the systemd unit and Nginx site (deploy.sh --install-config), then DNS, then enable-tls.sh"
