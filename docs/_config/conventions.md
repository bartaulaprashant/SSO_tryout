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
  RememberMe, Csrf, Validator, Upload, View; controllers thin; repositories
  own SQL (prepared statements only).
- No external dependencies; PHP standard library only.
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
- CSRF token required on every state-changing request (form `_csrf`; API
  header `X-CSRF-Token`).
- Session ID regenerated on login; logout destroys session and remember token.
- Remember-me cookie `selector:validator`, validator stored as sha256 hash,
  30-day expiry, rotated on each use.
- Google SSO: Authorization Code flow with `state` + `nonce` + PKCE `S256`;
  pending values live in the session (one-shot, 10 min TTL); outbound calls
  use cURL with TLS verification; provider tokens are never stored; only
  `email_verified=true` Google emails may link/create local users; Start is
  CSRF-protected POST.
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
