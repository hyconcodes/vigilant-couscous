---
name: praxmind-ui
description: UI and design system for Praxmind, a Laravel + Livewire + Tailwind learning platform with mobile web app and desktop layouts. Use whenever creating or editing ANY user-facing screen or component in this project - Blade views, Livewire components, Tailwind styles, onboarding quiz, Explore, Path/Course/Playlist/Build pages, the step player and checkpoints, the Studio block builder, pricing and checkout, wallet and withdrawals, Showcase and Portfolio pages, community, notifications, admin screens, empty/loading/error states, or the PWA shell. Also use it to review UI for consistency. It provides the color palette, design tokens, component specs, mobile and desktop screen layouts, and rules for Free/Paid, AI-assisted and learner-documented labels. Use it even when the request is just "build the page" or "style this".
---

# Praxmind UI

Design system for a calm, structured learning workbench: light canvas, **indigo** as the working colour, **mint** for progress and free, **coral** only where money moves, an ink-dark panel for code. Mobile-first PWA that scales up to a real desktop layout.

Stack facts: Laravel monolith, **Livewire + Tailwind + Alpine**, no SPA. Check `package.json` for the Tailwind major version before writing config (v4 uses `@theme` in CSS; v3 uses `tailwind.config.js`) and `composer.json` for the Livewire version. Product rules live in `docs/PRODUCT.md`; this skill only covers how things look and behave.

## Workflow

1. Read the relevant section of `docs/PRODUCT.md`, then the matching reference below.
2. Reuse an existing Blade component before writing markup. If none fits, create one in `resources/views/components/` and add it to `references/components.md`.
3. Tokens only (`bg-brand-600`, `rounded-card`, `shadow-soft`). No raw hex, no arbitrary radii, no ad-hoc shadows in views.
4. Build **mobile first at 390px**, check 360 and 430, then lay out `md` (768) and `lg` (1024+) per the desktop reference. Do not ship a phone layout stretched across a monitor.
5. Handle every state: loading (skeleton), empty, error, offline, locked/not-purchased, awaiting-payment.
6. Run the checklist at the bottom before finishing.

References (read only what you need):
- `references/tokens-tailwind.md`: palette, Tailwind v4 theme and v3 mapping, type scale, spacing, motion, contrast.
- `references/components.md`: component catalog with Blade/Tailwind recipes.
- `references/screens-mobile.md`: every screen as a phone layout, plus PWA and push prompts.
- `references/screens-desktop.md`: the same screens at tablet and desktop, plus the Studio builder and admin.
- `assets/app-ui.css`: drop-in starter for `resources/css/app.css` (Tailwind v4).

## Design DNA

**Quiet canvas, one working colour, progress you can see, coral means money moves.**

- **Canvas:** `canvas` (#FFFFFF) and `surface` (#F7F8FC). Light only in v1. The only dark surface is the **ink panel** for code and the Studio preview.
- **Colour roles:**
  - `brand` indigo: primary buttons, links, active nav, focus.
  - `mint`: progress, completed steps, Free badges. Never a button background.
  - `spark` coral: **only** Buy, Pay and Request withdrawal. If coral appears, money is moving.
  - `cyan` info, `amber` caution/AI-assisted, `danger` errors. All used as tints with matching ink text.
- **Shapes:** controls 12px (`rounded-control`), cards 16px (`rounded-card`), sheets 24px (`rounded-sheet`), avatars circular, chips pill. Code blocks 12px.
- **Depth:** cards use `shadow-soft`. Hairline borders (`line`) only on inputs, tables, dividers and code panels.
- **The step rail:** a thin vertical rail with dots (done = mint filled with check, current = indigo ring, upcoming = hollow) is Praxmind's signature. Use it for Steps, Path phases and Showcase timelines. Use numbers only where the content really is a sequence.
- **Type:** Figtree for UI and headings (weights 400/500/600/700), JetBrains Mono for code only. Headlines 28-32px on mobile landing/onboarding, 22-24px for screen titles, body 15-16px. Never below 12px.
- **Imagery:** covers are 16:9 with `rounded-card`; every cover has a gradient fallback tied to the topic. No grey boxes.
- **One primary action:** a single full-width button on mobile (48px), auto-width on desktop (44px). Secondary actions are `btn-secondary` or text links.
- **Decoration:** sparse. One soft brand wash on landing/onboarding hero. Emoji only in reactions and celebration moments, never as functional icons. Icons: inline SVG line icons, stroke 1.75.

## Project rules (these override generic style advice)

1. **Vocabulary.** UI copy uses only: Path, Course, Build, Step, Playlist, Showcase, Portfolio, Checkpoint, Studio, Mentor. Never "Learnlist", "Proof", "Secret Mission", or any competitor name.
2. **Free vs Paid is always visible.** Every Build/Course/Playlist/Path card and detail header shows a `x-access-badge`: **Free** (mint) or the price (`₦12,500`, `$15.00`). Never hide the price until checkout.
3. **Coral means money moves.** One coral button per screen at most: Buy/Pay (checkout) or Request withdrawal. Everything else is indigo.
4. **Currency never mixes.** Render money only through `<x-money :amount-minor :currency />` (formats from integer minor units). Show the learner's preferred currency first when both exist. Wallet shows NGN and USD as separate cards.
5. **Honest proof labels.** Every Showcase shows **Learner-documented**. AI-written text also shows **AI-assisted write-up**. Never use "Verified", "Certified" or a green shield for self-reported work.
6. **AI content is labelled.** `AI-generated` on learner-generated Builds, `AI-assisted` on publisher drafts until a human has edited and published. AI never has a publish button of its own.
7. **Visibility is an explicit choice.** At Showcase completion render `x-visibility-picker` (Public / Unlisted / Private) with no preselected option; the publish button stays disabled until one is chosen. Show what each option means in one line.
8. **Locked content.** Non-entitled users see the Step title and a lock state, never the blocks. Free-preview Steps show a "Free preview" chip. The server decides; the view only renders what it is given.
9. **Payment states.** Checkout always handles: awaiting confirmation (webhook delay), success, failed with reason + Try again, already owned, price changed. Never treat the redirect back from the gateway as proof of payment.
10. **Bank details** are masked (`•••• 1234`) everywhere after entry.
11. **Withdraw** is always visible for mentors; disabled with the reason ("Minimum ₦5,000", "No available balance") instead of hidden.
12. **Settings-driven values** (commission, hold days, minimums, quotas) are passed in from Livewire, never hardcoded in markup.
13. **Autosave feedback.** Anywhere answers are autosaved (checkpoints, builder) show a quiet "Saved" / "Saving…" / "Offline, will retry" status.
14. **Timestamps** use one component (`<x-time-ago>`): `now`, `5m`, `3h`, `2d`, `Nov 26`, `Nov 26, 2025`.

## Layout

| Width | Shell | Content |
|---|---|---|
| < 768 (mobile) | Top bar 56px + **bottom tab bar** 64px (+ safe area) | Single column, 16px side padding |
| 768-1023 (tablet) | Left **icon rail** 72px, no bottom bar | Content max 720px centered, 2-col grids |
| 1024-1279 (desktop) | Left **sidebar** 264px + top bar | Content max 1120px, 3-col grids |
| >= 1280 (wide) | Sidebar + optional right panel 320px | Content max 1200px, 4-col grids |

- Use `min-h-dvh`, never `100vh`. Add `pt-safe`/`pb-safe` and `<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">`.
- Reading column for lessons: `max-w-[720px]` (about 70 characters).
- Three shells share components: **Learner**, **Studio** (mentor/superadmin), **Admin** (superadmin, desktop-first). Role switch lives in the avatar menu.
- Bottom tab bar (learner): Home, Explore, Learn, Portfolio, Community. Studio (mentor): Dashboard, Content, Earnings, Q&A, More.

## Voice

Friendly, encouraging, plain words. Assume the reader is new. Headlines 2-6 words, body 1-2 sentences, CTA verbs: Start, Continue, Mark done, Buy, Publish, Save. Celebrate small wins ("Step done. Nice."). Use realistic local content in seeds and mockups: names like Tobi, Amaka, Chidi, Zainab; topics like HTML basics, Excel for data, Network security 101; prices in ₦ and $. No lorem ipsum.

## Performance (many users are on mid-range phones and mobile data)

- Lazy-load images (`loading="lazy"`, `decoding="async"`, explicit width/height to avoid layout shift). Serve covers at sensible sizes.
- Skeletons instead of spinners; `wire:loading` on the control, not full-page blockers.
- Self-host fonts through Vite once the app is installable; keep the fallback stack. Subset to Latin.
- Prefer `wire:intersect` pagination over loading everything; keep Livewire payloads small (pass IDs/DTOs, not whole Eloquent graphs).
- No video hosting; embed with a click-to-load facade, never autoplay.

## Accessibility (non-negotiable)

- Tap targets at least 44x44px (extend hit area with padding where the visual is smaller).
- Text contrast at least 4.5:1. Use `muted` (#565B7C) for secondary text; `subtle` (#6B7194) is for icons and decoration only. White text is allowed on `brand` and `danger`; use **ink text on coral and mint** backgrounds.
- State is never colour alone: done = check icon, locked = lock icon, current = ring + "Current" for screen readers, errors = icon + text.
- Sheets/modals trap focus, close on Escape and backdrop tap, and return focus. Toasts use `aria-live="polite"`.
- Visible focus ring on everything focusable (`:focus-visible`, 2px brand). Desktop must be fully keyboard-usable (player: arrow keys for prev/next step).
- Inputs have visible labels or `aria-label`. Code blocks are scrollable regions with a label and keyboard focus.
- `motion-safe:` for decorative motion; essential feedback works with reduced motion.

## Anti-patterns

- Coral on anything that is not a money action; more than one primary button on a screen.
- Green shields, "Verified" or certificate styling on self-reported work.
- A phone layout stretched to desktop width, or a desktop table crammed onto a phone (use stacked cards on mobile).
- Hiding prices, hiding the Withdraw button, or showing prices without a currency.
- Full-screen blocking spinners; auto-playing video; infinite animation.
- Raw hex colours, arbitrary radii, one-off shadows, inline styles.
- Every item in an identical decorated card with an uppercase eyebrow above each heading; use the card variants in the catalog and let hierarchy do the work.
- Dark mode by inverting colours (v1 is light only; only the code panel is dark).

## Pre-delivery checklist

- [ ] Only tokens and existing components used; vocabulary rules respected.
- [ ] One primary action per screen; coral only for money actions.
- [ ] Free/Paid badge present on every sellable item; money via `x-money`.
- [ ] Mobile (360/390/430) and desktop (1024/1280) layouts both verified; tablet checked.
- [ ] Loading skeleton, empty, error, offline states exist.
- [ ] Locked, preview, owned, and awaiting-payment states handled where relevant.
- [ ] Showcases labelled learner-documented; AI content labelled; visibility has no default.
- [ ] Tap targets, contrast, focus handling, keyboard use, and reduced motion verified.
- [ ] No setting values or prices hardcoded in markup.
- [ ] New components added to `references/components.md`.
