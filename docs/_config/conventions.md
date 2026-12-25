# Conventions — Basic PHP Application

> Layer 3 reference (canonical for engineering conventions, the working
> agreement, and the session handoff protocol). Stable across runs; update
> when the rules or process change.

## 1. Working agreement (stage gate)

Every change follows the ICM stage order. Do not skip or reorder stages.

1. **Plan** (`docs/stages/01_plan`) — read requirements, confirm scope, list the
   tests and checks for the change.
2. **Build** (`docs/stages/02_build`) — implement only the planned change, in
   small files.
3. **Test** (`docs/stages/03_test`) — write and run automated tests covering the
   new behavior.
4. **Verify** (`docs/stages/04_verify`) — manual smoke check against acceptance
   criteria.
5. **Document** (`docs/stages/05_document`) — update
   `docs/shared/progress.md` and any changed `docs/_config/` reference before
   starting the next run.

A stage/run is not done until Test, Verify, and Document are complete and
recorded in `docs/shared/progress.md`. If a test fails, fix it before moving on.

## 2. Coding conventions

- `declare(strict_types=1);` in every PHP file.
- Namespace `App\` mapped to `src/` via a tiny `spl_autoload_register`.
- Small single-purpose classes: Router, Request, Response, Database, Auth,
  RememberMe, Csrf, Validator, Upload, View, Otp, Registration, PasswordReset;
  controllers thin; repositories own SQL (prepared statements only).
- No framework; PHP standard library only except Composer-managed
  `phpmailer/phpmailer` for SMTP email (`vendor/` gitignored; require
  `vendor/autoload.php` in `bootstrap.php`; tests inject a fake `Mailer`).
- No comments unless they explain non-obvious intent.
- Escape all output in templates with `\App\View::e()` (wraps
  `htmlspecialchars`).
- UI work MUST follow `docs/_config/design-system.md`: use existing
  tokens/classes/page patterns and shared partials (`flash`, `form-errors`,
  `page-header`, `empty-state`, `sidebar-nav`, `error-state`); never invent a
  new visual style.
- Validate at the edge; enforce ownership in every note/attachment query.
- `.env` holds secrets and is never documented or committed; `.env.example`
  documents the keys.
- Schema changes go in `database/schema.sql` as idempotent DDL; apply with
  `php bin/migrate.php`.

## 3. Security baseline (hard rules)

- Passwords stored with `password_hash`; never plaintext.
- Email OTPs: 6-digit numeric from `random_int`, stored hashed with
  `password_hash` (never plaintext), 10-minute TTL, 60-second resend cooldown,
  max 5 attempts. Pending registration lives in the session only (`password_hash`
  + OTP hash; no `users` row until verified); refresh restarts registration.
- Password reset: eligible only for accounts with non-null `password_hash`;
  forgot-password response is generic (no account enumeration); success bumps
  `users.session_version`, revokes all remember tokens and reset OTP rows, and
  logs out the current session; `Auth::user()` rejects stale session versions.
- Email transport: PHPMailer via SMTP configured from `SMTP_*`/`MAIL_FROM_*` in
  local `.env` only; never log OTP codes, plaintext secrets, or SMTP credentials.
- CSRF token required on every state-changing request (form `_csrf`; API
  header `X-CSRF-Token`), including all registration-verification and
  password-reset POST routes.
- Session ID regenerated on login; logout destroys session and revokes remember
  tokens.
- Remember-me cookie `selector:validator`, validator stored as sha256 hash,
  30-day expiry, rotated on each use.
- Google SSO: Authorization Code flow with `state` + `nonce` + PKCE `S256`;
  pending values live in the session (one-shot, 10 min TTL); outbound calls
  use cURL with TLS verification; provider tokens are never stored; only
  `email_verified=true` Google emails may link/create local users; Start is
  CSRF-protected POST. Google-created accounts get one Google-specific welcome
  email best-effort (failure logged only); returning, linked, or failed
  callbacks send none.
- Cookies HttpOnly + SameSite=Lax.
- Owner checks on every note and attachment read/update/delete/download;
  foreign or nonexistent resources return 404.
- Uploads: jpeg/png/webp/pdf/txt, max 2 MB, MIME verified by `finfo`, stored
  with a random filename in `storage/uploads/` (outside `public/`), deleted
  with the note.
- API error shape: `{"error":{"code":"...","message":"..."}}`.
- Full non-functional baseline: `docs/_config/requirements.md` §7.

## 4. Session handoff protocol (ICM)

Start of session:
1. Read `AGENTS.md`, then `CONTEXT.md`.
2. Read `docs/shared/progress.md` — Current Status and Next Steps.
3. Open only the routed stage `CONTEXT.md` and the inputs it lists.
4. Run `php tests/run.php` to confirm the baseline is green.
5. Never start a new stage while tests are red.

End of run:
1. Complete `docs/stages/05_document`: update `docs/shared/progress.md`
   (status, phase tracker, test log, next steps).
2. Append any decision to `docs/_config/decisions.md`.
3. Update the `docs/_config/` reference whose fact changed (`architecture.md`,
   `design-system.md`, `requirements.md`, `testing.md`).
4. Clear stage `output/` files after recording them (leave `.gitkeep`).
