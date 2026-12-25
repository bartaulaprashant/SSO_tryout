# Glossary — Basic PHP Application

> Layer 3 shared reference (canonical for shared vocabulary). Add terms here
> when they recur across stages.

## ICM terms

| Term | Meaning |
|---|---|
| **ICM** | Interpretable Context Methodology — folder structure as agent architecture; one agent reads the right files at the right stage. |
| **L0 identity** | `AGENTS.md` — always loaded; says where I am and the operating rules. |
| **L1 router** | `CONTEXT.md` — routes a task to a stage and maps shared references. |
| **L2 stage contract** | `docs/stages/NN_<name>/CONTEXT.md` — Inputs, Process, Outputs, Done when. |
| **L3 reference ("factory")** | Stable rules: `docs/_config/`, `docs/shared/`, `docs/skills/`, stage `references/`. Configured once, reused every run. |
| **L4 working artifact ("product")** | Per-run files: stage `output/`, user request material. Editable by humans between stages. |
| **Stage** | Numbered folder representing one job in the pipeline; execution order is the number. |
| **Run** | One pass through the stages for a single request; starts at `01_plan` and ends at `05_document`. |
| **Handoff** | Closing `05_document` with updated progress, decisions, and clean `output/` folders so a new session or agent can resume from `AGENTS.md` → `CONTEXT.md`. |
| **Artifact** | Plain-text file produced or consumed by a stage; every output is an edit surface. |
| **Gate / Done when** | The human-checked condition that ends a stage before the next begins. |
| **Canonical source** | The single home of a fact; other files point to it instead of copying. |

## Project terms

| Term | Meaning |
|---|---|
| **Note** | Owner-scoped record with title (1–120 chars), body (1–10000 chars), optional single attachment. |
| **Owner-scoped** | Every note/attachment query filters by the logged-in user; foreign resources return 404. |
| **Remember-me** | `selector:validator` cookie (30-day expiry); validator stored hashed, rotated on use, revoked on logout or password reset. |
| **CSRF token** | Per-session token on every state-changing request (`_csrf` form field; `X-CSRF-Token` API header). |
| **Flash** | One-request session message rendered by the shared `flash` partial. |
| **Partial** | Layout-less template fragment rendered via `\App\View::partial()`; contracts in `docs/_config/design-system.md` §7. |
| **App shell** | `layout.php` mode when `authUser` is set: ink sidebar + mobile offcanvas. |
| **Auth stage** | `layout_auth.php` mode for `/login`, `/register`, `/register/verify`, `/forgot-password`, and `/reset-password`: no nav, clay card over animated tinted-glass background. |
| **Phase gate** | Legacy name for the stage gate: code → tests pass → manual verify → docs updated → next stage. |

## Auth & SSO terms

| Term | Meaning |
|---|---|
| **SSO (Single Sign-On)** | One identity provider authenticates a user once; multiple applications trust that authentication and create their own local sessions. Shares the IdP session, not app cookies. |
| **IdP session** | The login session at the identity provider (e.g. Google cookies on `accounts.google.com`). Reusing it is why SSO apps do not ask for the password again; it is separate from each app's local session. |
| **Account chooser (`prompt=select_account`)** | Google screen listing signed-in Google accounts. Shown on our start redirect instead of a password prompt when a Google IdP session already exists. |
| **Silent authentication (`prompt=none`)** | Redirecting to the IdP without UI; succeeds only if an IdP session and required consent already exist, otherwise fails. Not used by this app. |
| **Identity Provider (IdP)** | The service that authenticates the user and vouches for their identity (here: Google). |
| **Relying Party (RP) / Client** | The application trusting the IdP (here: Notes App); it receives proof of identity and starts its own session. |
| **OAuth 2.0** | Authorization framework for delegated access using tokens; in this app used to obtain an authorization code and tokens from Google. |
| **OpenID Connect (OIDC)** | Identity layer on top of OAuth 2.0; adds the `id_token` (JWT) carrying identity claims (`sub`, `email`, `email_verified`, `nonce`, etc.). |
| **Authorization Code flow** | Browser is redirected to the IdP; the IdP returns a short-lived `code` to the app's redirect URI, and the backend exchanges it server-to-server for tokens. |
| **PKCE (S256)** | Proof Key for Code Exchange: app generates a `code_verifier`, sends `code_challenge = base64url(sha256(verifier))` to Google, and sends the verifier on token exchange, binding the code to this login attempt. |
| **state** | Random value stored in the session and echoed back on the callback; verified to block login CSRF / forged callbacks and make the flow one-shot. |
| **nonce** | Random value stored in the session and embedded in the ID token by Google; verified to bind the token to this flow and block replay. |
| **ID token** | Signed JWT from Google containing identity claims; this app validates `iss`, `aud`, `exp`, `nonce`, `email_verified`, `sub`, `email` and does not store it. |
| **Access token** | Token for calling Google APIs; not needed here, so it is discarded immediately after the exchange. |
| **Auth code exchange** | Backend `POST` to Google's token endpoint with code, client ID/secret, redirect URI, and PKCE verifier; done over TLS via `CurlHttpClient`. |
| **Local session** | The app's own login state after authentication: `notes_session` cookie + server-side session, regenerated on login, protected by CSRF. |
| **Account linking** | Connecting a Google identity (`google_sub`) to an existing local user by matching a Google-verified email; done only when `email_verified=true`. |
| **Single Logout (SLO)** | Logging out of every connected application through the IdP; not implemented here (logout is app-local). |

## Email / OTP terms

| Term | Meaning |
|---|---|
| **OTP (one-time passcode)** | 6-digit numeric code generated with `random_int` for email verification or password reset; stored hashed with `password_hash` (never plaintext), 10-minute TTL, 60-second resend cooldown, max 5 attempts. |
| **Pending registration** | Session-only `$_SESSION['pending_registration']`: username, normalized email, password hash, OTP hash/expiry/resend timestamp, attempts, and first-view flag; no `users` row exists until the OTP is verified; refresh on `/register/verify` clears it and restarts registration. |
| **Email verification (`email_verified_at`)** | Timestamp set when a registration OTP is verified or when Google auto-creates/links a user; there is no account/profile email-change page. |
| **Session version (`session_version`)** | Integer column on `users` stored in the session at login; password reset increments it, and `Auth::user()` rejects sessions with stale versions (invalidating all older app sessions). |
| **Password reset OTP (`password_reset_otps`)** | One hashed reset-code row per eligible user (non-null `password_hash`) with expiry, attempts, and last-sent time; cooldown 60s, TTL 10 min, max 5 attempts; deleted on successful reset. |
| **Generic forgot-password response** | `/forgot-password` always shows the same message/redirect whether or not the email exists or is eligible, preventing account enumeration; unknown/Google-only accounts receive no email. |
| **PHPMailer / SMTP mailer** | Composer dependency `phpmailer/phpmailer` v7.5.0 behind the `App\Mail\Mailer` interface (`PhpMailerMailer`); configured only from `SMTP_*`/`MAIL_FROM_*` in local `.env`; tests use `FakeMailer` and never touch the network. |
