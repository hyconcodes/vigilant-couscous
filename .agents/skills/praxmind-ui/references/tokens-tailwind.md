# Tokens and Tailwind setup

## Contents

1. Palette and token table
2. Contrast notes
3. Tailwind v4 (`@theme`)
4. Tailwind v3 mapping
5. Type scale
6. Spacing and sizes
7. Shadows, washes, cover gradients
8. Motion
9. Dark mode (later)

Palette idea: deep **indigo** for focus and thinking, warm **coral** reserved for money moments, **mint** for progress. To rebrand, change only the `brand-*`, `spark*`, `mint*` tokens.

## 1. Palette and token table

| Token | Hex | Use |
|---|---|---|
| `canvas` | #FFFFFF | page and card background |
| `surface` | #F7F8FC | app background behind cards |
| `chip` | #EEF0F8 | chips, icon buttons, secondary buttons |
| `line` | #E2E5F1 | input borders, dividers, table rules |
| `ink` | #0E1020 | headlines, primary text, text on coral/mint |
| `ink-900` | #171A2E | code panel and Studio preview background |
| `ink-700` | #3A3F5C | strong secondary text |
| `ink-300` | #C3C7DB | text inside the code panel, disabled states |
| `muted` | #565B7C | secondary text, placeholders |
| `subtle` | #6B7194 | icons and decoration only |
| `brand-50` | #EEEDFE | info tint, selected row, hero wash |
| `brand-100` | #DEDBFB | chip tint, hover tint |
| `brand-600` | #4B3FE0 | primary button, links, active nav, focus |
| `brand-700` | #3B30C4 | primary hover/pressed |
| `brand-800` | #2F2699 | text on brand tints |
| `spark` | #FF6B4A | **money actions only** (Buy, Pay, Request withdrawal); ink text |
| `spark-hover` | #F2572F | coral hover/pressed |
| `spark-soft` | #FFE9E2 | price highlight tint |
| `spark-ink` | #B83A1D | coral text on white/soft |
| `mint` | #1FB58F | progress fill, completed dots; ink text if used as fill |
| `mint-soft` | #DDF6EE | Free badge, success tint |
| `mint-ink` | #0B6B52 | text on mint-soft, success text |
| `cyan` | #22C7E8 | info accents, links in dark panel |
| `cyan-soft` | #DDF6FB | info tint |
| `cyan-ink` | #0B5F72 | text on cyan-soft |
| `amber` | #F5B93A | caution, AI-assisted accents |
| `amber-soft` | #FFF1CC | AI-assisted badge, warning tint |
| `amber-ink` | #7A4D00 | text on amber-soft |
| `danger` | #C4282D | destructive buttons (white text), error text |
| `danger-bright` | #E5484D | dots, icons, error borders (never body text) |
| `danger-soft` | #FDECEC | error tint |

Radii: `control` 12px, `card` 16px, `sheet` 24px, `pill` 999px.

Semantic pairs to use as written:
- Free badge: `bg-mint-soft text-mint-ink`
- Paid badge: `bg-ink text-white` containing the price
- AI badge: `bg-amber-soft text-amber-ink`
- Learner-documented label: `bg-brand-50 text-brand-800`
- Locked: `bg-chip text-muted` with a lock icon
- Error: `bg-danger-soft text-danger` with an icon

## 2. Contrast notes (computed, re-verify with a checker when you change values)

| Pair | Ratio (approx.) | Verdict |
|---|---|---|
| white on `brand-600` | 6.8:1 | OK for text |
| white on `danger` | 5.7:1 | OK |
| `ink` on `spark` | 6.8:1 | OK (white on coral is only ~2.8:1: do not use) |
| `ink` on `mint` | 7.2:1 | OK (white on mint fails: do not use) |
| `muted` on white / `surface` | 6.6 / 6.2:1 | OK |
| `subtle` on white | 4.8:1 | OK on white only; keep for icons |
| `mint-ink` on `mint-soft` | 5.7:1 | OK |
| `spark-ink` on white | 5.7:1 | OK |
| `amber-ink` on `amber-soft` | 6.5:1 | OK |

## 3. Tailwind v4 (`resources/css/app.css`)

Copy `assets/app-ui.css`. It contains the `@theme` block (generates `bg-brand-600`, `text-muted`, `rounded-card`, `shadow-soft`, `font-sans`, ...), base rules, safe-area utilities, and component classes (`.btn`, `.btn-commit`, `.chip`, `.badge-*`, `.card`, `.field`, `.sheet`, `.ink-panel`, `.progress`, `.rail`, `.lesson`, `.skeleton`, cover gradients).

Fonts: Figtree (UI) and JetBrains Mono (code). Preferred: self-host through Vite (`@fontsource-variable/figtree`, `@fontsource-variable/jetbrains-mono`) and import in `resources/js/app.js` or the CSS entry. Quick start via Google Fonts in the layout `<head>` (keep the fallback stack either way):

```html
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
```

## 4. Tailwind v3 mapping

If `package.json` shows Tailwind 3, put the same values in `tailwind.config.js`:

```js
theme: { extend: {
  colors: {
    canvas:'#fff', surface:'#F7F8FC', chip:'#EEF0F8', line:'#E2E5F1',
    ink:{ DEFAULT:'#0E1020', 900:'#171A2E', 700:'#3A3F5C' }, muted:'#565B7C', subtle:'#6B7194',
    brand:{ 50:'#EEEDFE', 100:'#DEDBFB', 600:'#4B3FE0', 700:'#3B30C4', 800:'#2F2699' },
    spark:{ DEFAULT:'#FF6B4A', hover:'#F2572F', soft:'#FFE9E2', ink:'#B83A1D' },
    mint:{ DEFAULT:'#1FB58F', soft:'#DDF6EE', ink:'#0B6B52' },
    cyan:{ DEFAULT:'#22C7E8', soft:'#DDF6FB', ink:'#0B5F72' },
    amber:{ DEFAULT:'#F5B93A', soft:'#FFF1CC', ink:'#7A4D00' },
    danger:{ DEFAULT:'#C4282D', bright:'#E5484D', soft:'#FDECEC' },
  },
  borderRadius: { control:'12px', card:'16px', sheet:'24px', pill:'999px' },
  boxShadow: {
    soft:'0 6px 20px rgb(14 16 32 / .06), 0 1px 3px rgb(14 16 32 / .05)',
    lift:'0 18px 40px rgb(14 16 32 / .14), 0 4px 10px rgb(14 16 32 / .06)',
  },
  fontFamily: { sans:['Figtree','ui-sans-serif','system-ui','sans-serif'], mono:['"JetBrains Mono"','ui-monospace','monospace'] },
}}
```
Move the `.btn`, `.chip`, `.card` rules from the asset file into `@layer components`.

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
- Hero wash (landing, onboarding, Showcase header): `.wash`, a pale indigo and mint radial wash that must fade to white with no hard edge.
- Topic cover fallbacks (`.cover-web`, `.cover-app`, `.cover-data`, `.cover-marketing`, `.cover-cyber`, `.cover-hardware`, `.cover-ai`): two-colour gradients from the palette; the topic icon sits on top in white. Pick by topic slug; default `.cover-web`.
- Avatar placeholder: gradient + initial; choose from the five `.ph-*` classes by `user_id % 5`.

## 8. Motion

- Press: `active:scale-[.98]` over 120ms.
- Sheets: slide up 260ms ease-out, backdrop fade 200ms.
- Toasts: fade + 8px rise, 4s, then fade.
- Step done: check draws in 200ms, rail dot fills mint, progress bar eases over 300ms.
- Build completed: one soft mint wash pulse and a check; no confetti library, no looping animation.
- Always wrap decorative motion in `motion-safe:`; feedback must work without it.

## 9. Dark mode (later)

Not in v1. When added, define a deliberate set (canvas #0E1020, cards #171A2E, raised #22263F, text #F4F5FA / #AEB3CE), replace shadows with 1px inner rings, and keep tokens as CSS variables so components do not change. The `ink-panel` (code) stays dark in both themes.
