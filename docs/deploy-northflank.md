# Staging on Northflank

Staging runs the app in a Docker container on Northflank's free Developer Sandbox, with
the database on Neon's free plan. Pushing to the `staging` branch rebuilds and redeploys
it automatically. Production goes to Truehost and is not covered here.

- **Live address:** https://p01--gspn-web--5nvgpmvf4q92.code.run (admin at `/admin`)
- **Northflank:** team `lycan-xx's team` on the **Developer Sandbox** (free) plan, project
  `gspn` (Europe West, London), service `gspn-web`, secret group `gspn-staging`
- **Neon:** project `gspn-staging` (AWS Europe West 2, London), database `neondb`

## Cost

Both parts are free.

| Part | Plan | Price |
| --- | --- | --- |
| App service | `nf-compute-10` (0.1 shared vCPU, 256 MB), the only size free projects allow | $0 |
| Builds | `nf-compute-400-16` build machine | $0 (no price shown on the free plan) |
| Database | Neon free plan | $0 |

The Sandbox gives up to $20/month of resources on Northflank Cloud across 2 services,
2 jobs and 1 database, always on with no sleeping. Autoscaling is not available.

History: staging first ran on 3–4 December in a project created on Pay as you go
(`nf-compute-20`, $5.40/month), which cost $0.19. Northflank refuses the switch to the
Sandbox while a paid project exists, so that project was deleted and staging rebuilt in a
new free project. A Northflank PostgreSQL addon was never used (smallest workable plan
$5.40/month, default $18.90/month).

**Watch the memory.** 256 MB is tight for Laravel and Filament. If the container restarts
with `OOMKilled` in **Events**, the options are tuning PHP or paying for `nf-compute-20`.

## What's in the repo

| File | Job |
| --- | --- |
| `Dockerfile` | Builds the image: PHP 8.4 + FrankenPHP, Composer packages, Vite assets |
| `.dockerignore` | Keeps `.env`, `vendor`, `node_modules`, logs and local files out of the image |
| `docker/start.sh` | On every start: caches config/routes/views, runs migrations, seeds lookup data and the super admin, starts the server on port 8080 |
| `docker/php.ini` | Memory, upload size and OPcache settings |
| `bootstrap/app.php` | Trusts Northflank's proxy when `TRUSTED_PROXIES` is set, so URLs and cookies use https |

## One-time setup (as done on 3–4 December 2026)

### 1. Push the code to GitHub

The repository is `lycan-xx/gspn` with branches `master` and `staging`.

```bash
git switch -c staging
git push -u origin staging
git switch master
```

### 2. Connect GitHub to Northflank

Sign up on the free **Developer Sandbox** plan. In the team settings, **Git integrations**,
connect GitHub. Create a project (`gspn`, Europe West) while on the Sandbox, so it is a free project.

Northflank's onboarding may commit its own Dockerfile to `master`. Keep the repository's
Dockerfile instead (it uses the `docker/` folder).

### 3. Create the Neon database

At console.neon.tech: **New project**, name `gspn-staging`, newest Postgres version,
region **AWS Europe West 2 (London)**, free plan, Neon Auth off.

Under **Connect**, turn **connection pooling off** and copy the **direct** connection
string (the host has no `-pooler`), ending in `?sslmode=require`.

**Do not use the pooled (`-pooler`) host.** Migrations failed on every start through it
with `SQLSTATE[25P02] current transaction is aborted` on the first migration (creating
`users`), and the container restarted in a loop. The direct host works.

### 4. Create the secret group (environment variables)

In the `gspn` project: **Create new → Secret group**.

- **Name:** `gspn-staging`, type **Secret values**
- **Scope:** **Runtime** (the build doesn't need these values, so secrets stay out of it)
- **Linked addons:** none. **Restrictions:** off, so every service in the project reads it.

Switch the variable editor to **Env** and paste the block below. Generate the key locally
with `php artisan key:generate --show`.

```dotenv
APP_NAME="Global Scholars & Professionals Network"
APP_ENV=staging
APP_KEY=base64:PASTE_FROM_KEY_GENERATE
APP_DEBUG=false
APP_URL=https://p01--gspn-web--5nvgpmvf4q92.code.run
APP_TIMEZONE=Africa/Lagos
TRUSTED_PROXIES=*
LOG_CHANNEL=stderr
# debug, not info: the log mailer writes emails (and sign-in codes) at debug level
LOG_LEVEL=debug
DB_CONNECTION=pgsql
DB_URL=PASTE_NEON_DIRECT_CONNECTION_STRING
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=local
GSPN_FILES_DISK=local
MAIL_MAILER=log
MAIL_FROM_ADDRESS=hello@example.com
MAIL_FROM_NAME="Global Scholars & Professionals Network"
GSPN_ADMIN_INBOX=msbello514@gmail.com
GSPN_PRIVACY_EMAIL=msbello514@gmail.com
GSPN_DATA_CONTROLLER="Global Scholars & Professionals Network"
GSPN_SUPER_ADMIN_NAME="Mohammad Bello"
GSPN_SUPER_ADMIN_EMAIL=msbello514@gmail.com
GSPN_SUPER_ADMIN_PASSWORD=CHOOSE_A_STRONG_PASSWORD
GSPN_POLICY_VERSION=2026-12-01
GSPN_REQUIRE_EMAIL_VERIFICATION=false
```

`GSPN_REQUIRE_EMAIL_VERIFICATION=false` lets members sign up and sign in without confirming their
email, and lets admins into `/admin` without the email one-time code. Keep it off while testing
(mail goes to the log here anyway) and set it to `true` after the production launch.

On a fresh setup, `APP_URL` is only known after the service exists (step 5): set it then.

### 5. Create the service

**Create new → Service → Combined** (builds and deploys in one):

| Setting | Value |
| --- | --- |
| Name | `gspn-web` |
| Repository / branch | `lycan-xx/gspn`, `staging` |
| Build type | Dockerfile, context `/`, location `/Dockerfile`, source **Repository** (click **Verify**) |
| Continuous integration | on |
| Compute plan | `nf-compute-10` (fixed on free projects) |
| Build resources | default |
| Port | `8080`, HTTP, **publicly exposed** |
| Runtime variables | none (they come from `gspn-staging`) |
| Build arguments | `INSTALL_DEV=true` (lets the demo-data seeder use Faker) |
| Docker runtime mode | Default configuration |
| Health check | **Readiness**, HTTP, path `/up`, port `8080`, initial delay 60 s, interval 10 s, failure threshold 12 |

Use a readiness check, not liveness: start-up (caching, migrations, seeding) can take a
minute or more on 0.1 vCPU, and a liveness check could kill it half way. The first build takes
about 2–3 minutes.

### 6. Finish the first deploy

1. Copy the service's public URL (ends in `code.run`) into `APP_URL` and restart.
2. Open **Logs** and search for `Seeding`: the LGA, sector, contribution type and super
   admin seeders should show `DONE`.
3. Sign in at `/admin` with the super admin email and password. The 6-digit code is
   emailed to the log: open **Logs** and search for the email (for example `Subject`).
4. Optional demo data: open the service **Shell** and run
   `php artisan db:seed --class=DemoMemberSeeder --force` (once; it adds 60 sample members).

## Outreach (Resend) activation

Contacts, Campaigns and the webhook are built and work in setup mode with no Resend key
(compose, CSV import, test sends through `MAIL_MAILER=log`; Send/Schedule disabled). To
switch real outreach on:

1. In Resend, verify the sending domain and create a **Full access** API key (Contacts,
   Segments and Broadcasts need it).
2. From the Northflank service **Shell**, run `php artisan newsletter:setup` and copy the
   three segment IDs (`Invitees`, `Members`, `Filtered`) into the secret group as
   `RESEND_SEGMENT_INVITEES`, `RESEND_SEGMENT_MEMBERS`, `RESEND_SEGMENT_FILTERED`.
3. Add to the secret group:
   ```dotenv
   MAIL_MAILER=resend
   RESEND_API_KEY=re_...
   MAIL_FROM_ADDRESS=hello@YOUR_DOMAIN
   MAIL_FROM_NAME="Global Scholars & Professionals Network"
   RESEND_ROUTES=false
   RESEND_WEBHOOK_SECRET=whsec_...
   ```
4. In Resend → Webhooks add `https://<APP_URL>/webhooks/resend` for the contact, email and
   suppression events (`contact.updated`, `email.bounced`, `email.complained`,
   `suppression.added`), then put its signing secret in `RESEND_WEBHOOK_SECRET`.
5. Redeploy/restart. `LOG_LEVEL` can go back to `info` once `MAIL_MAILER` is `resend`.

Resend Free limits: 3 segments (we use Invitees, Members and one shared Filtered segment),
1 webhook endpoint, 1,000 contacts, and 3,000 transactional emails/month. Staging has
`QUEUE_CONNECTION=sync` and no cron, so the nightly `newsletter:reconcile` fallback only runs
where the scheduler is configured (Truehost cron: `* * * * * php artisan schedule:run`).

## Everyday use

```bash
# work on master as usual, then:
git push origin master:staging
```

Northflank rebuilds and redeploys on every push to `staging`. Migrations run on start, along
with the idempotent `newsletter:backfill` command that opts current members in to the
newsletter, creates missing contact rows and syncs new contacts to Resend.

## Good to know

- **Files don't persist.** The container disk resets on every deploy, so uploaded
  profile photos disappear until photos move to Cloudflare R2 (`GSPN_FILES_DISK=r2`).
  The database is unaffected.
- **Email.** When Resend is ready, follow "Outreach (Resend) activation" above; `MAIL_MAILER=resend` also makes member verification/reset and admin sign-in code emails real, so set `LOG_LEVEL` back to `info`.
- **Neon sleeps.** The free database suspends after a few idle minutes, so the first
  request after a quiet spell takes a second longer.
- **Speed.** 0.1 vCPU is small, so the admin panel is slower than on your laptop.
