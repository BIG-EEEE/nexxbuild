# KMD Agency — Deployment Guide

This is the source-of-truth deployment procedure for KMD Agency. It describes what the application actually requires and does — not an idealized setup. Where the installer (`/install`) handles a step for you, this guide says so rather than duplicating instructions you'll never need to follow by hand.

## 1. Server requirements

- PHP 8.3+, with these extensions: `pdo`, `mbstring`, `openssl`, `tokenizer`, `ctype`, `json`, `bcmath`, `fileinfo`.
- A database: MySQL, or SQLite for small/single-server deployments. (Postgres has driver support in the underlying framework but is not part of KMD Agency's tested configuration.)
- Composer 2.x and Node.js 20+ are needed to build the release package (see §2) — not on the production server itself unless you're building in place.
- A web server (Nginx or Apache) able to point its document root at `public/`, with PHP-FPM or equivalent.
- A way to run a recurring scheduled task (cron) and, ideally, a persistent queue worker process (see §11).

The installer's own **Server Requirements** step re-checks the PHP version, every required extension, an available database driver, and that `storage/`, `bootstrap/cache/`, and `.env` are writable — it will tell you exactly what's missing rather than failing silently. Don't hand-verify this list before running the installer; let it tell you.

## 2. Getting the application onto the server

Deploy the contents of a built release package (see `scripts/build-release.ps1` / `RELEASE.md`), or clone the repository and build it in place:

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
```

The document root must point at `public/`, never at the repository root — everything else should be outside the web-servable path if your hosting allows it.

**Extracting the release zip through a web-based File Manager can silently fail.** Confirmed on real shared hosting (Hostinger): the same zip extracted perfectly via SSH's `unzip`, but the panel's own File Manager extractor produced an empty result with broken directory permissions — no error shown, just a 500 once you tried to install. This package is large (~7,400 files, since production dependencies ship pre-installed so you never need Composer on the server) and some browser-based extractors don't handle an archive this size, or its empty required directories (`bootstrap/cache`, `storage/framework/*`), reliably. If you have SSH, extract with `unzip kmd-agency-1.0.0.zip` directly rather than your host's panel — it's the more reliable path. If you don't have SSH, see the troubleshooting entry below for how to tell whether this happened to you.

## 3. Environment configuration

Copy `.env.example` to `.env`. Most of `.env` — database, mail, app URL, app key — is written for you by the installer's own **Database** and **Application** steps; you do not need to hand-edit `.env` for a normal install. `APP_KEY` is generated automatically during installation.

`LICENSE_PLATFORM_URL` ships pre-set to the real KMD-Platform instance — leave it as-is unless you're running your own separate licensing authority, in which case override it (and optionally `LICENSE_PRODUCT_SLUG`/`LICENSE_TIMEOUT`) before installing. This can't be left unset: the installer's own **License** step requires a real, KMD-Platform-confirmed activation to complete setup at all — see §8 and §16.

## 4. Database creation

Create an empty database and a user with full privileges on it before running the installer (the installer configures and migrates it, but does not create the database/user itself on most hosts — check whether your host's control panel needs this as a separate step). SQLite needs no separate creation step; the installer will create the file.

## 5. Storage setup

After deploying files, ensure the web server user can write to `storage/` and `bootstrap/cache/` (this is exactly what the installer's requirements check verifies). Then run:

```bash
php artisan storage:link
```

This creates the `public/storage` symlink that serves uploaded media (blog images, avatars, etc.) — required once, not repeated on every deploy. It's not automated by the installer because it needs filesystem symlink support, which some shared-hosting environments restrict; if your host doesn't support symlinks, consult their documentation for serving `storage/app/public` directly instead.

## 6. Web server document root

Point your vhost/site config at `public/` as the document root. A standard Laravel Nginx or Apache config works unmodified — KMD Agency introduces no custom routing requirements at the web-server level.

**If your host doesn't let you set a per-subdomain document root** (common on shared hosting — the panel gives you one folder, e.g. `public_html`, with no way to point it at a subfolder), the package ships a root-level `.htaccess` that handles this for you: it rewrites every request into `public/`, so the application works correctly even though the document root is really the repository root. This only does anything on Apache with `mod_rewrite`; it's inert (and harmless) when the document root is already correctly set to `public/`, which is still the preferred setup whenever your host supports it. Confirmed against a real Hostinger shared-hosting deployment where this was the only way to get the installer reachable at all.

## 7. HTTPS

Use a real TLS certificate in production (Let's Encrypt via your host, or your own certificate). The **Readiness** checklist (Platform → Readiness, reachable after your first login) explicitly checks `APP_URL` uses `https://` when `APP_ENV=production`, and flags it if not — this is not optional for a real deployment, since sessions, payment callbacks, and the licensing API all assume a trustworthy origin.

## 8. Run the installer

Visit `https://your-domain/install`. It walks through: server requirements → database configuration (with a live connection test) → application configuration (name, URL, timezone) → **license activation** → Super Admin creation. Once complete, `/install` locks itself — visiting it again redirects to the real application, and there is no way to re-run it short of clearing the `installation_states` table directly in the database.

**License activation cannot be skipped.** A valid license, confirmed by a real check against KMD-Platform, is required before the installer will let you create the Super Admin account — and the same check keeps running for the lifetime of the deployment, not just at install time. If the license later expires, is revoked, or KMD-Platform reports it invalid, the entire application (public site and portal alike) shows a maintenance page to everyone except a signed-in Super Admin, who's sent straight to **Platform → License** to fix it. A temporary network issue reaching KMD-Platform is tolerated for `LICENSE_STALE_AFTER_DAYS` (7 by default) before the same lockout applies — see §16.

## 9. First Super Admin creation

Created as the installer's final step, from the name/email/password *you* enter there — never a placeholder or shared account. This becomes your first login.

## 10. Readiness checklist

After logging in, go to **Platform → Readiness**. It reports real, live state for 9 checks: installed, active Super Admin, debug mode, HTTPS, outgoing email, a payment provider, site branding, the scheduler, and license activation. Nothing on this page is hardcoded — every check queries the actual current state. Warnings here are your real to-do list for going live; see `docs/QUICK-START.md` for the recommended order to work through them.

## 11. Queue worker

`QUEUE_CONNECTION=database` by default — emails and background notification dispatch go through the queue. Run a persistent worker under a process manager (systemd, Supervisor, or your host's equivalent):

```bash
php artisan queue:work --tries=3
```

Without a running worker, queued jobs (order confirmation emails, staff/client notifications) accumulate in the `jobs` table and are never delivered. This is easy to miss on a first deploy — the application will otherwise appear to work normally.

## 12. Scheduler / cron

Add one cron entry, pointed at the application root:

```
* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
```

This drives two scheduled commands already registered in `routes/console.php`: `status:heartbeat` (every 5 minutes — the only evidence the public Status page has that the scheduler itself is alive) and `license:validate` (every `LICENSE_VALIDATION_INTERVAL_HOURS`, default 12, only meaningful once a license is activated). Without this cron entry, the Status page's "Scheduled Tasks" service will correctly report itself as degraded after 15 minutes — that's the system honestly telling you cron isn't running, not a bug.

## 13. Email configuration

Configure SMTP from **Communications → Email settings** (not `.env` — this is a database-backed setting so it can be changed without a deploy). Use the **Send test email** action there to confirm delivery before relying on it. The Readiness checklist's "Outgoing email" check reflects this same configuration.

## 14. Paystack configuration

**Commerce → Payment settings → Paystack.** Enter your public and secret keys, and configure the webhook URL shown on that page in your Paystack dashboard. Only one payment provider can be the active one at checkout at a time (enabling Paystack automatically disables Stripe, and vice versa).

## 15. Stripe configuration

Same page, Stripe tab. Same webhook-URL requirement, same single-active-provider rule.

## 16. Licensing activation

The initial activation happens as a required installer step (§8) — this section is for managing it afterward: moving a license to a new domain, reactivating after a renewal, or troubleshooting.

Go to **Platform → License** and enter the license key issued at purchase. The page always distinguishes "this license is invalid" from "could not reach the licensing server" — a temporary network issue never immediately turns a valid, already-activated license invalid; it's shown as unreachable, with the last known-good state preserved, for up to `LICENSE_STALE_AFTER_DAYS` days (7 by default, `config/licensing.php`) before enforcement treats it the same as no license at all.

**This is enforced for the entire lifetime of the deployment, not just at install time.** Every request — public site and portal alike — is checked against the current license state. If it's invalid, expired, revoked, or has been unreachable past the grace period, every visitor sees a maintenance page except a signed-in Super Admin, who's redirected straight to this License page to fix it. There's no way to use the application at all with no active license; this can't be disabled from the admin UI.

If you're running your own separate KMD-Platform instance rather than the shared one this package ships pointed at, set `LICENSE_PLATFORM_URL` in `.env` to its API base URL before installing.

## 17. Coming Soon

**Settings → Coming soon.** When enabled, unauthenticated visitors to the public site see a Coming Soon page instead of the real one; the portal, `/install`, `/status`, webhooks, and a signed-in Super Admin browsing the public site are all unaffected. Useful while you're still configuring the platform before a public launch. Turn it off when you're ready.

## 18. Status page

Public at `/status` once **Settings → Status page** is enabled — shows real, observed uptime history for application, database, storage, cache, queue, scheduler, email, and whichever payment provider is active. There is no seeded or fabricated history; a freshly installed site shows "not enough data yet" until the scheduler (§12) has actually been running.

## 19. Backup recommendations

See `docs/BACKUP-AND-UPDATES.md` for the full procedure. In short: back up the database and `storage/app` (uploaded media and private project files) on a schedule appropriate to how much content changes — `.env` and the application code itself are reproducible from your deployment process and version control, so they don't need the same backup cadence as user-generated data.

## 20. Updating the application

See `docs/BACKUP-AND-UPDATES.md`. In short: back up first, deploy the new code, run `composer install --no-dev`, `npm run build` (if the release includes frontend changes), `php artisan migrate --force`, then `php artisan config:cache` and restart the queue worker. The installer's lock means none of this ever re-triggers `/install`.

## 21. Troubleshooting common deployment issues

- **500 error immediately after deploy, no readable message**: `APP_DEBUG` is almost certainly `false` (correct for production) and the real error is in `storage/logs/laravel.log` — check there first. Common causes: `APP_KEY` not generated, `storage/`/`bootstrap/cache` not writable, or a missing PHP extension the requirements check would have caught pre-install.
- **`/install` redirects to the homepage instead of showing the installer**: the application already considers itself installed. This is correct behavior once setup is complete — if you genuinely need to reinstall (e.g. a fresh staging copy of a production database), clear the `installation_states` table.
- **Uploaded images 404**: `php artisan storage:link` wasn't run, or your host doesn't support symlinks (see §5).
- **Emails never arrive but "Send test email" reports success**: check the queue worker (§11) is actually running — a successful "send" just means the job was queued, not delivered, unless `QUEUE_CONNECTION=sync`.
- **Status page shows the scheduler as degraded**: the cron entry (§12) isn't running, or hasn't run in the last 15 minutes.
- **License shows "could not reach the licensing server"**: check `LICENSE_PLATFORM_URL` is set and that outbound HTTPS from your server to that host isn't blocked by a firewall.
- **The installer won't get past the License step**: a real, active license key is required — this can't be bypassed. If activation reports success but the next step still refuses you, KMD-Platform reached the server but returned something other than a confirmed-valid status; the error message shown is exactly what it said.
- **The whole site suddenly shows a maintenance page that wasn't there before**: the license is no longer valid — expired, revoked, or unreachable past the grace period (§16). Sign in as a Super Admin (still reachable even in this state) and check **Platform → License**.
- **500 error right after extracting the zip, and the folder looks emptier than expected**: your extraction likely failed partway (see §2) — a web-based File Manager extractor is the usual cause, not the zip itself. Check: does `vendor/autoload.php` exist? Does `public/index.php` exist? If either is missing, or a folder shows as inaccessible/permission-denied even to you, the extraction is broken, not the application. Delete the partial result and re-extract — via SSH's `unzip` if you have any way to get it, since that's confirmed reliable; otherwise try your host's extractor again, or ask their support to extract it for you from the command line.
- **Paystack/Stripe checkout fails silently**: confirm the webhook URL is registered on the provider's own dashboard, and that only one provider is marked active in Payment settings.
- **A blank directory listing, a generic host 403, or every URL 404ing** on a shared host: your document root is very likely still pointed at the repository root instead of `public/`, with no panel option to change it. The root-level `.htaccess` (see §6) should already handle this automatically — if it's still happening, confirm `mod_rewrite` is enabled and that the `.htaccess` file actually made it into the deployed folder (some FTP clients hide dotfiles by default and silently skip them on upload).
