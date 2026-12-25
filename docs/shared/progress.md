# Progress — Basic PHP Application

> Layer 3 shared state (canonical for current status, phase tracker, task
> history, test log, and next steps). Update at the end of every run in
> `docs/stages/05_document`.
> Gate rule: code → tests pass → manual verify → docs updated → next stage.
> Q&A and decisions: `docs/_config/decisions.md`; locked scope:
> `docs/_config/requirements.md` §2.

## Current Status

- **Phase:** Phases 0–14 complete — design system, clay auth, triangle motion, Google SSO, email verification/welcome/password reset OTP, Google-created account welcome email
- **ICM:** Active from project start (2026-12-22); every phase ran through the staged ICM loop in `docs/stages/`
- **Status:** Suite green (178/178); email OTP verification/welcome email/password reset implemented 2026-12-25 (Composer `phpmailer/phpmailer` v7.5.0, session-only pending registration, hashed OTPs, `password_reset_otps`, `session_version` session invalidation; manual curl smoke 208/0 using a local SMTP catcher; live SMTP delivery with real credentials in local `.env` confirmed working end-to-end 2026-12-25); Google-created accounts now receive one Google-specific welcome email best-effort on actual auto-creation (returning/linked/failed callbacks excluded; failure logged only; manual CLI + local SMTP catcher harness 20/20); Google SSO live sign-in verified 2026-12-24; dev DB wiped again 2026-12-25 on user request (all 4 tables kept, 0 rows, identities reset; two pre-existing orphan uploads left); auth/API protection model unchanged (`docs/_config/architecture.md` §5); all pages follow `docs/_config/design-system.md`; feature hardening deferred to a future session starting at `01_plan`
- **Last updated:** 2026-12-25

## Phase Tracker

| Phase | Name                                            | Status      | Tests | Verified | Docs |
|-------|-------------------------------------------------|-------------|-------|----------|------|
| 0     | Planning & environment setup                    | Done        | N/A   | Done     | Done |
| 1     | Skeleton, config, DB layer, migrations, harness | Done        | 10/10 | Done     | Done |
| 2     | HTTP core, views, home, errors, health          | Done        | 36/36 | Done     | Done |
| 3     | Auth, sessions, CSRF & remember-me              | Done        | 68/68 | Done     | Done |
| 4     | Notes CRUD (owner-scoped)                       | Done        | 84/84 | Done     | Done |
| 5     | Search & pagination                             | Done        | 95/95 | Done     | Done |
| 6     | File attachments                                | Done        | 112/112 | Done   | Done |
| 7     | JSON API                                        | Done        | 120/120 | Done   | Done |
| 8     | Final audit, regression & docs                  | Done        | 120/120 | Done   | Done |
| 9     | Design system & UI consistency refactor         | Done        | 124/124 | Done   | Done |
| 10    | Claymorphism auth pages + animated glass bg     | Done        | 126/126 | Done   | Done |
| 11    | Auth background neutral triangle shapes         | Done        | 127/127 | Done   | Done |
| 12    | Google SSO (OAuth 2.0 / OIDC)                   | Done        | 143/143 | Done (live verified 2026-12-24) | Done |
| 13    | Email OTP verification, welcome email & password reset | Done | 173/173 | Done (208/0 curl smoke; live SMTP verified 2026-12-25) | Done |
| 14    | Google-created account welcome email               | Done        | 178/178 | Done (20/20 manual CLI+SMTP harness 2026-12-25) | Done |

## Phase 0 Tasks

- [x] Create project directory
- [x] Initialize ICM workspace (`AGENTS.md` / `CONTEXT.md`, `docs/_config/`,
      `docs/shared/`, `docs/stages/`, `docs/setup/`, `docs/_templates/`,
      `docs/skills/`)
- [x] Environment audit (PHP modules, PostgreSQL, Composer, servers)
- [x] Complete Q&A and lock design decisions
- [x] Update requirements, architecture, phase plan, and testing plan
- [x] User installs PostgreSQL PHP driver:
      `sudo apt update && sudo apt install -y php8.5-pgsql`
- [x] Verify `php -m | grep -i pgsql` shows `pdo_pgsql` and `pgsql`
- [x] Approve start of Phase 1

## Phase 1 Tasks

- [x] Provision role `basic_php_app` and databases `basic_php_app` +
      `basic_php_app_test`
- [x] Create directory skeleton and `.env` / `.env.example` / `.gitignore`
- [x] Implement `Config`, `Database`, `Migrator`, `bootstrap.php`, autoloader
- [x] Write idempotent `database/schema.sql` and `bin/migrate.php`
- [x] Build `tests/run.php` runner and Phase 1 test files
- [x] `php -l`, migrate dev + test DBs, tests green

## Phase 2 Tasks

- [x] Implement `HttpException`, `Request`, `Response`, `Router`, `View`
- [x] Implement `HomeController`, `ApiController::health`, front controller
- [x] Create layout, home, 404/405/500 templates and `public/css/app.css`
- [x] Write Phase 2 tests (Request, Router, Response, View, Controllers)
- [x] Manual curl validation: `/`, `/api/health`, `/missing`, `POST /`, CSS
- [x] Full suite green (36 passed, 0 failed)

## Phase 3 Tasks

- [x] Implement `Validator`, `Flash`, `Csrf`, `UserRepository`,
      `RememberTokenRepository`, `Auth`, `RememberMe`
- [x] Implement `AuthController`, register/login templates, nav auth state,
      flash rendering, logout form
- [x] Wire routes `/register`, `/login`, `/logout`; remember-me auto-login +
      rotation in front controller; 403 error page for CSRF failures
- [x] Tests: validation, hashing, duplicate username, login/logout, CSRF,
      remember-me issue/validate/rotate/expire/revoke (68 passed)
- [x] Manual curl: register, duplicate 422, missing CSRF 403, login with
      remember cookie, rotation on reuse, logout revokes token; cookie flags
      HttpOnly + SameSite=Lax verified

## Phase 4 Tasks

- [x] Implement `NoteRepository` (create/find/list/update/delete, owner-scoped,
      newest-first)
- [x] Implement `NoteController` (auth guard, CSRF, validation, CRUD actions)
- [x] Create `notes/index.php`, `notes/form.php`, `notes/show.php`
- [x] Wire `/notes`, `/notes/create`, `/notes/{id}`, `/notes/{id}/edit`,
      `/notes/{id}/delete`; login redirects to `/notes`
- [x] Tests: repository CRUD/isolation/ordering/updated_at + controller
      auth/CSRF/validation/isolation (84 passed)
- [x] Manual curl with two users: CRUD works, foreign show/edit/delete 404,
      missing CSRF 403, delete removes note

## Phase 5 Tasks

- [x] Add `Paginator` with page clamping and offset/metadata helpers
- [x] Add `NoteRepository::searchForUser()` / `countForUser()` with ILIKE
      title+body search, escaped `%`/`_` literals, owner scope, limit/offset
- [x] Update `NoteController::index` and `notes/index.php` with search form,
      10-per-page list, pagination links preserving `q`
- [x] Tests: repository search/special chars/slicing + controller search,
      pagination, preserved query, out-of-range pages (95 passed)
- [x] Manual curl with 12 notes: page 1/2, search, preserved q, special chars,
      far page clamped

## Phase 6 Tasks

- [x] Implement `Upload` (extension + finfo MIME match, 2 MB limit, random
      stored name outside public, delete/resolve with traversal guard)
- [x] Add `Response::file()` download headers; extend `Request::fromGlobals()`
      to use `$_POST` for multipart form fields (CSRF on multipart forms)
- [x] Extend `NoteRepository` create/update for attachment columns; update
      `NoteController` upload/replace/delete cleanup and owner-only download
- [x] Update form (multipart + attachment field/current link) and show
      (download card); wire `GET /notes/{id}/attachment`
- [x] Tests: Upload valid/invalid/oversize/traversal/delete + controller
      upload/download/auth/replace/keep/validation/delete cleanup (112 passed)
- [x] Manual curl: invalid PHP rejected 422, PNG upload/download bytes match,
      foreign download 404, delete removes file, no upload leftovers

## Phase 7 Tasks

- [x] Rewrite `ApiController` with `health`, `csrf`, `index`, `store`, `show`,
      `update`, `destroy`; JSON success/error envelopes; header CSRF check
- [x] Wire `/api/health`, `/api/csrf`, `/api/notes` (GET/POST),
      `/api/notes/{id}` (GET/PUT/DELETE); JSON error responses for `/api/*`
      paths in front controller catch blocks
- [x] Update `tests/ControllerTest` for new `ApiController` constructor
- [x] Write `tests/ApiTest.php`: 401 unauth, 403 missing/wrong CSRF header,
      csrf token endpoint, list q/page metadata, 201 create + 422 validation,
      owner show/update/delete 200/204, 404 foreign/missing, error envelope
      shape, attachment cleanup on API delete (120 passed)
- [x] Manual curl cookie-jar flow: 403 without header, 201 create, 200 show,
      200 update, 422 validation, search meta, 204 delete, 404 after delete,
      401 unauth, 200 public health, JSON 404/405 for unknown API routes

## Phase 8 Tasks

- [x] `php -l` clean on all 47 PHP files
- [x] Dropped test schema, ran full suite twice from clean DB: 120 passed both,
      outputs identical; `php bin/migrate.php` idempotent on dev + test DBs
- [x] Manual acceptance walk (criteria 1–9): home 200, unknown 404, health 200,
      register/login/remember-me auto-login + rotation/logout, wrong password
      422, 11 notes paginated + search, attachment upload/download/delete and
      file removed, owner isolation HTML + API, API CSRF/401/403/404/201/204
- [x] Cleaned manual test users, notes, and upload files; no leftovers
- [x] Updated `docs/shared/progress.md`, `AGENTS.md` / `CONTEXT.md`,
      `docs/_config/testing.md`; final acceptance checklist ticked

## Phase 9 Tasks

- [x] Design Q&A locked: bold/colorful maroon + ink palette with tinted accents,
      Cormorant Garamond + Inter, crisp flat borders, sidebar after login,
      Bootstrap Icons, tokens/classes/partials, refactor all pages
- [x] Write canonical `docs/_config/design-system.md` (principles, tokens, shells,
      page patterns, component recipes, partial contracts, do/don't, new-page
      checklist)
- [x] Implement design tokens + `app-*` component classes in `public/css/app.css`
- [x] Add layout-less `View::partial()` and shared partials: `flash`,
      `form-errors`, `page-header`, `empty-state`, `sidebar-nav`, `error-state`
- [x] Refactor `layout.php` (public navbar vs authenticated sidebar + mobile
      offcanvas), home, auth, notes index/view/form, error templates; load
      Cormorant Garamond, Inter, Bootstrap Icons CDN
- [x] Add `tests/DesignSystemTest.php` (partial escaping/contracts, shell
      switching, authenticated note page classes, doc/tokens presence)
- [x] `php -l` clean on all 64 PHP files; suite 124 passed, 0 failed
- [x] Manual curl smoke: public home/login/404, CSS 200, logged-in sidebar +
      empty state + note create/show/edit markup, API still 200; test user
      cleaned, existing user data left untouched

## Phase 10 Tasks

- [x] Add `layout_auth.php`: full-viewport auth stage with no navigation
      header/sidebar/footer, flash partial only + content
- [x] Add animated tinted-glass background: exactly 3 `.auth-string` elements,
      each one non-tiled single-path SVG string (`a`/`b`/`c`, white/gray paths,
      1440x200 no-repeat), flowing top-to-bottom via GPU `translate3d(-18vh →
      118vh)` over 10s linear with staggered delays `-3.33s`/`-6.67s` so only
      2–3 strings are visible; monochrome black/charcoal stage + gray
      `.auth-glass` (`backdrop-filter` blur/saturate 0.35; solid dark fallback);
      reduced-motion slows to 18s (delays -6s/-12s) and global clamp excludes
      `.auth-string`, so the flow always runs
- [x] Redesign login + register templates as dark claymorphism: charcoal
      `.auth-clay-card` (light text, border, layered dark/light clay shadows),
      dark inset `.clay-input` fields, dark `.clay-check` checkbox, light
      labels/help/switch links, alerts with dark clay shadows; maroon stays
      only on `.clay-icon` and `.clay-btn`; clay tokens/shadows/radii in
      `app.css` match the black-tinted background
- [x] `AuthController` renders login/register (GET + validation errors) with
      `layout_auth`; keep CSRF, remember checkbox, field names, error/old data
- [x] Update `docs/_config/design-system.md` (§4 auth exception, §5.5 clay/glass
      pattern, clay tokens, do/don't, checklist) and docs pointers
- [x] Add `DesignSystemTest` cases for auth clay markup/escaping/no-nav and
      clay CSS/SVG assets; suite 126 passed, 0 failed; lint clean (66 files)
- [x] Manual curl: `/login` 200 (auth-page, 3 string elements, glass, clay, no navbar),
      `/register` 200 (clay, 3 inputs, CSRF, no navbar), CSS + all string SVGs 200,
      `/api/health` 200
- [x] Verified live in headless Firefox WebDriver (normal + reduced motion):
      transforms advance continuously at 10s/18s, 2–3 strings visible on
      screen, dark card/input computed colors applied; tests assert 3
      `.auth-string` spans/asset files and updated keyframes/colors

## Phase 11 Tasks

- [x] Add 12 `.auth-shape` spans inside `.auth-shapes` in `layout_auth.php`
      (shared by login/register, decorative within existing `.auth-anim`)
- [x] Add auth-scoped neutral grey shape tokens `--auth-shape-light/mid/dim/deep`
      and CSS `clip-path` triangle shapes sized 28–36px (`--auth-shape-size`)
- [x] Add three GPU-friendly, seamless transform loops (`auth-shapes-rotate`,
      `auth-shapes-drift`, `auth-shapes-pulse`, 17–29s ease-in-out, negative
      delays, 360deg loop closure, scales 0.92–1.1) with `will-change: transform`
      on shapes only; neutral shape tokens live in `:root` beside clay tokens
- [x] Extend reduced motion to freeze shapes (`animation: none !important`,
      `will-change: auto`) while the auth string flow stays slowed
- [x] Add `DesignSystemTest` coverage for 12 shapes on both auth pages, size
      range, triangle clip-path, keyframes, and reduced-motion freeze
- [x] Update `docs/_config/design-system.md` §5.5 and
      `docs/_config/decisions.md`; suite 127 passed, 0 failed; lint clean
- [x] Manual curl: `/login` + `/register` 200 with 12 shapes + 3 strings each,
      `/css/app.css` 200; static CSS/geometry spot-check
- [x] Addressed code-reviewer findings: closed drift/pulse keyframe rotation
      seams at ±360deg, removed dead animation fallback vars, moved neutral
      shape tokens to `:root`, strengthened `DesignSystemTest` (z-order,
      transform-only keyframes, seamless loops, composed 25–40px bounds,
      reduced-motion media scope), added Phase 11 to `docs/_config/testing.md`
- [x] Re-layered `.auth-shapes` after `.auth-glass` (`z-index: 0`, above tint
      and strings) and below `.auth-stage` (`z-index: 1`, clay card) so
      triangles render crisp; test updated to enforce layer order
- [x] Randomized shape placement per render: `layout_auth.php` shuffles 12
      unique slots from CSS pool `.auth-slot--1`…`--24`; replaced fixed
      `top`/`left` on shape modifiers with slot rules
- [x] Reduced motion now slows shape loops 2.5× (`--auth-shape-slowdown`)
      instead of freezing; `.auth-shape` excluded from global duration clamp;
      tests, `docs/_config/design-system.md`, `testing.md`, decisions updated
- [x] Motion tuning from user feedback: base sizes 24–30px, loops faster
      13–21s, keyframes now animate opacity (0.35×–1.3× base) and scale
      0.9–1.2 (composed 21.6–36px), reduced-motion slowdown reduced to 1.5×;
      tests expanded and Firefox normal/reduced-motion computed checks pass

## Phase 12 Tasks

- [x] Plan approved (2026-12-24): Google OAuth 2.0 Authorization Code + PKCE/state/nonce, auto-create + verified-email link, PHP sessions kept, `php8.5-curl`, buttons on login/register when configured
- [x] Schema: `users.email`, `users.google_sub`, nullable `password_hash`, partial unique indexes; idempotent `ALTER TABLE` additions; migrated dev + test DBs twice
- [x] Added `HttpClient` + `CurlHttpClient` (TLS verify, timeouts), `GoogleAuth` (state/nonce/PKCE, token exchange, ID token claim validation, account resolution), `GoogleAuthController`, routes `POST /auth/google` + `GET /auth/google/callback`
- [x] Updated `UserRepository` (find by sub/email, link, createGoogleUser, usernameExists), `Auth` (null-password guard), `AuthController` (googleEnabled flag), login/register templates (clay Google button + divider, CSRF POST), `app.css` clay styles, `.env.example` / `.env` keys
- [x] `tests/GoogleAuthTest.php` (16 tests incl. `CurlHttpClient` deprecation regression, fake `HttpClient`); suite 143 passed, 0 failed; `php -l` clean
- [x] Live callback hotfix: removed deprecated `curl_close()` from `CurlHttpClient` (PHP 8.5 converted its deprecation to an ErrorException under the project error handler); restart server after installing `php8.5-curl` so the long-running process loads the extension
- [x] Verified curl extension; smoke: buttons hidden without config, unconfigured start flash, configured server :8001 redirect to Google with correct params, CSRF 403, bad-state callback flash, password login + API unaffected; smoke user cleaned; :8001 stopped
- [x] Docs updated: requirements FR-16/schema, architecture routes/layout, design-system §5.5, conventions OAuth rules, environment curl, testing Phase 12, decisions log
- [x] Live Google consent walkthrough (2026-12-24): user completed Google sign-in after hotfix; callback succeeded and two Google-linked users exist in dev DB; credentials live only in local `.env`

## Phase 13 Tasks

- [x] Plan approved (2026-12-25): registration email + 6-digit OTP (session-only pending, no user row until verified), welcome email, password reset via OTP; Composer + PHPMailer; dev DB fresh-start wipe
- [x] Installed `phpmailer/phpmailer` v7.5.0 via Composer (`composer.json`/`composer.lock`; `vendor/` gitignored); `bootstrap.php` requires autoload; `.env.example` documents `SMTP_*`/`MAIL_FROM_*` keys
- [x] Schema: `users.email_verified_at`, `users.session_version` (default 1, Google backfill), `password_reset_otps`; migrated dev + test DBs twice each cleanly
- [x] Implemented `Otp`, `Registration`, `PasswordReset`, `Mail/*`, `PasswordResetRepository`, `RegistrationController`, `PasswordResetController`; wired routes `/register/verify`, `/register/verify/resend`, `/forgot-password`, `/reset-password`; updated `Auth`/`UserRepository` for username-or-email login, `session_version`, `email_verified_at`
- [x] UI: email field on register; "Username or email" + Forgot link on login; new clay `layout_auth` pages `verify-email`, `forgot-password`, `reset-password`; CSS `.clay-input--otp`, `.auth-clay__forgot`, `.auth-clay__resend`
- [x] Tests: new `EmailTest`, `RegistrationTest`, `PasswordResetTest`, `tests/helpers.php` (`FakeMailer` + verified-user fixtures); updated auth/note/API/design/Google/migrate tests + runner; suite 173/173, lint clean on 36 changed/new PHP files
- [x] Verification: dev DB wiped (4 tables kept, 0 rows); local SMTP catcher + process-env overrides captured OTP/welcome mails; curl smoke 208/0 (registration/OTP/welcome, refresh restart, resend cooldown, username/email login, logout, forgot/reset invalidation, new auth design/assets, notes/API regressions); cleanup 0 rows/no smoke uploads/servers stopped; two pre-existing orphan uploads untouched
- [x] Docs updated: `requirements.md` (FR-17/FR-18, schema, acceptance), `architecture.md`, `conventions.md`, `design-system.md` §5.5, `environment.md`, `testing.md` Phase 13, `decisions.md`, `docs/shared/glossary.md`, `AGENTS.md`, `CONTEXT.md`, this file
- [x] Live SMTP: user configured real SMTP credentials in local `.env` only and confirmed the feature works end-to-end 2026-12-25; docs updated to record live delivery and the 1 verified dev test account left in place; feature hardening deferred to a future session starting at `01_plan`

## Phase 14 Tasks

- [x] Plan approved (2026-12-25): Google-created accounts receive one Google-specific welcome email only on actual auto-creation; best-effort with logged failure; returning/linking/failed callbacks excluded; no schema/UI changes
- [x] Build: injected `Mailer` + `EmailTemplates` into `GoogleAuth` (`createUser()` returns created flag; `sendWelcome()` logs failures); added `EmailTemplates::welcomeGoogle()` with escaped `loginInstruction` in `templates/emails/welcome.php`; rewired `public/index.php` to share mailer/templates
- [x] Tests: 5 new `GoogleAuthTest` cases (new/returning/linking/failure/conflict) + `EmailTest` Google welcome copy/escaping; suite 178/178, lint clean on changed files
- [x] Verification: `/api/health` + `/login` 200; CLI fake-Google + real PHPMailer + local SMTP catcher harness 20/20 (one Google welcome via SMTP, no resend/link/failure emails, failure logged, login succeeds); test DB cleaned (`gwsmoke_users=0`), catcher stopped; dev DB untouched
- [x] Docs updated: `requirements.md` v1.3 (FR-16/AC 9), `architecture.md` §5, `conventions.md`, `testing.md` Phase 14/checklist, `decisions.md`, this file; stage outputs cleaned

## Environment Blocker

Resolved 2026-12-22: `pdo_pgsql` and `pgsql` now loaded in PHP 8.5.4.
Role `basic_php_app` owns `basic_php_app` and `basic_php_app_test`; credentials
live in local `.env` only. Resolved 2026-12-24: `php8.5-curl` installed
(`curl` loaded); Google Cloud OAuth Web client created and real keys placed
only in local `.env`; live Google consent verified 2026-12-24 (restart the
PHP server after installing extensions).

2026-12-25: Composer dependencies installed into local `vendor/`
(`phpmailer/phpmailer` v7.5.0; Composer CLI is not installed globally, so a
local Composer phar was used; `composer install` is required on fresh
checkout). SMTP keys are documented in `.env.example`; real SMTP credentials
were added to local `.env` only and live delivery was verified 2026-12-25
(initial smoke had used a local SMTP catcher via process-env overrides). Dev DB
was wiped 2026-12-25 (`users`, `remember_tokens`, `notes`,
`password_reset_otps` truncated; all 4 tables kept); live verification created
1 verified dev account, then a second user-requested wipe on 2026-12-25
truncated all 4 tables again (2 users removed, 0 rows, identities reset); two
pre-existing orphaned `storage/uploads/` files were left untouched.

## Test Log

| Date       | Phase | Command | Result | Notes                               |
|------------|-------|---------|--------|-------------------------------------|
| 2026-12-22 | 0     | N/A     | N/A    | Planning only; no code yet          |
| 2026-12-22 | 0     | `php -m`| Fail   | `pdo_pgsql` missing; install needed |
| 2026-12-22 | 0     | `php -m \| grep -i pgsql` | Pass | `pdo_pgsql` + `pgsql` loaded |
| 2026-12-22 | 1     | `php -l` all files | Pass | 10 PHP files clean |
| 2026-12-22 | 1     | `php bin/migrate.php` (dev) | Pass | `basic_php_app` migrated |
| 2026-12-22 | 1     | `php bin/migrate.php test` | Pass | `basic_php_app_test` migrated |
| 2026-12-22 | 1     | `php tests/run.php` | Pass | 10 passed, 0 failed, exit 0 |
| 2026-12-22 | 2     | `php -l` all files | Pass | Clean |
| 2026-12-22 | 2     | `php tests/run.php` | Pass | 36 passed, 0 failed, exit 0 |
| 2026-12-22 | 2     | `curl -i /` | Pass | 200 HTML home page |
| 2026-12-22 | 2     | `curl -i /api/health` | Pass | 200 `{"status":"ok"}`, JSON type |
| 2026-12-22 | 2     | `curl -i /missing` | Pass | 404 HTML error page |
| 2026-12-22 | 2     | `curl -i -X POST /` | Pass | 405 HTML error page |
| 2026-12-22 | 3     | `php -l` all files | Pass | Clean |
| 2026-12-22 | 3     | `php tests/run.php` | Pass | 68 passed, 0 failed, exit 0 |
| 2026-12-22 | 3     | curl register/login/logout | Pass | 302 redirects, hashed password stored |
| 2026-12-22 | 3     | curl duplicate register | Pass | 422 with error message |
| 2026-12-22 | 3     | curl POST login without CSRF | Pass | 403 rejected |
| 2026-12-22 | 3     | curl remember-me reuse | Pass | auto-login + token rotated; HttpOnly + SameSite=Lax |
| 2026-12-22 | 3     | curl logout | Pass | session cleared, cookie cleared, DB tokens 0 |
| 2026-12-22 | 4     | `php -l` all files | Pass | Clean |
| 2026-12-22 | 4     | `php tests/run.php` | Pass | 84 passed, 0 failed, exit 0 |
| 2026-12-22 | 4     | curl notes CRUD (two users) | Pass | create/view/edit/delete; list newest-first |
| 2026-12-22 | 4     | curl foreign note access | Pass | show/edit/delete all 404, row intact |
| 2026-12-22 | 4     | curl POST note without CSRF | Pass | 403 rejected |
| 2026-12-22 | 4     | curl unauth GET /notes | Pass | 302 to /login |
| 2026-12-22 | 5     | `php -l` all files | Pass | Clean |
| 2026-12-22 | 5     | `php tests/run.php` | Pass | 95 passed, 0 failed, exit 0 |
| 2026-12-22 | 5     | curl 12 notes page 1/2 | Pass | 10 per page, newest-first, Page 1/2 of 2 |
| 2026-12-22 | 5     | curl search `?q=NEEDLE` | Pass | case-insensitive title/body filter |
| 2026-12-22 | 5     | curl search + page 2 | Pass | pagination links preserve `q` |
| 2026-12-22 | 5     | curl `?q=%25` and `?page=999` | Pass | literal %, far page clamped safely |
| 2026-12-22 | 6     | `php -l` all files | Pass | Clean |
| 2026-12-22 | 6     | `php tests/run.php` | Pass | 112 passed, 0 failed, exit 0 |
| 2026-12-22 | 6     | curl multipart invalid attachment | Pass | 422 `File type is not allowed.` |
| 2026-12-22 | 6     | curl multipart PNG upload | Pass | 302; random file in storage/uploads |
| 2026-12-22 | 6     | curl owner download | Pass | 200 image/png, bytes match, attachment filename |
| 2026-12-22 | 6     | curl foreign download | Pass | 404 |
| 2026-12-22 | 6     | curl delete note with file | Pass | file removed, uploads dir empty |
| 2026-12-22 | 7     | `php -l` all files | Pass | Clean |
| 2026-12-22 | 7     | `php tests/run.php` | Pass | 120 passed, 0 failed, exit 0 |
| 2026-12-22 | 7     | curl api login + `/api/csrf` | Pass | token matches session CSRF |
| 2026-12-22 | 7     | curl API create without CSRF header | Pass | 403 `invalid_csrf` JSON |
| 2026-12-22 | 7     | curl API CRUD + validation | Pass | 201/200/422/204 + list meta; 404 after delete |
| 2026-12-22 | 7     | curl API unauth/unknown/wrong method | Pass | 401/404/405 JSON envelopes; health public 200 |
| 2026-12-22 | 8     | `php -l` all 47 PHP files | Pass | Clean |
| 2026-12-22 | 8     | clean test DB + `php tests/run.php` x2 | Pass | 120 passed both runs, identical output, exit 0 |
| 2026-12-22 | 8     | `php bin/migrate.php` dev/test x2 | Pass | Idempotent on both DBs |
| 2026-12-22 | 8     | curl acceptance walk (home/404/health) | Pass | 200 / 404 / 200 JSON |
| 2026-12-22 | 8     | curl auth + remember-me rotation + logout | Pass | auto-login 200, token rotated, logout -> /notes 302 |
| 2026-12-22 | 8     | curl 11 notes paging/search + isolation | Pass | Page 1/2 of 2; needle 1 match; user B 404 + empty list |
| 2026-12-22 | 8     | curl attachment upload/download/delete | Pass | 302; 200 text/plain 22 bytes; file removed |
| 2026-12-22 | 8     | curl API CSRF/CRUD/401/404 | Pass | 403/201/204/401/404 JSON envelopes |
| 2026-12-22 | 8     | cleanup + leftovers check | Pass | test users/notes removed; uploads 0; no test-uploads |
| 2026-12-22 | 9     | `php -l` all 64 PHP files (incl. templates) | Pass | Clean |
| 2026-12-22 | 9     | `php tests/run.php` | Pass | 124 passed, 0 failed, exit 0 |
| 2026-12-22 | 9     | curl public pages + `/css/app.css` | Pass | home public-nav/hero/features; login auth-card; 404 error-state; CSS 200 (25 KB) |
| 2026-12-22 | 9     | curl logged-in shell + notes pages | Pass | sidebar+offcanvas, active nav, empty-state, note-card, show page-header/actions/CSRF, edit multipart |
| 2026-12-22 | 9     | curl `/api/health` + `/api/csrf` | Pass | API unaffected; design_curl_user removed |
| 2026-12-22 | 10    | `php -l` all 66 PHP files | Pass | Clean |
| 2026-12-22 | 10    | `php tests/run.php` | Pass | 126 passed, 0 failed, exit 0 |
| 2026-12-22 | 10    | curl `/login` + `/register` | Pass | auth-page + 3 strings + glass + clay card/inputs/CSRF; no public-nav/sidebar/footer |
| 2026-12-22 | 10    | curl auth SVG/CSS assets + `/api/health` | Pass | both SVGs 200, CSS 200 (35 KB), health 200 |
| 2026-12-22 | 10    | Firefox WebDriver animation check (normal + `ui.prefersReducedMotion=1`) | Pass | `.auth-string` transforms advance continuously; 14s/22s/30s and 24s/34s/44s states running; mirrored layer active |
| 2026-12-22 | 10    | Firefox WebDriver final auth check (3 single-path strings, dark clay card) | Pass | 2–3 strings visible across 6 samples; 10s transforms advance; dark card/input/title computed colors and 3 SVG assets verified; suite 126/126, lint clean |
| 2026-12-23 | 11    | `php -l` templates/layout_auth.php + tests/DesignSystemTest.php | Pass | Clean |
| 2026-12-23 | 11    | `php tests/run.php` | Pass | 127 passed, 0 failed, exit 0 |
| 2026-12-23 | 11    | curl `/login`, `/register`, `/css/app.css` | Pass | 200 each; 12 shapes + 3 strings per auth page; CSS brace balance 239/239 |
| 2026-12-23 | 11    | Randomization + reduced-motion slow check | Pass | Each render gets 12 unique `.auth-slot--N` from 1–24; shape slowdown 2.5× under reduced motion; suite 127/127 |
| 2026-12-24 | 12    | `php -m \| grep -i curl` + `function_exists('curl_init')` | Pass | `curl` loaded, true |
| 2026-12-24 | 12    | `php -l` 10 changed/new PHP files | Pass | Clean |
| 2026-12-24 | 12    | `php bin/migrate.php` + `test`, each ×2 | Pass | Idempotent on dev + test DBs |
| 2026-12-24 | 12    | `php tests/run.php` | Pass | 142 passed, 0 failed, exit 0 (15 new Google SSO tests) |
| 2026-12-24 | 12    | curl `/login`, `/register` without Google config | Pass | 200; no `/auth/google`; 12 shapes + 3 strings preserved |
| 2026-12-24 | 12    | curl unconfigured `POST /auth/google` (with CSRF) | Pass | 302 `/login`; flash "Google sign-in is not configured." |
| 2026-12-24 | 12    | configured :8001: buttons visible + CSRF | Pass | `/auth/google` form on login/register; POST without CSRF 403 |
| 2026-12-24 | 12    | configured :8001: `POST /auth/google` | Pass | 302 to accounts.google.com with client_id, redirect_uri, response_type=code, scope, state, nonce, S256 challenge, prompt=select_account |
| 2026-12-24 | 12    | configured :8001: bad-state callback | Pass | 302 `/login`; flash "Google sign-in failed. Please try again." |
| 2026-12-24 | 12    | password auth + API regression smoke | Pass | register 302 `/login`, login 302 `/notes`, `/api/csrf` 200, health 200, unauth `/api/notes` 401; smoke user deleted (`DELETE 1`), :8001 stopped |
| 2026-12-24 | 12    | lint/suite after docs prep | Pass | 142 passed, 0 failed, exit 0 |
| 2026-12-24 | 12    | live Google callback (user) — first attempt | Fail | Server started before curl install: "curl extension is required"; server restarted |
| 2026-12-24 | 12    | live Google callback (user) — second attempt | Fail | Google exchange ran but `finally curl_close()` triggered PHP 8.5 deprecation → ErrorException; removed `curl_close()` |
| 2026-12-24 | 12    | `php -l` + `php tests/run.php` after hotfix | Pass | 143 passed, 0 failed, exit 0 (new CurlHttpClient regression test) |
| 2026-12-24 | 12    | CLI `CurlHttpClient` GET `http://localhost:8000/api/health` | Pass | 200 `{"status":"ok"}` |
| 2026-12-24 | 12    | live Google consent retry after hotfix | Pass | User confirmed working; Google-linked user(s) created in dev DB; callback logs show success |
| 2026-12-25 | 13    | plan approval | Pass | Scope approved: Composer PHPMailer, session-only pending, dev fresh start |
| 2026-12-25 | 13    | `php -l` 36 changed/new PHP files | Pass | Clean |
| 2026-12-25 | 13    | `php bin/migrate.php` + `test`, each ×2 | Pass | Idempotent on dev + test DBs; 4 tables incl. `password_reset_otps` |
| 2026-12-25 | 13    | `php tests/run.php` | Pass | 173 passed, 0 failed, exit 0 (30 new tests) |
| 2026-12-25 | 13    | dev DB wipe `TRUNCATE users, remember_tokens, notes, password_reset_otps RESTART IDENTITY CASCADE` | Pass | 0 rows; all 4 tables kept; two pre-existing orphan uploads untouched |
| 2026-12-25 | 13    | curl smoke: registration/OTP/welcome | Pass | 208/0 suite total; invalid email 422, CSRF 403, no user row before verify, refresh 302 `/register` restart, wrong OTP 422, resend cooldown 422 then new code, valid OTP creates verified user + welcome mail |
| 2026-12-25 | 13    | curl smoke: login/logout/Google button | Pass | Username + uppercase email login 302 `/notes`; logout 302 `/login`; Google button shown when configured; `GoogleAuthTest` green |
| 2026-12-25 | 13    | curl smoke: forgot/reset password | Pass | Unknown/ineligible generic + no mail; known OTP mail; wrong code 422; valid reset 302 `/login`; old password fails/new works; reused code rejected; `session_version` bumped; remember tokens/reset rows deleted; old session + remember cookie invalid |
| 2026-12-25 | 13    | curl smoke: auth design/assets/regression/cleanup | Pass | Verify/forgot/reset 200 `layout_auth` clay card/3 strings/12 shapes/CSRF/no nav; CSS + SVGs 200; notes CRUD/search/attachment + API 401/403/404/201/200/204 shapes; cleanup 0 rows, no smoke uploads, servers stopped |
| 2026-12-25 | 13    | live SMTP end-to-end (user verification) | Pass | Real SMTP credentials added to local `.env` only; user confirmed feature works end-to-end; 1 verified dev account left in place; secrets not documented |
| 2026-12-25 | 14    | plan approval | Pass | Scope approved: Google-created account welcome email only; no schema/UI changes |
| 2026-12-25 | 14    | `php -l` 6 changed files | Pass | `GoogleAuth`, `EmailTemplates`, `welcome.php`, `index.php`, `GoogleAuthTest`, `EmailTest` clean |
| 2026-12-25 | 14    | `php tests/run.php` | Pass | 178 passed, 0 failed, exit 0 (5 new Google welcome tests) |
| 2026-12-25 | 14    | live server `/api/health` + `/login` | Pass | Health 200 JSON; login 200 containing `Continue with Google`; new `index.php` wiring loads |
| 2026-12-25 | 14    | CLI Google callback + real PHPMailer + local SMTP catcher harness | Pass | 20/20 checks: one Google-specific welcome email via SMTP for new account; none on returning/linking/failure; mail failure logged and login succeeds; test DB `gwsmoke_users=0`, catcher stopped, dev DB untouched |
| 2026-12-25 | 14    | user-requested fresh dev DB wipe | Pass | `TRUNCATE users, remember_tokens, notes, password_reset_otps RESTART IDENTITY CASCADE`; 2 users removed before, all 4 tables kept, 0 rows after, identities reset; upload files untouched |

## Next Steps

Phases 0–14 are complete. Every new task — feature, improvement, fix, or
handoff — starts at `AGENTS.md` → `CONTEXT.md` and follows the full ICM stage
loop: `docs/stages/01_plan` → `02_build` → `03_test` → `04_verify` →
`05_document`.

- **Google-created welcome email (verified 2026-12-25):** suite 178/178 and a
  20/20 CLI fake-Google + real `PhpMailerMailer` + local SMTP catcher harness
  confirmed newly auto-created Google accounts receive one Google-specific
  welcome email (the helper `Continue with Google`, not password-login copy);
  returning `google_sub`, email-linked existing accounts, and failed/conflict
  callbacks send none; mail failure is logged only and never blocks login.
  Canonical facts: `docs/_config/requirements.md` FR-16/AC 9,
  `architecture.md` §5, `conventions.md`, `testing.md` Phase 14.

- **Email OTP / password reset (verified 2026-12-25):** suite 173/173, manual
  curl smoke 208/0 with a local SMTP catcher, and live SMTP delivery with real
  credentials in local `.env` confirmed working end-to-end by the user. Real
  credentials live only in local `.env` (`.env.example` keeps placeholders and
  secrets are never documented). Fresh checkout requires `composer install`
  (`phpmailer/phpmailer` v7.5.0; `vendor/` gitignored). Pending registration is
  session-only; refresh on `/register/verify` clears pending and restarts;
  password reset is eligible only for accounts with a non-null `password_hash`,
  stays generic for unknown emails, and invalidates all app sessions, remember
  tokens, and reset codes. Dev DB was wiped 2026-12-25 (4 tables kept); live
  verification created 1 verified dev account, then a second user-requested
  wipe same day truncated all 4 tables again (2 users removed, 0 rows,
  identities reset); two pre-existing orphan `storage/uploads/` files left
  untouched. Canonical facts: `docs/_config/requirements.md` FR-17/FR-18 + §6,
  `architecture.md` §5, `design-system.md` §5.5, `testing.md` Phase 13,
  `docs/shared/glossary.md`. Hardening is intentionally deferred to a future
  session starting at `01_plan`.
- **Google SSO (verified 2026-12-24):** live consent works with real Google
  Cloud Web client keys in local `.env` (redirect URI
  `http://localhost:8000/auth/google/callback`). For any deployment, update
  both the Google Console Authorized redirect URI and `GOOGLE_REDIRECT_URI` to
  the HTTPS host. Auth/SSO flow and token/session model are documented in
  `docs/_config/architecture.md` §5; terms in `docs/shared/glossary.md`.
  Limitations: logout is app-local (no Google/global SLO), no Google API
  scopes/tokens stored, existing password accounts without an email cannot
  auto-link (password login still works).
- **Resume after handoff:** read `Current Status` and this section, then open
  only the routed stage contract and its listed inputs.
- **New feature or improvement:** enter at `01_plan`; map to FRs, list files,
  tests, and manual checks, and wait for human scope approval before build.
- **Before UI work:** read `docs/_config/design-system.md` and reuse its page
  patterns, tokens/classes, and partials (auth pages use `layout_auth` + clay
  pattern; Google button `.clay-btn--google` + `.auth-clay__divider`).
- **Every change:** run `php -l` and `php tests/run.php`; keep
  `docs/shared/progress.md`, affected `docs/_config/` references, and
  `docs/_config/decisions.md` in sync.
