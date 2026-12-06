# Deployment (Railway)

The live site runs on [Railway](https://railway.com) in the studio owner's own account.
The developer is invited to the project as a member; the code stays in this GitHub repo.

```
GitHub (this repo) ──merge to main──▶ GitHub Actions: tests ──pass──▶ railway up ──▶ Railway "app" service
                                                                                      │
                                                                                      └──▶ Railway "MySQL" service
```

## How it works

- **Pull request** → GitHub Actions runs the code style check and the full test suite.
- **Merge into `main`** → the same checks run, and only if they pass the app is deployed
  with `railway up` ([`.github/workflows/ci.yml`](../.github/workflows/ci.yml)).
- The production image is built from the [`Dockerfile`](../Dockerfile) (PHP 8.5 + Nginx).
  On every start it runs the database migrations and caches config, routes and views.
- In production, commands that wipe the database (`migrate:fresh`, `db:wipe`, …) are blocked.

## One-time setup

### 1. Railway project

In the **Core Pilates** project:

1. **+ Create → Database → MySQL.** Keep the service name `MySQL`.
2. **+ Create → Empty Service**, named **`app`**.
3. In the `app` service → **Variables** → *Raw Editor*, paste the block below and fill in `APP_KEY`:

```env
APP_KEY=base64:...            # docker compose exec laravel.test php artisan key:generate --show
APP_ENV=production
APP_DEBUG=false
APP_URL=https://corepilates.up.railway.app   # the exact public domain (see note below)
PORT=8080

DB_CONNECTION=mysql
DB_HOST=${{MySQL.MYSQLHOST}}
DB_PORT=${{MySQL.MYSQLPORT}}
DB_DATABASE=${{MySQL.MYSQLDATABASE}}
DB_USERNAME=${{MySQL.MYSQLUSER}}
DB_PASSWORD=${{MySQL.MYSQLPASSWORD}}

LOG_CHANNEL=stderr
SESSION_SECURE_COOKIE=true
```

4. `app` → **Settings → Networking → Generate Domain**, port **8080**.
5. `app` → **Settings → Deploy → Healthcheck Path**: `/up`.

Language (`sq`), timezone (`Europe/Belgrade`) and the studio's contact details are built-in defaults,
so they don't need variables.

> **`APP_URL` must be the exact public domain.** In production the app only answers to that
> domain (plus Railway's health checker), so if the domain is renamed or a custom domain is
> added, update `APP_URL` too, or visitors get "400 Bad Request".

### 2. Deploy token

1. Railway → project **Settings → Tokens** → create a token for the **production** environment.
2. GitHub → this repo → **Settings → Secrets and variables → Actions → New repository secret**:
   name `RAILWAY_TOKEN`, value: the token.

### 3. First deploy and data

Merge a PR into `main` (or GitHub → **Actions → Tests & deploy → Run workflow**). Then, with the
[Railway CLI](https://docs.railway.com/guides/cli) on your computer:

```bash
railway login
railway link                      # choose the studio's workspace → Core Pilates → production
railway ssh --service app

# inside the server:
php artisan db:seed --force       # the studio's schedule, instructors and packages
php artisan admin:create          # once per admin; asks for name, email and password
```

`admin:create` with an existing email resets that admin's password.

## Day to day

- Ship a change: branch → PR (tests run) → merge → deployed automatically.
- Logs: Railway → `app` → **Deployments → View logs**.
- Redeploy without changes: GitHub → **Actions → Tests & deploy → Run workflow**.

## Backups

Railway's Hobby plan can't make database backups, and the database must stay
private (turning on MySQL "Public Access" makes Railway drop support for it).
So the app backs itself up:

- Every night, GitHub Actions (`.github/workflows/backup.yml`) downloads all
  studio data from `/backup` using a secret token, encrypts it with a
  passphrase (AES-256, gpg) and keeps it for **30 days** under
  **Actions → Nightly backup → (a run) → Artifacts**.
- `/backup` returns 404 unless the request has the right token.
- Sessions, cache and queues are not included; everything else is: clients,
  bookings, memberships, admins (password hashes), schedule and prices.

### Setup (once)

1. Make two long random values (run twice, keep both in a password manager):
   ```
   php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
   ```
2. Railway → `app` → **Variables** → add `BACKUP_TOKEN` = the first value.
3. GitHub → **Settings → Secrets and variables → Actions** (where
   `RAILWAY_TOKEN` is) → add secrets `BACKUP_TOKEN` (same first value) and
   `BACKUP_PASSPHRASE` (the second one).
4. GitHub → **Actions → Nightly backup → Run workflow**. It must go green, and
   the run must show a `core-pilates-YYYY-MM-DD.json.gpg` artifact.

Without `BACKUP_PASSPHRASE` the backups **cannot be opened**: never lose it.

### Restore

This replaces **all** current data with the backup.

1. Download the artifact (a .zip) from the run you want and unzip it.
2. Decrypt it (Git Bash; asks for `BACKUP_PASSPHRASE`):
   ```
   gpg -o backup.json -d core-pilates-YYYY-MM-DD.json.gpg
   ```
3. Send it into the live app (PowerShell, from the project folder):
   ```
   Get-Content backup.json -Raw | railway.cmd ssh --service app -- php artisan backup:restore - --force
   ```
   It prints the rows restored per table and `Backup restored.`
4. Delete `backup.json` and the .zip: they contain clients' personal data.

Locally (Sail) the same file restores with
`./vendor/bin/sail artisan backup:restore backup.json`.
