#!/usr/bin/env bash
# Puts the CMS on its public address. Runs ON the server as root, AFTER the DNS A record exists:
#   admin.nexxbuild.org  A  168.231.112.55
# Steps: check DNS, get the certificate (HTTP challenge), install the HTTPS site, reload Nginx.
# Refuses to continue if DNS does not point at this server. Nothing about the main website changes.
set -euo pipefail

HOST=admin.nexxbuild.org
SERVER_IP=168.231.112.55
CONF_SRC=/root/nginx-admin.conf
CONF_DST=/etc/nginx/sites-available/nexxbuild-admin.conf
CONF_LINK=/etc/nginx/sites-enabled/nexxbuild-admin.conf

resolved=$(getent ahostsv4 "$HOST" | awk '{print $1}' | head -1 || true)
if [ "$resolved" != "$SERVER_IP" ]; then
  echo "DNS: $HOST resolves to '${resolved:-nothing}', expected $SERVER_IP."
  echo "Add the A record (admin -> $SERVER_IP) and try again in a few minutes."
  exit 1
fi
echo "DNS ok: $HOST -> $resolved"

[ -L /srv/nexxbuild-cms/current ] || { echo "no CMS release is installed yet"; exit 1; }

if [ ! -f "/etc/letsencrypt/live/$HOST/fullchain.pem" ]; then
  # A temporary port-80 site for the certificate challenge only.
  cat > "$CONF_DST" <<STUB
server {
    listen 80;
    listen [::]:80;
    server_name $HOST;
    location /.well-known/acme-challenge/ { root /var/www/html; }
    location / { return 404; }
}
STUB
  ln -sfn "$CONF_DST" "$CONF_LINK"
  nginx -t
  systemctl reload nginx
  certbot certonly --webroot -w /var/www/html -d "$HOST" --non-interactive --agree-tos -m enquiries@nexxbuild.org --keep-until-expiring
fi

install -m 644 "$CONF_SRC" "$CONF_DST"
ln -sfn "$CONF_DST" "$CONF_LINK"
nginx -t
systemctl reload nginx
echo "live: https://$HOST"
