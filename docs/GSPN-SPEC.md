# GSPN: Build Specification

**Global Scholars & Professionals Network**
*Connecting Minds, Expertise and Opportunities*

| | |
|---|---|
| Project ref | LF-2026-007 |
| Client | Musa (GSPN) |
| Built by | LycanForge (Mohammad Sani Bello) |
| Spec version | 1.2, 5 Dec 2026 (1.1: home page redesign, see §7.1, §9.3, §9.5, §9.7, §11. 1.2: registration cut to account and background, onboarding flow, verification switch, see §5, §7.2, §7.3, §7.5, §8) |
| Engagement | Build and hand over (all accounts in GSPN's name) |
| Phase 1 go-live | Sun 6 Dec 2026 |
| Phase 2 + handover | Sun 13 Dec 2026 |

Status markers used in this document: **[P1]** ships in Phase 1, **[P2]** ships in Phase 2, **[Later]** is out of MVP scope (roadmap only).

---

## 1. Purpose

GSPN is a database of Adamawa State indigenes living outside the state (elsewhere in Nigeria and abroad), plus indigenes who studied abroad and have returned home. When the state needs expertise in a field, it can look inward first instead of outsourcing.

The platform has three jobs:

1. **Collect.** Let professionals register in about a minute, then complete a richer profile through a guided onboarding flow at their own pace.
2. **Find.** Give GSPN admins a fast way to search, filter, verify and export the database.
3. **Reach.** Invite people from existing email lists to join, and send updates to registered members.

### Non-goals (MVP)

- No public directory of people. No stakeholder or ministry logins.
- No connection-request workflow, SMS or WhatsApp sending, or PDF reports.
- No identity documents (NIN, passport). Uploads are limited to academic and professional certificates.
- No political affiliation data of any kind.

---

## 2. Design principles

1. **Minimal, with lots of open space.** One idea per section and one primary call to action per view. Whitespace does the work that boxes, shadows and dividers do on busy sites.
2. **Tell the story in order.** The home page reads top to bottom as a short narrative: who we are, why it matters, how it works, what you can give, a promise about your data, and an invitation.
3. **Fast on a Nigerian mobile connection.** Server-rendered HTML, almost no JavaScript on public pages, and small, compressed images.
4. **Private by default.** Contact details are never public. Members control what is shared and can withdraw consent at any time.
5. **Non-partisan look.** Avoid political party colours and imagery of politicians or officials. The brand belongs to Adamawa's people, not to any campaign.
6. **Handover-ready.** Conventional Laravel structure, documented setup, nothing that only LycanForge can run.

---

## 3. Users and roles

| Role | Where | Can do |
|---|---|---|
| Visitor | Public site | Read public pages, submit the contact form, register |
| Member | `/account` | Complete and edit their profile, upload certificates [P2], manage privacy and consent, request deletion |
| Admin | `/admin` | Everything on members, verification, export, outreach and newsletters [P2], enquiries |
| Super Admin | `/admin` | Admin rights, plus manage admin accounts, categories and settings, and view the activity log |

- Musa (Head of GSPN) is the first **Super Admin**.
- Roles are stored as an enum column on `users` (`member`, `admin`, `super_admin`) and enforced with policies. That's enough for 3 roles, so no permissions package is needed.
- Admins and members share the `users` table. Only `admin`/`super_admin` can access the Filament panel (`canAccessPanel()`).

---

## 4. Tech stack

| Layer | Choice | Notes |
|---|---|---|
| Language | PHP 8.3+ | Required by Laravel 13. Confirm the Truehost plan offers 8.3 or 8.4 |
| Framework | **Laravel 13** | Security fixes until Q1 2028. Use 13, not 12: Laravel 12 security support ends Feb 2027 |
| Reactivity | **Livewire 4** | Registration and member dashboard forms only |
| Admin panel | **Filament 5** | Requires Livewire 4 and Tailwind 4. Has its own theme CSS, separate from daisyUI |
| CSS | **Tailwind CSS 4 + daisyUI 5** | Public site and member area only. Theme defined in CSS (`@plugin "daisyui/theme"`) |
| Icons | **Lucide** via `mallardduck/blade-lucide-icons` | Inline SVG Blade components (`<x-lucide-sprout />`). Filament keeps its built-in Heroicons |
| Member auth | **Laravel Fortify** (headless) | Login, email verification, password reset. Views are hand-built with daisyUI |
| Admin MFA | Filament built-in MFA, **email code** provider | Satisfies the "admin OTP" requirement |
| Database | **PostgreSQL on Neon** (free plan) | Pooled connection string, `sslmode=require` |
| Email | **Resend** (`resend/resend-laravel`) | Transactional mail driver plus the Broadcasts, Contacts and Segments APIs |
| File storage | **Cloudflare R2** (private bucket) | Certificates. S3 driver via `league/flysystem-aws-s3-v3` |
| Backups | GitHub Actions nightly `pg_dump` to R2 | Shared hosting usually lacks `pg_dump`, so the backup runs off-server |
| Hosting | **Truehost Nigeria** shared cPanel, yearly | SSH, Composer, cron, `pdo_pgsql` required (see §12) |
| DNS / CDN | **Cloudflare** (free) | Proxy, SSL (Full strict), caching of static assets. Also hosts the Resend DNS records |
| Anti-spam | Cloudflare Turnstile + honeypot | On the register and contact forms only |
| Activity log | `spatie/laravel-activitylog` | Admin actions on members and settings |
| Sitemap | `spatie/laravel-sitemap` | Public pages only |
| Excel export/import | Filament Exporter and Importer (built in) | Exports XLSX/CSV, imports CSV. Both need the queue (see §12) |
| Tests | Pest | Feature tests for registration, privacy rules, admin access, imports |

### CSS isolation (important)

Use two separate Tailwind entry points so daisyUI never leaks into Filament:

```
resources/css/app.css                    -> public site + /account  (Tailwind 4 + daisyUI 5)
resources/css/filament/admin/theme.css   -> Filament panel only     (php artisan make:filament-theme)
```

- `app.css`: `@import "tailwindcss"; @plugin "daisyui" { themes: false; }` (built-in themes off) plus the custom `gspn` theme block marked `default: true` (§9.1). Point its `@source` only at `resources/views/{layouts,public,account,components}` and `app/Livewire`.
- `theme.css`: Filament's generated theme with **no** daisyUI. Brand it with `->colors(['primary' => ...])` in the panel provider so the admin uses the GSPN green.
- Add both files to the `input` array in `vite.config.js`.

---

## 5. Information architecture

### 5.1 Routes

| Route | Page | Auth | Index? | Phase |
|---|---|---|---|---|
| `/` | Home | none | yes | P1 |
| `/about` | About GSPN | none | yes | P1 |
| `/privacy` | Privacy policy | none | yes | P1 |
| `/contact` | Contact form | none | yes | P1 |
| `/register` | Registration: account and background | guest | yes | P1 |
| `/login`, `/forgot-password`, `/reset-password/{token}` | Auth | guest | noindex | P1 |
| `/email/verify` | Verify notice (only while verification is on, §8) | auth | noindex | P1 |
| `/account` | Member overview with profile completeness and the "Complete your profile" prompt | auth + verified | noindex | P1 |
| `/account/onboarding` | "Complete your profile": the step-by-step onboarding flow (§7.3) | auth + verified | noindex | P1 |
| `/account/profile` | Personal and professional details | auth + verified | noindex | P1 |
| `/account/expertise` | Qualifications, certifications, skills | auth + verified | noindex | P1 |
| `/account/contribute` | Contribution areas and availability | auth + verified | noindex | P1 |
| `/account/certificates` | Certificate uploads | auth + verified | noindex | P2 |
| `/account/privacy` | Visibility, consent, communications, deletion request | auth + verified | noindex | P1 |
| `/account/security` | Change password and email | auth + verified | noindex | P1 |
| `/admin/*` | Filament panel | admin | noindex | P1/P2 |
| `/sitemap.xml`, `/robots.txt` | SEO | none | n/a | P1 |
| `/webhooks/resend` | Resend webhook receiver (signature-verified) | none | n/a | P2 |

### 5.2 Navigation

- **Public header:** logo · About · Register (primary button) · Sign in (text link). It collapses to a simple menu on mobile, with no mega-menu.
- **Public footer:** short mission line · Privacy · Contact · © GSPN. Add a photo credits line if any Creative Commons images are used.
- **Member area:** left sidebar on desktop and bottom tab bar on mobile, with Overview · Profile · Expertise · Contribute · Certificates · Privacy.

---

## 6. Data model (PostgreSQL)

All tables have `id` (bigint) and `timestamps` unless noted.

### Core

**users**
`name`, `email` (unique, lowercased), `email_verified_at`, `password`, `role` (enum: member/admin/super_admin), `status` (enum: active/suspended/deactivated, default active), `last_login_at`, `remember_token`, MFA columns from Filament (admins).

**member_profiles** (1:1 with users, `user_id` unique FK, cascade delete)

| Column | Type | Notes |
|---|---|---|
| `phone` | string | E.164 (e.g. `+447700900123`), indexed (not unique) for duplicate checks |
| `preferred_contact` | enum | email / phone / whatsapp |
| `gender` | enum nullable | optional: female / male / prefer_not_to_say |
| `lga_id` | FK lgas | Adamawa LGA of origin |
| `hometown` | string | Town / community of origin |
| `country_code` | char(2) | ISO 3166-1 alpha-2 of residence (Nigeria allowed, for indigenes elsewhere in Nigeria) |
| `state_or_city` | string | City (abroad) or state + city (in Nigeria) |
| `is_returnee` | bool | Studied abroad and returned home |
| `highest_qualification` | enum | ssce, ond, nce, hnd, bachelors, pgd, masters, doctorate, professional, other |
| `experience_band` | enum | 0_2, 3_5, 6_10, 11_15, 16_20, 20_plus |
| `job_title` | string nullable | |
| `employer` | string nullable | optional |
| `bio` | text nullable | max 600 chars |
| `career_summary` | text nullable | max 1500 chars |
| `achievements` | text nullable | |
| `publications` | text nullable | |
| `linkedin_url`, `website_url` | string nullable | validated URLs |
| `photo_path` | string nullable | optional. Stored on R2, resized to 400px WebP |
| `availability` | jsonb | `{engagements, virtual, physical_in_adamawa, mentoring, project_support, term: short/long/both}` |
| `contribution_note` | text nullable | free text explaining interests |
| `skills` | jsonb | array of strings (tag input), max 20 |
| `verification_status` | enum | unverified / pending / verified / rejected (default unverified) |
| `verified_at`, `verified_by` | timestamp, FK users | |
| `completeness` | smallint | 0–100, recomputed on save |
| `contactable_by_gspn` | bool | from the privacy page. If false, admins can't email this member individually |
| `share_with_partners` | bool | stored now for the Phase 2 stakeholder portal. Default false |
| `newsletter_opt_in` | bool | default true at registration (unticked box allowed) |
| `deletion_requested_at` | timestamp nullable | |

**Lookups (seeded, admin-editable by Super Admin)**

- `lgas`: `name`, `slug`. Seed all 21: Demsa, Fufore, Ganye, Girei, Gombi, Guyuk, Hong, Jada, Lamurde, Madagali, Maiha, Mayo-Belwa, Michika, Mubi North, Mubi South, Numan, Shelleng, Song, Toungo, Yola North, Yola South.
- `sectors`: `name`, `slug`, `icon` (Lucide name), `sort`, `is_active`. Seed the 17 from the SRS (§9.4 has icons).
- `contribution_types`: `name`, `slug`, `sort`, `is_active`. Seed 12: technical consultancy · policy and strategic advisory · research and innovation · training and capacity development · mentorship and coaching · academic collaboration · project design and implementation · business partnerships · investment and entrepreneurship · institutional development · volunteering and community development · other.
- Countries: a static PHP array (ISO list), not a table.

**Pivots**

- `member_sector`: `member_profile_id`, `sector_id`, `is_primary` (bool), `specialisation` (string nullable). Allow 1–3 sectors, exactly one primary. When a member picks "Other Professional Areas" (slug `other-professional-areas`) in any of the three sector fields, onboarding and the profile form show a required "Your field" box under the dropdowns (e.g. Project Management), saved as that sector's `specialisation`. Admins see it as "Other Professional Areas: Project Management" and the members table search covers specialisations.
- `member_contribution`: `member_profile_id`, `contribution_type_id`.

**qualifications** (repeatable, member-entered)
`member_profile_id`, `type` (degree / certification / membership), `title`, `institution`, `year` (nullable).

**certificates** [P2]
`member_profile_id`, `title`, `disk_path` (R2 private), `mime`, `size_bytes`, `status` (pending / accepted / rejected), `reviewed_by`, `reviewed_at`, `review_note`.
Limits: PDF/JPG/PNG/WebP, max 5 MB each, max 10 per member.

**consents** (append-only log)
`user_id`, `type` (data_processing / contact_by_gspn / newsletter / share_with_partners), `granted` (bool), `policy_version` (e.g. `2026-12-01`), `ip`, `user_agent`, `created_at`. Every grant or withdrawal adds a new row. Current state lives on `member_profiles`.

**admin_notes**
`member_profile_id`, `author_id`, `body`.

**enquiries**
`name`, `email`, `subject`, `message`, `status` (new / read / archived), `ip`.

### Outreach [P2]

**contacts**: one row per known email (invitee or member)
`email` (unique, lowercased), `first_name`, `last_name`, `source` (import filename or "registration"), `status` (imported / invited / registered / unsubscribed / bounced / complained), `user_id` (nullable FK, set when they register), `resend_contact_id`, `invited_at`, `registered_at`, `unsubscribed_at`.

**campaigns**
`type` (invitation / newsletter), `subject`, `preview_text`, `body_html` (from a Filament rich editor), `audience` (invitees / members / filtered), `filters` (jsonb: sectors, countries, lgas), `resend_segment_id`, `resend_broadcast_id`, `status` (draft / scheduled / sending / sent / failed), `recipient_count`, `sent_at`, `created_by`.

### System
Laravel defaults: `jobs`, `job_batches`, `failed_jobs`, `cache`, `sessions` (database driver), `notifications`, Filament `exports`/`imports`, and `activity_log`.

---

## 7. Feature specifications

### 7.1 Public website [P1]

**Home (`/`)** is one scroll, in this order:

1. **Hero.** Full-bleed Adamawa landscapes that slowly cross-fade (Mandara Mountains from Yola, then Sukur), with a pause button. Over them: a pill badge, the serif headline, one supporting sentence, and an interactive **3D globe** (§9.7) with ochre threads from diaspora cities to Yola. A glass card asks "Where do you live now?": picking a country turns the globe to that thread and shows the true distance, and the primary pill button "Register your profile" carries the country to `/register`. Secondary pill: "How it works". The first photo is the LCP image (AVIF, `fetchpriority="high"`).
   - Headline: the tagline, **"Connecting Minds, Expertise and Opportunities."** (client direction, December 2026: lead with the network, not the state; "Adamawa" stays out of the headline and the name).
   - Supporting line: "A global network of scholars and professionals of Adamawa origin, putting their expertise within reach of the opportunities that need it."
   - Who can join is unchanged: Adamawa indigenes, at home and abroad. The body copy and forms (LGA of origin) still say so.
2. **Facts strip.** A glass strip along the bottom of the hero with fixed facts: 21 LGAs of origin, the number of sectors, 1 minute to register. No live member counts (removed 11 Dec 2026 at the client's request).
3. **Why it matters.** 2–3 sentences: the state should be able to find its own experts before outsourcing.
4. **How it works.** Three steps with Lucide icons: Register (about a minute) → Complete your profile (guided, at your own pace) → Get called when your expertise is needed.
5. **Sectors.** Quiet grid of the 17 sectors (icon and name, no cards, just space).
6. **Ways to contribute.** The contribution types as a simple two-column list.
7. **Image band.** A wide, rounded photo of the Benue at Yola (see §9.5) with the caption "Home is still calling." on a glass panel.
8. **Privacy promise.** "Your contact details are never public. You decide what's shared, and you can leave at any time." Links to /privacy.
9. **Closing call to action.** "Add your expertise to the network" plus the register button.

**About (`/about`):** why GSPN exists, objectives, who benefits, how professionals participate, how GSPN uses the database (admins find experts and contact them directly), and data protection principles.

**Privacy (`/privacy`):** NDPA 2023-aligned notice. Covers who the data controller is (placeholder: `[GSPN legal owner name]`), what is collected and why, lawful basis (consent), who can see it (GSPN admins only in MVP), processors (Truehost, Neon, Resend, Cloudflare, with a note that some store data outside Nigeria), retention (until the member deletes or withdraws consent, then backups roll off within 14 days), member rights (access, correction, deletion, withdrawal), and contact for privacy requests. Versioned with `policy_version` shown at the bottom. LycanForge drafts it and GSPN approves it.

**Contact (`/contact`):** name, email, subject, message. Turnstile plus honeypot. Saved to `enquiries`, with an email notification to the admin inbox. Rate limit: 5 per hour per IP.

**Adamawa PTDF Scholars Alumni (`/ptdf-alumni`):** the client's Google Form rebuilt on the site (requested 11 Dec 2026), single use. Title, description and the 13 question labels are word for word from the Google Form (`PtdfAlumniResponse::TITLE`, `DESCRIPTION`, `QUESTIONS`). Full Name, Phone number and Email are required, as on the original; Local Government is a list of the 21 LGAs. No account is needed and answers are not linked to members: they go to `ptdf_alumni_responses`. Turnstile, honeypot, a consent box, 5 per hour per IP. The home page has a card with the same title and description linking to it. Admins see the answers under **PTDF Alumni**: sortable and searchable table, filters by local government and scholarship start year, a page per response, export with the form's headings, and charts by local government and start year (the first year found in "Scholarship Year").

### 7.2 Registration [P1]

A single-page Livewire form asking only for the **account and background**. Target completion is about a minute.
Everything else (contact details, location, work, skills, contribution, bio) is gathered afterwards in onboarding (§7.3).

| Field | Rules |
|---|---|
| Full name | required, 3–120 chars |
| Email | required, valid, unique (case-insensitive) |
| Password + confirm | required, min 10 chars, `Password::defaults()` with uncompromised check |
| Adamawa LGA of origin | required, select (21) |
| Country of residence | required, select. Nigeria allowed. Prefilled from the home page picker (`?country=GB`) |
| Consent: data processing | **required** checkbox. Text links to /privacy |

On submit:
1. Create `users` (role member) and `member_profiles` (LGA and country only), and write the data-processing row to `consents`. The contact and newsletter consents are asked in onboarding step 1.
2. While verification is on (§8): send a verification email and redirect to `/email/verify`; the welcome email follows verification. While it is off: send the welcome email and redirect straight to `/account`.
3. If a `contacts` row exists for this email, set `status=registered` and link `user_id` [P2].
4. `/account` opens the "Complete your profile" prompt (§7.3).

Protection: Turnstile, honeypot, rate limit 10 per hour per IP.

### 7.3 Member area [P1, certificates P2]

- **Onboarding ("Complete your profile", `/account/onboarding`):** six short steps, each saved to the profile as soon as it's submitted:

  | Step | Fields | Needed to continue |
  |---|---|---|
  | 1. How we reach you | phone (dial-code select + number, E.164), preferred contact (email / phone / WhatsApp), "GSPN may contact me" and newsletter consents (logged in `consents`) | phone |
  | 2. Where you are | town / community of origin, city (and state if Nigeria), returnee checkbox | town and city |
  | 3. Your work | main sector, up to 2 more, highest qualification, experience band, job title, employer | main sector, qualification, experience |
  | 4. Your skills | skills as tags (aim for 3+), LinkedIn | nothing (skippable) |
  | 5. How you can help | contribution types, availability toggles | nothing (skippable) |
  | 6. About you | bio, career summary | nothing (skippable) |

  - **Save and continue** checks the step's key details and moves on. **Save and finish later** keeps whatever is filled in and returns to the overview. Steps 4–6 have **Skip for now**. Any step can be opened from the step list.
  - Progress isn't stored separately: a step is done when its key details are on the profile (`App\Support\Onboarding`). The member resumes at the first unfinished step after signing out and back in, or after filling something in on another page.
  - **Prompt:** until steps 1–3 ("the basics") are done, `/account` opens a "Let's complete your profile" dialog once per sign-in (Start now / Later). Until all six are done, the overview shows a "Complete your profile" banner with step progress. This dialog is the one exception to "no popups" (§9.3) and lives only in the member area.
  - Admins see members who haven't finished the basics under **Still onboarding** in the members list.
- **Overview:** greeting, onboarding banner, profile completeness ring (0–100%), the next 1–2 suggested steps, and verification status badge.
- **Profile:** everything from registration and onboarding steps 1–3 is editable, plus photo (optional), job title, employer, bio, career summary.
- **Expertise:** repeatable qualifications (degree / certification / membership), up to 20 skills as tags, specialisation per sector, achievements, publications, LinkedIn and website.
- **Contribute:** contribution types (multi-select checkboxes) plus a free-text note, and availability toggles (engagements, virtual, physical in Adamawa, mentoring, project support) with short / long / both term.
- **Certificates [P2]:** upload, list, status (pending / accepted / rejected with the admin note), delete own pending file.
- **Privacy:** toggles for `contactable_by_gspn`, `newsletter_opt_in` and `share_with_partners` (labelled "Phase 2: approved partner organisations", default off). Each change writes a `consents` row. Also:
  - **Withdraw consent and request deletion:** confirm dialog, sets `deletion_requested_at`, notifies admins.
  - **Download my data:** a JSON file of their own profile (NDPA access right). Cheap to build, good signal.
- **Security:** change password, change email (re-verify while verification is on).

**Completeness score:** weights add up to 100. The basics (onboarding steps 1–3 plus LGA and country) 40, photo 5, bio 10, career summary 10, qualifications 10, skills 10, contribution and availability 10, links 5.

### 7.4 Admin panel (Filament) [P1, outreach P2]

**Dashboard widgets**
- Stat cards: total members, verified, pending verification, countries, LGAs, sectors represented, new this week.
- Charts: members by country (top 10 bar), by LGA (bar, all 21), by sector (bar), by qualification (doughnut), by experience band (bar), availability breakdown, registrations over time (line).
- Cache widget queries for 5 minutes.

**Members resource** (the core screen)
- Table columns: name, primary sector, country, LGA, qualification, experience, verification badge, completeness %, registered date.
- Global search: name, email, phone, job title, skills.
- Filters: sector(s), country, LGA, qualification, experience band, contribution type, availability flags, returnee, verification status, completeness ≥ N, contactable, registered date range.
- Row actions: view, verify / reject with note, request correction (sends a templated email), suspend / reactivate, add note.
- **Contact member:** opens a modal with subject and body, sent via Resend transactional from the GSPN address. Disabled with an explanation when `contactable_by_gspn = false`.
- Bulk actions: export selected, verify selected.
- **Export:** Filament Exporter to XLSX/CSV that respects the current filters. Column picker. Logged to the activity log.
- **Possible duplicates:** a filter tab showing members who share a phone number, or the same name and LGA.
- **View page:** an infolist of all fields, with self-declared vs verified clearly labelled. Certificates panel with inline preview (signed R2 URLs, 10-minute expiry). Notes timeline. Consent history.

**Deletion requests:** a filtered list where `deletion_requested_at` is set. The "Delete permanently" action removes the user, profile, pivots, certificates from R2 and the Resend contact. It logs only `member #id deleted on request` with no personal data. Target: within 30 days of the request.

**Enquiries:** list, mark read, archive, reply via mailto.

**Settings (Super Admin):** sectors, contribution types, LGAs (rarely changed), admin users (invite by email; MFA required on first login), and the activity log (read-only).

**Outreach [P2]** — built 19 Dec 2026: **Contacts** and **Campaigns** live under the Outreach group in `/admin` (next to PTDF Alumni).
- **Works before the sending domain is verified:** contacts can be imported, campaigns written and test sends sent through the configured mailer while `MAIL_MAILER=log`. Send and Schedule stay disabled with an explanation until `RESEND_API_KEY` is set and `MAIL_FROM_ADDRESS` is on a verified domain; `newsletter:setup` creates the Resend segments.
- **Contacts:** a Filament Importer for CSV (`email` required; `first_name`, `last_name` optional). It lowercases and trims emails, skips invalid ones, and marks existing members as `registered` right away. It reports imported, skipped and duplicate counts.
- After import, a queued job syncs each contact to Resend (Contacts API) and adds it to the **Invitees** segment.
- When an invitee registers, a job moves their Resend contact from **Invitees** to **Members**. Members who opt into the newsletter are added to **Members** too.
- **Campaigns:** a create / edit form (subject, preview text, rich body, audience). "Send test" goes to the admin's own email. "Send" creates a Resend Broadcast to the segment; it can be scheduled for a later time. Failed sends keep the error and can be retried.
  - Audience `invitees` = Invitees segment (people not yet registered).
  - Audience `members` = Members segment.
  - Audience `filtered` (members by sector / country / LGA) clears and refills a reusable **Filtered** segment just before broadcasting. Resend Free allows three segments, so this is one shared segment rather than one per send. **[P2 stretch: cut first if time is short.]**
- Every broadcast body includes `{{{RESEND_UNSUBSCRIBE_URL}}}`. A footer template is added automatically, so admins can't forget it. Invitation campaigns append the registration link and CTA.
- **Unsubscribes and bounces:** a Resend webhook (`POST /webhooks/resend`, Svix signature verified) updates `contacts.status` and, for a linked member who was opted in, withdraws `newsletter_opt_in` with an append-only consent record. Bounces and complaints suppress the contact; temporary bounces are ignored. Fallback: a nightly scheduled `newsletter:reconcile` sync of unsubscribed contacts via the Contacts API (missed webhooks).
- Invitation tracking: the contacts table shows status chips and counts for imported, invited, registered, unsubscribed and bounced/complained.

### 7.5 Transactional emails [P1]

Sent with the Resend mail driver (`MAIL_MAILER=resend`) from `Global Scholars & Professionals Network <hello@[domain]>`, reply-to the admin inbox. Use one simple branded Markdown mail layout with the logo, plenty of white space and the green button.

| Email | Trigger |
|---|---|
| Verify your email | Registration, email change (only while verification is on, §8) |
| Welcome to GSPN | After verification, or at registration while verification is off (next steps plus profile link) |
| Reset password | Fortify |
| Admin sign-in code | Filament MFA (email code), only while verification is on (§8) |
| Profile verified / needs correction | Admin action |
| Certificate accepted / rejected [P2] | Admin action |
| A message from GSPN | Admin "Contact member" |
| New enquiry (to admins) | Contact form |
| Deletion request received (to member and admins) | Privacy page |

**Free-tier watch:** Resend free allows 100 transactional emails per day. A big invitation wave could push daily verification emails past that. Log daily counts on the dashboard, and if they approach 80 per day, tell GSPN to move to the paid plan.

---

## 8. Privacy and security requirements

**Privacy (NDPA 2023)**
- Consent is explicit, unbundled (separate checkboxes), versioned, and logged in `consents`.
- Data minimisation: no ID documents, no date of birth, no political data. Gender is optional.
- Members can view, edit, download and request deletion of their data.
- Phone and email are never rendered on any public page. No public profile pages exist in the MVP.
- Exports are admin-only and logged with the admin, timestamp, filters and row count.
- The privacy policy names all processors and notes that some data is stored outside Nigeria.

**Security**
- HTTPS everywhere (Cloudflare Full strict plus host SSL). HSTS via Cloudflare.
- Document root points to `/public`. `.env` is outside the web root. `APP_DEBUG=false`.
- Password hashing (bcrypt, Laravel default). Uncompromised-password check on registration.
- Admin panel: MFA (email code) is **required** for every admin, while verification is on (below).
- **Verification switch (temporary):** `GSPN_REQUIRE_EMAIL_VERIFICATION` (`config('gspn.require_email_verification')`) controls both member email verification and the admin email sign-in code. It is **off during testing and the first weeks in production**, so members sign up and sign in straight away and admins reach `/admin` with email and password only. While it is off: no verification emails are sent, every account passes the `verified` middleware (`User::hasVerifiedEmail()`), the real `email_verified_at` is left as is (admins still see who has confirmed), and public counts include unconfirmed members. **Turn it on after launch**: members who haven't confirmed are then asked to before they can open `/account`, and admins must set up the email code at their next sign-in.
- Rate limits: login 5/min per email+IP, register 10/h per IP, contact 5/h per IP, password reset 5/h.
- CSRF (default), Eloquent and query builder only (no raw interpolated SQL), Blade escaping (no `{!! !!}` on user input). Campaign HTML is the only rich HTML, it's admin-authored, and it's rendered only in emails.
- Uploads: MIME sniffing plus extension allowlist, size limit, random filenames, private R2 bucket, short-lived signed URLs, never served from `public/`.
- Security headers middleware: `X-Content-Type-Options`, `Referrer-Policy: strict-origin-when-cross-origin`, `X-Frame-Options: DENY` (admin and account), and a basic CSP that allows self plus Turnstile.
- Activity log on: member verify / reject / suspend / delete, exports, campaign send, settings and admin changes.
- `composer audit` and `npm audit` before handover.

---

## 9. Design system

### 9.1 Colours

The palette is drawn from Adamawa's landscape (the Mandara highlands and the Benue valley) and its heritage (the clay and iron of the Sukur terraces). It reads as grounded, trustworthy and warm. It stays clear of political party colours.

| Token | Hex | Role |
|---|---|---|
| `primary`: Mandara Green | `#0F4C45` | Buttons, links, key headings, admin primary. 9.4:1 on base (AAA) |
| `primary-content` | `#FFFFFF` | Text on primary |
| `accent`: Sukur Ochre | `#C17F24` | Small highlights: hero arcs, underline accents, icon tints, active states. **Never body text** (3.2:1) |
| `accent-content` | `#1C2321` | Text on ochre fills (4.8:1) |
| Ochre (text-safe) | `#8A5A14` | When ochre must be text, e.g. a small eyebrow label (5.7:1) |
| `base-100`: Harmattan White | `#FBFAF7` | Page background (warm, not stark white) |
| `base-200`: Sand | `#F3EFE6` | Alternate section background, inputs |
| `base-300`: Dust | `#E6E0D4` | Hairline borders, dividers |
| `base-content`: Ink | `#1C2321` | Body text (15.3:1) |
| `neutral` | `#1C2321` | Footer, dark UI |
| Muted text | `#5E6661` | Secondary copy (5.7:1) |
| `info` / `success` / `warning` / `error` | `#2563EB` / `#15803D` / `#B45309` / `#B91C1C` | Status only |

Usage ratio: about 85% base colours, about 10% green, under 5% ochre. Ochre is the spice, not the meal.

```css
/* resources/css/app.css */
@import "tailwindcss";
@source "../views/layouts"; @source "../views/public"; @source "../views/account";
@source "../views/components"; @source "../../app/Livewire";

@plugin "daisyui" { themes: false; }

@plugin "daisyui/theme" {
  name: "gspn";
  default: true;
  color-scheme: light;
  --color-base-100: #FBFAF7;
  --color-base-200: #F3EFE6;
  --color-base-300: #E6E0D4;
  --color-base-content: #1C2321;
  --color-primary: #0F4C45;
  --color-primary-content: #FFFFFF;
  --color-secondary: #1C2321;
  --color-secondary-content: #FBFAF7;
  --color-accent: #C17F24;
  --color-accent-content: #1C2321;
  --color-neutral: #1C2321;
  --color-neutral-content: #FBFAF7;
  --color-info: #2563EB;   --color-info-content: #FFFFFF;
  --color-success: #15803D; --color-success-content: #FFFFFF;
  --color-warning: #B45309; --color-warning-content: #FFFFFF;
  --color-error: #B91C1C;   --color-error-content: #FFFFFF;
  --radius-selector: 0.5rem;
  --radius-field: 0.5rem;
  --radius-box: 0.75rem;
  --border: 1px;
  --depth: 0;
  --noise: 0;
}

@theme {
  --font-sans: "Inter Variable", ui-sans-serif, system-ui, sans-serif;
  --font-serif: "Fraunces Variable", ui-serif, Georgia, serif;
}
```

Light theme only for the MVP. Dark mode is not needed, and dropping it halves the testing.

### 9.2 Typography

- **Headings: Fraunces** (variable serif, weights 400–500). It's scholarly and warm, and gives the brand its voice. **Body and UI: Inter** (variable sans, 400/500/600).
- Self-host through npm: `@fontsource-variable/fraunces` and `@fontsource-variable/inter`, Latin subset only, `font-display: swap`. Preload the two woff2 files on public pages. No Google Fonts request.
- Scale (mobile → desktop): Display 40 → 64px · H1 32 → 48 · H2 26 → 36 · H3 20 → 24 · Body 17 → 18px, line-height 1.65 · Small 14px.
- Measure: body paragraphs max `65ch`.

### 9.3 Layout and spacing (the "open space" rules)

- Content container max width 1120px. Text blocks max 680px. Generous side padding (24px mobile, 48px desktop).
- Section vertical padding: **96–128px desktop, 64px mobile**. Sections alternate `base-100` and `base-200` instead of using dividers.
- One primary button per view. Everything else is a secondary (outline/ghost/glass) button or a text link.
- Shadows: none in the member area (`--depth: 0`). The home page may use the soft card shadow and glass panels described in §9.7.
- No popups (except the member-area "Complete your profile" dialog, §7.3), chat widgets, cookie walls (no tracking cookies are used, so no banner is needed), video or stock "handshake" photos. The only moving content is the home hero (§9.7), which has a pause button and stops under `prefers-reduced-motion`.
- Cards where a thing is genuinely a card (the member overview, the home "How it works" steps, the privacy promise).
- Motion: a 150ms fade on hover states, plus the home hero's slow photo cross-fade and globe. `prefers-reduced-motion` is always respected.

### 9.4 Icons

- **Lucide** (about 1,600+ consistent outline icons, MIT licence) via `mallardduck/blade-lucide-icons`. Usage: `<x-lucide-graduation-cap class="size-5 text-primary" stroke-width="1.5" />`.
- Run `php artisan icons:cache` in deploy so icons are compiled into the views (no runtime file lookups).
- Default 20–24px, `stroke-width="1.5"` for a lighter, more elegant line.
- Sector icon map (stored in `sectors.icon`; confirm each name at lucide.dev):

| Sector | Lucide icon |
|---|---|
| Information Technology and Digital Transformation | `laptop` |
| Cybersecurity and Data Protection | `shield-check` |
| Engineering and Infrastructure | `cog` |
| Medicine and Healthcare | `stethoscope` |
| Education and Academic Research | `graduation-cap` |
| Agriculture and Agribusiness | `sprout` |
| Business, Finance and Investment | `chart-line` |
| Law, Governance and Public Administration | `scale` |
| Energy, Environment and Natural Resources | `leaf` |
| Construction, Architecture and Urban Planning | `building-2` |
| Science, Technology and Innovation | `flask-conical` |
| Media, Communication and Creative Industries | `megaphone` |
| Transportation and Logistics | `truck` |
| Entrepreneurship and Business Development | `lightbulb` |
| International Relations and Diplomacy | `globe` |
| Social Development and Humanitarian Services | `hand-heart` |
| Other Professional Areas | `circle-ellipsis` |

### 9.5 Imagery

Real Adamawa landscapes only. The home page uses four photos; other pages use at most one.

- **Home:**

  | Where | Photo (Wikimedia Commons) | Licence |
  |---|---|---|
  | Hero, slide 1 (LCP) | *Mandara Mountains from Yola*, Leigh Bowden | Copyrighted free use |
  | Hero, slide 2 | *Sukur from Above*, Aminucrus | CC BY-SA 4.0 |
  | Why it matters | *First Gate viewpoint* (Sukur), Aminucrus | CC BY-SA 4.0 |
  | Image band | *Benue SE Yola* | Public domain |

  Files live in `public/images/home/` as `{name}-{width}.avif|webp` and are rendered by `<x-photo>`. Credits are in the footer credits line on the home page.
- **About header:** good subjects:
  - the Sukur terraces (UNESCO World Heritage Site, Madagali LGA)
  - the Mandara Mountains
  - the Benue River and the Jimeta bridge at Yola
  - savannah at golden hour
- **Sourcing, best first:**
  1. Commission a local Yola photographer for a half-day: 6–8 landscapes, plus 3–4 portraits of real Adamawa professionals (with signed consent) for the About page.
  2. Wikimedia Commons images with a compatible licence. Credit each in the footer credits line.
  3. Avoid generic stock. It can't show Adamawa, and visitors notice.
- **Avoid:** politicians, officials, party events or rallies. Keep it non-partisan.
- **Treatment:** natural colour, slightly warm (a light grade is baked in at export). Text over a photo sits on open sky or on a glass panel, with a soft green-black gradient scrim behind it for contrast.
- **Delivery:** AVIF with a WebP fallback via `<picture>`. Widths 640/1024/1600 (2400 for full-bleed photos) with `srcset`. Hero photo max about 110 KB AVIF at 1600w. Always set `width`/`height` (no layout shift). `loading="lazy"` and `decoding="async"` below the fold.
- **OG image:** one 1200×630 branded card (logo, tagline, arcs motif) for social sharing.

### 9.6 Logo

A **wordmark**: "GSPN" in Fraunces 500, Mandara Green, with a small ochre arc rising over the "P". The arc echoes the hero motif and suggests a journey and connection. Under it, at small size: "Global Scholars & Professionals Network".
Deliver SVG (full and mark-only), a 512px PNG, a favicon set (SVG favicon plus 180px apple-touch-icon), and a one-colour white version for the dark footer. LycanForge designs it on Day 1 and Musa approves it.

**Write the name in full** (client direction, December 2026: "GSPN" on its own is ambiguous). On the site the wordmark always sits in a lockup with "Global Scholars & Professionals Network" set beside it as live Fraunces text on two lines (`<x-brand>`), because the small line inside the full logo is unreadable at header size. Page titles, link previews, the admin panel, email subjects and the mail sender name use the full name. In body copy, use the full name on first mention, then "the network", "we" or "us"; never the bare acronym. "GSPN" survives only in the wordmark, as `alternateName` in the JSON-LD, and in code.

### 9.7 Home page design language

The home page borrows from calm, photo-led landing pages: big landscape, few words, soft glass and pill shapes. The brand colours and fonts stay as in §9.1–9.2.

- **Pill buttons:** `btn btn-pill` (48px) and `btn btn-pill-sm` (40px), fully rounded. Primary on photos: ochre-300 on green-900 text; on light sections: `btn-primary`. Secondary: `glass` on photos.
- **Glass panels:** `.glass` (white 12%, 18px blur, hairline white border) and `.glass-deep` (green-black 40%) for anything that sits on a photo: badge, picker card, stats strip, captions.
- **Soft cards:** `.card-soft` (28px radius, hairline border, very soft green shadow) on light sections; `.chip` for sector pills.
- **Rounded photo panels:** 32–40px radius, inset 12–24px from the viewport edge (image band, closing call to action).
- **Header:** `tone="overlay"` floats transparently over the hero: brand lockup (§9.6) left, links centred, Sign in (glass) and Register (white) pills right.
- **Hero globe** (`resources/js/globe.js`, `<x-home.globe>`): an orthographic **d3-geo** projection drawn on `<canvas>`. Land is a field of dots that fade towards the rim; ochre threads arc above the surface from diaspora cities to a pulsing Yola, with lights travelling home. It spins slowly, turns by drag/flick (with inertia) or arrow keys, and turns to the visitor's country when one is picked. It loads as a separate chunk when the browser is idle; a still SVG globe (`globe-poster.svg`) shows first and is all a visitor without JavaScript sees. With `prefers-reduced-motion` it does not spin, and it pauses when off-screen. Data generation: `docs/map-generation.md`.
- **Hero photos:** two photos cross-fade every 9 seconds with a slow drift (CSS only), with a pause button.

---

## 10. SEO

- Server-rendered Blade on all public pages, so content is in the HTML (no client-side rendering).
- A `<x-seo>` component sets a unique `<title>` (≤ 60 chars, ending "· GSPN"), meta description (≤ 155), canonical URL, Open Graph and Twitter card tags, and the OG image.
- JSON-LD: `Organization` (name, logo, url, sameAs for social links when they exist) and `WebSite` on the home page.
- `sitemap.xml` (spatie/laravel-sitemap) lists `/`, `/about`, `/privacy`, `/contact` and `/register`, regenerated on deploy.
- `robots.txt`: allow all, disallow `/account`, `/admin`, `/login`, `/email`, and reference the sitemap.
- `<meta name="robots" content="noindex">` on auth, account and admin pages.
- Semantic HTML: one `<h1>` per page, ordered headings, `<main>`, `<nav>`, descriptive link text, `alt` text on every image, and `lang="en"`.
- Clean URLs, no query-string pages for content. 301 redirects from `www` to apex (or the reverse) via Cloudflare.
- After launch: verify Google Search Console and Bing Webmaster Tools, and submit the sitemap. (This is a handover checklist item for GSPN's Google account.)
- Target keywords to work into copy naturally: "Adamawa diaspora", "Adamawa professionals abroad", "Adamawa indigenes", "Adamawa experts", "GSPN".

---

## 11. Performance budget

Measured on a mid-range Android phone over throttled 4G (Lighthouse mobile):

| Metric | Target |
|---|---|
| Lighthouse Performance (public pages) | ≥ 95 |
| LCP | < 2.0 s |
| CLS | < 0.05 |
| INP | < 200 ms |
| JS on Home / About / Privacy | **0 KB** of framework JS (plain Blade). Home loads ~2 KB of its own JS plus the globe chunk (~23 KB gzipped, d3-geo + land dots) when idle. Livewire loads only on /register, /contact and /account |
| CSS (gzipped) | < 35 KB |
| Fonts | 2 woff2 files, preloaded, < 120 KB total |
| Total page weight, Home | < 400 KB above the fold (hero photo, globe, fonts, CSS); < 650 KB after scrolling through every lazy photo |

How:
- Public content pages don't load Livewire. Livewire injects its script only on pages that render a component, so keep Home, About and Privacy component-free.
- Stats on the home page are cached (10 min). No database query blocks rendering beyond one cached read.
- `php artisan optimize`, `icons:cache`, `filament:optimize` and `view:cache` run on every deploy.
- Vite hashed assets with `Cache-Control: public, max-age=31536000, immutable` (via `.htaccess` plus a Cloudflare cache rule).
- Cloudflare: Brotli, HTTP/3, cache static assets at the edge. Don't cache HTML for logged-in routes.
- Neon region: pick the AWS region closest to the Truehost server location. Ask Truehost which data centre the plan runs in; if it's Europe, use `aws-eu-central-1` (Frankfurt). Use the **pooled** connection string.
- Database indexes: `member_profiles(lga_id)`, `(country_code)`, `(verification_status)`, `(experience_band)`, `(highest_qualification)`, `member_sector(sector_id)`, `contacts(status)`, plus a GIN index on `skills` if skill search becomes slow.

---

## 12. Hosting, deployment and operations

### 12.1 Truehost pre-purchase checklist (ask support before paying)

- [ ] PHP 8.3 or 8.4 available (selectable in cPanel)
- [ ] PHP extensions: `pdo_pgsql`, `pgsql`, `mbstring`, `intl`, `bcmath`, `gd` or `imagick`, `fileinfo`, `zip`, `curl`, `openssl`
- [ ] SSH access included on this plan
- [ ] Composer available (or allowed to run `composer.phar`)
- [ ] Cron jobs allowed, every minute
- [ ] **Outbound connections to port 5432 allowed** (Neon). Test with `php -r` + PDO over SSH right after purchase
- [ ] cPanel Git Version Control enabled
- [ ] Can set the domain's document root to a subfolder (`/home/user/gspn/public`)
- [ ] Server location (for the Neon region choice)

If outbound 5432 is blocked, or `pdo_pgsql` isn't available, fall back to a Truehost VPS.

### 12.2 Accounts (all in GSPN's name)

Domain registrar, Truehost, Cloudflare, Neon, Resend, GitHub (organisation `gspn-…` or the client's account), and Cloudflare R2 (same Cloudflare account). Use a shared GSPN admin email such as `tech@[domain]`, not anyone's personal inbox. LycanForge is added as a collaborator and removed at handover.

### 12.3 Neon

- Project region as in §11. Database `gspn`. Use the **pooled** host (`-pooler`) for the app.
- `.env`: `DB_CONNECTION=pgsql`, `DB_SSLMODE=require`.
- **Known gotcha:** if the host's `libpq` is old and lacks SNI support, connections fail with "Endpoint ID is not specified". Fix: add `options=endpoint=<endpoint-id>` to the connection (set via `DB_URL` or a `pgsql` options config).
- Use a Neon **branch** (`dev`) for local development, so production data never touches a laptop.

### 12.4 Queue and scheduler on shared hosting

There's no long-running worker on shared hosting, so drive everything from one cron entry:

```
* * * * * cd /home/USER/gspn && /usr/local/bin/php artisan schedule:run >> /dev/null 2>&1
```

In `routes/console.php`:
- `Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')->everyMinute()->withoutOverlapping();`
- `sitemap:generate` daily, `resend:sync-unsubscribes` nightly [P2], `model:prune` daily, and a stats cache warm every 10 minutes.

`QUEUE_CONNECTION=database`. Exports, imports, Resend contact syncs and broadcasts all run as queued jobs.

### 12.5 Deploy pipeline (GitHub Actions → SSH)

Triggered on push to `main`:
1. Checkout, `composer install --no-dev -o`, `npm ci && npm run build`.
2. Rsync the build to `/home/USER/gspn/releases/<sha>` (vendor plus `public/build` included; the host doesn't need Node).
3. Over SSH:
   - symlink `storage` and `.env`
   - run `php artisan migrate --force`
   - run `php artisan optimize`, `icons:cache` and `filament:optimize`
   - swap the `current` symlink
   - run `php artisan queue:restart`
4. Keep the last 3 releases.

The domain document root points to `/home/USER/gspn/current/public`. (Deployer's Laravel recipe does steps 2–3 if preferred.) cPanel Git Version Control with `.cpanel.yml` is the fallback if SSH from Actions is blocked.

### 12.6 Backups

- **Database:** a GitHub Actions scheduled workflow at 02:00 WAT daily runs `pg_dump` against Neon (direct, non-pooled connection), gzips the dump, encrypts it with `age` (key held by GSPN), and uploads it to the R2 bucket `gspn-backups`. A bucket lifecycle rule deletes objects after 14 days. Neon's own restore window is an extra safety net.
- **Certificates:** already on R2. Enable object versioning if available.
- **Restore drill:** before handover, restore the latest dump into a Neon branch and verify row counts. Document the steps in the README.

### 12.7 Monitoring (free)

- Laravel logs: `daily` driver, 14 days.
- Error alerts: a log channel that emails admins on `critical` (throttled), or Sentry's free tier if GSPN wants it.
- Uptime: a free monitor (e.g. UptimeRobot) on `/up` (Laravel health route), alerting to the GSPN tech email.
- Dashboard tile: failed jobs count, Resend daily send count.

---

## 13. Build plan

Start Tue 1 Dec. Each day ends with a deploy to production (behind a "coming soon" gate until Day 6).

### Phase 1: go live Sunday 6 Dec

**Day 1 (Tue 1 Dec): foundation and brand**
- [ ] Accounts created and DNS on Cloudflare. Resend domain verified (SPF, DKIM, DMARC)
- [ ] Truehost checks (§12.1), Neon project and dev branch, R2 buckets
- [ ] `laravel new gspn` (Laravel 13, Pest), Fortify, Filament 5 panel, Tailwind 4 + daisyUI 5 with the GSPN theme, fonts, blade-lucide-icons
- [ ] Separate Filament theme CSS (§4)
- [ ] Deploy pipeline working end to end (hello world on the real domain over HTTPS)
- [ ] Logo wordmark plus favicon, sent to Musa for approval

**Day 2 (Wed 2 Dec): data and public pages**
- [ ] Migrations, models, enums, seeders (LGAs, sectors with icons, contribution types, Super Admin)
- [ ] Layouts, `<x-seo>`, header and footer
- [ ] Home (all 9 sections, photo hero with globe), About, Privacy (draft), Contact (with enquiries)
- [ ] Sitemap, robots, OG image

**Day 3 (Thu 3 Dec): registration and auth**
- [ ] Livewire registration form, validation, consents log, Turnstile, honeypot, rate limits
- [ ] Fortify login, verify, reset, with daisyUI views
- [ ] Branded mail layout, plus verify and welcome emails via Resend

**Day 4 (Fri 4 Dec): member area**
- [ ] Account layout (sidebar and bottom tabs)
- [ ] Overview with the completeness score
- [ ] Profile, expertise (repeaters, skills tags), contribute, privacy (toggles, data download, deletion request), security pages

**Day 5 (Sat 5 Dec): admin**
- [ ] Filament MFA (email code) enforced
- [ ] Members resource: table, search, filters, view page, verify / reject / request-correction, notes, suspend, contact member
- [ ] Exporter (XLSX/CSV), duplicates tab, deletion-request handling
- [ ] Dashboard stats and charts. Enquiries resource. Settings resources (sectors, contribution types, admins). Activity log

**Day 6 (Sun 6 Dec): test and launch**
- [ ] Pest feature tests green (registration, auth gating, admin access, privacy rules, export permission)
- [ ] Lighthouse pass on Home and About (≥ 95 mobile); fix any regressions
- [ ] Manual run-through on a phone over mobile data
- [ ] Musa walkthrough and feedback round 1
- [ ] **Remove the coming-soon gate. Registration opens.** Share the link

### Phase 2: complete Sunday 13 Dec

**Days 7–8 (Mon 7 – Tue 8 Dec): outreach**
- [ ] Contacts model, Importer, Resend Contacts sync, Invitees and Members segments
- [ ] Registration links to existing contacts and moves them between segments
- [ ] Campaigns resource: draft, test send, send as Broadcast, status
- [ ] Resend webhook (signature-verified) plus nightly unsubscribe sync

**Days 9–10 (Wed 9 – Thu 10 Dec): certificates and hardening**
- [ ] Certificate uploads to private R2, admin review panel, signed URL preview, status emails
- [ ] Filtered-audience campaigns (stretch: cut first if behind)
- [ ] Security headers, final rate-limit review, `composer audit`, `npm audit`

**Days 11–13 (Fri 11 – Sun 13 Dec): handover** (note: Hacksat Connect is on Sat 12 Dec, so keep Friday and Sunday for this)
- [ ] Nightly backup workflow, plus a restore drill into a Neon branch
- [ ] Uptime monitor, error alerts
- [ ] README: architecture, local setup, `.env` reference, deploy, cron, backups and restore, common tasks
- [ ] Admin guide: short screen recordings of each admin feature
- [ ] Live training session with Musa and admins
- [ ] Musa feedback round 2, fixes
- [ ] Handover: transfer the repo, confirm all accounts are owned by GSPN, rotate secrets, remove LycanForge access. **The 30-day warranty starts.**

---

## 14. Acceptance criteria

**Phase 1**
- A visitor can register on a phone in about a minute (account and background only) and land in their account; with verification on, they first confirm their email.
- A new member is prompted to complete their profile, can save after any onboarding step, sign out, and resume at the first unfinished step.
- A member can complete every profile section, see the completeness score update, toggle privacy settings (logged in `consents`), download their data, and request deletion.
- No phone number or email address appears on any public page or in any public HTML source.
- An admin cannot reach `/admin` without an email OTP. A member cannot reach `/admin` at all.
- Admins can filter members by sector, country, LGA, qualification, experience and availability, verify a profile, contact a contactable member, and export the filtered list to Excel.
- Home page Lighthouse mobile scores are Performance ≥ 95, SEO 100 and Accessibility ≥ 95.

**Phase 2**
- An admin can import a CSV of emails, see accurate imported, duplicate and skipped counts, send an invitation broadcast, and see contacts move to "registered" when they sign up.
- A newsletter reaches the Members segment, every email has a working unsubscribe link, and unsubscribing updates the member's preference in GSPN.
- Members can upload certificates. Only admins can view them, through expiring links.
- A nightly encrypted backup exists in R2, and a restore has been tested.
- All accounts are owned by GSPN, and LycanForge access has been removed.

---

## 15. Open items (needed from Musa)

| # | Item | Needed by |
|---|---|---|
| 1 | Domain name choice (e.g. `gspn.ng`, `gspn.org.ng`, `gspnetwork.org`) | Day 1 |
| 2 | Official legal name of the body that owns GSPN (data controller for the privacy policy) | Day 2 |
| 3 | GSPN tech email address for account ownership | Day 1 |
| 4 | Admin names and emails | Day 5 |
| 5 | Logo approval | Day 1–2 |
| 6 | Approval of Home and About copy, plus the privacy policy | Day 5 |
| 7 | Existing diaspora email list(s) as CSV/Excel | Day 7 |
| 8 | Musa's surname (for documents) | Any |
| 9 | Truehost support answers (§12.1) | Before purchase |

---

## 16. Phase 2 roadmap (later, quoted separately)

- **Stakeholder portal:** organisation sign-up, admin approval, access levels, search over the fields members marked `share_with_partners`.
- **Connection requests:** a request explaining the organisation, purpose and engagement; the member accepts or declines; contact is shared only on acceptance; status tracking (Submitted → Under Review → Forwarded → Accepted / Declined → In Progress → Completed → Closed).
- **Public directory:** opt-in public profiles showing only approved fields.
- **Reports:** PDF reports, engagement outcomes.
- **Channels:** WhatsApp or SMS notifications.

The MVP schema already holds `share_with_partners` consent and a clean member model, so these modules can be added without a rebuild.
