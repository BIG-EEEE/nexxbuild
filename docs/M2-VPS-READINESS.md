# M2-VPS-READINESS

Status: the VPS **is configured and the M2 frontend is deployed to it** (owner instruction on 2026-10-28, which overrides the master prompt's "do not deploy during M2"). The domain is **not** connected yet (DNS and TLS pending). This document records what exists, how to operate it, and what is still open.

## Server (verified by inspection, 2026-10-28)
| Item | Value |
|---|---|
| Provider/plan | Hostinger VPS (plan name not confirmed in writing; owner states KVM 2) |
| Address | 168.231.112.55 (hostname `srv2092452`) |
| OS | Ubuntu 26.04.1 LTS |
| Resources | 2 vCPU, 7.7 GiB RAM, 96 GB disk (5.4 GB used before deploy) |
| Pre-existing | sshd, fail2ban, Hostinger `monarx-agent` (malware scanner, listens on 127.0.0.1:65529), UFW (SSH allowed) |
| Not present before | Nginx, Certbot, any web server, any other site, Docker, MySQL |
| Installed by `bootstrap-server.sh` | Nginx 1.28.3, Certbot 4.0, UFW rules for 80/443, Node 22.23.4 (official tarball, SHA-256 verified, in `/usr/local`), user `nexxbuild` (no shell) |
| App memory | about 86 MB resident after start |

D-01 (plan size) and D-02 (other workloads) are therefore answerable: the server is dedicated and empty apart from NexxBuild. MySQL and the Laravel instance (M5) will share this 2 vCPU / 8 GB box; the app uses well under 1 GB, so there is headroom, but this must be re-measured in M5/M8.

## Architecture on the server
```
nexxbuild.org --> Nginx :80/:443 --> 127.0.0.1:3000  Next.js standalone (systemd: nexxbuild-web, user nexxbuild)
/srv/nexxbuild/releases/<UTC ts>   (5 kept)    /srv/nexxbuild/current -> latest healthy release
/etc/nexxbuild/web.env             (root:nexxbuild 640, not in git)
```
Config sources are in the repo: `deploy/nginx/*.conf`, `deploy/systemd/nexxbuild-web.service`, `deploy/scripts/*`, `deploy/README.md`.

## Deployment procedure
1. Commit the change (only committed code deploys).
2. `deploy/scripts/deploy.sh` builds `git archive HEAD:frontend` on the server in a new release directory (`npm ci`, `npm run build`), assembles the standalone bundle, **smoke-tests it on private port 3199**, swaps `current` atomically, restarts the service, then polls `/api/health`. If the new release is unhealthy it restores the previous one automatically.
3. `deploy/scripts/rollback.sh` reverts to the previous release by hand.
The first release (`20261028T173924Z`) was uploaded from the working tree because nothing was committed yet; every later deployment must come from a commit. The second release (`20261028T180435Z`, commit `07a3d49`) was deployed with `deploy/scripts/deploy.sh` from the committed branch, which exercised the full pipeline (upload, server build, smoke test, activation, health check).

## Verified on the live server (HTTP, by IP with `Host: nexxbuild.org`)
`/` 200, `/contact` 200, `/api/health` 200 `{"status":"ok"}`, unknown path 404, `robots.txt` and `sitemap.xml` as designed, security headers present, no `X-Powered-By`, `nginx -t` clean, `nexxbuild-web`, `nginx`, `fail2ban` active. Page scan: 1 accepted failure (technology-logo hue families). Cross-platform matrix against the live URL: 13 checks run, 0 fails (Firefox and WebKit not installed locally, 3 skipped). Measured on the live server, see `M2-TEST-RESULTS.md`.

## Still required to connect the domain
1. **DNS (owner, at Hostinger DNS):** A record `@` and `www` to `168.231.112.55`. Today both resolve to `2.57.91.91` (parking or web hosting; nameservers `aster/helios.dns-parking.com`). Confirm nothing live is served from `2.57.91.91` before changing it. Lower the TTL first if a fast rollback matters. No AAAA record unless IPv6 is verified.
2. **Certificates:** `CERTBOT_EMAIL=<owner email> ssh ... 'bash -s' < deploy/scripts/enable-tls.sh` (HTTP-01 over the webroot), then `deploy/scripts/apply-tls-config.sh` to switch Nginx to the HTTPS-redirecting config (`www` to apex). Certbot's systemd timer renews automatically; test with `certbot renew --dry-run`.
3. **After HTTPS is verified:** enable HSTS (start with a short max-age), confirm the canonical, sitemap and robots URLs are `https://nexxbuild.org`, then record the baseline.

## Security posture and recommendations
- Root SSH currently allows **password and key**. The root password was shared in a chat session, so **rotate it now**. Deployment uses the dedicated key `~/.ssh/nexxbuild_deploy`. Recommended (not yet done, needs owner confirmation): disable password authentication, and optionally create a non-root deploy user.
- UFW: 22, 80, 443 only. fail2ban is running (it rate-limited early SSH attempts). Next.js binds to 127.0.0.1 only.
- The service runs as `nexxbuild` with `NoNewPrivileges`, `ProtectSystem=strict`, `ProtectHome`, `PrivateTmp`, `MemoryMax=1500M`.
- Secrets live only in `/etc/nexxbuild/web.env`. `REVALIDATE_SECRET` and `API_BASE_URL` are empty until M5.
- `APP_ENV=production` makes the site indexable once DNS points here. Set `APP_ENV=staging` and restart to make it `noindex` (and the sitemap empty) until the owner decides to launch.

## Monitoring and operations (not yet in place)
Uptime check on `/api/health` (external), log retention (`journalctl -u nexxbuild-web`, Nginx logs rotate via logrotate), disk and memory alerts, offsite backups (nothing stateful exists until M5: then MySQL dumps and `storage/app/public`), unattended security updates (confirm `unattended-upgrades` policy), a staging hostname with HTTP auth (D-04).

## Open infrastructure decisions
D-03 domain and canonical host (apex assumed), D-05 admin host (`admin.<domain>` or `cms.<domain>`, M5), D-11 contact mailbox (needed before email can be set up on the domain and for the certificate contact), staging approach, backup destination, whether MySQL runs on this VPS or elsewhere, and who receives alerts.
