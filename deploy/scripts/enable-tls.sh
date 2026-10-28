#!/usr/bin/env bash
# Issue Let's Encrypt certificates and switch Nginx to the TLS configuration.
# Run AFTER DNS for the domain and www point at this server:
#   ssh -i ~/.ssh/nexxbuild_deploy root@<server> 'bash -s' < deploy/scripts/enable-tls.sh
# Contact email for expiry notices is read from CERTBOT_EMAIL (required).
set -euo pipefail
DOMAIN="${DOMAIN:-nexxbuild.org}"
: "${CERTBOT_EMAIL:?set CERTBOT_EMAIL to the owner email for certificate notices}"

certbot certonly --webroot -w /var/www/html --non-interactive --agree-tos -m "$CERTBOT_EMAIL" \
  -d "$DOMAIN" -d "www.$DOMAIN"
echo "certificates issued for $DOMAIN and www.$DOMAIN"
echo "now install the TLS Nginx config: deploy/scripts/apply-tls-config.sh"
