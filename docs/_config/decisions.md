# Decisions — Basic PHP Application

> Layer 3 reference (canonical decision record). Append new decisions here in
> `docs/stages/05_document`. Locked scope/stack choices live in
> `docs/_config/requirements.md` §2; UI direction lives in
> `docs/_config/design-system.md` §1.

## 1. Scope & Stack Q&A (2026-12-22)

Recorded in `docs/_config/requirements.md` §2 (system, features, auth, database,
UI, security, testing, runtime).

## 2. Design Q&A (2026-12-22)

| Question            | User choice                                                       |
|---------------------|-------------------------------------------------------------------|
| Visual direction    | Bold and colorful                                                 |
| Palette             | Maroon + black + tinted/neutral colours                           |
| Typography          | Cormorant Garamond + recommended pair (Inter for UI/body)         |
| Shape/elevation     | Crisp bordered, flat (no shadows)                                 |
| App shell           | Sidebar after login (public top navbar when logged out)           |
| Page patterns       | Stacked card lists; centered 8-col note pages/forms; centered 5-col auth; compact error sections |
| Icons/dark mode     | Light only + Bootstrap Icons CDN                                  |
| Implementation      | Design tokens + CSS classes + shared partials                     |
| Rollout/docs        | Refactor all pages now + canonical `docs/_config/design-system.md`     |

## 3. Decision Log

| Date       | Decision                                      | Reason                                          |
|------------|-----------------------------------------------|-------------------------------------------------|
| 2026-12-22 | Plain PHP 8.5, no framework, no Composer      | Minimal code, no dependency management          |
| 2026-12-22 | Phase gate enforced via docs                  | Prevent context loss between AI sessions        |
| 2026-12-22 | ICM workspace adopted from day one: root entry points + layered docs/ workspace | Folder structure as agent architecture: layered context loading, single canonical home per fact, per-stage contracts, safe session handoff |
| 2026-12-22 | App = Notes app with auth                     | User selected; smallest complete realistic app  |
| 2026-12-22 | Features: auth, CRUD, search/pagination, API, upload | User selected (no admin, activity log, theme) |
| 2026-12-22 | Session auth + remember-me rotation           | User selected; secure persistent login          |
| 2026-12-22 | PostgreSQL via PDO                            | User selected; server already running           |
| 2026-12-22 | Bootstrap 5 via CDN + PHP templates           | User selected; no JS build tooling              |
| 2026-12-22 | Standard security baseline                    | User selected; hashing, CSRF, sessions, escaping|
| 2026-12-22 | Custom runner only + manual HTTP checks       | User selected; zero-dependency tests            |
| 2026-12-22 | PHP built-in server                           | User selected; zero config                      |
| 2026-12-22 | JSON storage dropped (was earlier draft)      | Superseded by PostgreSQL choice                 |
| 2026-12-22 | Added `Flash` helper + `errors/403` template  | Auth needs flash messages and CSRF 403 page     |
| 2026-12-22 | Login redirects to `/` until Phase 4          | `/notes` route arrives in Phase 4               |
| 2026-12-22 | Remember-me cookie `remember_me`, session `notes_session` | Cookie/session names locked for manual checks |
| 2026-12-22 | Note title trimmed, body preserved; validation via `Validator` | Clean titles, preserve body formatting |
| 2026-12-22 | Unauthenticated HTML routes redirect `/login` | Simple browser UX; API returns 401 in Phase 7 |
| 2026-12-22 | Foreign/nonexistent notes return 404 | Hide existence of other users' notes |
| 2026-12-22 | Search uses ILIKE with escaped `%`/`_` and `%q%` | Case-insensitive literal substring match |
| 2026-12-22 | Out-of-range page clamps to last page; 10 per page | Friendly safe pagination |
| 2026-12-22 | Uploads stored as 32-hex random names in `UPLOAD_DIR` | Avoid collisions/traversal; outside public |
| 2026-12-22 | Multipart form fields come from `$_POST` in `Request` | Raw-body parsing cannot read multipart CSRF |
| 2026-12-22 | Attachment `path` column stores basename only | Resolve/delete always inside upload dir |
| 2026-12-22 | API auth uses session cookie; CSRF via `X-CSRF-Token` header | Same session/CSRF model as HTML UI; simple to test |
| 2026-12-22 | API errors use `{"error":{"code":"...","message":"..."}}`; validation errors joined into one message | Stable machine-readable envelope per FR-11 |
| 2026-12-22 | API list returns `data` + `meta` (`page`, `per_page`, `total`, `total_pages`); note attachment as `{name,mime,size,url}` or null | Mirrors HTML pagination and avoids exposing storage path |
| 2026-12-22 | API routes return JSON for 404/405/500 via front-controller `/api/` prefix check | Consistent errors even for unmatched API paths |
| 2026-12-22 | Design system: maroon + ink + tinted accents; Cormorant Garamond + Inter; crisp flat borders; Bootstrap Icons | User Q&A 2026-12-22: bold/colorful editorial, crisp flat, recommended font pairing |
| 2026-12-22 | Public top navbar; authenticated app shell with sidebar + mobile offcanvas | User Q&A: sidebar after login |
| 2026-12-22 | All UI changes must follow `docs/_config/design-system.md` tokens, classes, and partials; new visual patterns require Q&A + doc update | Prevent ad-hoc redesign across sessions/context resets |
| 2026-12-22 | `View::partial()` renders shared fragments without layout | Uniform flash/errors/page headers/empty states/sidebar/error pages |
| 2026-12-22 | Auth pages (`/login`, `/register`) use claymorphism + animated tinted-glass background and `layout_auth` with no navigation header | User request for an immersive auth entry; documented exception to crisp flat app pages |
| 2026-12-22 | Auth background uses 3 single-string elements (one path each, no tiles) traveling `-18vh → 118vh` in 10s with staggered delays so only 2–3 strings are visible; dark charcoal clay card/inputs match black monochrome stage; reduced-motion slows (18s, delays -6s/-12s) instead of freezing | User feedback: too many strings visible, form contrast too light for black background; continuous top-to-bottom flow without JS |
| 2026-12-23 | Added project-local opencode tooling under `.opencode/`: `optimized-animation` skill and read-only `code-reviewer` subagent | Reusable motion guidance and independent bug/performance review for future sessions |
| 2026-12-23 | Auth background adds 12 CSS-only neutral grey `clip-path` triangles (`.auth-shapes`/`.auth-shape`, 28–36px base, three transform-only keyframes, negative delays); reduced motion freezes them while the string flow stays slowed | User request for subtle neutral triangle motion on login/register; GPU-only `translate3d`/`rotate`/`scale` keeps it cheap and consistent with the monochrome auth stage |
| 2026-12-23 | Moved `.auth-shapes` after `.auth-glass` (above tint/strings, z-index 0) and below `.auth-stage` (z-index 1, form) | User feedback: glass blur hid the triangle animation; shapes should stay crisp but behind the clay card |
| 2026-12-23 | Auth triangles: randomize placement per render by shuffling 12 unique classes from a 24-slot CSS pool (`auth-slot--N`); under reduced motion slow the same loops 2.5× (`--auth-shape-slowdown`) instead of freezing and exclude `.auth-shape` from the global duration clamp | User feedback: shapes should appear in random places and keep animating; GNOME/Firefox reports `prefers-reduced-motion: reduce` (`enable-animations=false`), which the previous freeze rule respected by stopping the core requested motion |
| 2026-12-23 | Tuned auth triangles: base sizes 24–30px, faster 13–21s loops, added keyframe opacity (0.35×–1.3× base) and wider scale (0.9–1.2), reduced-motion slowdown 1.5× | User feedback: increase rotation speed, vary opacity/scaling, shrink base size, and keep motion visibly perceptible even under reduced-motion preference |
| 2026-12-24 | Google SSO via OAuth 2.0 Authorization Code flow with `state`, `nonce`, PKCE `S256`; server-side code exchange; ID token claims validated from TLS token endpoint; provider tokens never stored | User requested Google SSO; standard secure flow for a server-rendered PHP app with no framework |
| 2026-12-24 | Keep PHP sessions as app login state (no JWT); password auth stays; Google button on login + register only when configured; `php8.5-curl` behind injectable `HttpClient` | User Q&A 2026-12-24; existing session/CSRF model and zero-dependency testability preserved |
| 2026-12-24 | Account mapping: nullable `users.email` + `users.google_sub` unique indexes, nullable `password_hash`; find by `google_sub` → link existing by verified email → auto-create with derived unique username; conflicting `sub` rejected | User delegated mapping; verified-email-only linking prevents account takeover while enabling smooth first login |
| 2026-12-24 | OAuth redirect URI fixed to `http://localhost:8000/auth/google/callback`; Google Cloud client credentials not yet created, keys empty in `.env` (superseded same day — see live verification row below) | User Q&A 2026-12-24; live consent pending client setup, covered by fake-client tests and configured-server smoke |
| 2026-12-24 | Google SSO is app-local: logout clears only this app's session/remember tokens; no Google logout/back-channel SLO | Out of scope per approved plan; Google session remains until user signs out of Google |
| 2026-12-24 | `CurlHttpClient` omits `curl_close()` (auto cleanup since PHP 8.0); auth/session/SSO flow canonically documented in `docs/_config/architecture.md` §5 and `docs/shared/glossary.md` | PHP 8.5 deprecates `curl_close()` and the project error handler converts deprecations into exceptions, which broke live token exchange |
| 2026-12-24 | Google Cloud Web OAuth client created; real keys live only in local `.env` (placeholder keys in `.env.example`); live Google sign-in verified. SSO semantics: Google IdP session is shared, each app still runs its own OAuth flow and keeps its own local session; `prompt=select_account` shows the Google account chooser; app logout remains local | Live verification closed the feature; user FAQ clarified that SSO avoids re-entering the Google password, not per-app login/session establishment |
| 2026-12-25 | Added Composer dependency `phpmailer/phpmailer` ^7.5 (v7.5.0) for SMTP mail; supersedes the 2026-12-22 "no Composer" stack rule; `vendor/` gitignored and `bootstrap.php` requires `vendor/autoload.php`; tests inject a fake `Mailer` | User decision 2026-12-25: use PHPMailer via Composer for email delivery; SMTP config keys documented in `.env.example` only |
| 2026-12-25 | Registration requires email + 6-digit OTP before creating a `users` row; pending state is session-only (`password_hash` + hashed OTP, never plaintext); first GET of `/register/verify` renders form, later GET/refresh clears pending and restarts; resend is CSRF POST resetting first-view; after verification send welcome email; login accepts exact username or case-insensitive email; OTP rules 6-digit `random_int`, `password_hash` storage, 10-min TTL, 60s resend cooldown, max 5 attempts | User decisions 2026-12-25: no account row until verified, session-only pending, refresh restarts, resend behavior, welcome email, username-or-email login, OTP limits |
| 2026-12-25 | Password reset via email OTP: eligible only for accounts with non-null `password_hash` (Google-only users keep Google sign-in); forgot-password response is generic with no enumeration signal; `password_reset_otps` stores one hashed row per user with TTL/cooldown/attempt limits; success updates password, increments `users.session_version`, deletes reset rows and all remember tokens, logs out current session; `Auth::user()` rejects stale session versions | User decisions 2026-12-25: email OTP reset for eligible accounts, no account/email-change page, successful reset invalidates all sessions/remember tokens/reset codes |
| 2026-12-25 | Dev DB data wiped (`TRUNCATE users, remember_tokens, notes, password_reset_otps RESTART IDENTITY CASCADE`; all 4 tables retained, 0 rows) for a fresh start; two pre-existing orphaned `storage/uploads/` files left untouched; SMTP keys added to `.env.example` only; initial verification used a local SMTP catcher via env overrides (superseded same day — see live SMTP row below) | Approved plan fresh-start decision; immutable dev wipe with tables kept; local `.env` secrets untouched and no secrets documented |
| 2026-12-25 | Real SMTP credentials configured in local `.env` only (`.env.example` keeps placeholders); live email delivery for OTP verification/welcome/password reset confirmed working end-to-end by the user; dev DB now holds 1 verified test account from that verification, left in place | Live delivery verified 2026-12-25; supersedes the "real SMTP credentials still needed" note in the prior row; credentials and secrets never documented |
| 2026-12-25 | Google-created accounts receive one Google-specific welcome email (`Continue with Google` instruction) best-effort only when OAuth actually inserts a new `users` row; returning `google_sub` logins, email-linked existing accounts, and failed/conflicting callbacks send none; `GoogleAuth` injects `Mailer` + `EmailTemplates`, template instruction is escaped, and mail failure is logged without blocking login; password-registration welcome copy unchanged | User request for welcome-email parity on Google sign-up; keeps one welcome per created account and avoids promising password login to passwordless Google accounts |
| 2026-12-25 | Dev DB wiped again for a fresh start on user request: `TRUNCATE users, remember_tokens, notes, password_reset_otps RESTART IDENTITY CASCADE` (2 users removed; all 4 tables retained, 0 rows, identities reset); test DB and upload files untouched | User request 2026-12-25; supersedes the "1 verified dev account left in place" note in the earlier row |
| 2026-12-25 | Auth pages use the Meridian banking split screen: preserve the dark animated stage as a brand/trust panel and return forms to the app's light, flat surface language; include security guidance and progress indicators for two-step flows | User selected the first mockup; split screen gives the brand motion a dedicated panel and makes the banking forms clearer while preserving auth routes, CSRF, field names, and Google SSO |
