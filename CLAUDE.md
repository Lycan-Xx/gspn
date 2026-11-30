# GSPN — Global Scholars & Professionals Network

Laravel app for LycanForge project LF-2026-007: a database of Adamawa State indigenes in the
diaspora (and returnees), an admin panel to search and verify it, and an outreach/newsletter system.

**The source of truth is `docs/GSPN-SPEC.md`.** Read it before changing behaviour.

## Stack

- PHP 8.4 (production: 8.3+), Laravel 13, Livewire 4, Filament 5 (admin at `/admin`)
- Tailwind CSS 4 + daisyUI 5 for the public site and member area (`resources/css/app.css`)
- Filament has its own theme (`resources/css/filament/admin/theme.css`). Never load daisyUI there.
- Laravel Fortify (headless) for member login, email verification and password reset
- Icons: Lucide via `mallardduck/blade-lucide-icons` (`<x-lucide-sprout class="size-5" />`)
- PostgreSQL on Neon in production; SQLite is fine locally
- Mail: Resend. Files: Cloudflare R2 (`r2` disk). Hosting: Truehost shared cPanel

## Commands

```bash
php artisan migrate:fresh --seed   # rebuild DB with lookups, super admin and demo members (local only)
php artisan test                   # run the test suite
npm run dev                        # Vite dev server
npm run build                      # production assets
php artisan serve                  # http://localhost:8000
```

## Conventions

- Enums live in `app/Enums` and are stored as strings (no database enum types).
- Roles: `member`, `admin`, `super_admin` on `users.role`. Only admins reach the Filament panel.
- Member data lives on `member_profiles` (1:1 with `users`). Lookups: `lgas`, `sectors`, `contribution_types`.
- Every consent change is appended to `consents`; the current state is on `member_profiles`.
- Never render a member's phone or email on a public page.
- Public content pages (home, about, privacy) must not load Livewire, to keep them JavaScript-free.
- Commits are authored by Lycan-Xx only. No co-author or AI attribution lines.
