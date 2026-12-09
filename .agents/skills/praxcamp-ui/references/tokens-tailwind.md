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

Palette idea: deep **indigo** for focus and thinking, warm **coral** reserved for money moments, **mint** for progress. Components consume semantic tokens; their values change between light and dark. To rebrand, change the token values in `:root` / `.dark`, not individual components.

## 1. Palette and semantic tokens

These tokens live as CSS variables on `:root` (light) and `.dark`, and are exposed to Tailwind through `@theme inline` as `--color-<name>: var(--<name>)`.

| Token | Light | Dark | Use |
|---|---|---|---|
| `canvas` | `#FFFFFF` | `#171A2E` | cards, sheets, inputs |
| `surface` | `#F7F8FC` | `#0E1020` | app background |
| `raised` | `#FFFFFF` | `#22263F` | menus, modals, popovers, sheets |
| `chip` | `#EEF0F8` | `#262A45` | chips, icon buttons, skeletons, tracks |
| `line` | `#E2E5F1` | `#2E3350` | decorative dividers |
| `edge` | `#8A8FAE` | `#656B90` | input/control borders (about 3:1) |
| `fg` | `#0E1020` | `#F4F5FA` | primary text (replaces generic `text-ink`) |
| `fg-soft` | `#3A3F5C` | `#D3D6E8` | strong secondary text (was `ink-700`) |
| `muted` | `#565B7C` | `#AEB3CE` | secondary text, placeholders |
| `subtle` | `#6B7194` | `#8E93B2` | icons/decoration only |
| `code` | `#171A2E` | `#090A15` | code panel background (dark in both themes) |
| `code-fg` | `#C3C7DB` | `#C3C7DB` | code panel text |
| `scrim` | `rgb(14 16 32/.45)` | `rgb(0 0 0/.6)` | overlay backdrop |
| `brand-50` | `#EEEDFE` | `#1F1D4D` | tint backgrounds |
| `brand-100` | `#DEDBFB` | `#2C2870` | hover tint, rings |
| `brand-600` | `#4B3FE0` | `#6256F5` | **fill:** primary button (white text) |
| `brand-700` | `#3B30C4` | `#5146E6` | primary hover |
| `brand-fg` | `#4B3FE0` | `#AEA8FF` | **text/icon:** links, active nav, focus |
| `spark-soft` | `#FFE9E2` | `#3A1E18` | price highlight tint |
| `spark-ink` | `#B83A1D` | `#FF9C84` | coral text on soft/canvas |
| `mint-soft` | `#DDF6EE` | `#10372E` | Free badge, success tint |
| `mint-ink` | `#0B6B52` | `#6EE7C3` | text on mint-soft |
| `cyan-soft` | `#DDF6FB` | `#0F3440` | info tint |
| `cyan-ink` | `#0B5F72` | `#7DE3F7` | text on cyan-soft |
| `amber-soft` | `#FFF1CC` | `#3A2D0C` | AI-assisted / caution tint |
| `amber-ink` | `#7A4D00` | `#FFD36E` | text on amber-soft |
| `danger-soft` | `#FDECEC` | `#3B1518` | error tint |
| `danger-ink` | `#C4282D` | `#FF8A8E` | error text (replaces `text-danger`) |
| `shadow-soft` | light card shadow | `0 0 0 1px rgb(255 255 255/.05), 0 8px 24px rgb(0 0 0/.35)` | cards |
| `shadow-lift` | light floating shadow | `0 0 0 1px rgb(255 255 255/.07), 0 20px 48px rgb(0 0 0/.55)` | sheets, menus |

Static tokens (same in both themes, plain `@theme`): `ink` `#0E1020` (**only** text on coral and mint fills), `spark` `#FF6B4A`, `spark-hover` `#F2572F`, `mint` `#1FB58F`, `cyan` `#22C7E8`, `amber` `#F5B93A`, `danger` `#C4282D` (destructive fill, white text), `danger-bright` `#E5484D` (dots, icons, error borders), radii `control` 12px / `card` 16px / `sheet` 24px / `pill` 999px, `shadow-cta`, `shadow-commit`, topic cover gradients and avatar placeholder gradients.

Removed: `brand-800`, `ink-900`, `ink-700`, `ink-300`. Use `brand-fg`, `code`, `fg-soft`, `code-fg`.

Semantic pairs to use as written:
- Free badge: `bg-mint-soft text-mint-ink`
- Paid badge: `bg-fg text-canvas` (inverts by theme)
- AI badge: `bg-amber-soft text-amber-ink`
- Learner-documented label: `bg-brand-50 text-brand-fg`
- Locked: `bg-chip text-muted` with a lock icon
- Error: `bg-danger-soft text-danger-ink` with an icon
- Primary fill: `bg-brand-600 text-white`
- Destructive fill: `bg-danger text-white`
- Money action: `bg-spark text-ink` (coral)
- Links, active nav, focus: `text-brand-fg` / `var(--brand-fg)`
- Inputs: `border-edge bg-canvas text-fg placeholder:text-muted`

## 2. Contrast notes (computed, re-verify with a checker when you change values)

Light theme:

| Pair | Ratio | Verdict |
|---|---|---|
| `fg` / `canvas` | 18.86:1 | OK |
| `fg` / `surface` | 17.77:1 | OK |
| `muted` / `canvas` | 6.60:1 | OK |
| `muted` / `surface` | 6.22:1 | OK |
| `subtle` / `canvas` | 4.76:1 | OK on white only; icons |
| `brand-fg` / `canvas` | 6.80:1 | OK |
| `brand-fg` / `brand-50` | 5.89:1 | OK |
| white / `brand-600` | 6.80:1 | OK |
| white / `danger` | 5.69:1 | OK |
| `ink` / `spark` | 6.69:1 | OK (white on coral fails) |
| `ink` / `mint` | 7.24:1 | OK (white on mint fails) |
| `mint-ink` / `mint-soft` | 5.71:1 | OK |
| `spark-ink` / `spark-soft` | 4.92:1 | OK |
| `cyan-ink` / `cyan-soft` | 6.44:1 | OK |
| `amber-ink` / `amber-soft` | 6.47:1 | OK |
| `danger-ink` / `danger-soft` | 4.98:1 | OK |
| `code-fg` / `code` | 10.23:1 | OK |
| `edge` / `canvas` | 3.17:1 | OK for control borders |

Dark theme:

| Pair | Ratio | Verdict |
|---|---|---|
| `fg` / `canvas` | 15.76:1 | OK |
| `fg` / `surface` | 17.32:1 | OK |
| `muted` / `canvas` | 8.29:1 | OK |
| `muted` / `surface` | 9.10:1 | OK |
| `subtle` / `canvas` | 5.69:1 | OK; icons |
| `brand-fg` / `canvas` | 8.05:1 | OK |
| `brand-fg` / `brand-50` | 7.34:1 | OK |
| white / `brand-600` | 5.04:1 | OK |
| white / `danger` | 5.69:1 | OK |
| `ink` / `spark` | 6.69:1 | OK |
| `ink` / `mint` | 7.24:1 | OK |
| `mint-ink` / `mint-soft` | 8.63:1 | OK |
| `spark-ink` / `spark-soft` | 7.50:1 | OK |
| `cyan-ink` / `cyan-soft` | 8.96:1 | OK |
| `amber-ink` / `amber-soft` | 9.48:1 | OK |
| `danger-ink` / `danger-soft` | 7.10:1 | OK |
| `code-fg` / `code` | 11.74:1 | OK |
| `edge` / `canvas` | 3.32:1 | OK for control borders |

`text-white` is allowed only on `brand-600`, `danger` and inverted `fg` fills. `text-ink` is allowed only on coral (`spark`) and mint fills. Generic text is `text-fg`.

## 3. Tailwind v4 (`@theme` and `@theme inline`)

Copy `assets/app-ui.css`. It contains:

```css
@import "tailwindcss";
@custom-variant dark (&:where(.dark, .dark *));

:root { color-scheme: light; --canvas: #fff; /* themed values */ }
.dark { color-scheme: dark; --canvas: #171a2e; /* dark values */ }

@theme inline {
  --color-canvas: var(--canvas);
  /* one line per themed token */
  --shadow-soft: var(--sh-soft);
  --shadow-lift: var(--sh-lift);
}

@theme {
  /* static tokens, fonts, radii, shadow-cta, shadow-commit */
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
- All prices, wallet amounts, ledger columns, counters, timers and "Step 3 of 8" numbers use `tabular-nums` (`font-variant-numeric: tabular-nums`). Digits are proportional by default.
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

- Cards: `shadow-soft`. Floating (sheets, menus, toasts): `shadow-lift`. Brand CTA: `shadow-cta` (indigo glow, subtle). Commit CTA: `shadow-commit` (coral glow, subtle).
- Hero wash (landing, onboarding, Showcase header): `.wash` uses `--wash-a/b/c`, which are pale indigo/mint/cyan in light and low-alpha brand glows in dark; it always fades into `var(--canvas)`.
- Topic cover fallbacks (`.cover-web`, `.cover-app`, `.cover-data`, `.cover-marketing`, `.cover-cyber`, `.cover-hardware`, `.cover-ai`): static two-colour gradients; the topic icon sits on top. Pick by topic slug; default `.cover-web`.
- Avatar placeholder: static gradient + initial; choose from the five `.ph-*` classes by `user_id % 5`.
- User-uploaded images and these gradients are not themed.

## 8. Motion

- Press: `active:scale-[.98]` over 120ms.
- Sheets: slide up 260ms ease-out, backdrop fade 200ms.
- Toasts: fade + 8px rise, 4s, then fade.
- Step done: check draws in 200ms, rail dot fills mint, progress bar eases over 300ms.
- Build completed: one soft mint wash pulse and a check; no confetti library, no looping animation.
- Theme changes: `html.theme-transition` transitions background-color, color, border-color and box-shadow for 200ms, only inside `prefers-reduced-motion: no-preference`.
- Always wrap decorative motion in `motion-safe:`; feedback must work without it.

## 9. Theming mechanics

Modes are `light`, `dark`, `system`; default is `system`. Dark mode is the class `dark` on `<html>` plus `color-scheme: dark`.

- **Anti-flash:** include `resources/views/partials/theme-head.blade.php` as the **first** thing inside `<head>` of every layout, before styles or content. It reads the server value first, then `localStorage['praxcamp-theme']`, applies the class and updates `<meta name="theme-color">` (`#0E1020` dark, `#FFFFFF` light).
- **Alpine store:** `resources/js/theme.js` registers `Alpine.store('theme', { mode, dark, set(mode) })`. Livewire already bundles Alpine; never import Alpine again. `set()` updates the DOM, `color-scheme`, `theme-color`, `localStorage` and animates via `html.theme-transition`.
- **Persistence:** guests use `localStorage` only. Logged-in users store `profiles.theme` (enum `ThemePreference`) through the `UpdateThemePreference` action from a Livewire method; the server value wins on page load and is mirrored into `localStorage`. Validate light/dark/system and reject anything else.
- **Switcher:** `x-theme-switcher` is a segmented control (Light / Dark / System) with icons and text labels, `role="radiogroup"`, 44px options, current option visible, default System. It appears in Settings > Appearance and as a quick row in the avatar menu.
- **Navigation:** after `livewire:navigated`, re-apply the stored mode (the store script does this).
- **Manifest:** PWA `theme_color` stays `#FFFFFF` because manifests cannot adapt; the `<meta name="theme-color">` is updated by the scripts.
- **Adding a token:** `:root` value, `.dark` override, then `@theme inline` mapping. Components must not know which theme is active.
- **Testing:** check every screen in light and dark at 390px and 1280px, including `system` following the device setting, reload and `wire:navigate`.
