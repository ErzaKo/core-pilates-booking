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
