# DESIGN — Basic PHP Application

> Canonical UI/UX design system for the Notes app. Read this before creating or
> editing any page, template, component, or stylesheet. Do not invent a new
> visual pattern; extend this document and the shared tokens/partials instead.

## 1. Design Direction (locked via Q&A 2026-12-22)

| Area              | Decision                                                                 |
|-------------------|--------------------------------------------------------------------------|
| Visual direction  | Bold and colorful editorial feel with crisp, flat, bordered surfaces     |
| Palette           | Maroon + black ink + warm neutral/tinted accents (blush, gold, sage)     |
| Typography        | Cormorant Garamond for display/headings; Inter for body/UI               |
| Shape/elevation   | Crisp 1px borders, flat (no drop shadows), small 4–8px radii             |
| App shell         | Public top navbar; authenticated pages use a left sidebar                |
| Page patterns     | Notes list = stacked cards; note pages/forms = centered 8-col; errors = centered compact section |
| Auth pages        | Claymorphism exception: no nav header, animated tinted-glass background with flowing string layers, clay card/inputs/button (`layout_auth`) |
| Icons             | Bootstrap Icons CDN (`bi-*`), icons are decorative (`aria-hidden="true"`) |
| Dark mode         | Not included; light-only for now                                         |
| Implementation    | CSS tokens + semantic classes in `public/css/app.css` + shared PHP partials |
| Documentation     | This file is canonical; linked from `AGENTS.md`, `CONTEXT.md`, and `docs/shared/progress.md` |

## 2. Core Principles

1. **Warm editorial base, bold accents.** Parchment canvas, near-white surfaces,
   black ink text, deep maroon for primary action and brand. Use gold, sage, and
   blush only as small tinted accents (icon chips, badges, highlights).
2. **Crisp and flat.** Every card/panel/input has a visible 1px border. No
   box-shadows for elevation; only focus rings use a ring effect.
3. **One shell, two modes.** Public pages use the top navbar. Any page rendered
   with a logged-in `authUser` automatically uses the app shell with sidebar.
4. **Serif for voice, sans for task.** Page titles, note titles, and empty-state
   titles use Cormorant Garamond. Navigation, labels, buttons, body copy, and
   metadata use Inter.
5. **Bootstrap 5 is the base, not the identity.** Prefer Bootstrap grid,
   spacing, flex/utilities, and accessible components, then apply our tokens and
   `app-*` classes for color, border, radius, and typography.
6. **Compose from partials.** Repeated UI (flash, form errors, page headers,
   empty states, sidebar) must use the shared partials, not copy-paste markup.
7. **Escape everything.** In templates use `\App\View::e()` for every dynamic
   value. Never emit raw user input.
8. **Mobile first, no custom JS required.** Bootstrap bundle is loaded; sidebar
   opens as an offcanvas on screens below `lg`.

## 3. Design Tokens

Tokens live in `:root` in `public/css/app.css`. Use variables, never hardcode
new hex values in templates or component rules.

### 3.1 Color

| Token | Value | Use |
|---|---|---|
| `--color-ink` | `#171314` | Near-black brand/ink; public navbar and sidebar background |
| `--color-ink-soft` | `#2A2224` | Secondary dark surfaces |
| `--color-cream` | `#F8F1E5` | Primary text/icon color on ink and maroon surfaces |
| `--color-cream-muted` | `#CDBFB2` | Secondary text on dark surfaces |
| `--color-maroon-950` | `#2C070C` | Deep maroon edge/accent |
| `--color-maroon-900` | `#45101A` | Dark hover/active |
| `--color-maroon-800` | `#5E1622` | Primary hover |
| `--color-maroon-700` | `#731B2A` | Strong accent borders/labels |
| `--color-maroon-600` | `#8A2335` | Primary brand/button/link/focus |
| `--color-maroon-500` | `#A63446` | Accent/icon color on light tints |
| `--color-maroon-200` | `#EBC9CE` | Decorative tint border |
| `--color-maroon-100` | `#F5E4E6` | Blush tint backgrounds (icon chips) |
| `--color-maroon-50` | `#FBF4F4` | Faintest rose surface |
| `--color-gold-500` | `#B8893B` | Gold accent icon/text |
| `--color-gold-100` | `#F6EBD7` | Gold tint background |
| `--color-sage-600` | `#4F6A55` | Sage accent icon/text (success/attachment) |
| `--color-sage-100` | `#E5EDE3` | Sage tint background |
| `--color-amber-600` | `#9A6417` | Warning icon/text |
| `--color-amber-100` | `#F8EAD3` | Warning tint background |
| `--color-danger-600` | `#A4262C` | Error/danger text/icon |
| `--color-danger-100` | `#F8E2E2` | Error tint background |
| `--color-canvas` | `#F5EFE4` | Page background (warm parchment) |
| `--color-canvas-alt` | `#EFE6D8` | Secondary/hero tinted panels |
| `--color-surface` | `#FFFDF8` | Card/input/nav-light surface |
| `--color-surface-tint` | `#FAF5EC` | Subtle inset/header bands |
| `--color-text` | `#1E1819` | Body text |
| `--color-text-muted` | `#6E6062` | Secondary text/metadata |
| `--color-border` | `#D9CEC0` | Standard 1px borders/dividers |
| `--color-border-strong` | `#1B1516` | Prominent card/input borders |
| `--color-focus` | `#8A2335` | Focus ring base |

Bootstrap semantic mapping (Bootstrap variables overridden in `:root`):
primary = maroon, success = sage, warning = amber, danger = danger, body =
canvas/text, links = maroon.

### 3.2 Typography

- `--font-display`: `"Cormorant Garamond", Georgia, "Times New Roman", serif`
- `--font-body`: `"Inter", system-ui, -apple-system, "Segoe UI", sans-serif`
- Loaded via Google Fonts in `templates/layout.php` (weights: Cormorant 500/600/700
  + 500 italic; Inter 400/500/600/700).
- Headings `h1–h6`, `.app-page-title`, `.note-card__title`, `.auth-card__title`,
  `.empty-state__title`, `.hero__title`: Cormorant Garamond, weight 700, ink,
  tight line-height (`1.05–1.15`).
- Page title: `clamp(2rem, 4vw, 2.75rem)`. Hero title: `clamp(2.5rem, 6vw, 4rem)`.
- Body: Inter, `1rem`, line-height `1.6`; metadata/small: `.875rem` / `.75rem`.
- Eyebrow/label: Inter, `600`, uppercase, `0.75rem`, letter-spacing `.12em`,
  color maroon (`--color-maroon-700`) or muted on tinted headers.
- Brand wordmark: Cormorant Garamond 700, `1.5rem`, letter-spacing `.01em`.

### 3.3 Spacing, radius, borders, motion

- Spacing follows Bootstrap's 4px-based scale. Defaults: page section gap
  `1.5rem–2rem`; card padding `1.5rem` (`1.25rem` on small screens); action row
  gap `.5rem`; form field gap `1rem`.
- Radii: `--radius-xs: 2px` (badges), `--radius-sm: 4px` (inputs/buttons),
  `--radius-md: 6px` (inner panels), `--radius-lg: 8px` (cards/hero/alerts);
  avatars are circles. No pill buttons.
- Borders: `--border: 1px solid var(--color-border)`; prominent interactive
  containers use `--border-strong: 1px solid var(--color-border-strong)`.
- Elevation: `none` on normal app pages. Do not add `box-shadow` for
  cards/buttons/dropdowns outside the auth claymorphism exception. Focus states
  use `outline: 2px solid var(--color-focus)` with `outline-offset: 2px` (or a
  3px focus ring where outline is clipped).
- Motion: short and subtle only (`150ms ease` color/border/transform); respect
  `prefers-reduced-motion`. No decorative animation outside the auth page
  background (see §5.5).
- Auth clay tokens (auth pages only): `--clay-radius-xl: 34px`,
  `--clay-radius-lg: 18px`, `--clay-radius-sm: 14px`, `--clay-surface-light`,
  `--clay-surface-mid`, `--clay-surface-deep`, `--clay-shadow`,
  `--clay-shadow-inset`, `--clay-shadow-button`,
  `--clay-shadow-button-hover`. Auth claymorphism uses a dark charcoal clay
  variant (dark surfaces, light text, dark inset fields) with soft stacked
  outer/inset shadows, large radii, and subtle gradients; never reuse these
  tokens on standard app pages.
- Iconography: Bootstrap Icons via CDN
  (`bootstrap-icons@1.11.3/font/bootstrap-icons.min.css`). Default icon size is
  inherited from text; decorative icons always include `aria-hidden="true"`.

## 4. Layout and Shells

`templates/layout.php` chooses the shell automatically:

- `authUser === null` (or missing) → **Public shell**: ink top navbar with brand
  on the left and Login link + Register button on the right; centered container
  (`max-width: 1080px`); compact footer.
- `authUser !== null` → **App shell**: fixed-width ink sidebar (260px) on
  desktop, offcanvas sidebar on mobile; main content centered with
  `max-width: 960px`.

Auth pages (`/login`, `/register`, `/register/verify`, `/forgot-password`,
`/reset-password`) are the exception: `AuthController`,
`RegistrationController`, and `PasswordResetController` render them with
`layout_auth` (`templates/layout_auth.php`), which has **no navigation header,
sidebar, or footer** — only the animated tinted-glass stage, flash partial, and
centered clay card (see §5.5).

Every controller page must pass `title`, `authUser`, `csrfToken`, and `flash`
(usually `Flash::pull()`) so shells and the flash partial work. Auth renders
also pass `errors` and `old` as needed.

### 4.1 Public shell

- `.public-nav`: ink background, 1px maroon bottom accent, brand mark (maroon
  square with `bi-journal-bookmark-fill` + serif "Notes" wordmark), right-side
  `Login` text link and `Register` primary button.
- `.public-main`: flex-grow centered container with `py-4 py-lg-5`.
- `.app-footer`: small muted text with top border, centered.

### 4.2 App shell (authenticated)

- `.app-sidebar`: ink background, cream text; brand at top; "Workspace" eyebrow;
  nav links with icons (`My notes` → `/notes`, `New note` → `/notes/create`);
  active link is maroon-700 background with cream text and a left accent bar.
  Bottom block: avatar initial circle, username, "Signed in" caption, full-width
  outlined logout button with CSRF form.
- `.app-mobilebar`: shown below `lg`; hamburger button opens `#appSidebar`
  offcanvas plus compact brand and avatar initial.
- `.app-main`: flex-grow column; `.app-content` is centered (`max-width: 960px`)
  with responsive padding; footer small and muted.
- Active nav state is derived from `$currentPath` in the layout and passed to
  `partials/sidebar-nav.php`.

### 4.3 Page width patterns

| Page type | Pattern |
|---|---|
| Notes list (`/notes`) | Full app content width; stacked note cards; search bar above |
| Note view / create / edit | Centered `col-lg-8 mx-auto`; page header + `.surface-card` |
| Auth (`/login`, `/register`, `/register/verify`, `/forgot-password`, `/reset-password`) | `layout_auth` only (no nav/footer): centered `.auth-clay-card` on animated tinted-glass `.auth-page` stage |
| Home | Public shell; `.hero` split/stacked editorial panel + feature grid |
| Errors | Centered compact `.error-state` section; status code as display serif |

## 5. Page Patterns

### 5.1 Page header

Authenticated pages start with `partials/page-header.php`:

- Optional eyebrow (uppercase maroon label).
- Serif page title (`h1.app-page-title`) and optional muted subtitle.
- Optional right-aligned `.page-actions` cluster (wraps on mobile).
- Action descriptors support links and POST forms:
  - Link: `['label' => 'New note', 'href' => '/notes/create', 'icon' => 'bi-plus-lg', 'variant' => 'primary']`
  - Form: `['label' => 'Delete', 'method' => 'post', 'action' => '...', 'icon' => 'bi-trash', 'variant' => 'outline-danger', 'confirm' => 'Delete this note?', 'csrfToken' => $csrfToken]`
- Allowed variants: `primary`, `outline-primary`, `outline-secondary`,
  `outline-danger`, `link`.

```php
<?= \App\View::partial('partials/page-header', [
    'eyebrow' => 'Library',
    'title' => 'My Notes',
    'subtitle' => 'Search, write, and keep your ideas close.',
    'actions' => [
        ['label' => 'New note', 'href' => '/notes/create', 'icon' => 'bi-plus-lg', 'variant' => 'primary'],
    ],
]) ?>
```

### 5.2 Notes list

- Above list: page header + search bar in a `.search-panel` with search icon
  input, primary "Search" button, and "Clear" outline link when `q` is set.
- Each note is a full-width `.note-card` link (stacked, 1px strong border, flat,
  hover shifts border/color to maroon and title underlines subtly). Contents:
  serif title, muted excerpt (max 160 chars), metadata row with clock/calendar
  icon + created date, optional paperclip badge "Attachment".
- 10 per page. Pagination sits below in `.app-pagination`; keep the exact text
  `Page X of Y` in a single text node (tests rely on it). Previous/Next with
  chevron icons; disabled states when at bounds; links preserve `q`.
- Empty states use `partials/empty-state.php`:
  - No notes: icon `bi-journal-plus`, title "No notes yet", message, primary CTA
    "Create your first note".
  - No search results: icon `bi-search`, title "No matching notes", message
    including the escaped query, outline CTA "Clear search".

### 5.3 Note view

- Centered 8-col; page header uses note title as heading, eyebrow "Note",
  subtitle "Created … · Updated …", actions Edit (outline-primary,
  `bi-pencil`) and Delete (outline-danger, `bi-trash`, POST form with confirm
  and hidden `_csrf`).
- Body is a `.surface-card.note-content-card` with a subtle maroon top border;
  preserves line breaks with `.note-body` (`white-space: pre-wrap`).
- Attachment is a `.surface-card.attachment-card` row: sage icon tile
  (`bi-paperclip`), file name, mime/size metadata, Download button
  (`bi-download`, outline-secondary).
- Bottom: "Back to notes" link with `bi-arrow-left`.

### 5.4 Note create/edit form

- Centered 8-col; use page header partial (eyebrow "Note", title "New Note" or
  "Edit Note") with no actions. Tests require the strings `New Note` / `Edit Note`.
- Form lives in `.surface-card`; use `partials/form-errors.php` above fields for
  validation errors (list + alert-danger styling).
- Fields: title (single-line, maxlength 120), body (textarea rows 12, maxlength
  10000), attachment (file input with helper text "jpeg, png, webp, pdf, or txt;
  max 2 MB."). If editing a note with an attachment, show the current file link
  in a `.current-attachment` strip before the file input.
- Actions row: primary "Save note" button with `bi-check-lg`; outline-secondary
  "Cancel" link back to note/list.

### 5.5 Auth pages — Claymorphism + animated tinted glass

Login, register, email verification, forgot-password, and reset-password are a
deliberate style exception to the crisp flat system; they must never include
the navigation header, sidebar, or footer.

- **Layout:** `templates/layout_auth.php` renders the full-screen `.auth-page`
  stage. `AuthController`, `RegistrationController`, and
  `PasswordResetController` must pass `layout_auth` for both GET and validation
  error responses on their auth pages.
- **Background animation:** `.auth-anim` holds exactly three `.auth-string`
  elements, each rendering **one** full-width wavy string SVG
  (`public/img/auth-strings-a.svg`, `-b.svg`, `-c.svg`; each SVG is a single
  path in a `1440x200` viewBox; `background-repeat: no-repeat`,
  `aspect-ratio: 1440 / 200`, no tiling). Each element travels from above the
  viewport to below it via `transform: translate3d` (`-18vh` → `118vh`,
  `@keyframes auth-strings-flow`, 10s linear infinite, GPU-composited).
  Staggered delays `-3.33s` and `-6.67s` keep exactly 2–3 strings visible on
  screen at any moment, flowing top-to-bottom; opacity/tonal differences add
  depth. Reduced-motion slows the same loop to 18s with delays `-6s` / `-12s`.
  No JavaScript required.
- **Neutral triangle field:** `.auth-shapes` holds 12 `.auth-shape` spans
  (`.auth-shape--1` … `--12`) rendered as static `clip-path` triangles in the
  auth-neutral grey tokens `--auth-shape-light/mid/dim/deep` (`#c7c4be`,
  `#8f9098`, `#5e5f67`, `#3f4047`) defined in `:root` beside the clay tokens
  (used only on auth pages). `layout_auth.php` shuffles 12 unique position
  slots from the CSS pool `.auth-slot--1` … `--24` on every render and adds
  one as `auth-slot--N` to each shape, so placements are random per page load
  without inline styles. Base sizes are 24–30px via `--auth-shape-size`,
  keeping the box × keyframe scale within 21–36px (21.6–36.0px). Three
  seamless, transform-and-opacity loops run interchangeably:
  `auth-shapes-rotate`, `auth-shapes-drift`, `auth-shapes-pulse` (13–21s
  ease-in-out, negative delays, 0%/100% rotations multiples of 360deg),
  animating only `translate3d`, `rotate`, `scale` (0.9–1.2), and `opacity`
  (0.35×–1.3× of each shape's base opacity via
  `calc(var(--auth-shape-opacity) * …)`), with `will-change: transform`.
  Shapes are rendered after `.auth-glass` (above the glass and string layers)
  and below `.auth-stage` (z-index 1, the clay card/form), remaining
  `pointer-events: none` and `aria-hidden`. Reduced motion slows the same
  loops without freezing them (`--auth-shape-slowdown: 1.5`, ~19.5–31.5s) and
  excludes `.auth-shape` from the global reduced-motion duration clamp.
- **Monochrome tint:** the auth stage uses a black/charcoal gradient with gray
  radial sheens; all three SVG string assets use white/gray strokes only (no
  maroon, gold, or sage). `.auth-glass` sits above the animation and below the
  card with `backdrop-filter: blur(9px) saturate(0.35)`, a translucent
  black/gray tint gradient, subtle inner glow/vignette, and a solid dark tint
  fallback via `@supports not (backdrop-filter)`. The animation stays visible
  but softened behind this tinted glass.
- **Dark clay form:** the form matches the black-tinted background —
  `.auth-clay-card` uses a charcoal clay gradient (`--clay-surface-light: #383840`,
  `--clay-surface-mid: #27272e`, `--clay-surface-deep: #19191f`) with light
  cream text, translucent 1px light border, and dark/light clay inset shadows.
  Titles are `#f7f4ef`, subtitles `#b8b4b2`, labels `#e3dfdb`. Inputs use a
  darker inset gradient (`#121216` → `#1d1d23`), light text, gray focus ring;
  checkboxes are dark clay with maroon checked state; switch links use
  maroon-200 on dark; alerts keep pastel Bootstrap backgrounds with dark clay
  shadows. Maroon remains only as the brand accent on the icon tile and submit
  button.
- **Stage:** `.auth-stage > .auth-stage__inner` centers flash alerts and content
  in a `max-width: 460px` column, vertically centered in the viewport.
- **Clay card:** `.auth-clay-card` — large `--clay-radius-xl` (34px), dark
  charcoal gradient surface, translucent 1px highlight border, layered dark
  clay shadow (`--clay-shadow`), generous padding. Header has `.clay-icon`
  (maroon clay squircle), eyebrow, serif `.auth-clay__title`
  ("Create account"/"Log in"), and muted subtitle.
- **Clay inputs:** `.clay-input` — puffy dark inset clay shadow
  (`--clay-shadow-inset`), 14px radius, dark gradient field (`#121216` →
  `#1d1d23`), light text, gray focus border + 4px white glow ring; labels
  `.clay-label` (light); helper `.clay-help` (muted gray). Checkbox uses
  `.clay-check` with a dark rounded clay checkbox and maroon checked state.
- **Clay button:** `.clay-btn` — full-width maroon gradient pill-like (18px
  radius) with layered 3D clay shadow, hover lift/brightness, active press
  inset shadow, clear focus outline.
- **Google SSO button:** rendered only when Google OAuth config is present —
  `.auth-clay__google` wrapper holds a CSRF-protected POST form to
  `/auth/google` (`.clay-btn.clay-btn--google`, neutral dark charcoal clay
  gradient with light text and the same radius/shadow shape; maroon stays
  reserved for the primary submit button) followed by `.auth-clay__divider`
  ("or" with hairline rules, `role="separator"`). Label: "Continue with
  Google" with a `bi-google` icon (`aria-hidden`). Placed above the form
  errors and password form; keeps `layout_auth` and no navigation.
- Form errors use `partials/form-errors.php` and flash uses
  `partials/flash.php`; `.auth-clay-card .app-alert` and stage flash alerts are
  softened to match clay shadows.
- Login includes "Remember me for 30 days" checkbox and keeps
  `name="remember"` (test dependency); the "Forgot password?" link sits in
  `.auth-clay__forgot` below the password field. Register keeps username helper
  text "3–30 characters: letters, numbers, underscores.", password min 8, and
  confirmation field plus the required email field (`name="email"`). Bottom
  switch link ("Already have an account? Log in" / "Need an account? Register")
  uses `.auth-clay__switch`.
- **Verification & reset pages:** `/register/verify`, `/forgot-password`, and
  `/reset-password` reuse `.auth-clay-card`, `.clay-icon`, `.clay-field`,
  `.clay-input`, `.clay-btn`, `partials/form-errors`, and `.auth-clay__switch`;
  all forms are CSRF-protected and have no navigation. The verify page shows
  the pending email, a 6-digit OTP input styled with `.clay-input--otp`
  (centered 1.25rem/600 weight with 0.5em letter spacing), a secondary resend
  POST form with `.auth-clay__resend` spacing (using `.clay-btn--google`
  secondary clay style), and a "Start registration over" link. Forgot-password
  has an email field and "Send reset code" button. Reset-password has email,
  OTP (`.clay-input--otp`), new password, and confirmation fields with links to
  request another code / back to login.
- **Auth clay helpers added Phase 13:** `.clay-input--otp` (OTP input
  typography/spacing), `.auth-clay__forgot` (right-aligned small link block
  under the login password field; `maroon-200` link, cream hover), and
  `.auth-clay__resend` (top margin for the resend POST form). Do not introduce
  other auth-only color/shape exceptions.
- **Reduced motion:** `prefers-reduced-motion: reduce` shortens all other
  animations/transitions, but the auth string flow (slowed to 18s, delays
  `-6s` / `-12s`) and neutral triangle loops (`--auth-shape-slowdown: 1.5`)
  are the core requested visuals and stay gently running; the global reduced
  motion rule excludes `.auth-string` and `.auth-shape`. The tinted glass and
  clay card remain fully usable; clay hover transforms are disabled.
- **Responsive:** at `<576px`, stage padding becomes `1rem`, card radius 28px,
  padding shrinks, and clay icon reduces to 58px.

### 5.6 Home page

- Public shell (or app shell if logged in). `.hero` panel: ink background with
  cream text, maroon/gold decorative accent band; eyebrow "Notes App" (keeps the
  existing test string), large serif headline, short supporting copy, primary
  CTA ("Create account" logged out / "Open my notes" logged in) and secondary
  CTA ("Log in" / "New note").
- Feature grid below: 4 `.feature-card` surfaces with tinted icon tiles using
  maroon, gold, sage, and blush tokens; titles "Private by default", "Search &
  pagination", "Attachments", "JSON API"; short one-line descriptions.

### 5.7 Error pages

- `templates/errors/{403,404,405,500}.php` delegate to
  `partials/error-state.php` with `status`, `icon` (`bi-shield-lock`, `bi-compass`,
  `bi-sign-stop`, `bi-exclamation-octagon`), escaped `message`, and home CTA.
- Centered `.error-state` card/section: oversized Cormorant status code in
  maroon, muted message, primary "Back to home" button with `bi-house-door`.
- Errors inherit the public or app shell depending on `authUser`.

## 6. Components

### 6.1 Cards and surfaces

- `.surface-card`: `--color-surface` background, 1px `--color-border-strong`,
  `--radius-lg`, no shadow, padding `1.5rem` (`1.25rem` on small screens).
- `.auth-card`, `.note-card`, `.feature-card`, `.attachment-card` all share the
  flat bordered language. Do not use Bootstrap `.shadow*` or `.rounded-*`
  utilities for new layout surfaces unless this doc is updated.

### 6.2 Buttons

- Use Bootstrap `.btn` plus variant (`btn-primary`, `btn-outline-primary`,
  `btn-outline-secondary`, `btn-outline-danger`, `btn-link`) with our token
  overrides for colors, 1px border, and `--radius-sm`.
- Icons sit before the label with `.me-1` / `.me-2` and `aria-hidden="true"`.
- Primary actions are maroon with cream text; destructive actions use
  outline-danger; secondary/cancel actions use outline-secondary or link.
- Never create icon-only buttons without an `aria-label`.

### 6.3 Forms

- Labels `.form-label` Inter 600, small; inputs `.form-control`, `.form-select`
  with surface background, 1px `--color-border-strong` border, `--radius-sm`,
  maroon focus ring. Placeholder optional; helper text `.form-text`.
- Every state-changing form includes a hidden `_csrf` input
  (`<input type="hidden" name="_csrf" value="...">`).
- Checkboxes use Bootstrap `.form-check`; file inputs keep `.form-control`.
- Validation errors render through `partials/form-errors.php` (alert-danger,
  icon, `<ul>` of escaped messages). Never alert() user input.

### 6.4 Flash messages

- `partials/flash.php` renders `$flash` map `type => messages[]` as `.app-alert`
  Bootstrap alerts with icons: success (`bi-check-circle`), warning
  (`bi-exclamation-triangle`), danger/error (`bi-exclamation-octagon`), default
  info (`bi-info-circle`).
- Layout renders flash once above page content.

### 6.5 Badges, metadata, icon tiles

- `.app-badge`: small uppercase Inter 600, 1px border, `--radius-xs`, tinted
  background (blush/gold/sage/neutral).
- `.icon-tile`: 40–44px square, `--radius-md`, 1px border, tinted background
  (`.icon-tile--maroon`, `--gold`, `--sage`, `--blush`) with centered Bootstrap
  icon in matching accent color.
- Metadata uses muted small text with a leading icon (`bi-clock`, `bi-paperclip`,
  `bi-download`).

### 6.6 Empty states

`partials/empty-state.php` data: `icon`, `title`, `message`, optional `action`
(link descriptor: `label`, `href`, `icon`, `variant`). Renders centered
`.empty-state` inside a `.surface-card`, icon tile, serif title, muted message,
and CTA. Keep titles/messages sentence case.

### 6.7 Navigation and footer

- Public navbar: brand left; right actions Login (text) + Register (primary
  button) when logged out; if authenticated in public shell fallback show My
  notes + user + Logout.
- Sidebar nav: icons + labels; active item has `aria-current="page"` and
  `.is-active`; logout is a full-width form button.
- Footer: "Basic PHP Application" muted small text; can add a subtle maroon
  rule/accent, no links unless documented.

## 7. Shared Partial Contracts

All partials are rendered via `\App\View::partial('partials/<name>', $data)`.
Partials output HTML fragments only (no layout) and escape every dynamic value
with `\App\View::e()`.

| Partial | Required data | Optional data |
|---|---|---|
| `partials/flash.php` | `flash` (`array<string, array<int, string>>`) | — |
| `partials/form-errors.php` | `errors` (`array<string, array<int, string>>`) | — |
| `partials/page-header.php` | `title` | `eyebrow`, `subtitle`, `actions[]` |
| `partials/empty-state.php` | `icon`, `title`, `message` | `action` (link descriptor) |
| `partials/sidebar-nav.php` | `authUser`, `csrfToken` | `currentPath`, `offcanvas` (bool) |
| `partials/error-state.php` | `status`, `icon`, `message` | `title` |

Action descriptor for `page-header`:
- Link: `label`, `href`, `icon` (optional), `variant` (optional).
- POST form: `label`, `method` (`post`), `action`, `icon` (optional), `variant`
  (optional), `confirm` (optional), `csrfToken` (required for POST).

## 8. Template Rules

- Every template starts with `declare(strict_types=1);` where it contains PHP
  logic; simple partial/template files follow the existing convention.
- Use `\App\View::e()` for all output; never raw `echo` of user data.
- Use semantic HTML (`main`, `nav`, `aside`, `header`, `section`, `article`-like
  links/cards) and accessible names for nav/buttons.
- Icons must be decorative (`aria-hidden="true"`) unless they are the only
  content of a control, in which case add `aria-label`.
- Active nav state uses `aria-current="page"`.
- No inline `<style>` or `style=""` attributes; add tokens/classes to
  `public/css/app.css` instead.
- No new CDN dependencies without recording the decision here and in
  `docs/_config/decisions.md` → Decision Log.
- Keep existing functional contracts and test-facing strings intact (e.g.
  `Page X of Y`, `New Note`, `Edit Note`, `name="remember"`, `name="_csrf"`).
- Preserve CSRF hidden fields on all POST forms, including delete/logout.

## 9. Responsive & Accessibility Rules

- Breakpoints follow Bootstrap defaults; sidebar/offcanvas switches at `lg`
  (992px). Cards use full width on mobile; paddings shrink one step.
- Content remains usable at 320px wide; action groups wrap with `flex-wrap`.
- Focus-visible states must be obvious (maroon outline/ring) on links, buttons,
  inputs, and note cards.
- Color contrast: body/ink text on canvas/surface ≥ 7:1; cream text on ink/maroon
  ≥ 4.5:1; muted text on surface only for secondary info; never rely on color
  alone for status (use icon + text).
- Respect `prefers-reduced-motion: reduce` by disabling transitions (the auth
  string flow and triangle loops slow down but stay gently running, per §5.5).
- Page language is `lang="en"`; every form control has a `<label>` or
  `aria-label`; error alerts use `role="alert"`.

## 10. Do / Don't

**Do**
- Reuse tokens, `app-*` classes, and shared partials.
- Keep cards flat with 1px borders and 4–8px radii.
- Use Cormorant for headings/note titles and Inter for UI/body.
- Use maroon for primary actions/links, tinted accents sparingly.
- Verify new pages on public and authenticated shells plus mobile widths.

**Don't**
- Don't introduce gradients, glassmorphism, heavy shadows, or pill-shaped
  buttons on standard app pages (auth pages are the documented claymorphism
  exception in §5.5).
- Don't add a navigation header, sidebar, or footer to `/login`, `/register`,
  `/register/verify`, `/forgot-password`, or `/reset-password`; keep them on
  `layout_auth`.
- Don't hardcode new colors, fonts, or spacing outside tokens/utilities.
- Don't add a second sidebar/nav pattern or duplicate flash/error markup.
- Don't add dark mode or a new icon/font library without a new Q&A decision and
  updating this document.
- Don't pass raw HTML into partials; extend the descriptor/contract instead.

## 11. Checklist for Any New Page or Feature

- [ ] Read this file and reuse an existing page pattern (list, 8-col, auth,
      home, error) rather than inventing a layout.
- [ ] Pass `title`, `authUser`, `csrfToken`, `flash` from the controller.
- [ ] Use `page-header`, `flash`, `form-errors`, and `empty-state` partials
      where applicable; auth pages use `layout_auth` + `.auth-clay-card` and
      never render navigation.
- [ ] Use only tokens/`app-*` classes and existing Bootstrap utilities; add new
      tokens/classes to `app.css` and document them here if truly needed.
- [ ] Escape all output with `\App\View::e()`, include `_csrf` on all POST forms.
- [ ] Include labels/aria attributes and `aria-hidden` on decorative icons.
- [ ] Check mobile (offcanvas sidebar), empty, validation-error, and success
      states.
- [ ] Run `php -l` and `php tests/run.php`; update `docs/shared/progress.md` test log.
- [ ] If the design changes, update this file and note the decision in
      `docs/_config/decisions.md` → Decision Log.
