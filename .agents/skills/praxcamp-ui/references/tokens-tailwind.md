# Tokens and Tailwind setup

## Contents

1. Palette and semantic tokens
2. Contrast notes (light and dark)
3. Tailwind v4 (`@theme` and `@theme inline`)
4. Tailwind v3 note
5. Type scale
6. Spacing and sizes
7. Shadows, washes, cover gradients
8. Motion
9. Theming mechanics

Palette idea: warm stone neutrals, one **red** working colour, **green** for progress, **ink** for money actions. Components consume semantic tokens; their values change between light and dark. To rebrand, change the token values in `:root` / `.dark`, not individual components.

## 1. Palette and semantic tokens

These tokens live as CSS variables on `:root` (light) and `.dark`, and are exposed to Tailwind through `@theme inline` as `--color-<name>: var(--<name>)`.

| Token | Light | Dark | Use |
|---|---|---|---|
| `canvas` | `#FFFFFF` | `#1B1A18` | cards, sheets, inputs |
| `surface` | `#F7F6F3` | `#11100F` | app background |
| `raised` | `#FFFFFF` | `#272522` | menus, modals, popovers, sheets |
| `chip` | `#F0EEEA` | `#2E2C29` | chips, icon buttons, skeletons, tracks |
| `line` | `#E6E3DD` | `#3A3733` | decorative dividers |
| `edge` | `#8A857D` | `#6F6A62` | input/control borders (about 3:1) |
| `fg` | `#171715` | `#F6F5F2` | primary text (replaces generic `text-ink`) |
| `fg-soft` | `#3F3D38` | `#DAD7D0` | strong secondary text (was `ink-700`) |
| `muted` | `#5C5953` | `#B1ADA4` | secondary text, placeholders |
| `subtle` | `#77736B` | `#8F8B82` | icons/decoration only |
| `code` | `#1B1A18` | `#0B0A09` | code panel background (dark in both themes) |
| `code-fg` | `#D6D3CC` | `#D6D3CC` | code panel text |
| `scrim` | `rgb(23 23 21/.45)` | `rgb(0 0 0/.6)` | overlay backdrop |
| `brand-50` | `#FFF0EE` | `#3A1511` | tint backgrounds |
| `brand-100` | `#FFDAD5` | `#55201A` | hover tint, rings, selection |
| `brand-500` | `#F43A28` | `#F43A28` | **shape/icon only:** logo, large shapes, icons, decoration; never body text |
| `brand-600` | `#E51F0C` | `#E51F0C` | **fill:** primary button (white text) |
| `brand-700` | `#C41A08` | `#C41A08` | primary hover |
| `brand-fg` | `#C8190A` | `#FF8274` | **text/icon:** links, active nav, focus |
| `success-soft` | `#E3F6EA` | `#12331F` | Free badge, success tint |
| `success-ink` | `#14693A` | `#7BE0A4` | text on success-soft |
| `info-soft` | `= chip` | `= chip` | neutral info tint |
| `info-ink` | `= fg-soft` | `= fg-soft` | text on info-soft |
| `amber-soft` | `#FFF1CC` | `#3A2D0C` | AI-assisted / caution tint |
| `amber-ink` | `#7A4D00` | `#FFD36E` | text on amber-soft |
| `danger-soft` | `#FCE8EE` | `#3B1420` | error tint |
| `danger-ink` | `#B0123A` | `#FF8FAE` | error text |
| `shadow-soft` | `0 6px 20px rgb(23 23 21/.06), 0 1px 3px rgb(23 23 21/.05)` | `0 0 0 1px rgb(255 255 255/.05), 0 8px 24px rgb(0 0 0/.35)` | cards |
| `shadow-lift` | `0 18px 40px rgb(23 23 21/.14), 0 4px 10px rgb(23 23 21/.06)` | `0 0 0 1px rgb(255 255 255/.07), 0 20px 48px rgb(0 0 0/.55)` | sheets, menus |

Static tokens (same in both themes, plain `@theme`): `ink` `#171715` (**only** text on amber and success fills), `success` `#22B86E`, `amber` `#F5B93A`, `danger` `#B0123A` (destructive fill, white text), `danger-bright` `#E03A62` (dots, icons, error borders), `ember` `#FF8A3D` (decoration only), radii `control` 12px / `card` 16px / `sheet` 24px / `pill` 999px, `shadow-cta` (red glow), topic cover gradients and avatar placeholder gradients.

Removed: the previous accent roles, the old info pair, the old success pair, `shadow-commit`, `brand-800`, `ink-900`, `ink-700`, `ink-300`. Use `success*`, `info*`, `brand-fg`, `code`, `fg-soft`, `code-fg`.

Semantic pairs to use as written:
- Free badge: `bg-success-soft text-success-ink`
- Paid badge: `bg-fg text-canvas` (inverts by theme)
- AI badge: `bg-amber-soft text-amber-ink`
- Learner-documented label: `bg-brand-50 text-brand-fg`
- Locked: `bg-chip text-muted` with a lock icon
- Error: `bg-danger-soft text-danger-ink` with an icon
- Info/note: `bg-chip text-fg-soft`
- Primary fill: `bg-brand-600 text-white`
- Destructive fill: `bg-danger text-white`
- Money action: `bg-fg text-canvas` (inverted ink, `.btn-commit`)
- Links, active nav, focus: `text-brand-fg` / `var(--brand-fg)`
- Inputs: `border-edge bg-canvas text-fg placeholder:text-muted`

## 2. Contrast notes (computed, re-verify with a checker when you change values)

Light theme:

| Pair | Ratio | Verdict |
|---|---|---|
| `fg` / `canvas` | 17.95:1 | OK |
| `fg` / `surface` | 16.61:1 | OK |
| `muted` / `canvas` | 6.98:1 | OK |
| `muted` / `surface` | 6.46:1 | OK |
| `subtle` / `canvas` | 4.72:1 | OK; icons only |
| `brand-fg` / `canvas` | 5.83:1 | OK |
| `brand-fg` / `surface` | 5.40:1 | OK |
| `brand-fg` / `brand-50` | 5.27:1 | OK |
| white / `brand-600` | 4.63:1 | OK |
| white / `brand-700` | 6.00:1 | OK |
| white / `danger` | 7.01:1 | OK |
| `ink` / `success` | 6.97:1 | OK (white on success fails) |
| `ink` / `amber` | 10.16:1 | OK (white on amber fails) |
| `success-ink` / `success-soft` | 5.99:1 | OK |
| `amber-ink` / `amber-soft` | 6.47:1 | OK |
| `danger-ink` / `danger-soft` | 5.98:1 | OK |
| `code-fg` / `code` | 11.63:1 | OK |
| `edge` / `canvas` | 3.66:1 | OK for control borders |
| `brand-500` / `canvas` | 3.83:1 | Large shapes/icons only, never text |
| `brand-500` / `surface` | 3.54:1 | Large shapes/icons only, never text |
| `brand-600` / `canvas` | 4.63:1 | Fill only |
| `danger-bright` / `canvas` | 4.24:1 | OK for dots/icons/borders |
| inverted button (`canvas` on `fg`) | 17.95:1 | OK |

Dark theme:

| Pair | Ratio | Verdict |
|---|---|---|
| `fg` / `canvas` | 15.95:1 | OK |
| `fg` / `surface` | 17.43:1 | OK |
| `muted` / `canvas` | 7.77:1 | OK |
| `muted` / `surface` | 8.49:1 | OK |
| `subtle` / `canvas` | 5.12:1 | OK; icons only |
| `brand-fg` / `canvas` | 7.20:1 | OK |
| `brand-fg` / `surface` | 7.87:1 | OK |
| `brand-fg` / `brand-50` | 6.71:1 | OK |
| white / `brand-600` | 4.63:1 | OK |
| white / `brand-700` | 6.00:1 | OK |
| white / `danger` | 7.01:1 | OK |
| `ink` / `success` | 6.97:1 | OK |
| `ink` / `amber` | 10.16:1 | OK |
| `success-ink` / `success-soft` | 8.58:1 | OK |
| `amber-ink` / `amber-soft` | 9.48:1 | OK |
| `danger-ink` / `danger-soft` | 7.49:1 | OK |
| `code-fg` / `code` | 13.23:1 | OK |
| `edge` / `canvas` | 3.24:1 | OK for control borders |
| `brand-500` / `canvas` | 4.54:1 | Shapes/icons only, never text |
| `brand-500` / `surface` | 4.96:1 | Shapes/icons only, never text |
| `brand-600` / `canvas` | 3.75:1 | Fill only |
| `danger-bright` / `canvas` | 4.10:1 | OK for dots/icons/borders |
| inverted button (`canvas` on `fg`) | 15.95:1 | OK |

`text-white` is allowed only on `brand-600`, `brand-700` and `danger` fills. `text-ink` is allowed only on amber and success fills. `text-canvas` may sit on an inverted `fg` fill (money action). Generic text is `text-fg`.

## 3. Tailwind v4 (`@theme` and `@theme inline`)

Copy `assets/app-ui.css`. It contains:

```css
@import "tailwindcss";
@custom-variant dark (&:where(.dark, .dark *));

:root { color-scheme: light; --canvas: #fff; /* themed values */ }
.dark { color-scheme: dark; --canvas: #1b1a18; /* dark values */ }

@theme inline {
  --color-canvas: var(--canvas);
  /* one line per themed token */
  --shadow-soft: var(--sh-soft);
  --shadow-lift: var(--sh-lift);
}

@theme {
  /* static tokens, fonts, radii, shadow-cta */
}
```

- Themed colors go in `:root` and `.dark`, then map in `@theme inline`; never define two different raw hexes in `@theme` for the same semantic token.
- `bg-canvas/95`, `bg-scrim`, opacity modifiers and `shadow-soft` work because the mapped values are runtime CSS variables.
- Add themed tokens in three steps: define `--name` in `:root`, override it in `.dark`, then map `--color-name: var(--name)` in `@theme inline`.

### Fonts

UI and headings: **Bricolage Grotesque**, self-hosted. Code: **JetBrains Mono**. Final stack:

```css
--font-sans: "Bricolage Grotesque", "Bricolage Grotesque Fallback", ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
--font-mono: "JetBrains Mono", ui-monospace, "SFMono-Regular", Menlo, Consolas, monospace;
```

`resources/css/fonts.css` owns the `@font-face` blocks and is imported from `resources/css/app.css` immediately after `@import "tailwindcss";`. The font files live in `resources/fonts/bricolage-grotesque/` with the OFL license.

- Three **opsz** faces are required: latin (`bricolage-grotesque-latin-opsz-normal.woff2`), latin-ext (₦ Naira sign U+20A6 lives only here) and vietnamese (Yoruba/Igbo ẹ ọ ị ụ and capitals live only here). Each `@font-face` uses `font-weight: 200 800`, `font-display: swap`, `format("woff2-variations")` and the exact `unicode-range` from the package's `opsz.css`.
- Fallback face, computed from Bricolage metrics against Arial:

```css
@font-face {
  font-family: "Bricolage Grotesque Fallback";
  src: local("Arial");
  size-adjust: 105.43%;
  ascent-override: 88.21%;
  descent-override: 25.61%;
  line-gap-override: 0%;
}
```

- `html { font-family: var(--font-sans); font-optical-sizing: auto; }`. The optical-size axis tightens large text automatically: start display letter-spacing at `0`, never below `-0.01em`.
- Weights: 400/500/600 for UI text, 700-800 for display and titles. Never 200-300 for text.
- All plan prices, pass countdowns, counters and "Step 3 of 8" numbers use `tabular-nums` (`font-variant-numeric: tabular-nums`). Digits are proportional by default.
- Missing glyphs: no precomposed ṣ (U+1E63), ṅ (U+1E45), arrows ← → or ✓. They fall back to the system font. Do not use them as UI icons; use inline SVG.
- Preload only the latin file in the main layout with `Vite::asset(...)`. Never hardcode a hashed filename. No Google Fonts, Bunny CDN, `preconnect` or CDN stylesheet at runtime. Emails keep a web-safe stack.

## 4. Tailwind v3 note

This project is on Tailwind v4. If a project is stuck on v3, set `darkMode: 'class'`; define the same CSS variables on `:root` and `.dark`; then point `theme.extend.colors` at `rgb(var(--canvas-rgb) / <alpha-value>)` channel variables when opacity modifiers are needed, or avoid opacity modifiers like `bg-canvas/95`. Raw hex values in `tailwind.config.js` would break theming; use CSS variables.

## 5. Type scale

| Name | Mobile / desktop | Weight | Use |
|---|---|---|---|
| display | 30/1.15 / 40/1.1 | 700, tracking -0.02em | landing and onboarding headline |
| title | 22/1.2 / 28/1.2 | 700 | screen title |
| h3 | 18/1.3 | 600 | section and sheet titles |
| lesson | 16/1.6 | 400 | Step text (reading column) |
| body | 15/1.45 | 400-500 | UI text |
| small | 13/1.4 | 500 | captions, chips, meta |
| micro | 12/1.25 | 600 | badges, tab labels |
| code | 14/1.6 mono | 400-500 | code blocks, inline code 0.9em |

Nothing below 12px. Use classes wrapped in components; arbitrary `text-[30px]` is allowed for `display` only.

## 6. Spacing and sizes

8pt grid (Tailwind steps of 2 and 4). Side padding 16px on mobile (`px-4`), 24px at `md`, 32px at `lg`.

| Thing | Mobile | Desktop |
|---|---|---|
| Primary button | 48px tall, full width | 44px tall, auto width |
| Input | 48px | 44px |
| Icon button | 44px circle | 40px (44px hit area) |
| Chip | 36px | 32px |
| Header | 56px + safe area | 64px |
| Bottom tab bar | 64px + safe area | n/a |
| Sidebar / icon rail | n/a / n/a | 264px / 72px (tablet) |
| Progress bar | 8px, `rounded-pill` | 8px |
| Rail dot / rail line | 20px / 2px | 20px / 2px |
| Avatars | 28, 40, 56, 96 | same |
| Card grid gap | 12px | 20px |

## 7. Shadows, washes, cover gradients

- Cards: `shadow-soft`. Floating (sheets, menus, toasts): `shadow-lift`. Brand CTA: `shadow-cta` (red glow, subtle). There is no `shadow-commit`; the money action is the inverted ink button.
- Hero wash (landing, onboarding, Showcase header): `.wash` uses `--wash-a/b/c`, which are pale red/amber/green in light and low-alpha red/amber/green glows in dark; it always fades into `var(--canvas)`.
- Topic cover fallbacks (`.cover-web`, `.cover-app`, `.cover-data`, `.cover-marketing`, `.cover-cyber`, `.cover-hardware`, `.cover-ai`): static two-colour gradients; the topic icon sits on top. Pick by topic slug; default `.cover-web`.
- Avatar placeholder: static gradient + initial; choose from the five `.ph-*` classes by `user_id % 5`.
- User-uploaded images and these gradients are not themed.

## 8. Motion

- Press: `active:scale-[.98]` over 120ms.
- Sheets: slide up 260ms ease-out, backdrop fade 200ms.
- Toasts: fade + 8px rise, 4s, then fade.
- Step done: check draws in 200ms, rail dot fills `success`, progress bar eases over 300ms.
- Build completed: one soft `success` wash pulse and a check; no confetti library, no looping animation.
- Theme changes: `html.theme-transition` transitions background-color, color, border-color and box-shadow for 200ms, only inside `prefers-reduced-motion: no-preference`.
- Always wrap decorative motion in `motion-safe:`; feedback must work without it.

## 9. Theming mechanics

Modes are `light`, `dark`, `system`; default is `system`. Dark mode is the class `dark` on `<html>` plus `color-scheme: dark`.

- **Anti-flash:** include `resources/views/partials/theme-head.blade.php` as the **first** thing inside `<head>` of every layout, before styles or content. It reads the server value first, then `localStorage['praxcamp-theme']`, applies the class and updates `<meta name="theme-color">` (`#11100F` dark, `#FFFFFF` light).
- **Alpine store:** `resources/js/theme.js` registers `Alpine.store('theme', { mode, dark, set(mode) })`. Livewire already bundles Alpine; never import Alpine again. `set()` updates the DOM, `color-scheme`, `theme-color`, `localStorage` and animates via `html.theme-transition`.
- **Persistence:** guests use `localStorage` only. Logged-in users store `profiles.theme` (enum `ThemePreference`) through the `UpdateThemePreference` action from a Livewire method; the server value wins on page load and is mirrored into `localStorage`. Validate light/dark/system and reject anything else.
- **Switcher:** `x-theme-switcher` is a segmented control (Light / Dark / System) with icons and text labels, `role="radiogroup"`, 44px options, current option visible, default System. It appears in Settings > Appearance and as a quick row in the avatar menu.
- **Navigation:** after `livewire:navigated`, re-apply the stored mode (the store script does this).
- **Manifest:** PWA `theme_color` is `#FFFFFF` and `background_color` is `#F7F6F3` because manifests cannot adapt; the `<meta name="theme-color">` is updated by the scripts.
- **Adding a token:** `:root` value, `.dark` override, then `@theme inline` mapping. Components must not know which theme is active.
- **Testing:** check every screen in light and dark at 390px and 1280px, including `system` following the device setting, reload and `wire:navigate`.
