# docs/skills/ — Cross-stage domain knowledge (L3)

Reusable domain references and checklists live here. Stage contracts cite
files from this folder in their Inputs tables when a step needs them.

| File | Purpose |
|---|---|
| `sso-concepts.md` | Primer on SSO, OAuth 2.0, OIDC, Authorization Code + PKCE, tokens vs local sessions, and cross-app logout. Project-specific flow lives in `docs/_config/architecture.md` §5. |

Agent tool skills (opencode `SKILL.md` packages) live in the project-local
`.opencode/skills/` folder (for example `optimized-animation`) or in the
global opencode config at `~/.config/opencode/skills/` (for example
`scaffold-icm`, which scaffolds a fresh ICM folder tree with placeholder
files in any project). Project-local opencode agents live in `.opencode/agent/`
(for example the read-only `code-reviewer`).
