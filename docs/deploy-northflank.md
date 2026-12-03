# Staging on Northflank

Staging runs the app in a Docker container on Northflank's free Developer Sandbox.
Pushing to the `staging` branch rebuilds and redeploys it automatically.
Production goes to Truehost and is not covered here.

## What's in the repo

| File | Job |
| --- | --- |
| `Dockerfile` | Builds the image: PHP 8.4 + FrankenPHP, Composer packages, Vite assets |
| `.dockerignore` | Keeps `.env`, `vendor`, `node_modules`, logs and local files out of the image |
| `docker/start.sh` | On every start: caches config/routes/views, runs migrations, seeds lookup data and the super admin, starts the server on port 8080 |
| `docker/php.ini` | Memory, upload size and OPcache settings |
| `bootstrap/app.php` | Trusts Northflank's proxy when `TRUSTED_PROXIES` is set, so URLs and cookies use https |

## One-time setup

### 1. Push the code to GitHub

```bash
# Create an empty private repo named gspn on GitHub first (no README)
git remote add origin https://github.com/Lycan-Xx/gspn.git
git push -u origin master

git switch -c staging
git push -u origin staging
git switch master
```

### 2. Connect GitHub to Northflank

Sign up at northflank.com, then in your account settings open **Git** and connect
GitHub. Give Northflank access to the `gspn` repository only.

### 3. Create the project

**Create project** → name `gspn` → pick a European region if offered (closest to
Nigeria and the UK).

### 4. Add the database

In the project: **Create new → Addon → PostgreSQL**. Name it `gspn-db`, choose the
latest version and the free size. Wait until it shows as running.

### 5. Create the secret group (environment variables)

**Create new → Secret group**, name `gspn-staging`, applied to all services in the project.

1. **Link the database:** under linked addons, link `gspn-db` and select the key that
   holds the full connection string (named like `POSTGRES_URI`). Give it the
   alias `DB_URL`.
2. **Add these variables** (generate the key locally with
   `php artisan key:generate --show`):

```dotenv
APP_NAME=GSPN
APP_ENV=staging
APP_KEY=base64:PASTE_FROM_KEY_GENERATE
APP_DEBUG=false
APP_URL=https://PASTE-THE-NORTHFLANK-URL-AFTER-STEP-6
APP_TIMEZONE=Africa/Lagos
TRUSTED_PROXIES=*

LOG_CHANNEL=stderr
LOG_LEVEL=info

DB_CONNECTION=pgsql
# DB_URL comes from the linked addon

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=local
GSPN_FILES_DISK=local

# Emails (sign-in codes, verification links) are written to the logs until Resend is ready
MAIL_MAILER=log
MAIL_FROM_ADDRESS=hello@example.com
MAIL_FROM_NAME=GSPN
GSPN_ADMIN_INBOX=msbello514@gmail.com
GSPN_PRIVACY_EMAIL=msbello514@gmail.com
GSPN_DATA_CONTROLLER="Global Scholars & Professionals Network"

GSPN_SUPER_ADMIN_NAME="Mohammad Bello"
GSPN_SUPER_ADMIN_EMAIL=msbello514@gmail.com
GSPN_SUPER_ADMIN_PASSWORD=CHOOSE_A_STRONG_PASSWORD
GSPN_POLICY_VERSION=2026-12-01
```

To use Neon instead of the Northflank addon, skip step 4 and set `DB_URL` to the
Neon pooled connection string (with `?sslmode=require`).

### 6. Create the service

**Create new → Service → Combined service** (builds and deploys in one):

| Setting | Value |
| --- | --- |
| Name | `gspn-web` |
| Repository | `Lycan-Xx/gspn` |
| Branch | `staging` |
| Build type | Dockerfile, path `/Dockerfile`, context `/` |
| Build arguments | `INSTALL_DEV=true` (lets the demo-data seeder use Faker) |
| Port | `8080`, HTTP, **public** |
| Resources | the free plan |
| Health check | HTTP, path `/up`, port `8080` |

Create it. The first build takes several minutes (Composer, npm and the PHP extensions).

### 7. Finish the first deploy

1. Copy the service's public URL (ends in `code.run`), put it in `APP_URL` in the
   secret group, and restart the service.
2. Open the service **Logs**. You should see the migrations run and the super admin created.
3. Visit the URL. Sign in at `/admin` with the super admin email and password.
   The one-time sign-in code is in the **Logs** (search for "code"), because mail goes
   to the log for now.
4. Optional demo data: open the service **Shell** and run
   `php artisan db:seed --class=DemoMemberSeeder --force` (once; it adds 60 sample members).

## Everyday use

```bash
# work on master as usual, then:
git switch staging
git merge master
git push
git switch master
```

Northflank rebuilds and redeploys on every push to `staging`. Migrations run on start.

## Good to know

- **Files don't persist.** The container disk resets on every deploy, so uploaded
  profile photos disappear until photos move to Cloudflare R2 (`GSPN_FILES_DISK=r2`).
  The database is unaffected.
- **Email.** When Resend is ready, set `MAIL_MAILER=resend`, `RESEND_API_KEY` and a
  verified `MAIL_FROM_ADDRESS`.
- **Speed.** The free plan is small, so the admin panel is slower than on your laptop.
- **Not for production.** Northflank's free tier is for testing only.
