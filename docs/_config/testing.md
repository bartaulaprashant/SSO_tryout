# Testing Plan & Validation — Basic PHP Application

> Layer 3 reference (canonical for test approach, runner design, per-phase
> checks, and Definition of Done). Companion to `docs/_config/requirements.md`;
> used by stages `03_test` and `04_verify`. Stable across runs; update when
> the test approach changes.
>
> Defines how each phase is tested and verified before the next phase starts.
> Confirmed approach: custom zero-dependency test runner only, plus manual
> HTTP validation with curl/browser.

## 1. Principles

- **Every phase ships with tests.** No phase is done on code alone.
- **Fast and deterministic:** tests use the PostgreSQL test database and a
  temp upload directory; no network access; no order dependence.
- **No external framework:** `tests/run.php` registers test cases, runs
  assertions, prints pass/fail, and exits non-zero on any failure.
- **Testable core:** Router, Request, Response, View, Validator, Auth,
  RememberMe, Csrf, Upload, and Repositories are called directly by tests.
- **Manual HTTP checks** cover end-to-end flows (cookies, redirects, real
  forms, API calls) because automated HTTP tests are not part of this plan.
- **Phase gate:** code → automated tests pass → manual verification →
  documentation updated. Stop if any gate fails.

## 2. Test Runner Design (built in Phase 1)

- `tests/run.php`:
  - Loads `src/bootstrap.php` with `APP_ENV=test`.
  - Registers helper assertions: `assertTrue`, `assertFalse`, `assertSame`,
    `assertContains`, `assertNull`, `assertNotNull`, `assertThrows`.
  - Discovers and runs `tests/*Test.php` files.
  - Prints `PASS <name>` / `FAIL <name>: <expected vs actual>` and a summary
    `X passed, Y failed`; exits `0` only when all pass.
  - Self-tests: one intentionally passing case and, as a separate check, a
    temp failing test confirms exit code `1`.
- **Test isolation:**
  - Test DB: `basic_php_app_test` (separate from dev DB `basic_php_app`).
  - Each run resets tables with `TRUNCATE users, remember_tokens, notes,
    password_reset_otps RESTART IDENTITY CASCADE`.
  - Uploads in tests go to `storage/test-uploads/`, cleaned at start/end.
  - Tests load `tests/helpers.php` (`FakeMailer` and verified-user fixtures) and
    inject fake `HttpClient`/`Mailer` implementations so runs stay network-free.
- **Test naming:** one focused test case per behavior; names describe the
  expected outcome, e.g. `remember token rotates on use`.

## 3. Per-Phase Testing & Validation

### Phase 0 — Planning & Environment Setup
- **Tests:** none (no application code yet).
- **Validation:**
  - Docs updated and mutually consistent.
  - `php -m | grep -i pgsql` shows `pdo_pgsql` and `pgsql`.
  - `pg_isready` reports accepting connections.
- **Gate:** extension installed by user; scope approved; proceed to Phase 1.

### Phase 1 — Skeleton, Config, DB Layer, Migrations & Test Harness
- **Code:** directory layout, autoloader, `bootstrap.php`, `Config`,
  `Database`, `database/schema.sql`, `bin/migrate.php`, `tests/run.php`.
- **Automated tests:**
  - Runner exits 0 on a passing test and 1 on a failing test.
  - `Config` reads env values and applies defaults.
  - Database connects to test DB; `Database::pdo()` returns a PDO instance.
  - Schema migration creates `users`, `remember_tokens`, `notes`.
  - Running migration twice succeeds (idempotent).
- **Manual validation:**
  - `php -l` clean on every PHP file.
  - `php bin/migrate.php` succeeds on both dev and test DBs.
  - `php tests/run.php` exits 0.
- **Gate:** runner green, syntax clean, DB verified; record baseline.

### Phase 2 — HTTP Core, Views, Home, Errors & Health
- **Code:** `Request`, `Router`, `Response`, `View`, layout, home page,
  404/405/500 templates, `GET /api/health`.
- **Automated tests:**
  - Router matches static path, path with `{id}`, wrong method (405),
    unknown path (404).
  - Request parses method, path, query, JSON body, form body, headers.
  - Response helpers set status, headers, HTML body, JSON body + content type.
  - View renders page inside layout; output escapes HTML special chars.
- **Manual validation:**
  - `curl -i /` shows home page.
  - `curl -i /api/health` returns 200 `{"status":"ok"}` with JSON type.
  - `curl -i /missing` returns 404 page; `POST /` returns 405.
- **Gate:** tests green, HTTP checks match.

### Phase 3 — Authentication, Sessions, CSRF & Remember-Me
- **Code:** `UserRepository`, `RememberTokenRepository`, `Auth`, `Csrf`,
  `RememberMe`, `AuthController`, register/login templates, flash messages,
  Bootstrap nav auth state.
- **Automated tests:**
  - Registration validation: username length/charset, password min 8,
    mismatched confirmation rejected.
  - Register stores hashed password (never plaintext); duplicate username
    rejected.
  - Login succeeds with correct credentials; wrong password fails.
  - Auth state reflects logged-in user; logout clears it.
  - CSRF token is stable per session, valid matches pass, missing/wrong fails.
  - Remember-me issues cookie value `selector:validator`; DB stores selector
    and sha256 hash only; token validates, rotates (old selector invalid),
    expired token rejected, logout revokes token.
- **Manual validation (browser/curl):**
  - Register → login → refresh/restart browser retains login via remember-me.
  - Logout clears session and remember cookie.
  - Login form without valid `_csrf` is rejected.
  - Duplicate registration shows error.
- **Gate:** unit tests green; browser flow verified; cookie flags inspected
  (HttpOnly, SameSite=Lax).

### Phase 4 — Notes CRUD (Owner-Scoped)
- **Code:** `NoteRepository`, note validation, `NoteController`, notes list,
  form, show templates.
- **Automated tests:**
  - Create/list/show/update/delete work for owner.
  - Validation rejects empty title/body, over-length title/body.
  - Notes are isolated: user B cannot fetch, update, or delete user A's note.
  - List is newest-first; delete removes the row; update refreshes `updated_at`.
  - Deleting nonexistent/foreign note has no effect.
- **Manual validation:**
  - Register two users; create, edit, delete notes in browser.
  - Accessing another user's note URL returns 404 (or 403 per implementation).
- **Gate:** all tests green; isolation verified manually.

### Phase 5 — Search & Pagination
- **Code:** search query + count/limit/offset in `NoteRepository`, pagination
  UI preserving `q`, 10 per page.
- **Automated tests:**
  - Keyword search matches title and body, case-insensitive.
  - Search is owner-scoped.
  - Special characters (`%`, `_`) in query are treated literally.
  - Page 1/page 2 slicing returns expected rows; total/pages metadata correct;
    out-of-range page handled safely.
  - Empty query returns all owner notes.
- **Manual validation:**
  - Create 12+ notes; verify page 2, search filtering, and preserved query in
    pagination links.
- **Gate:** tests green; pagination and search verified in browser.

### Phase 6 — File Attachments
- **Code:** `Upload`, attachment columns usage, upload handling on create/edit,
  owner-only download route, file cleanup on delete/replace.
- **Automated tests:**
  - Valid png/jpg/pdf/txt accepted; stored with random name outside public.
  - Oversize (>2 MB) rejected; disallowed MIME/extension rejected.
  - Download authorization: owner allowed, other user denied, missing file
    handled gracefully.
  - Replacing attachment removes old file; deleting note removes file.
- **Manual validation:**
  - Upload attachment via form, view/download it as owner.
  - Confirm other user cannot download via direct URL.
  - Delete note; confirm file no longer exists in `storage/uploads/`.
- **Gate:** tests green; files verified; no orphan left after delete.

### Phase 7 — JSON API
- **Code:** `ApiController` routes for health, csrf, notes CRUD.
- **Automated tests:**
  - Unauthenticated API access returns 401 JSON error.
  - Missing/wrong `X-CSRF-Token` on POST/PUT/DELETE returns 403.
  - List supports `q` and `page` with pagination metadata.
  - Create returns 201 with note JSON; validation failure returns 422.
  - Show/update/delete return 200/204 for owner; 404 for missing or foreign.
  - Error body shape is always `{"error":{"code":"...","message":"..."}}`.
- **Manual validation (curl with cookie jar):**
  - Fetch login page, extract `_csrf`, post login, call `/api/csrf`, then
    create/read/update/delete a note using `X-CSRF-Token`.
  - Confirm 401 without cookies, 403 without CSRF header, 404 for other user.
- **Gate:** tests green; full curl flow documented and reproduced.

### Phase 8 — Final Audit, Regression & Documentation
- **Automated tests:** full suite passes from clean test DB; repeated runs
  identical; `php -l` clean on all files.
- **Manual validation:** walk through acceptance criteria 1–9 in
  `docs/_config/requirements.md`.
- **Documentation check:** `docs/_config/requirements.md`, `docs/shared/progress.md`,
  `AGENTS.md` / `CONTEXT.md`, and this file are current.
- **Gate:** full suite green, acceptance checklist complete, docs updated.

### Phase 9 — Design System & UI Consistency (completed 2026-12-22)
- **Automated tests:** `tests/DesignSystemTest.php` covers partial rendering and
  escaping, link/POST action contracts, public vs app shell switching, sidebar
  active state, authenticated note page classes, and presence of
  `docs/_config/design-system.md` decisions/tokens/CSS rules.
- **Manual validation:** curl smoke of public home/login/404, CSS asset,
  logged-in sidebar/offcanvas, empty state, note create/show/edit markup, and
  API health/CSRF; test user cleaned without touching existing data.
- **Gate:** suite 124/124 green, lint clean, `docs/_config/design-system.md` updated
  and linked from `AGENTS.md` / `docs/shared/progress.md` / `docs/_config/requirements.md`.

### Phase 10 — Claymorphism Auth Pages + Animated Tinted Glass (completed 2026-12-22)
- **Automated tests:** `DesignSystemTest` renders login/register via
  `layout_auth` and asserts clay card/inputs/checkbox/CSRF/escaping, flash
  rendering, exactly three single-string elements, no public
  navbar/sidebar/nav/footer; asserts dark clay card/input CSS,
  animation keyframes/GPU transforms, backdrop-filter, reduced-motion rule
  keeping auth strings alive, SVG assets and
  auth layout file exist.
- **Manual validation:** curl `/login` and `/register` return 200 with auth
  stage/strings/glass/clay markup and no navigation; all three single-path
  string SVG assets (`a`/`b`/`c`), CSS, and `/api/health` return 200; live
  browser check confirms 2–3 strings visible, transforms advance, and dark
  clay card/input colors apply.
- **Gate:** suite 126/126 green, lint clean (66 PHP files),
  `docs/_config/design-system.md` §5.5 and docs updated.

### Phase 11 — Auth Background Neutral Triangle Shapes (completed 2026-12-23)
- **Automated tests:** `DesignSystemTest` renders login/register via
  `layout_auth` and asserts 12 `.auth-shape` spans with unique modifiers and
  12 unique random `.auth-slot--N` classes (pool 1–24) paint above
  `.auth-glass` and below `.auth-stage`; asserts the `.auth-shape` clip-path,
  transform+opacity-only compositing/keyframes with seamless 360deg loop
  closure, 12 base sizes (24–30px) whose box × keyframe scale (0.9–1.2) stays
  within 21–36px, and the reduced-motion media block slowing shapes via
  `--auth-shape-slowdown: 1.5` (no `animation: none` freeze) with `.auth-shape`
  excluded from the global reduced-motion duration clamp.
- **Manual validation:** curl `/login`, `/register`, and `/css/app.css` return
  200; both auth pages include 12 triangle shapes plus 3 string layers with
  unique random slots; CSS brace balance checked; static
  geometry/transform-only rules spot-checked.
- **Gate:** suite 127/127 green, lint clean (changed PHP files),
  `docs/_config/design-system.md` §5.5 and `docs/_config/decisions.md` updated.

### Phase 12 — Google SSO (completed 2026-12-24)
- **Automated tests:** `tests/GoogleAuthTest.php` (16 cases) with fake
  `HttpClient` plus a `CurlHttpClient` regression check (no deprecated
  `curl_close()` under PHP 8.5): authorization URL + state/nonce/PKCE S256; missing config;
  missing/mismatched/expired state, access denied, missing code; token
  exchange payload; endpoint failures/malformed responses; ID token claim
  checks (`iss`, `aud`, `exp`, `nonce`, `sub`, `email`, `email_verified`);
  auto-create with sanitized/collision usernames; verified-email linking and
  `google_sub` reuse; account conflict; controller CSRF/redirect/flash;
  buttons rendered only when configured; passwordless user cannot use
  password login; password auth regression.
- **Manual validation:** curl smoke without config (buttons hidden, start
  redirects `/login` with flash); temporary configured server :8001 (button on
  login + register, 403 without CSRF, 302 to Google with all OAuth/PKCE params,
  bad-state callback 302 `/login` + flash); password register/login + API
  `/api/csrf` unaffected; health 200 / unauth notes 401; smoke user deleted;
  :8001 stopped. Live Google consent verified by the user on 2026-12-24 after
  two fixes found in live testing: restart `php -S` after installing
  `php8.5-curl`, and remove deprecated `curl_close()` (PHP 8.5 deprecation
  became an exception under the error handler).
- **Gate:** suite 143/143 green, lint clean, dev + test migrations idempotent,
  `docs/_config/design-system.md` §5.5 and docs updated.

### Phase 13 — Email Verification, Welcome Email & Password Reset (OTP) (completed 2026-12-25)
- **Automated tests:** new `tests/EmailTest.php`, `tests/RegistrationTest.php`,
  `tests/PasswordResetTest.php`, plus shared `tests/helpers.php` (`FakeMailer`,
  `createVerifiedTestUser`, `loginVerifiedTestUser`, `makeTestRegistration`).
  - `EmailTest`: `Otp` 6-digit generation/hash/verify, `Validator::email()`,
    escaped `EmailTemplates` subjects/HTML/text, and `PhpMailerMailer` config
    errors without network calls.
  - `RegistrationTest`: session-only pending state (hashed password/OTP, no
    `users` row), validation/duplicate/email-failure cases, OTP TTL/attempt cap,
    resend cooldown/new code/first-view reset, refresh clears pending and
    restarts, verified user creation with `email_verified_at` + welcome email,
    controller CSRF/redirect/flash behavior.
  - `PasswordResetTest`: generic unknown/Google-only behavior with no mail,
    eligible request/resend cooldown, validation/TTL/attempt cap, successful
    reset updates hash/bumps `session_version`/deletes reset rows + remember
    tokens, stale sessions and old passwords rejected, reused codes rejected,
    controller CSRF/redirect behavior.
  - Updated `AuthTest`, `AuthControllerTest`, `GoogleAuthTest`, `MigrateTest`,
    `ApiTest`, `NoteControllerTest`, `NoteAttachmentTest`,
    `DesignSystemTest`, and `tests/run.php` for login-by-username/email,
    session versions, `email_verified_at`, new schema/table, and new auth pages.
  - Result: **173 passed, 0 failed**, exit 0; `php -l` clean on 36 changed/new
    PHP files.
- **Manual validation:** dev + test migrations ran twice cleanly; dev DB wiped
  (`TRUNCATE users, remember_tokens, notes, password_reset_otps RESTART IDENTITY
  CASCADE`; all 4 tables retained, 0 rows). Initial verification used a local
  SMTP catcher on `127.0.0.1:1025` with process-env SMTP overrides to capture
  OTP/welcome mails (local `.env` unchanged at that point); the user then added
  real SMTP credentials to local `.env` only and confirmed live end-to-end
  delivery 2026-12-25 (secrets not documented). Before that, end-to-end curl
  smoke passed **208/0** checks covering registration/OTP/welcome, refresh
  restart, resend cooldown, login by username/email, logout, forgot/reset
  password (generic response, wrong code 422, session/remember-token/reset-code
  invalidation, old password rejected/new works), new auth pages clay/design/
  assets, and notes/attachment/search/API/ownership regressions. Cleanup:
  all 4 tables 0 rows, no smoke uploads, servers stopped; two pre-existing
  orphaned dev uploads left untouched. Evidence recorded in
  `docs/shared/progress.md` test log.
- **Gate:** suite 173/173 green, curl smoke 208/208, live SMTP delivery
  confirmed 2026-12-25, lint clean, dev + test migrations idempotent, docs
  updated 2026-12-25.

### Phase 14 — Google-created account welcome email (completed 2026-12-25)
- **Automated tests:** added 5 tests to `tests/GoogleAuthTest.php` and
  extended `tests/EmailTest.php`.
  - `GoogleAuthTest` covers one Google-specific welcome email on newly created
    accounts (lowercased email/derived username, escaped username, Google
    instruction, no password-login copy), no resend on returning `google_sub`,
    no email when linking an existing password account by verified email, no
    email on invalid-state/conflict callbacks, and mail failure still creating
    and logging in the user while logging the failure.
  - `EmailTest` covers `welcomeGoogle()` escaping/wording and confirms the
    existing password welcome copy is unchanged.
  - Result: **178 passed, 0 failed**, exit 0; `php -l` clean on changed files.
- **Manual validation:** live server `/api/health` 200 and `/login` 200 with
  `Continue with Google` (verifies updated `public/index.php` wiring); CLI
  harness with fake Google HTTP client + real `PhpMailerMailer` + local SMTP
  catcher on `127.0.0.1:1025` passed 20/20 checks (one welcome email via SMTP
  for a new account, no resend on return, no email on link, mail-failure login
  success + logged error); test DB cleanup 0 `gwsmoke` users; catcher stopped;
  no dev DB or uploads touched.
- **Gate:** suite 178/178 green, manual 20/20 checks, lint clean, docs updated
  2026-12-25.

### Phase 15 — Meridian banking auth UI redesign (completed 2026-12-25)

- **Automated tests:** `DesignSystemTest` retains the shared partial, shell,
  and authenticated note-page checks and covers the new auth split shell,
  page forms, flow steps, CSRF/escaping, security footer, no-navigation rule,
  3 strings, 12 randomized triangle slots, animation keyframes, responsive
  breakpoint, and reduced-motion rules. Related registration, password-reset,
  and Google tests assert the new class names.
- **Manual HTTP checks:** `/api/health`, `/login`, `/register`,
  `/forgot-password`, `/reset-password`, and `/css/app.css` returned 200;
  `/register/verify` without pending session returned the expected 302 to
  `/register`. Auth page bodies contained the shell/security footer, no nav,
  exactly 3 string layers, and 12 shapes. Served CSS included desktop grid,
  992px stack breakpoint, and reduced-motion slowdown.
- **Result:** full suite 178/178, PHP lint clean on changed PHP files, and
  `git diff --check` clean. Headless browser viewport inspection was not
  available because the installed Firefox/GeckoDriver Snap launchers could not
  run in this environment; responsive rules were checked in tests and served
  CSS instead.

## 4. Definition of Done (every phase)

- [ ] Feature implemented with minimal, readable code.
- [ ] Automated tests written and passing for new behavior.
- [ ] Existing tests still pass (no regressions).
- [ ] Manual smoke check performed and result noted in `docs/shared/progress.md`.
- [ ] `docs/shared/progress.md` updated (status, test log, next steps).
- [ ] `docs/_config/architecture.md` / `docs/_config/design-system.md` /
      `docs/_config/requirements.md` updated if structure, UI, or scope changed.
- [ ] `docs/_config/decisions.md` updated if a decision was made.
- [ ] No secrets written into docs.
- [ ] Stage `output/` folders left clean after handoff (`.gitkeep` only).

## 5. Final Acceptance Checklist

- [x] `php -l` clean on all PHP files.
- [x] `php bin/migrate.php` runs idempotently on dev and test DBs.
- [x] `php tests/run.php` exits 0, all tests pass.
- [x] Home page loads at `/`; unknown route returns 404.
- [x] `/api/health` returns 200 JSON.
- [x] Register (email OTP verification + welcome email)/login (username or
  email)/logout and remember-me rotation work.
- [x] Password reset via email OTP works for eligible accounts, stays generic
  for unknown/ineligible emails, and invalidates sessions, remember tokens, and
  reset codes; pending registration is session-only and refresh restarts it.
- [x] CSRF rejection works for forms and API headers.
- [x] Notes CRUD, search, pagination work and are owner-isolated.
- [x] Attachment upload/download/delete works with owner checks.
- [x] JSON API status codes and error shape verified via curl.
- [x] No leftover test uploads or manual test data from this feature; two
  pre-existing orphaned dev-upload files were intentionally left untouched.
- [x] Docs reflect final state.
- [x] All UI pages follow `docs/_config/design-system.md` (tokens, shells, partials) and tests cover the design system.
- [x] Login/register and email-verification/forgot/reset pages use the Meridian
  banking split screen (`layout_auth`, animated brand panel, light form panel)
  with no navigation header (Phase 15).
- [x] Google SSO flow covered by fake-client tests + curl smoke; button hidden without config; live Google consent verified 2026-12-24 with real client credentials in local `.env`.
- [x] Google-created accounts receive one Google-specific welcome email best-effort (verified 2026-12-25); returning/linked/failed callbacks send none and mail failure never blocks login.
- [x] Email OTP verification/welcome/password reset live SMTP delivery verified by the user 2026-12-25 with real credentials in local `.env` only.

## 6. Test Log Location

Results of each phase run are recorded in `docs/shared/progress.md` → Test Log;
manual verification evidence (commands/results) is noted there as well.
