# Architecture — Basic PHP Application

> Layer 3 reference (canonical for folder layout, modules, and routes).
> Stable across runs; update when the structure, modules, or routes change.
> UI rules live in `docs/_config/design-system.md`; data schema lives in
> `docs/_config/requirements.md` §6.

## 1. Application layout (real-world folders + ICM workspace)

```
basic-php-application/
├── public/                     # web root (php -S localhost:8000 -t public)
│   ├── index.php               # front controller: bootstrap, routes, error handling
│   ├── css/app.css             # design tokens + app-* and clay component styles
│   └── img/                    # auth string SVGs (a/b/c)
├── src/
│   ├── bootstrap.php           # env, autoload (App\ -> src/), error handler, session
│   ├── Config.php              # .env access
│   ├── Database.php            # PDO connection (pgsql)
│   ├── Migrator.php            # applies schema.sql idempotently
│   ├── HttpException.php       # HTTP status errors (404/405/...)
│   ├── Router.php              # method + path + {param} matching
│   ├── Request.php             # method, path, query, body, files, headers
│   ├── Response.php            # html, json, redirect, file, status helpers
│   ├── View.php                # template rendering + layout-less partials
│   ├── Auth.php                # login/logout/session state + session_version check
│   ├── Otp.php                 # 6-digit codes, hash/verify, 10-min TTL, 60s cooldown, 5 attempts
│   ├── Registration.php        # session-only pending registration, OTP send/resend/verify, welcome email
│   ├── PasswordReset.php       # reset OTP request/verify, password update, token/session invalidation
│   ├── Mail/
│   │   ├── Mailer.php          # Mailer interface
│   │   ├── PhpMailerMailer.php # PHPMailer SMTP adapter from SMTP_*/MAIL_FROM_* env
│   │   └── EmailTemplates.php  # escaped OTP/welcome subjects + HTML/text bodies
│   ├── GoogleAuth.php          # Google OAuth 2.0 code flow, state/nonce/PKCE, ID token claims, account resolution, Google welcome email
│   ├── HttpClient.php          # outbound HTTP interface
│   ├── CurlHttpClient.php      # cURL implementation (TLS verify, timeouts)
│   ├── RememberMe.php          # selector:validator cookie + rotation
│   ├── Csrf.php                # per-session token, form/header check
│   ├── Validator.php           # input rules and error messages
│   ├── Paginator.php           # page clamping + offset/metadata
│   ├── Flash.php               # one-request session flash messages
│   ├── Upload.php              # attachment validation + storage
│   ├── Controllers/
│   │   ├── HomeController.php
│   │   ├── AuthController.php
│   │   ├── RegistrationController.php  # verify page, OTP verify/resend
│   │   ├── PasswordResetController.php # forgot + reset pages
│   │   ├── GoogleAuthController.php
│   │   ├── NoteController.php
│   │   └── ApiController.php   # /api/health, /api/csrf, /api/notes*
│   └── Repositories/
│       ├── UserRepository.php
│       ├── RememberTokenRepository.php
│       ├── PasswordResetRepository.php
│       └── NoteRepository.php
├── templates/
│   ├── layout.php              # public navbar / app sidebar shell + flash + CDNs
│   ├── layout_auth.php         # auth-only stage: animated glass bg, no nav/footer
│   ├── partials/               # flash, form-errors, page-header, empty-state,
│   │                           # sidebar-nav, error-state (contracts in design-system §7)
│   ├── home.php
│   ├── auth/{register,login,verify-email,forgot-password,reset-password}.php
│   ├── emails/{registration-otp,password-reset-otp,welcome}.php
│   ├── notes/{index,form,show}.php
│   └── errors/{403,404,405,500}.php
├── database/schema.sql         # idempotent DDL (users, remember_tokens, password_reset_otps, notes)
├── bin/migrate.php             # applies schema.sql
├── storage/uploads/            # private uploaded files (never web-served)
├── vendor/                     # Composer dependencies (gitignored; composer install)
├── composer.json / composer.lock # phpmailer/phpmailer requirement
├── tests/
│   ├── run.php                 # custom zero-dependency test runner (no framework)
│   ├── helpers.php             # FakeMailer + shared verified-user fixtures
│   └── *Test.php               # module tests (test DB; fake HttpClient/Mailer)
├── .env.example / .env         # config keys / local secrets (never documented)
├── .opencode/                  # project-local opencode tooling
│   ├── agent/code-reviewer.md  # read-only code review subagent
│   └── skills/optimized-animation/SKILL.md  # CSS-first motion skill
│
├── AGENTS.md                   # L0 identity (project root entry point)
├── CONTEXT.md                  # L1 router (project root entry point)
└── docs/                       # ICM workspace
    ├── _config/                # L3 stable references
    ├── shared/                 # L3 progress/decisions/glossary
    ├── skills/                 # L3 domain knowledge
    ├── setup/questionnaire.md  # one-time factory setup
    ├── _templates/             # blank stage/artifact templates
    └── stages/                 # L2 contracts + L4 outputs (01_plan .. 05_document)
```

Project-local opencode tooling lives in `.opencode/` (`skills/` and `agent/`)
and is not part of the ICM docs tree. Global agent tool skills (e.g.
`scaffold-icm`) live in `~/.config/opencode/skills/`.

## 2. Request lifecycle

1. `public/index.php` loads `src/bootstrap.php` (env, autoload, error handler,
   session hardening).
2. `Request::fromGlobals()` → `Router` matches method + path (`/notes/{id}`).
3. Auth guard + CSRF (form `_csrf` or header `X-CSRF-Token`) run before state
   changes. Email OTP flows use session-only pending registration
   (`/register` → `/register/verify`) and hashed `password_reset_otps` rows
   (`/forgot-password` → `/reset-password`). Google SSO runs in
   `GoogleAuthController` + `GoogleAuth`: start stores one-shot
   state/nonce/PKCE verifier in the session; callback verifies state, exchanges
   the code server-side, validates ID token claims, resolves the local user,
   then logs in through `Auth::login()` (same PHP session).
4. Controllers stay thin: validate input, call repositories, render a `View`
   or return a JSON `Response`.
5. Repositories own SQL (prepared statements only) and enforce owner scope.
6. Errors render HTML pages for browser routes and JSON envelopes for `/api/*`.

## 3. Routes

| Method    | Path                     | Auth | Notes                        |
|-----------|--------------------------|------|------------------------------|
| GET       | `/`                      | no   | Home page                    |
| GET/POST  | `/register`              | no   | Start registration (username/email/password → pending OTP) |
| GET       | `/register/verify`       | no   | OTP form (first view only; refresh restarts) |
| POST      | `/register/verify`       | no   | Verify email OTP (CSRF)      |
| POST      | `/register/verify/resend`| no   | Resend registration OTP (CSRF) |
| GET/POST  | `/login`                 | no   | Login username or email (+ remember-me) |
| POST      | `/logout`                | yes  | Destroy session + revoke remember tokens |
| GET/POST  | `/forgot-password`       | no   | Request password-reset OTP (generic response; CSRF on POST) |
| GET/POST  | `/reset-password`        | no   | Reset password with email OTP (CSRF on POST) |
| POST      | `/auth/google`           | no   | Start Google OAuth (CSRF)    |
| GET       | `/auth/google/callback`  | no   | Google OAuth callback (state/`code`) |
| GET       | `/notes`                 | yes  | List, `?q=&page=`            |
| GET/POST  | `/notes/create`          | yes  | Create note (+ attachment)   |
| GET       | `/notes/{id}`            | yes  | View note (owner only)       |
| GET/POST  | `/notes/{id}/edit`       | yes  | Edit note                    |
| POST      | `/notes/{id}/delete`     | yes  | Delete note + attachment     |
| GET       | `/notes/{id}/attachment` | yes  | Owner-only file download     |
| GET       | `/api/health`            | no   | `{"status":"ok"}`            |
| GET       | `/api/csrf`              | yes  | Session CSRF token           |
| GET       | `/api/notes`             | yes  | List (q, page) JSON          |
| POST      | `/api/notes`             | yes  | Create JSON (CSRF header)    |
| GET       | `/api/notes/{id}`        | yes  | Show JSON                    |
| PUT       | `/api/notes/{id}`        | yes  | Update JSON (CSRF header)    |
| DELETE    | `/api/notes/{id}`        | yes  | Delete JSON (CSRF header)    |

## 4. UI shell overview

Canonical rules are in `docs/_config/design-system.md`. Summary: `layout.php` renders
the public top navbar when `authUser` is null and the authenticated ink sidebar
+ mobile offcanvas when `authUser` is set; `/login`, `/register`,
`/register/verify`, `/forgot-password`, and `/reset-password` use
`layout_auth` (no nav/footer, dark clay card over animated tinted-glass
background). Controllers pass `title`, `authUser`, `csrfToken`, and `flash`.
Shared partials are called via `\App\View::partial('partials/<name>', $data)`.

## 5. Authentication, Email OTP & Google SSO

**Google SSO model:** Google is the identity provider (IdP); this app is the
relying party (RP) and remains the authority for its own login state. Google
proves *who the user is*; the app then issues its normal PHP session. Google
access/refresh tokens are never stored or reused.

**Email verification (`src/Registration.php`, `src/Otp.php`):**
- `POST /register` validates username/email/password, stores
  `$_SESSION['pending_registration']` (username, lowercased email, password
  hash, OTP hash, expiry, resend cooldown, attempts, first-view flag), sends a
  6-digit OTP via PHPMailer, and redirects `/register/verify`. No `users` row
  exists yet.
- First `GET /register/verify` renders the OTP form and marks it shown; any
  later GET/refresh clears pending and redirects `/register` with a restart
  message. `POST /register/verify/resend` resets the first-view flag, enforces
  the 60-second cooldown, replaces the hashed code/resets attempts, and
  redirects `/register/verify`.
- `POST /register/verify` enforces CSRF, 10-minute TTL, and max 5 attempts;
  success creates the verified user (`email_verified_at`), clears pending,
  sends the welcome email (failure logged only), and redirects `/login`.
- OTP rules: 6-digit `random_int`, `password_hash` storage, 10-minute TTL,
  60-second resend cooldown, max 5 attempts. Pending state is session-only;
  closing the session/refreshing the verify page requires starting over.

**Password reset (`src/PasswordReset.php`, `src/Repositories/PasswordResetRepository.php`):**
- Eligible accounts are verified users with a non-null `password_hash`
  (Google-only accounts keep using Google sign-in). `POST /forgot-password`
  (CSRF) always returns the same generic message/redirect; unknown or
  ineligible emails get no mail and no enumeration signal.
- Request stores/replaces one hashed OTP row per user in `password_reset_otps`
  with 10-minute TTL and 60-second resend cooldown, sending the code via
  PHPMailer.
- `POST /reset-password` (CSRF) validates email/code/new password and enforces
  the TTL/5-attempt cap. Success updates the password hash, increments
  `users.session_version`, deletes all reset OTP rows for the user, revokes all
  remember tokens, logs out the current session, and redirects `/login`.
  `Auth::login()` stores `session_version` in the session and `Auth::user()`
  rejects stale versions; old passwords and reused/expired codes are rejected.

**Login/session:** `POST /login` accepts exact username or case-insensitive
email (`UserRepository::findByLogin()`) plus password. Session ID regenerates on
login; logout destroys the local session, clears/revokes the presented
remember-me cookie, and revokes all remember tokens for the user.

**Semantics:** SSO shares the user's authentication session **at Google**, not
this app's session. Each app using Google login still redirects to Google and
establishes its own local session; the browser never shares `notes_session`
across apps. If the user already has a Google session, Google does not ask for
the password again — with our `prompt=select_account` it shows the account
chooser; an app using `prompt=none` can redirect silently. Logging out of
Google does not revoke an existing local session. Concept primer:
`docs/skills/sso-concepts.md`; terms: `docs/shared/glossary.md`.

**Flow (`src/GoogleAuth.php`, `src/Controllers/GoogleAuthController.php`):**

1. Login/register show the "Continue with Google" form only when
   `GOOGLE_CLIENT_ID` + `GOOGLE_CLIENT_SECRET` are configured. The form is a
   CSRF-protected `POST /auth/google`.
2. `GoogleAuth::startUrl()` creates one-shot `state`, `nonce`, and PKCE
   `code_verifier`/`code_challenge` (`S256`), stores them in
   `$_SESSION['google_oauth']` (10-minute TTL), and redirects to Google's
   authorization endpoint (`scope=openid email profile`,
   `prompt=select_account`).
3. Google authenticates the user and redirects the browser to
   `GET /auth/google/callback?code=...&state=...`.
4. `handleCallback()` verifies state/TTL, handles `error`/missing code, and
   exchanges the code at Google's token endpoint via `CurlHttpClient`
   (`client_id`, `client_secret`, `redirect_uri`, `code_verifier`,
   `grant_type=authorization_code`, TLS verification on).
5. Google returns `access_token` + `id_token` (JWT). The ID token is decoded
   and its claims validated: `iss` is Google, `aud` matches the client ID
   (plus `azp` when present), `exp` not expired (+60s leeway), `nonce` matches
   the session nonce, `sub`/`email` present, `email_verified=true`. Tokens are
   discarded after this step.
6. Account resolution (`UserRepository`): find by `google_sub` → otherwise
   find by `lower(email)` and link `google_sub` if unlinked → otherwise create
   a local user with a derived unique username, `password_hash = NULL`, and
   `email_verified_at` set. Only a freshly inserted row receives one
   Google-specific welcome email (best-effort via injected `Mailer` +
   `EmailTemplates`; failures logged, never block login); returning `sub`,
   email-linked existing accounts, and failed/conflicting callbacks send none.
   An email already linked to a different `google_sub` is rejected
   (`account_conflict`).
7. `Auth::login()` regenerates the PHP session ID, flash success, redirect
   `/notes`. Any failure flashes a generic error and redirects `/login`, with
   pending OAuth state already cleared.

**Session/token protection:** the app session is the `notes_session` cookie
(HttpOnly, SameSite=Lax) + server-side `$_SESSION`; CSRF is a per-session token
(`_csrf` for forms, `X-CSRF-Token` for API). HTML routes redirect
unauthenticated users to `/login`; API routes return `401` JSON without a
session and `403 invalid_csrf` when the CSRF header is missing/wrong; owner
checks return `404` for foreign resources. Remember-me stays password-login
only (selector:validator, SHA-256 hash in DB, rotation, 30 days) and is revoked
on logout or password reset. Password reset increments `session_version` so
all older app sessions are rejected on their next request.

**Logout scope:** `POST /logout` (CSRF) destroys the local session, clears the
remember-me cookie, and revokes remember tokens. It is app-local: Google and
other applications keep their own sessions. OIDC single logout / Google logout
redirect is not implemented.

**Configuration:** Google keys `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`,
`GOOGLE_REDIRECT_URI` (default `http://localhost:8000/auth/google/callback`;
exact redirect URI must also be registered in the Google Cloud OAuth Web
client). Email uses `SMTP_HOST`, `SMTP_PORT`, `SMTP_ENCRYPTION`, `SMTP_USERNAME`,
`SMTP_PASSWORD`, `SMTP_TIMEOUT`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` (all
documented as placeholders in `.env.example`; real values live only in local
`.env`). Bootstrap requires `vendor/autoload.php`; missing Composer deps fail
clearly. Terms are defined in `docs/shared/glossary.md`.
