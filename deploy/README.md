# Deployment (Hostinger VPS, self-hosted Next.js)

All NexxBuild deployments go to the one VPS recorded in `docs/M2-VPS-READINESS.md`. Nothing here
contains a secret: keys, passwords and the production env file live only on the server and on the
operator's machine.

```
nexxbuild.org --> Nginx (80/443, TLS) --> 127.0.0.1:3000 Next.js (systemd: nexxbuild-web)
```

## Layout on the server
```
/srv/nexxbuild/
  releases/<UTC timestamp>/   one built release each (kept: last 5)
  current -> releases/<ts>    atomic symlink, what systemd runs
/etc/nexxbuild/web.env        runtime configuration (root:nexxbuild, mode 640), never in git
```
Service user `nexxbuild` (no shell, no sudo). Next.js listens on 127.0.0.1 only.

## First-time setup (once per server)
Run from your machine, with the deploy key authorised for root on the server:

```bash
ssh -i ~/.ssh/nexxbuild_deploy root@<server> 'bash -s' < deploy/scripts/bootstrap-server.sh
```
It is idempotent. It installs Node (official tarball, SHA-256 verified), Nginx and Certbot,
creates the service user and directories, enables the firewall (22, 80, 443 only) and writes the
Nginx and systemd units from `deploy/`. TLS is issued by `deploy/scripts/enable-tls.sh` after DNS
points at the server.

## Every deployment
```bash
deploy/scripts/deploy.sh            # deploys the current git HEAD (must be committed)
```
It uploads `git archive HEAD:frontend`, builds on the server into a new release directory, runs the
health check against the new build on a private port, swaps `current`, restarts the service, checks
`/api/health` through Nginx and keeps the previous release for rollback:

```bash
deploy/scripts/rollback.sh          # points `current` at the previous release and restarts
```
Environment overrides: `DEPLOY_HOST` (default in `deploy.config`), `DEPLOY_KEY`.

## What is NOT automated on purpose
- DNS (set at the registrar/DNS host by the domain owner).
- Secrets: edit `/etc/nexxbuild/web.env` on the server.
- Staging: not provisioned (decision D-04). When added, use a separate hostname, `APP_ENV=staging`
  and HTTP auth.
