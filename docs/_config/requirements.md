# Requirements — Basic PHP Application (Notes App with Auth)

> Layer 3 reference · locked spec (WHAT and WHEN). Canonical for FRs, NFRs,
> schema, and acceptance criteria. Update only through the Q&A / change
> process recorded in `docs/_config/decisions.md`.
>
> Status: Final v1.3 (Google-created account welcome email added 2026-12-25;
> email OTP verification/welcome/password reset added 2026-12-25)
> Last updated: 2026-12-25

## 1. Purpose

A small, generic PHP 8.5 application built as a sandbox for AI-driven
development. It is a multi-user notes app with authentication, search,
attachments, and a JSON API. Every feature is coded, tested, verified, and
documented before the next phase begins.

## 2. Confirmed Design Decisions (Q&A 2026-12-22)

| Area         | Choice                                                        |
|--------------|---------------------------------------------------------------|
| System       | Notes app with authentication                                 |
| Features     | Auth (email OTP verification + password reset), notes CRUD, search & pagination, file upload, JSON API |
| Auth         | Open registration with email OTP verification + welcome email; username/email login; session + remember-me token rotation; password reset via email OTP |
| SSO          | Google OAuth 2.0 Authorization Code + PKCE; verified-email linking/auto-provision; best-effort Google-specific welcome email on auto-created accounts; session login (decided 2026-12-24; welcome email 2026-12-25) |
| Database     | PostgreSQL 18.7 via PDO (extension install required)          |
| UI           | Bootstrap 5 via CDN + PHP templates + small custom CSS        |
| Security     | Standard baseline (hashing, CSRF, session hardening, escaping)|
| Testing      | Custom zero-dependency runner only + manual HTTP validation   |
| Runtime      | PHP built-in server (`php -S localhost:8000 -t public`)       |

Out of scope (not selected): admin panel, activity log, dark/light theme.

## 3. Goals & Non-Goals

### Goals
- Minimal, readable code; no framework; Composer only for `phpmailer/phpmailer`
  (SMTP email delivery, `vendor/` gitignored).
- Clean module boundaries that an AI agent can re-enter across sessions.
- Each phase ends with green tests, manual verification, and updated docs.

### Non-Goals
- No admin role, activity logging, theme toggle, or MFA.
- No account/profile email add-or-change page, no email change flow, no
  login-link magic emails, and no SMS.
- No mail queue/retry worker; no IP/global rate limiting beyond per-OTP
  cooldown and attempt limits.
- No frontend build tooling (npm/webpack/vite).
- No Apache/nginx or Docker setup.
- No production deployment automation.

## 4. Tech Stack & Constraints

| Concern       | Choice                                                      |
|---------------|-------------------------------------------------------------|
| Language      | PHP 8.5.4 CLI, `strict_types=1`                             |
| Web server    | PHP built-in server                                         |
| Database      | PostgreSQL 18.7 via PDO (`pdo_pgsql`)                       |
| UI            | Server-rendered PHP templates + Bootstrap 5 CDN + app.css   |
| Auth          | PHP session + remember-me cookie (hashed rotating token); email OTP verification + password reset; Google SSO via OAuth 2.0 Authorization Code + PKCE |
| Testing       | Custom runner `tests/run.php`; separate test database; fake `Mailer` for email tests |
| Dependencies  | Composer `phpmailer/phpmailer` ^7.5 (only dependency; `vendor/` gitignored); PHP extensions `pdo_pgsql`, `curl`, `openssl` |

### Environment Prerequisites (must be true before Phase 1)

- PostgreSQL server running on localhost:5432 (verified: active, 18.7).
- PHP extension `pdo_pgsql` installed (currently missing). User must run:
  `sudo apt update && sudo apt install -y php8.5-pgsql`
- Verify: `php -m | grep -i pgsql` shows `pdo_pgsql` and `pgsql`.
- Local socket auth is `trust`, TCP auth is `scram-sha-256` (verified).
- Google SSO prerequisite (verified 2026-12-24): `php8.5-curl` installed
  (`php -m | grep -i curl` shows `curl`).
- Composer/PHPMailer prerequisite (verified 2026-12-25): `phpmailer/phpmailer`
  v7.5.0 installed in local `vendor/` (`composer install` on fresh checkout);
  SMTP config keys live in local `.env` and are documented in `.env.example`.

## 5. Functional Requirements

| ID    | Requirement                                                                                     |
|-------|-------------------------------------------------------------------------------------------------|
| FR-1  | Front controller `public/index.php` handles all requests via a small router (GET/POST/PUT/DELETE). |
| FR-2  | Unknown routes return a 404 HTML page; unsupported methods return 405.                          |
| FR-3  | Open registration: username (3–30 chars, `[A-Za-z0-9_]`) + email (lowercased, valid, unique) + password (min 8 chars). Registration is pending in the session (password/OTP hashed); a 6-digit email OTP must be verified before a `users` row is created; welcome email follows account creation. |
| FR-4  | Login/logout with session authentication; login identifier accepts exact username or case-insensitive email; session ID regenerated on login; session stores `session_version`; logout destroys session and revokes remember tokens. |
| FR-5  | Remember-me cookie: `selector:validator`, validator stored hashed (`sha256`), 30-day expiry, rotated on each use, revoked on logout or password reset. |
| FR-6  | CSRF token per session required on every state-changing request (form field `_csrf`; API header `X-CSRF-Token`), including all registration-verification and password-reset POST routes. |
| FR-7  | Notes CRUD scoped to the logged-in owner: `title` (1–120 chars), `body` (1–10000 chars). |
| FR-8  | Notes list shows owner's notes newest-first with pagination (10 per page) and keyword search (`q`, title+body, case-insensitive) preserving query across pages. |
| FR-9  | Optional single attachment per note: jpeg/png/webp/pdf/txt, max 2 MB, MIME verified by `finfo`, stored outside `public/` with random filename, downloaded only by owner, deleted with the note. |
| FR-10 | JSON API (session-authenticated): `GET /api/health` (public), `GET /api/csrf`, `GET /api/notes` (q, page), `POST /api/notes`, `GET /api/notes/{id}`, `PUT /api/notes/{id}`, `DELETE /api/notes/{id}`. |
| FR-11 | API returns JSON errors `{"error":{"code":"...","message":"..."}}` with 401/403/404/422 status codes as appropriate. |
| FR-12 | HTML UI follows `docs/_config/design-system.md`: shared tokens/classes/partials, public top navbar and authenticated sidebar shell, flash messages, and pages: home, notes list, note form, note view, error states; `/login`, `/register`, `/register/verify`, `/forgot-password`, and `/reset-password` use the documented claymorphism `layout_auth` (animated tinted-glass background, no navigation header). |
| FR-13 | Database schema applied idempotently via `php bin/migrate.php` (`database/schema.sql`). |
| FR-14 | Configuration via `.env` (loaded by bootstrap); `.env.example` documents keys including `SMTP_HOST`, `SMTP_PORT`, `SMTP_ENCRYPTION`, `SMTP_USERNAME`, `SMTP_PASSWORD`, `SMTP_TIMEOUT`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`; secrets never documented or committed. |
| FR-15 | Automated test suite runs with `php tests/run.php`, uses a dedicated test database, is deterministic, and exits 0 only if all tests pass. |
| FR-16 | Google SSO: `POST /auth/google` (CSRF-protected) starts OAuth 2.0 Authorization Code flow with `state`, `nonce`, PKCE `S256`; `GET /auth/google/callback` validates state/code, exchanges at Google's token endpoint via cURL, validates ID token claims (`iss`, `aud`, `exp`, `nonce`, `email_verified`, `sub`, `email`), links by `google_sub` or verified email, auto-creates a local user (derived unique username, null password, `email_verified_at` set), logs in via the PHP session, and redirects `/notes`. Newly auto-created Google accounts receive one Google-specific welcome email best-effort (using the `Continue with Google` sign-in instruction; mail failure is logged only and never blocks login/creation); returning `google_sub` logins, email-linked existing accounts, failed/conflicting callbacks do not send welcome mail. Buttons appear on login/register only when Google config is present. |
| FR-17 | Email OTP verification: `POST /register` validates fields, stores session-only `pending_registration` (never plaintext password/OTP), sends a 6-digit code via PHPMailer, redirects `/register/verify`. `GET /register/verify` renders the OTP form on first view; any later GET/refresh clears pending and redirects `/register`. `POST /register/verify` validates CSRF/code (10-min TTL, max 5 attempts), creates the verified user with `email_verified_at`, clears pending, sends welcome email (failure logged only), and redirects `/login`. `POST /register/verify/resend` requires CSRF, enforces 60s cooldown, replaces the code/attempts/first-view flag, and redirects `/register/verify`. |
| FR-18 | Password reset via email OTP: `GET/POST /forgot-password` requires CSRF on POST and returns a generic response (no enumeration; unknown or passwordless Google-only accounts get no email). Eligible accounts (non-null `password_hash`) receive a 6-digit OTP via PHPMailer stored hashed in `password_reset_otps` (10-min TTL, 60s resend cooldown, max 5 attempts). `GET/POST /reset-password` requires CSRF, validates email/code/new password, updates the password hash, bumps `users.session_version`, deletes reset rows and all remember tokens, logs out the current session, and redirects `/login`; old sessions, old passwords, and reused codes are rejected. |

## 6. Database Schema (target)

- `users`: `id BIGSERIAL PK`, `username VARCHAR(30) UNIQUE NOT NULL`, `password_hash TEXT NULL`, `email VARCHAR(255) NULL` (unique on `lower(email)` where not null), `google_sub VARCHAR(255) NULL` (unique where not null), `email_verified_at TIMESTAMPTZ NULL`, `session_version INTEGER NOT NULL DEFAULT 1`, `created_at TIMESTAMPTZ NOT NULL DEFAULT now()`. Pending registration is session-only (no table); Google-created/linked rows get `email_verified_at`.
- `remember_tokens`: `id BIGSERIAL PK`, `user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE`, `selector VARCHAR(64) UNIQUE NOT NULL`, `token_hash CHAR(64) NOT NULL`, `expires_at TIMESTAMPTZ NOT NULL`, `created_at TIMESTAMPTZ NOT NULL DEFAULT now()`.
- `password_reset_otps`: `id BIGSERIAL PK`, `user_id BIGINT NOT NULL UNIQUE REFERENCES users(id) ON DELETE CASCADE`, `otp_hash TEXT NOT NULL`, `expires_at TIMESTAMPTZ NOT NULL`, `attempts INTEGER NOT NULL DEFAULT 0`, `last_sent_at TIMESTAMPTZ NOT NULL DEFAULT now()`, `created_at TIMESTAMPTZ NOT NULL DEFAULT now()`.
- `notes`: `id BIGSERIAL PK`, `user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE`, `title VARCHAR(120) NOT NULL`, `body TEXT NOT NULL`, `attachment_path VARCHAR(255) NULL`, `attachment_name VARCHAR(255) NULL`, `attachment_mime VARCHAR(100) NULL`, `attachment_size INTEGER NULL`, `created_at TIMESTAMPTZ NOT NULL DEFAULT now()`, `updated_at TIMESTAMPTZ NOT NULL DEFAULT now()`.

Databases: `basic_php_app` (dev) and `basic_php_app_test` (tests), owned by
role `basic_php_app`.

## 7. Non-Functional Requirements

- **Simplicity:** smallest readable implementation meeting each requirement;
  the only Composer dependency is `phpmailer/phpmailer` for SMTP mail.
- **Security baseline:** hashed passwords, CSRF, session regeneration,
  HttpOnly + SameSite=Lax cookies, output escaping, server-side validation,
  ownership checks on notes and attachments.
- **OTP/email security:** 6-digit numeric codes from `random_int`, stored with
  `password_hash` (never plaintext), 10-minute TTL, 60-second resend cooldown,
  max 5 attempts; password reset is eligible only for accounts with a non-null
  `password_hash` and uses a generic forgot-password response; a successful
  reset bumps `session_version`, revokes remember-me tokens, and deletes reset
  codes; SMTP uses PHPMailer over TLS with config from `.env` only and never
  logs codes or secrets.
- **Testability:** core logic testable without the web server; `Mailer` is an
  interface with a fake in tests (no network).
- **Documentation:** the ICM workspace (`AGENTS.md`, `CONTEXT.md`,
  `docs/_config/`, `docs/shared/`, `docs/stages/`) stays in sync after every
  stage; every fact has one canonical home.

## 8. Acceptance Criteria

1. App starts with `php -S localhost:8000 -t public` and serves home page.
2. User can register with email OTP verification (welcome email sent after
   verification; no account row before verification), log in with username or
   email, stay logged in via remember-me, and log out.
3. Each user sees only their own notes; CRUD, search, pagination work.
4. A note can have one validated attachment; owner-only download works and
   deleting the note removes the file.
5. The JSON API works with a session cookie + CSRF token and returns correct
   status codes and error shapes.
6. `php bin/migrate.php` sets up the schema idempotently.
7. `php tests/run.php` exits 0 with all tests passing.
8. Unknown route returns 404; invalid input is rejected gracefully.
9. Google SSO buttons appear on login/register when configured; OAuth flow redirects to Google with state/nonce/PKCE, callback validates and logs in, auto-creating/linking a local user; newly auto-created Google accounts receive one Google-specific welcome email best-effort without blocking login on mail failure; live consent verified 2026-12-24 with configured Google Cloud credentials in `.env`.
10. Documentation reflects the final state.
11. Password reset works via email OTP for eligible accounts: generic forgot-password response, 10-minute TTL/60s cooldown/5 attempts, rejected wrong/reused/expired codes, and a successful reset invalidates existing sessions, remember-me tokens, and unused reset codes.
