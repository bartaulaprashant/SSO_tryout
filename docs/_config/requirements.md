# Requirements — Basic PHP Application (Notes App with Auth)

> Layer 3 reference · locked spec (WHAT and WHEN). Canonical for FRs, NFRs,
> schema, and acceptance criteria. Update only through the Q&A / change
> process recorded in `docs/_config/decisions.md`.
>
> Status: Final v1.1 (Google SSO added via Q&A on 2026-12-24)
> Last updated: 2026-12-24

## 1. Purpose

A small, generic PHP 8.5 application built as a sandbox for AI-driven
development. It is a multi-user notes app with authentication, search,
attachments, and a JSON API. Every feature is coded, tested, verified, and
documented before the next phase begins.

## 2. Confirmed Design Decisions (Q&A 2026-12-22)

| Area         | Choice                                                        |
|--------------|---------------------------------------------------------------|
| System       | Notes app with authentication                                 |
| Features     | Auth, notes CRUD, search & pagination, file upload, JSON API  |
| Auth         | Open registration + session + remember-me token rotation      |
| SSO          | Google OAuth 2.0 Authorization Code + PKCE; verified-email linking/auto-provision; session login (decided 2026-12-24) |
| Database     | PostgreSQL 18.7 via PDO (extension install required)          |
| UI           | Bootstrap 5 via CDN + PHP templates + small custom CSS        |
| Security     | Standard baseline (hashing, CSRF, session hardening, escaping)|
| Testing      | Custom zero-dependency runner only + manual HTTP validation   |
| Runtime      | PHP built-in server (`php -S localhost:8000 -t public`)       |

Out of scope (not selected): admin panel, activity log, dark/light theme.

## 3. Goals & Non-Goals

### Goals
- Minimal, readable code; no framework and no Composer dependencies.
- Clean module boundaries that an AI agent can re-enter across sessions.
- Each phase ends with green tests, manual verification, and updated docs.

### Non-Goals
- No admin role, activity logging, theme toggle, email verification,
  password reset, or MFA.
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
| Auth          | PHP session + remember-me cookie (hashed rotating token); Google SSO via OAuth 2.0 Authorization Code + PKCE |
| Testing       | Custom runner `tests/run.php`; separate test database       |
| Dependencies  | None (zero Composer packages); PHP extensions `pdo_pgsql`, `curl` |

### Environment Prerequisites (must be true before Phase 1)

- PostgreSQL server running on localhost:5432 (verified: active, 18.7).
- PHP extension `pdo_pgsql` installed (currently missing). User must run:
  `sudo apt update && sudo apt install -y php8.5-pgsql`
- Verify: `php -m | grep -i pgsql` shows `pdo_pgsql` and `pgsql`.
- Local socket auth is `trust`, TCP auth is `scram-sha-256` (verified).
- Google SSO prerequisite (verified 2026-12-24): `php8.5-curl` installed
  (`php -m | grep -i curl` shows `curl`).

## 5. Functional Requirements

| ID    | Requirement                                                                                     |
|-------|-------------------------------------------------------------------------------------------------|
| FR-1  | Front controller `public/index.php` handles all requests via a small router (GET/POST/PUT/DELETE). |
| FR-2  | Unknown routes return a 404 HTML page; unsupported methods return 405.                          |
| FR-3  | Open registration: username (3–30 chars, `[A-Za-z0-9_]`) + password (min 8 chars), stored with `password_hash`. |
| FR-4  | Login/logout with session authentication; session ID regenerated on login; logout destroys session. |
| FR-5  | Remember-me cookie: `selector:validator`, validator stored hashed (`sha256`), 30-day expiry, rotated on each use, revoked on logout. |
| FR-6  | CSRF token per session required on every state-changing request (form field `_csrf`; API header `X-CSRF-Token`). |
| FR-7  | Notes CRUD scoped to the logged-in owner: `title` (1–120 chars), `body` (1–10000 chars). |
| FR-8  | Notes list shows owner's notes newest-first with pagination (10 per page) and keyword search (`q`, title+body, case-insensitive) preserving query across pages. |
| FR-9  | Optional single attachment per note: jpeg/png/webp/pdf/txt, max 2 MB, MIME verified by `finfo`, stored outside `public/` with random filename, downloaded only by owner, deleted with the note. |
| FR-10 | JSON API (session-authenticated): `GET /api/health` (public), `GET /api/csrf`, `GET /api/notes` (q, page), `POST /api/notes`, `GET /api/notes/{id}`, `PUT /api/notes/{id}`, `DELETE /api/notes/{id}`. |
| FR-11 | API returns JSON errors `{"error":{"code":"...","message":"..."}}` with 401/403/404/422 status codes as appropriate. |
| FR-12 | HTML UI follows `docs/_config/design-system.md`: shared tokens/classes/partials, public top navbar and authenticated sidebar shell, flash messages, and pages: home, notes list, note form, note view, error states; login/register use the documented claymorphism `layout_auth` (animated tinted-glass background, no navigation header). |
| FR-13 | Database schema applied idempotently via `php bin/migrate.php` (`database/schema.sql`). |
| FR-14 | Configuration via `.env` (loaded by bootstrap); `.env.example` documents keys; secrets never documented or committed. |
| FR-15 | Automated test suite runs with `php tests/run.php`, uses a dedicated test database, is deterministic, and exits 0 only if all tests pass. |
| FR-16 | Google SSO: `POST /auth/google` (CSRF-protected) starts OAuth 2.0 Authorization Code flow with `state`, `nonce`, PKCE `S256`; `GET /auth/google/callback` validates state/code, exchanges at Google's token endpoint via cURL, validates ID token claims (`iss`, `aud`, `exp`, `nonce`, `email_verified`, `sub`, `email`), links by `google_sub` or verified email, auto-creates a local user (derived unique username, null password), logs in via the PHP session, and redirects `/notes`. Buttons appear on login/register only when Google config is present. |

## 6. Database Schema (target)

- `users`: `id BIGSERIAL PK`, `username VARCHAR(30) UNIQUE NOT NULL`, `password_hash TEXT NULL`, `email VARCHAR(255) NULL` (unique on `lower(email)` where not null), `google_sub VARCHAR(255) NULL` (unique where not null), `created_at TIMESTAMPTZ NOT NULL DEFAULT now()`.
- `remember_tokens`: `id BIGSERIAL PK`, `user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE`, `selector VARCHAR(64) UNIQUE NOT NULL`, `token_hash CHAR(64) NOT NULL`, `expires_at TIMESTAMPTZ NOT NULL`, `created_at TIMESTAMPTZ NOT NULL DEFAULT now()`.
- `notes`: `id BIGSERIAL PK`, `user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE`, `title VARCHAR(120) NOT NULL`, `body TEXT NOT NULL`, `attachment_path VARCHAR(255) NULL`, `attachment_name VARCHAR(255) NULL`, `attachment_mime VARCHAR(100) NULL`, `attachment_size INTEGER NULL`, `created_at TIMESTAMPTZ NOT NULL DEFAULT now()`, `updated_at TIMESTAMPTZ NOT NULL DEFAULT now()`.

Databases: `basic_php_app` (dev) and `basic_php_app_test` (tests), owned by
role `basic_php_app`.

## 7. Non-Functional Requirements

- **Simplicity:** smallest readable implementation meeting each requirement.
- **Security baseline:** hashed passwords, CSRF, session regeneration,
  HttpOnly + SameSite=Lax cookies, output escaping, server-side validation,
  ownership checks on notes and attachments.
- **Testability:** core logic testable without the web server.
- **Documentation:** the ICM workspace (`AGENTS.md`, `CONTEXT.md`,
  `docs/_config/`, `docs/shared/`, `docs/stages/`) stays in sync after every
  stage; every fact has one canonical home.

## 8. Acceptance Criteria

1. App starts with `php -S localhost:8000 -t public` and serves home page.
2. User can register, log in, stay logged in via remember-me, and log out.
3. Each user sees only their own notes; CRUD, search, pagination work.
4. A note can have one validated attachment; owner-only download works and
   deleting the note removes the file.
5. The JSON API works with a session cookie + CSRF token and returns correct
   status codes and error shapes.
6. `php bin/migrate.php` sets up the schema idempotently.
7. `php tests/run.php` exits 0 with all tests passing.
8. Unknown route returns 404; invalid input is rejected gracefully.
9. Google SSO buttons appear on login/register when configured; OAuth flow redirects to Google with state/nonce/PKCE, callback validates and logs in, auto-creating/linking a local user; live consent verified 2026-12-24 with configured Google Cloud credentials in `.env`.
10. Documentation reflects the final state.
