# GSPN: project context and handover notes

Read this first when picking the project up in a new session. It records what has been
built, why things are the way they are, and what is left. `docs/GSPN-SPEC.md` is still the
source of truth for behaviour; `CLAUDE.md` has the short coding guide.

Last updated: 19 December 2026.

---

## 1. The project

- **Name:** Global Scholars & Professionals Network (GSPN). Tagline: "Connecting Minds, Expertise and Opportunities".
- **What it is:** a register of Adamawa State indigenes in the diaspora and returnees: their
  fields, qualifications and willingness to help. Includes an admin panel to search and verify members,
  and (Phase 2) an outreach and newsletter system.
- **Audience:** Adamawa indigenes only.
- **Client:** Musa, Head of the Diaspora Unit (surname still to come). He has a software background
  and will own the data and the running system (build and hand off).
- **Developer:** Mohammad Bello, LycanForge (GitHub `Lycan-Xx`, msbello514@gmail.com).
- **Proposal:** LF-2026-007 (no pricing sections).

### Timeline

| When | What |
| --- | --- |
| Sun 6 Dec 2026 | Phase 1 go-live: public site, registration, member accounts, admin panel |
| 7–13 Dec 2026 | Phase 2: outreach/newsletter, certificate uploads, backups, handover |
| Sat 12 Dec 2026 | Mohammad is busy with Hacksat Connect (plan around it) |

---

## 2. Working rules

- **Commits are authored by Mohammad only** (`git config user.name "Lycan-Xx"`,
  `user.email "msbello514@gmail.com"`). No co-author lines and no AI attribution, ever.
- Make a detailed commit after each milestone (conventional style: `feat(admin): ...`).
- Mohammad runs commands himself in **Git Bash on Windows**. Give commands for Git Bash.
  Interactive artisan prompts hang there: use `--no-interaction` or `winpty`.
- Keep the app simple and standard Laravel so it is easy to change and deploy. No exotic runtimes.
- Project folder: `C:\Users\lycan-xx12\workspace\react\gspn` (`~/workspace/react/gspn`), branch `master`.

---

## 3. Stack

| Part | Choice |
| --- | --- |
| Language | **PHP 8.4.1 or newer** (Symfony 8.2, spatie/laravel-activitylog 5 and spatie/laravel-sitemap need it). Locally PHP 8.4 via Scoop (`versions/php84`) |
| Framework | Laravel 13.44, Livewire 4, Laravel Fortify 1.44 (headless member auth) |
| Admin panel | Filament 5.12 at `/admin`, own theme `resources/css/filament/admin/theme.css` |
| Public UI | Tailwind 4 + daisyUI 5 (custom `gspn` theme), fonts Fraunces + Inter (fontsource), Lucide icons (`<x-lucide-name/>`) |
| Audit log | spatie/laravel-activitylog v5 via `App\Support\AdminLog::record()` |
| Database | PostgreSQL on Neon (production, and a free `gspn-staging` project for staging), SQLite locally |
| Mail | Resend (`resend/resend-laravel` + `resend/resend-php`). Outreach calls work in setup mode with `MAIL_MAILER=log`; real sends need `RESEND_API_KEY` and a verified sending domain |
| Files | Cloudflare R2 `r2` disk planned; `local` private disk for now |
| Hosting | Production: Truehost shared cPanel (yearly, Naira). Staging: Northflank Developer Sandbox, free (Docker) |

Brand colours: Mandara green `#0F4C45`, Sukur ochre `#C17F24` (text-safe `#8A5A14`), base
`#FBFAF7 / #F3EFE6 / #E6E0D4`, ink `#1C2321`. Full ramps are Tailwind theme colours
(`green-50..900`, `ochre-50..900`).

---

## 4. What is built

| Milestone | Contents | State |
| --- | --- | --- |
| M1 Foundation | Vite, Tailwind/daisyUI theme, Filament panel with required email MFA, config/gspn.php, brand assets | Committed |
| M2 Data model | Enums, migrations, models, Countries/ProfileCompleteness helpers, seeders (21 LGAs, 17 sectors, 12 contribution types, super admin, 60 demo members), factories | Committed |
| M3 Public site | Home, about, privacy, contact (honeypot + Turnstile), sitemap, robots, SEO component | Committed |
| M4 Members | Registration (consents, E.164 phones), Fortify login/verify/reset, member area: profile, expertise, contribute, privacy, security, photo, data download, deletion request | Committed |
| M5 Admin panel | Members resource (13 filters, tabs, verify, request correction, contact, notes, suspend, delete with DELETE confirm, Excel export), dashboard (stats + 7 charts), enquiries inbox, sectors, contribution types, admins with email invite, read-only activity log, policies | Committed |
| Home redesign | Hero map of the world centred on Yola with true distances, "Where do you live now?" picker linking to `/register?country=XX`, dark header variant, timeline steps, Sukur terrace band | Committed |
| Fixes | Cache stores plain arrays only (`PageController`), dashboard widget test | Committed |
| Staging setup | `Dockerfile`, `.dockerignore`, `docker/start.sh`, `docker/php.ini`, `TRUSTED_PROXIES` in `bootstrap/app.php`, `docs/deploy-northflank.md` | Committed; live at https://p01--gspn-web--5nvgpmvf4q92.code.run (free plan) since 4 Dec |
| Outreach (Resend) | Contacts CSV import + admin list, Resend contacts/segments sync, Campaigns composer with test send, Broadcast send/schedule/retry, filtered audience (shared Filtered segment), `POST /webhooks/resend` (Svix verified) + nightly `newsletter:reconcile`, `newsletter:setup`; old Newsletter placeholder removed | Committed 19 Dec (`7254cd3`..`5228303`); works in setup mode until the API key and verified domain are added |

**Tests:** 108 passing with `php artisan test`, including all 32 new outreach tests; the same
17 pre-existing failures remain (Filament 5 action-form tests and old `assertSeeLivewire`
assertions).

### Where things live

- `app/Filament/Resources/{Members,Enquiries,Sectors,ContributionTypes,Admins,ActivityLogs,PtdfAlumni,Contacts,Campaigns}`
- `app/Filament/Widgets`: `NetworkStats`, `BaseBarChart` + chart widgets; data from `app/Support/AdminStats.php`
- `app/Livewire`: `RegisterForm`, `Account/*` forms
- `app/Actions`: `RegisterMember`, `DeleteMember`
- `app/Support`: `Countries`, `Phone`, `PhotoProcessor`, `ProfileCompleteness`, `PublicStats`, `AdminStats`, `AdminLog`
- `app/Support/Outreach/*` (`ContactImport`, `ContactSync`, `AudienceResolver`, `CampaignHtml`, `CampaignTester`, `ResendEventProcessor`), `app/Support/Resend/*` (`ResendGateway`, `ResendSdkGateway`, `ResendSegments`), `app/Jobs/{SyncContactToResend,SendCampaign}`, `app/Console/Commands/{NewsletterSetup,NewsletterReconcile}`, `app/Http/Controllers/ResendWebhookController`
- `resources/views/components/home/distance-map.blade.php` + `resources/js/home.js` + `resources/data/country-points.json` (see `docs/map-generation.md`)

---

## 5. Decisions and why

- **Laravel + Filament on shared hosting** instead of the usual React/Next stack: Mohammad wanted
  something new but solid, cheap to run, and the client gets a conventional PHP app to own.
- **Admins cannot sign in at the member `/login`**, so Filament's required email MFA can't be bypassed.
- **daisyUI never loads in Filament**; the panel has its own Vite theme.
- **Public stats appear only at 25+ members** (`gspn.public_stats_threshold`).
- **Consents are append-only** in `consents` (NDPA 2023); the current state lives on `member_profiles`.
- **Staging host:** Northflank Developer Sandbox (free), app service on `nf-compute-10`
  (0.1 vCPU, 256 MB), with the database on Neon's free plan instead of a Northflank addon.
  Switching from Pay as you go is blocked while a paid project exists; the first project
  was deleted and staging rebuilt in a free one. Rejected: Wasmer (its official PHP is 8.3, and Filament
  needs extensions it may lack); Laravel Cloud ($5/month judged too expensive); Render (sleeps, slow wake).
- **Queue:** `sync` on staging; on Truehost a cron runs `queue:work --stop-when-empty`.
- **Outreach/Resend setup mode:** `ResendGateway::configured()` checks `RESEND_API_KEY`;
  `sendingEnabled()` also requires a non-placeholder `MAIL_FROM_ADDRESS`. Without both, admins can
  import contacts, compose campaigns and send test emails via the current mailer, while Send and
  Schedule are disabled with an explanation. This lets the whole system be used before domain
  verification. Resend Free allows **3 segments, 1 webhook endpoint and 1,000 contacts**: we use
  `Invitees`, `Members` and one reusable `Filtered` segment (cleared and refilled per filtered
  send), one webhook at `/webhooks/resend`, and a single Resend contact per email address.
  Contacts/Segments management needs a Full access API key. `RESEND_ROUTES=false` keeps the
  package from registering its own webhook route.

---

## 6. Gotchas already hit

- **Laravel 13 cache refuses objects** (`cache.serializable_classes = false`). Only cache arrays
  and scalars; `CachedPagesTest` guards this. Tests use the array cache, which hides the problem.
- **Filament widgets load lazily**, so a page test won't see their text. Test widgets with
  `Livewire::test(Widget::class)`.
- **Windows dev:** Scoop installed PHP 8.6 first (too new); use `versions/php84`. PHP needs
  `~/scoop/apps/php84/current/cli/conf.d/gspn.ini` with extensions and OPcache, plus
  `PHP_INI_SCAN_DIR` in `~/.bashrc`. Without OPcache the admin panel hit the 30-second limit.
- **Neon:** use the **direct** host (no `-pooler`) with `sslmode=require`. Through the pooled host,
  migrations failed with `SQLSTATE[25P02] current transaction is aborted` on the first migration.
  An old libpq may need `&options=endpoint%3Dep-xxxx` in `DB_URL`.
- **`MAIL_MAILER=log` needs `LOG_LEVEL=debug`:** the log mailer writes emails at debug level, so
  with `info` the admin sign-in code never appears in the logs.
- **Northflank** asked for pasted Dockerfile content when it didn't find one in the repo. A
  self-contained version (PHP settings and start script inlined) works; push the repo Dockerfile
  and set the path to `/Dockerfile` instead when possible.
- **Uploads on staging** vanish on redeploy until photos move to R2.
- **Previous AI sessions:** packagist was blocked in the cloud workspace, and the desktop VM
  sandbox needed more disk than was free, so code was written remotely and copied into the folder
  while Mohammad ran commands. A Cowork session with direct access to the folder can work normally.

---

## 7. What is left

### Now: staging on Northflank (see `docs/deploy-northflank.md`)

Done on 4 Dec: staging is live and the super admin can sign in at `/admin`.

1. Optional demo data: `php artisan db:seed --class=DemoMemberSeeder --force` from the service shell.
2. Walk Musa through it. Watch **Events** for `OOMKilled`: 256 MB is tight.

### M6: launch prep (by Sun 6 Dec)

- Confirm the Truehost plan: **PHP 8.4**, SSH, Composer, cron, `pdo_pgsql`, outbound port 5432, Git.
- Neon production database, Resend account and verified sending domain, Cloudflare DNS,
  Turnstile keys, R2 bucket (`GSPN_FILES_DISK=r2`).
- GitHub Actions deploy to Truehost over SSH; cron for the scheduler and queue.
- Production `.env`, `php artisan migrate --force`, seed lookups and the super admin.
- Phone test of registration and the member area; Musa walkthrough.

### Phase 2 (7–13 Dec)

- Outreach code is built (see M-Outreach row above). Remaining: add the Resend API key + verified
  domain, run `php artisan newsletter:setup` and set the three segment IDs, create the webhook
  endpoint in Resend and set `RESEND_WEBHOOK_SECRET`, then import diaspora lists and send the
  first invitation/newsletter.
- Nightly `newsletter:reconcile` needs the Laravel scheduler running (`schedule:run` cron on
  Truehost; staging has no cron). Real Broadcast sends need `MAIL_MAILER=resend` and a verified
  `MAIL_FROM_ADDRESS`.
- Certificate uploads to R2 (private).
- Backups (database to R2) and handover documentation for Musa.

### Waiting on the client

Domain name, legal owner name for the privacy policy (`GSPN_DATA_CONTROLLER`), admin email
addresses, logo approval, Musa's surname.

---

## 8. Starting a new session

Suggested first message:

> Read `docs/PROJECT-CONTEXT.md`, `CLAUDE.md` and `docs/GSPN-SPEC.md` in this folder, then check
> `git status` and `git log --oneline -15`. Tell me what is uncommitted, then continue with the
> next item in "What is left". Remember: commits are mine only, no co-author lines.
