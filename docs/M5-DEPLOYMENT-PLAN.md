# M5 deployment plan for the Laravel CMS (NOT executed)

Status: **approved in principle by the owner on 2026-10-29, subject to final review of this document. It is still only a plan: nothing in it has been run on the server.** M5 changed no production configuration, installed nothing on the VPS, did not touch Nginx, DNS or the live frontend release, and did not expose the admin. The CMS has only been run on the developer's machine.

**Progress (2026-10-30): the CMS is LIVE at https://admin.nexxbuild.org** (section 12). Off-server backups to Backblaze B2 are prepared but need the B2 key. The public website is unchanged and still reads its content from the built-in fixtures.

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

## 10. What has been done on the server (2026-10-29), and what is still open

**Done and verified** (owner instruction: install PHP and MariaDB first). The website was checked before and after: `https://nexxbuild.org` answered 200 throughout and no Nginx, DNS, firewall or certificate setting was changed.
| Item | Result |
|---|---|
| Packages | 43 new packages from Ubuntu's own repositories (dry run first: 0 removals, no Apache). No third-party repository was added |
| PHP | **8.5.4**, not 8.3: Ubuntu 26.04 offers only 8.5. The CMS was developed on 8.3.36. The locked dependencies pass `composer check-platform-reqs` on 8.5, and **the full suite was run on PHP 8.5.4 on the server (isolated copy, one core, 1.5 GB cap): 1,131 of 1,133 pass.** The 2 failures are KMD installer symlink tests; the installer is switched off in headless mode (open item A below) |
| PHP-FPM | own pool `nexxbuild-cms` (user `nexxbuild-cms`, on demand, at most 6 workers, socket `/run/php/nexxbuild-cms.sock`), default pool disabled; `expose_php` off, 256 MB memory limit, 50 MB uploads, process-spawning functions disabled for the web pool |
| MariaDB | 11.8.6, listening on **127.0.0.1 only** (port 3306 confirmed closed from outside), anonymous users and the test database removed, 256 MB buffer pool, 60 connections, utf8mb4 |
| Database | `nexxbuild_cms` with its own user, rights on that one database only, random password stored only in `/srv/nexxbuild-cms/shared/db.credentials` (mode 600). Both local login paths work and a wrong password is refused. **Finding fixed:** the user first matched only the socket, so Laravel's `127.0.0.1` connection would have been refused; a `127.0.0.1` user was added |
| Composer | 2.x, installer signature checked |
| Backups (local) | `/usr/local/sbin/nexxbuild-cms-backup` runs nightly at 02:30 (systemd timer): database dump (integrity-tested) and uploaded files, kept 14 days, directory mode 700. Ran once for real: success. The dump is empty until the CMS is deployed |
| Memory | about 1.2 GiB in use, 6.7 GiB available; MariaDB about 127 MB; PHP-FPM workers start on demand |

**Not done, and why**
- **A. Two KMD installer tests still fail on Linux** (`InstallerTest` storage-symlink tests). Not reachable in NexxBuild; to be fixed or removed with the installer code later. The PHP 8.5 run also found and fixed three other things: tests that leaked headless mode through an environment variable, a Linux-only page-folder check (`config/inertia.php`), and an installer `rmdir` bug.
- **B. Off-server backups.** The job above keeps copies only on the VPS and logs a warning each night. Copying them elsewhere needs a destination and credentials that only the owner can provide (options in the owner message). Backups hold user accounts and must be **encrypted before they leave the server**.
- **C. Outgoing email.** Needs the SMTP login for `enquiries@nexxbuild.org`. Until then admin sign-in codes cannot be delivered.
- **D. First CMS release and the sign-in test.** Needs the app uploaded to `/srv/nexxbuild-cms/releases`, `.env` assembled from `db.credentials` plus the mail settings, `migrate`, `cms:provision`, and a test through a private tunnel (no Nginx block, no DNS). It also needs open item A.
- Nginx server blocks, the `admin.nexxbuild.org` DNS record and certificate, and the frontend cut-over are untouched, as planned.

### Update (2026-10-29, later): email and sign-in verified, B2 prepared

**Outgoing email: verified.** Hostinger SMTP `smtp.hostinger.com` port 465 (implicit TLS, `MAIL_SCHEME=smtps`), user `enquiries@nexxbuild.org`. Settings are in `/srv/nexxbuild-cms/shared/mail.env` (mode 600, owned by the CMS user; not in git, not in any document). A test message sent through Laravel's own mailer arrived in the mailbox (read back over IMAP). **The mailbox password was pasted into a chat: change it in Hostinger, then update that one file.**

**Sign-in, end to end on the server: 16 of 16 checks pass.** Run in an isolated copy with a throwaway SQLite database, listening on the server's loopback only (nothing public, the production database untouched), with real email:
- the portal without a session redirects to the login; the licensing module does not exist (404); the root redirects to the login;
- a wrong password is refused and sends no email;
- the right password leads to the code step but does not open the portal;
- the sign-in code arrives by email (6 digits);
- a wrong code is refused with an error message and leaves you signed out;
- the right code signs in, the dashboard and a CMS page open, a KMD module is still 404;
- a code that was already used cannot be used again.
Not run on the server: the login throttle (covered by the suite), two-factor/Google sign-in (off), password reset by email.

**Decision for the release `.env`: `QUEUE_CONNECTION=sync`.** With the database queue, sign-in emails wait for the once-a-minute cron worker, so a code could arrive up to a minute late. Synchronous sending delivers it inside the request.

**Backups to Backblaze B2: prepared, upload not yet tested against B2.**
- Installed: rclone 1.60.1 and age 1.2.1 (Ubuntu repositories).
- **Encryption:** backups are encrypted on the server with the public key `/etc/nexxbuild-cms/backup.age.pub` before upload. The private key was created, tested (encrypt then decrypt gave identical data), copied to the owner's machine as `C:\Users\Admin\Documents\NexxBuild-backup-decryption-key.txt`, and **erased from the server**. **The owner must move it to a password manager and keep a second copy: without it no backup can be restored, and anyone who has it can read the backups.**
- `/etc/nexxbuild-cms/offsite.sh` runs after each nightly backup: encrypt, upload with rclone, verify the size at B2, remove the local encrypted copy. With B2 unconfigured it prints a warning and the local backup still succeeds; once configured, any failure makes the nightly service fail. Tested against a stand-in for B2 (encrypt, upload, verify, clean up, and a wrong size is caught). Not yet run against B2.

**To finish B2 (owner, once, in the Backblaze console):**
1. Create a **private** bucket, for example `nexxbuild-cms-backups`. Leave server-side encryption on if offered.
2. Create an **Application Key restricted to that bucket only**, with capabilities **listFiles, readFiles, writeFiles** and **not deleteFiles**. (A key that cannot delete means a compromised server cannot erase the backups.) Note the keyID and the key; the key is shown once.
3. Add a lifecycle rule on the bucket to remove old versions, for example hide after 35 days and delete one day later, because the server's key cannot delete.
4. Give the keyID, key and bucket name to the server's `/etc/nexxbuild-cms/offsite.env` (root only, mode 600), as `B2_KEY_ID=`, `B2_APP_KEY=`, `B2_BUCKET=`. Then `systemctl start nexxbuild-cms-backup.service` and check the journal for "off-server copy verified".
5. **Test a restore once** (section 7): download a `.age` file, `age -d -i NexxBuild-backup-decryption-key.txt file.age > file`, `gunzip`, and import into a scratch database.

**Still needed before the first release:** B2 keys (item B above), a fresh mailbox password, and your go-ahead for the first CMS release (section 6, steps 2 to 5), which stays private (no Nginx block, no DNS) until you approve the admin address going live.

## 11. CMS release installed (2026-10-29): private until DNS

Owner instruction: "deploy it live". Everything that can be done without the DNS record is done and verified. The one thing that cannot: **`admin.nexxbuild.org` does not exist in DNS** (the zone is managed at Hostinger, name servers `*.dns-parking.com`), so no certificate can be issued, and a sign-in page is never served over plain HTTP.

| Item | State |
|---|---|
| Release | `20261029T212648Z`, built from commit `abeec6b` of this repository, in `/srv/nexxbuild-cms/releases`, switched atomically through `/srv/nexxbuild-cms/current`. The last 5 releases are kept; rollback is repointing `current` at the previous one and `systemctl reload php8.5-fpm` |
| Code | owned by root, read-only for the CMS user; only `storage` and `bootstrap/cache` are writable. Nginx can pass through the release folder and read `public/` only: checked that the web server user cannot read `.env` or `app/` |
| Settings | `/srv/nexxbuild-cms/shared/.env` (mode 600): production, debug off, headless, sessions and cache on files, synchronous sign-in email, secure cookies, database and mail settings from the private files. Contents not shown anywhere |
| Database | migrated (`nexxbuild_cms`); verified content imported: 6 services, 17 technologies, 12 FAQs, 6 navigation items; **4 projects imported held back** (no publication permission recorded), so the API returns none of them |
| First administrator | `enquiries@nexxbuild.org`. Its password is a random value **nobody knows** (a temporary one was used for the tests and destroyed). Set your own with "Forgot password" once the site is public |
| Scheduler | one cron line (`/etc/cron.d/nexxbuild-cms`, every minute). KMD's web-triggered scheduler is switched off in headless mode because the web pool cannot start processes |
| Nginx | a **loopback-only** site on `127.0.0.1:8082` (the real Nginx and PHP-FPM path, unreachable from outside, also the future address for the website's API reads). The **public** site `deploy/cms/nginx-admin.conf` is written and waiting: HTTPS only, `noindex`, no `/api` exposed, uploads served as inert downloads, rate-limited sign-in steps |
| Backups | nightly local backup running; B2 copy prepared (section 10), not active until the key is provided |

**Verified through the real stack (Nginx, PHP-FPM, production settings, real email):** the 16-step sign-in test passes 16 of 16 (wrong password refused and no email; code arrives; wrong code refused; right code signs in; dashboard and a CMS page open; a KMD module is 404; a used code cannot be reused). The login and portal respond, `/`.env is 403, `/artisan` is 404, the licensing and commerce modules are 404, the API serves the six services and answers 404 for a held-back project, and the app log has no errors.

**To make it public (needs one action from the owner):**
1. In Hostinger (hPanel, Domains, DNS zone for nexxbuild.org) add an **A record: name `admin`, value `168.231.112.55`**.
2. Run `/root/enable-admin.sh` on the server (the agent will do this). It refuses unless DNS points at the server, gets the certificate, installs the HTTPS site and reloads Nginx.
3. Open `https://admin.nexxbuild.org/forgot-password`, enter `enquiries@nexxbuild.org`, choose a password from the email link, then sign in with the emailed code.
4. HSTS is added after a clean trial period; not yet.

**Deliberately NOT done: the website still reads its fixtures.** Switching it to the CMS (`CONTENT_SOURCE=api`, `API_BASE_URL=http://127.0.0.1:8082`) would make the four projects disappear from `/work` and the homepage links, because their publication permission is not recorded and the CMS correctly holds them back. Do that only after the permissions are recorded in the admin (each project's edit screen), then switch the website and redeploy it. The website refresh link (`FRONTEND_REVALIDATE_*`) is also off until then.

## 12. Live at https://admin.nexxbuild.org (2026-10-30)

The owner added the DNS record (`admin` A `168.231.112.55`). It was confirmed at Hostinger's name servers, Google and Cloudflare, the server's resolver cache was flushed, and `deploy/cms/enable-admin.sh` ran: a Let's Encrypt certificate was issued (expires 2027-01-28, renewed automatically by certbot) and the HTTPS site was installed. The main website's certificate and site were not touched.

**A fault found and fixed on the public address only:** the rate-limited sign-in rule used `try_files` with a query string, which Nginx treats as a file name, so `/login` answered 404 publicly while it worked on the loopback site. It now uses `rewrite ^ /index.php last;` (`deploy/cms/nginx-admin.conf`).

**Verified from the internet:**
- `/login` and `/forgot-password` load; `/portal` redirects to the login; `http://` redirects to `https://`; the licensing and commerce modules are 404; `/api/*` is 404 (the API is not exposed publicly); `/.env` is 403; `/artisan` is 404.
- Headers: `X-Robots-Tag: noindex, nofollow, noarchive`, `X-Frame-Options: DENY`, `nosniff`, strict referrer policy. Cookies: session and CSRF are `secure`, the session is `httponly`, `samesite=lax`. HSTS is not set yet (after a clean trial period).
- **Password reset by email works end to end** over https (request, email with a link to the admin address, reset page, new password accepted).
- **Sign-in over https, 16 of 16:** wrong password refused with no email; right password leads to the code step; the emailed code arrives; a wrong code is refused; the right code signs in; dashboard and a CMS page open; a KMD module is 404; a used code cannot be reused.
- No errors in the application log.
The throwaway password used for these tests was replaced by another random value that nobody knows, so the administrator sets their own through "Forgot password".

**Still open:** the mailbox password (shared in a chat) should be changed; off-server backups need the B2 key (section 10); the four projects stay held back until each permission is recorded; the website keeps reading its fixtures until then; HSTS to be added after a trial period.

## 13. Media library import (2026-10-30)

The website's pictures, logos and icons were imported into the admin media library with `php artisan nexxbuild:import-media --source=<frontend/public>`: 150 files (work screenshots 9, technology logos 29, 3D icons 13, brand 7, interface icons 29, homepage pictures 62, social image 1). Technologies, services, projects, screenshots and site settings now point at library files, which the API returns as absolute URLs on `https://admin.nexxbuild.org/storage/media/...` (served as static files, cached 7 days, no `noindex`). The interface sprite, fonts and scripts stay in the website code. The website contains no video files. The import is re-runnable and `nexxbuild:import-content` keeps library paths.

**Fault found and fixed:** the deploy script reset every folder under `storage/app/public` to a mode Nginx could not enter, so new media folders answered 404. The public tree is now group-readable by Nginx with setgid folders (`deploy/cms/deploy-cms.sh`).

The website still reads its built-in content (`CONTENT_SOURCE=fixtures`). Switching it to the CMS (`CONTENT_SOURCE=api`) would hide the four held-back projects until each publication permission is recorded.
