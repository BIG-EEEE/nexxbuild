# M5 deployment plan for the Laravel CMS (NOT executed)

Status: **approved in principle by the owner on 2026-10-29, subject to final review of this document. It is still only a plan: nothing in it has been run on the server.** M5 changed no production configuration, installed nothing on the VPS, did not touch Nginx, DNS or the live frontend release, and did not expose the admin. The CMS has only been run on the developer's machine.

## 1. What the server is today (verified 2026-10-28, M2-VPS-READINESS.md; memory and disk re-read 2026-10-29)
Ubuntu 26.04 LTS, 2 vCPU, 7.7 GiB RAM (about 1.1 GiB in use, the rest mostly cache), 96 GB disk (11 GB used). Nginx, Certbot, Node 22, UFW, fail2ban, the `nexxbuild-web` systemd service. **No PHP, Composer or MySQL is installed.**

## 2. What the CMS needs
| Need | Choice | Why |
|---|---|---|
| PHP | 8.3 or newer with `php-fpm`, `mbstring`, `xml`, `curl`, `zip`, `intl`, `gd`, `mysql`, `sqlite3` (optional), `bcmath` | `composer.json` requires `^8.3` |
| Composer | 2.x, installed from getcomposer.org with the signature check | the same method used locally (verified) |
| Database | MariaDB or MySQL on the same VPS, bound to `127.0.0.1` only | KMD supports it; one box is enough for this traffic |
| Web | Nginx server block for the admin host, `fastcgi_pass` to PHP-FPM, `root` = `backend/public` | the same Nginx already serves the site |
| Background work | **No queue worker, Redis or Docker.** `QUEUE_CONNECTION=database` plus the existing single cron line `* * * * * php artisan schedule:run`, which already drains the queue every minute | the simplest reliable option; nothing new to supervise |
| Admin hostname | **`admin.nexxbuild.org`** (owner decision 2026-10-29, closes D-05). Planned only: the DNS record, certificate and Nginx block are not created until this document has had its final review | the admin must never share the public site address |
| **Outgoing email (blocker for sign-in)** | The owner chose `enquiries@nexxbuild.org` (2026-10-29). It needs an SMTP login (host, port, username, password) from the mail provider, set in `.env` (`MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS=enquiries@nexxbuild.org`). Never commit the password | **Every admin sign-in sends a one-time code by email** (`AuthenticatedSessionController` issues an OTP; the session exists only after the code is entered). With no working mail, nobody can sign in. No bypass was added, on purpose. The mailbox is decided; its SMTP login is still needed, and a test message must be delivered before the first sign-in |

## 3. Memory plan (2 vCPU, 7.7 GiB)
| Process | Expected resident | Notes |
|---|---|---|
| Next.js (existing) | about 90 MB measured | unchanged |
| PHP-FPM | `pm = ondemand`, `pm.max_children = 6`, about 60 to 90 MB each when busy, 0 when idle | an admin used by a few people plus API reads that are mostly served from the frontend's cache |
| MariaDB | `innodb_buffer_pool_size = 256M` | the data set is a few megabytes |
| Builds | the frontend build on the server uses the most (a few GB for a minute); do not run a CMS asset build at the same time | the admin assets are built before upload, not on the server |
Worst case under load stays near 1.5 GiB, which leaves comfortable headroom. **These are estimates until measured:** re-measure after the first deploy (M8).

## 4. Hosting layout
```
Internet -> Nginx
  nexxbuild.org        -> Next.js (existing, port 3000)
  admin.nexxbuild.org (planned) -> PHP-FPM -> Laravel (backend/public) -> MariaDB (127.0.0.1)
```
- Laravel at `/srv/nexxbuild-cms/releases/<id>` with `current` symlink, `shared/.env` and `shared/storage`, the same atomic-release pattern as `deploy/scripts/deploy.sh`.
- The frontend reads the API at `API_BASE_URL`. Prefer the **local address** (`http://127.0.0.1:<port>`) through a private Nginx server block so API reads never leave the machine and need no CORS. The browser never calls the CMS.
- `storage/app/public` is served by Nginx at `/storage/` (read-only), so uploaded images have stable URLs.
- Admin hostname is HTTPS only (Certbot), with HSTS after a clean trial, and `X-Robots-Tag: noindex`. The public API path may stay reachable only on the private server block.

## 5. Secrets and environment (never in git)
`backend/.env` on the server only:
```
APP_ENV=production        APP_DEBUG=false       APP_URL=https://admin.nexxbuild.org
CMS_HEADLESS=true         DB_CONNECTION=mysql   DB_HOST=127.0.0.1  DB_DATABASE=nexxbuild_cms  DB_USERNAME=...  DB_PASSWORD=...
QUEUE_CONNECTION=database SESSION_SECURE_COOKIE=true   SESSION_DRIVER=database
FRONTEND_REVALIDATE_URL=https://nexxbuild.org/api/revalidate
FRONTEND_REVALIDATE_SECRET=<long random>
```
Frontend `.env` gains `API_BASE_URL`, the same `REVALIDATE_SECRET`, and (only at cut-over) `CONTENT_SOURCE=api`. Generate the app key on the server (`php artisan key:generate`). Use a dedicated database user with rights on that one database only.

## 6. Order of work when approved (each step reversible)
1. Install PHP 8.3 + FPM, Composer and MariaDB. Create the database and user. Harden MariaDB (`127.0.0.1` only, no remote root).
2. Create the CMS release directory, upload a built release (`composer install --no-dev --optimize-autoloader`, `npm run build` done off the server), write `.env`, `php artisan migrate --force`.
3. Configure outgoing mail in `.env` and send a test message (`php artisan tinker`, `Mail::raw(...)`). Then `php artisan cms:provision --name="..." --email=...` (password shown once), then `php artisan nexxbuild:import-content` (projects arrive held back).
4. Add the private Nginx block for the API and the admin server block; `nginx -t`; reload. **No DNS or live site change yet.**
5. Smoke-test the API locally on the server; sign in to the admin over an SSH tunnel; confirm `schedule:run` and the revalidation hook (a test save shows a `sent` row).
6. Only then: the owner records the project permissions in the admin; set `CONTENT_SOURCE=api` and `API_BASE_URL` on the frontend; redeploy the frontend; compare the live site to the previous release; roll back with `deploy/scripts/rollback.sh` if anything differs.
7. Add the DNS record for `admin.nexxbuild.org` (an A record to the VPS) and its certificate last.

## 7. Backups and logs
- Nightly `mysqldump --single-transaction` plus `storage/app/public` to a directory outside the web root, 14 daily copies, then **copied off the VPS** (destination not chosen: owner decision).
- `logrotate` for `storage/logs` (daily, 14 days) and for the PHP-FPM log.
- Restore test before launch (M9).

## 8. Rollback
Keep the previous CMS release directory; switch the symlink back. Database changes are additive and have `down()` methods (tested). To take the CMS out of the picture entirely, set `CONTENT_SOURCE=fixtures` on the frontend and redeploy: the site returns to the content built into it.

## 9. Not done, deliberately
No installation on the VPS, no DNS, no certificate, no Nginx change, no admin host, no firewall change, no frontend deployment. Waiting for: the final review of this plan, a backup destination, and the owner's decision on when to cut over.
