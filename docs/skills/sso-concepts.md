# SSO & OAuth Concepts (Domain Primer)

> Layer 3 domain knowledge. Conceptual explanation only; the project's canonical
> implementation flow and file map live in `docs/_config/architecture.md` §5,
> terms in `docs/shared/glossary.md`, and security rules in
> `docs/_config/conventions.md` §3.

## 1. The one-sentence model

**SSO separates "who are you?" from "are you logged in here?"**

- The **Identity Provider (IdP)** — Google — authenticates the person and
  vouches for their identity.
- Each **Relying Party (RP)** — the Notes app, and any other app — trusts that
  proof for one login and creates its **own local session**.
- Apps do **not** share passwords, session cookies, or provider tokens.

## 2. OAuth 2.0 vs OpenID Connect

- **OAuth 2.0** is a delegation/authorization framework built around tokens.
  It answers "may this app access that resource?".
- **OpenID Connect (OIDC)** is an identity layer on top of OAuth 2.0. It adds
  the **ID token** (a signed JWT) carrying identity claims such as `sub`,
  `email`, `email_verified`, `aud`, `iss`, `exp`, and `nonce`.
- This project uses the OIDC **Authorization Code flow** with **PKCE**,
  **state**, and **nonce** — the recommended flow for a server-rendered web
  app with a confidential backend.

## 3. The cast

| Actor | Role |
|---|---|
| User / browser | Chooses an account, consents, carries cookies and redirects. |
| Google (`accounts.google.com`) | IdP: authenticates, holds the Google session, issues codes and ID tokens. |
| Notes app backend | RP/client: exchanges the code server-side, validates claims, maps to a local user, owns the PHP session. |
| Notes app frontend (server-rendered pages) | Reflects local session state from `Auth::user()`; no JWTs in the browser. |

## 4. Flow and why each piece exists

1. App redirects the browser to Google's authorization endpoint with `client_id`, `redirect_uri`, `scope=openid email profile`, `state`, `nonce`, and a PKCE `code_challenge`.
2. User signs in or is recognized via the **Google IdP session**, picks an account, and consents.
3. Google redirects back to the registered `redirect_uri` with a short-lived `code` and the echoed `state`.
4. App verifies `state` (and pending TTL), then exchanges `code` **server-to-server** at Google's token endpoint using `client_id`, `client_secret`, `redirect_uri`, and the PKCE `code_verifier`.
5. Google returns `access_token` + `id_token`. The app validates ID token claims (`iss`, `aud`/`azp`, `exp`, `nonce`, `sub`, `email`, `email_verified`) and discards the tokens.
6. App resolves or creates the local user, then starts its own session.

| Piece | Purpose |
|---|---|
| `client_id` / `client_secret` | Identify the app; the secret stays on the server. |
| `redirect_uri` | Allowlisted callback; prevents codes being delivered elsewhere. |
| Authorization Code | Browser-visible one-time proof; useless without the server exchange. |
| PKCE (`verifier`/`challenge`) | Binds the code to the initiating login attempt (hashed challenge sent in redirect, verifier sent only in token exchange). |
| `state` | Session-bound random value verified on callback; blocks forged/cross-site callbacks and makes the flow one-shot. |
| `nonce` | Session-bound random value embedded in the ID token by Google; verified to block replay. |
| ID token | Identity claims from Google; validated, not stored. |
| Access token | Google API credential; not needed here, discarded. |
| Local session | App's own login state (cookie + server session + CSRF), created only after successful validation. |

The browser only handles a one-time `code`; sensitive exchange data never
reaches it (except the client ID, which is public).

## 5. What "SSO" does and does not give you

- **Shared at the IdP:** the Google login session. A second app using Google
  login sends the browser to Google; Google recognizes the existing session
  and usually does not ask for the password again.
- **Not shared:** app sessions/cookies. Each app must still initiate OAuth,
  receive a fresh code, validate it, and create its own session.
- **Why no password prompt sometimes:** the user was already signed in at
  Google. `prompt=select_account` shows the account chooser (one click);
  `prompt=none` can bounce back silently when possible but fails if Google
  interaction is required.
- **Separate clients:** each app normally gets its own OAuth client/secret
  (multiple redirect URIs can live in one Google Cloud project). Reusing one
  client across projects works technically but shares the secret and is not
  recommended.
- **Consent:** separate clients may ask consent once per app; same client and
  scopes may reuse prior consent.

## 6. Logout and revoke semantics

- **Local logout:** destroys the app's own session/cookies (and remember-me
  tokens). It does not sign out of Google or other apps.
- **Google logout:** ends the Google IdP session; existing app sessions
  remain valid until they expire or the user logs out of each app (no
  back-channel logout here).
- **Single Logout (SLO):** ending sessions across apps via IdP front- or
  back-channel logout. Not implemented in this project.

## 7. Practical checklist for adding another SSO app

1. Register an OAuth client (or add a redirect URI) in Google Cloud; pick the
   exact callback URL.
2. Implement start (CSRF-protected POST), redirect to Google with
   `state`/`nonce`/PKCE, callback verification, server-side token exchange,
   ID token claim validation.
3. Map `sub`/verified `email` to a local user with a unique durable key; keep
   the app's own session/CSRF/ownership rules.
4. Never store provider tokens unless an API integration needs them; never
   trust unvalidated tokens from the browser.
5. Keep logout app-local unless SLO is explicitly designed.
