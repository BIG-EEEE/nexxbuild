# Backup, Update & Rollback Procedure

## What actually needs backing up

| What | Why | How often |
|---|---|---|
| The database | Every client, project, order, post, and setting lives here. | Daily, minimum — more often if order volume is meaningful. |
| `storage/app` | Uploaded media (blog images, avatars, logos) and private project files (client deliverables, contracts). Not reproducible from anywhere else. | Same cadence as the database. |
| `.env` | Your specific configuration (DB credentials, app key, license key reference). Not committed to version control, not part of any deploy. | Whenever it changes — keep it somewhere safe and separate from the code backup. |

**Not needed in the same backup**: the application code itself (reproducible from your deployment package/version control), `node_modules`, `vendor`, `storage/framework/*` (cache/session/view compilation — all disposable, regenerated automatically), `storage/logs` (useful for debugging, not for recovery).

`APP_KEY` deserves a specific callout: it encrypts session data and any database column using Laravel's `encrypted` cast (SMTP/payment-provider secret keys, among others). Losing it without a backup makes that encrypted data permanently unreadable — back up `.env` accordingly.

## Database backup

MySQL:
```bash
mysqldump -u <user> -p <database> > backup-$(date +%Y%m%d).sql
```

SQLite: copy the database file directly (check `DB_DATABASE` in `.env` for its path — typically `database/database.sqlite`).

## Application update procedure

1. **Back up first** — database and `storage/app`, per the table above. Every step after this assumes you can get back to a known-good state.
2. Put the site in maintenance mode if your host supports it, or schedule the update for low traffic.
3. Deploy the new application code (replace the code directory; never overwrite `.env`, `storage/`, or a running database with files from the release package — those are environment-specific).
4. Install dependencies for the new code:
   ```bash
   composer install --no-dev --optimize-autoloader
   ```
5. Rebuild frontend assets if the update includes any (check the release notes/changelog):
   ```bash
   npm ci && npm run build
   ```
6. Run any new migrations:
   ```bash
   php artisan migrate --force
   ```
   The installer's own lock (`installation_states`) means this never re-triggers `/install` — `migrate` on an already-installed application just applies whatever new migrations shipped since your last update, the same as any Laravel app.
7. Clear and rebuild the config cache so new `.env`/config values actually take effect:
   ```bash
   php artisan config:clear
   php artisan config:cache
   ```
8. Restart the queue worker process (it holds the old code in memory until restarted):
   ```bash
   php artisan queue:restart
   ```
9. Confirm the scheduler (cron) is still pointed at the correct application path if the deploy path changed.
10. Verify: log in, check **Platform → System Health**, check **Platform → Readiness** still shows the state you expect.

## What NOT to do

- **Never run `migrate:fresh` or `migrate:reset` against a production database.** These drop tables. `migrate` alone is additive and safe to run repeatedly — that's the only migration command that belongs in an update procedure.
- **Never delete or regenerate `APP_KEY` on an existing installation** without first confirming you have a way to recover encrypted data, or you're intentionally accepting that loss.
- **Never skip the backup step** because "it's just a small update" — the update procedure above is safe precisely because a backup exists to fall back on if something goes wrong.

## Rollback

If an update goes wrong: restore the previous application code, restore the database backup taken in step 1, restore `storage/app` if anything in the update touched uploaded files, then repeat steps 4, 7, and 8 above (dependencies, config cache, queue restart) against the restored code. Because step 1's backup was taken *before* any new migrations ran, restoring it puts the database back to a schema the old code actually understands.

## Self-updating

KMD Agency does not currently self-update. KMD-Platform (the licensing authority) has its own release/update-manifest system for other products, but integrating KMD Agency against it was explicitly deferred during the M15 licensing milestone and remains out of scope for this release — see the changelog's "Deferred" section. Updates today are the manual procedure above.
