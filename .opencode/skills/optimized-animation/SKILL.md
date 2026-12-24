---
name: optimized-animation
description: Creates or improves performant motion in the Basic PHP Application. Use when the user asks to add, tune, or fix an animation, keyframe loop, hover or scroll transition, background motion, loading pulse, or other visual motion effect with a CSS-first, optimized implementation.
---

# Optimized animation (Basic PHP Application)

Build small, compositor-friendly animations that fit this project's plain CSS
and PHP template stack and its existing design system.

## Before implementing

- Read `docs/_config/design-system.md` (motion rules in §3.3, components in
  §5, page checklist in §11) and the relevant templates and
  `public/css/app.css`.
- Identify the element or trigger, direction, duration, loop behavior, and
  reduced-motion fallback. If the request is ambiguous, ask one concise
  question before coding.
- Reuse existing tokens (`--transition-fast`, color and radius tokens),
  classes, keyframes, and assets where possible.

## Implementation rules

- **CSS first:** add `@keyframes`, `transition`, or CSS custom properties in
  `public/css/app.css` (or the existing page stylesheet if one is in use).
  Do not add JavaScript animation libraries or new dependencies.
- **Animate GPU-friendly properties only:** prefer `transform` and `opacity`;
  use `filter` sparingly. Do not animate layout properties (`width`, `height`,
  `top`, `left`, `margin`, `padding`, `border-width`) or continuous
  `background-position` loops.
- **Keep it cheap:** use `translate3d()`/`scale()`/`rotate()`, keep loops slow
  and low-frequency, animate only the elements that need it, and add
  `will-change` only to those elements. The auth background, for example,
  uses exactly three `.auth-string` spans.
- **Reduced motion is required:** add or extend a
  `@media (prefers-reduced-motion: reduce)` fallback. Disable or shorten
  non-essential motion. If the motion is the core requested effect (like the
  auth strings), slow it instead of freezing it and handle the global clamp
  carefully.
- **Do not break existing contracts:** preserve classes, ids, form names,
  CSRF fields, and test-facing strings asserted in `tests/*Test.php`.
- **Match the design system:** stay within the maroon/ink/tinted palette,
  claymorphism rules, and existing page patterns.

Example of the preferred shape:

```css
@keyframes app-fade-rise {
    from { opacity: 0; transform: translate3d(0, 8px, 0); }
    to   { opacity: 1; transform: translate3d(0, 0, 0); }
}

.app-fade-rise {
    animation: app-fade-rise 240ms ease both;
}

@media (prefers-reduced-motion: reduce) {
    .app-fade-rise {
        animation: none;
    }
}
```

## Workflow

1. Add minimal markup hooks in `templates/` only when the existing structure
   cannot express the effect.
2. Add or adjust keyframes, tokens, and classes in `public/css/app.css`.
3. Add or update assertions in `tests/DesignSystemTest.php` for the new class,
   keyframe, reduced-motion rule, or asset reference.
4. Verify with `php -l` on changed PHP files and `php tests/run.php` (must
   exit 0). Spot-check the rendered markup and CSS if the change is visual.
5. Document reusable motion patterns in `docs/_config/design-system.md` and
   record any non-obvious motion decision in `docs/_config/decisions.md`.

## Report back

List files changed, selectors/keyframes added, properties animated,
reduced-motion behavior, and the test result.
