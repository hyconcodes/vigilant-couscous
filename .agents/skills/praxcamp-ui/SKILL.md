---
name: praxcamp-ui
description: UI and design system for Praxcamp, a Laravel + Livewire + Tailwind learning platform with mobile web app and desktop layouts and light/dark theming. Use whenever creating or editing ANY user-facing screen or component in this project - Blade views, Livewire components, Tailwind styles, the theme switcher, onboarding quiz, Explore, Path/Course/Playlist/Build pages, the step player and checkpoints, the Studio block builder, pricing, passes and checkout, Showcase and Portfolio pages, community, notifications, admin screens, empty/loading/error states, or the PWA shell. Also use it to review UI for consistency in both themes. It provides semantic light/dark tokens, component specs, mobile and desktop screen layouts, and rules for Free/Pass access, AI-assisted and learner-documented labels. Use it even when the request is just "build the page" or "style this".
---

# Praxcamp UI

Design system for a calm, structured learning workbench: **two themes from one semantic token set**, **red** as the single working colour, **green** for progress and free, **ink** for money actions, and a code panel that stays dark in both themes. Mobile-first PWA that scales up to a real desktop layout.

Stack facts: Laravel monolith, **Livewire + Tailwind + Alpine**, no SPA. Check `package.json` for the Tailwind major version before writing config (v4 uses `@theme`/`@theme inline` in CSS; v3 uses `tailwind.config.js` + `darkMode: 'class'`) and `composer.json` for the Livewire version. Product rules live in `docs/PRODUCT.md`; this skill only covers how things look and behave.

## Workflow

1. Read the relevant section of `docs/PRODUCT.md`, then the matching reference below.
2. Reuse an existing Blade component before writing markup. If none fits, create one in `resources/views/components/` and add it to `references/components.md`.
3. Semantic tokens only (`bg-canvas`, `text-fg`, `border-edge`, `rounded-card`, `shadow-soft`). No raw hex or rgb in views, no arbitrary radii, no ad-hoc shadows.
4. Build **mobile first at 390px**, check 360 and 430, then lay out `md` (768) and `lg` (1024+) per the desktop reference. Do not ship a phone layout stretched across a monitor.
5. Handle every state: loading (skeleton), empty, error, offline, locked/not-purchased, awaiting-payment.
6. Check the screen in **light and dark** (and system) before finishing. Run the checklist at the bottom.

References (read only what you need):
- `references/tokens-tailwind.md`: semantic light/dark tokens, Tailwind v4/v3 setup, type scale, spacing, contrast, theming mechanics.
- `references/components.md`: component catalog with Blade/Tailwind recipes, including `x-theme-switcher`.
- `references/screens-mobile.md`: every screen as a phone layout, plus PWA and push prompts.
- `references/screens-desktop.md`: the same screens at tablet and desktop, plus the Studio builder and admin.
- `references/screens-public.md`: public marketing pages, shell, goal box, copy and section layouts.
- `assets/app-ui.css`: drop-in starter for `resources/css/app.css` (Tailwind v4, both themes).
- `assets/theme-head.blade.php`: anti-flash partial for the first line of `<head>`.
- `assets/theme.js`: Alpine theme store imported by the app.

## Design DNA

**Warm stone neutrals, one red working colour, green for progress, ink for money actions, two themes from one system.**

- **Canvas:** `canvas` (#FFFFFF light / #1B1A18 dark) for cards, inputs and sheets; `surface` (#F7F6F3 / #11100F) for the app background; `raised` (#FFFFFF / #272522) for menus, modals and popovers. The code panel is dark (`code` / `code-fg`) in both themes.
- **Colour roles:**
  - `brand-600` is a **fill**: primary buttons and `chip-on`, with white text. Never use it as text.
  - `brand-700` is the primary hover fill. `brand-500` is for the logo, large shapes, icons and decoration only, never body text.
  - `brand-fg` is **text/icon**: links, active nav, focus rings.
  - `success`: progress, completed steps, Free badges. Never a button background.
  - `ink`: money actions only. `.btn-commit` is the inverted ink button (`bg-fg text-canvas`) for Get Day Pass, Get Week Pass and Pay. No coloured glow.
  - The `-soft` / `-ink` pairs (`success`, `info`, `amber`, `danger`) flip with the theme; use them for tints and text on tints. Info is neutral: `bg-chip text-fg-soft`.
  - `danger-ink` is error text; `danger` is a destructive fill with white text; `danger-bright` is dots/icons/borders only. Errors always pair an icon with the text, never brand red.
- **Shapes:** controls 12px (`rounded-control`), cards 16px (`rounded-card`), sheets 24px (`rounded-sheet`), avatars circular, chips pill. Code blocks 12px.
- **Depth:** cards use `shadow-soft`; floating surfaces use `shadow-lift`. Inputs use `border-edge`; `line` is only for decorative dividers, table rules and code-panel rings.
- **The step rail:** a thin vertical rail with dots (done = green filled with check, current = red `brand-fg` ring with `brand-50` fill, upcoming = hollow) is Praxcamp's signature. Use it for Steps, Path phases and Showcase timelines. Use numbers only where the content really is a sequence.
- **Type:** Bricolage Grotesque for UI and headings (self-hosted, weights 400/500/600 for UI text, 700-800 for display and titles; never 200-300 for text), JetBrains Mono for code only. Headlines 28-32px on mobile landing/onboarding, 22-24px for screen titles, body 15-16px. Never below 12px. Use `tabular-nums` for every plan price, pass countdown, counter and "Step 3 of 8" style number. Use inline SVG icons, not arrow or check characters.
- **Imagery:** covers are 16:9 with `rounded-card`; every cover has a gradient fallback tied to the topic. No grey boxes. User-uploaded images and cover gradients are not themed. Every image or asset upload is capped at 30 MB; say so in the helper text and use the accessible lightbox for lesson images.
- **One primary action:** a single full-width button on mobile (48px), auto-width on desktop (44px). Secondary actions are `btn-secondary` or text links.
- **Decoration:** sparse. One soft brand wash on landing/onboarding hero (`.wash` has a dark variant). Emoji only in reactions and celebration moments, never as functional icons. Icons: inline SVG line icons, stroke 1.75, `currentColor`.

## Project rules (these override generic style advice)

1. **Vocabulary.** UI copy uses only: Path, Course, Build, Step, Playlist, Showcase, Portfolio, Checkpoint, Studio, Mentor, and Zero Path (the starter Path for absolute beginners). Never "Learnlist", "Proof", "Secret Mission", camp metaphors, or any competitor name.
2. **Access is always clear.** `x-access-badge` shows `Free` (`success-soft`) for free items, a `Pass` badge with a lock icon for pass-only items the user cannot open, and nothing when the user has an active pass. NO item shows a price.
3. **Money actions use inverted ink.** `.btn-commit` (`bg-fg text-canvas`, hover opacity 90%) is only for **Get Day Pass**, **Get Week Pass** and **Pay**. No withdrawal action exists. Everything else uses brand red.
4. **Plan prices render only through `<x-money>`.** Amounts are integer kobo. Prices live in the plans tables, never hardcoded in markup. Hide currency UI while only NGN exists.
5. **Honest proof labels.** Every Showcase shows **Learner-documented**. AI-written text also shows **AI-assisted write-up**. Never use "Verified", "Certified" or a green shield for self-reported work.
6. **AI content is labelled.** `AI-generated` on learner-generated Builds, `AI-assisted` on publisher drafts until a human has edited and published. AI never has a publish button of its own.
7. **Visibility is an explicit choice.** At Showcase completion render `x-visibility-picker` (Public / Unlisted / Private) with no preselected option; the publish button stays disabled until one is chosen. Show what each option means in one line.
8. **Locked content.** Non-entitled users see the Step title and a lock state, never the blocks. Free-preview Steps show a "Free preview" chip. Use `x-paywall-sheet` for pass-only content. The server decides; the view only renders what it is given.
9. **Pass payment states.** Checkout always handles: awaiting confirmation (webhook delay), success, failed with reason + Try again, already active (new pass queued), gateway not configured. Never treat the redirect back from the gateway as proof of payment.
10. **No money in Studio.** There are no mentor prices, earnings, wallets, ledgers, payouts or withdrawals. Do not add them.
11. **Settings-driven values** (free-preview cap, reminder lead times, highlighted plan, quotas) are passed in from Livewire, never hardcoded in markup.
12. **Pass expiry is gentle.** Never cut off mid-keystroke. Loaded content stays until the next navigation; Checkpoint responses always save; Showcases and Portfolio stay open.
13. **Google is the primary sign-in.** The email form sits below an “or” divider. The consent line sits directly under the Google button. Creating a password is optional and never blocks learning.
14. **Avatars come from our own storage.** Never hotlink Google or another provider URL. Google avatars are downloaded and served from our storage; the fallback is the gradient-initials avatar.
13. **Autosave feedback.** Anywhere answers are autosaved (checkpoints, builder) show a quiet "Saved" / "Saving…" / "Offline, will retry" status.
14. **Timestamps** use one component (`<x-time-ago>`): `now`, `5m`, `3h`, `2d`, `Nov 26`, `Nov 26, 2025`.
15. **All colour through semantic tokens.** Components never pick a theme: no raw `bg-white`, `bg-black`, `text-black`, `gray-*`/`slate-*`, hex or `rgb()` in views, CSS or inline SVG. `text-white` only on `brand-600`, `brand-700` and `danger` fills; `text-ink` only on amber and success fills; `text-canvas` on an inverted `fg` fill; generic text is `text-fg`; error text is `danger-ink`. Never use brand red for errors, and never use `brand-500` as text.
16. **Every layout includes the theme head first.** `@include('partials.theme-head')` is the first thing inside `<head>` on every layout, before styles or content.
17. **The theme switcher lives in Settings > Appearance and the avatar menu.** Modes Light / Dark / System, default System, current mode visible, 44px options. Guests persist locally; signed-in users persist `profiles.theme`.
18. **Public pages use server-rendered Blade and the shared public layout.** Use the public header, footer and section components; do not load the app’s full JavaScript bundle or add Livewire unless the page already needs it.
19. **Social proof renders only from real records.** No learner counts, testimonials, ratings, logos or certificates until real records exist. Leave a commented extension point; never invent proof.
20. **Never reuse another product’s copy or visuals.** Do not name, imitate or reference a competitor in code, comments, copy, commits or docs.
21. **The goal box makes no AI call before sign-up.** It only strips, trims, validates and stores the goal in session, then redirects. No external request and no database write.
22. **Public pages promote Beth, not mentor recruitment.** The learning companion is the public help story. Do not promote mentors, mentor Q&A or “become a mentor” on public pages; the team and superadmin publish content, and mentor applications stay behind sign-in.
23. **The public navbar theme toggle is admin-controlled.** Xmas tree is the default and sparkles when tapped; the superadmin can switch the public navbar control to a two-cord electric lamp or a sun/moon celestial toggle in Admin > Settings. The lamp's light cord turns light mode on and the dark cord turns dark mode on; the sun and moon orbit and cross-fade. The footer keeps the Light / Dark / System switcher.

### Colour rules (brand red)

1. Brand red is for primary actions, active states, focus and the logo.
2. The money signal is the inverted ink button (`btn-commit`, `bg-fg text-canvas`) used only for Get Day Pass, Get Week Pass and Pay.
3. Errors always show an icon plus text and use danger tokens. Never brand red, so error and brand never get confused.
4. `brand-500` is never body text and never text on white (3.83:1). Text red is `brand-fg`.
5. White text only on `brand-600`/`brand-700` and danger fills. `text-ink` only on amber and success fills.
6. No cool blue or violet hues anywhere in brand surfaces, covers, charts or illustrations.
7. Logo: the mark is `brand-500` on light and dark canvases; app icons are a white mark on a `brand-600` square.

## Theming (light and dark)

- Modes: `light`, `dark`, `system`. Default `system`. Dark applies `.dark` on `<html>` plus `color-scheme: dark`.
- The source of truth is `:root` / `.dark` CSS variables mapped through `@theme inline`; components consume tokens and should not use `dark:` overrides. `dark:` is only for the rare case a token cannot express.
- Include `resources/views/partials/theme-head.blade.php` first in `<head>` to avoid a flash; it reads the server preference, then `localStorage`, then the OS.
- `resources/js/theme.js` registers the Alpine store: `$store.theme.set(mode)` updates the DOM instantly and persists. Signed-in persistence goes through the `UpdateThemePreference` action from a Livewire method; the server value wins on load.
- `<meta name="theme-color">` follows the active theme (`#11100F` dark, `#FFFFFF` light); the PWA manifest `theme_color` stays `#FFFFFF` and `background_color` is `#F7F6F3`.
- `html.theme-transition` animates background-color, color, border-color and box-shadow for 200ms, only when reduced motion is not requested.
- Every screen, illustration, chart, empty-state art, logo and code panel must work in both themes. Code panels stay dark in both and must pass 4.5:1 on `code`.
- User-uploaded images and topic cover gradients are not themed.
- Check every screen in both themes at 390px and 1280px, including reload and `wire:navigate`.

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
- Bottom tab bar (learner): Home, Explore, Learn, Portfolio, Community. Studio (mentor): Dashboard, Content, Q&A, More. No Earnings, wallet or withdrawal screens.

## Voice

Friendly, encouraging, plain words. Assume the reader is new. Headlines 2-6 words, body 1-2 sentences, CTA verbs: Start, Continue, Mark done, Buy, Publish, Save. Celebrate small wins ("Step done. Nice."). Use realistic local content in seeds and mockups: names like Tobi, Amaka, Chidi, Zainab; topics like HTML basics, Excel for data, Network security 101; prices in ₦ and $. No lorem ipsum. No camp metaphors (campfire, summit, tents); the name is a camp for learning, not a theme.

**Brand copy.** Tagline: **"Start from zero. Learn by building"** Supporting line: **"Small steps, real projects, a portfolio you can share."** The landing hero uses the tagline as the headline and the supporting line directly below it, then one concrete sentence about what the learner will build. Home SEO title: `Praxcamp: Start from Zero. Learn by Building`. Every other public page follows `<Page>: Praxcamp`. Home meta description: `Praxcamp helps beginners start from zero and learn by building real projects across web, apps, data, marketing, cybersecurity and AI. Get help from Beth and share your portfolio.` Public pages need a unique title and description; this is a documented requirement, not permission to add new SEO features during a rename.

**Pass copy (use verbatim).**
- Day Pass, ₦2,000: "24 hours of full access. Learn anything, at any hour that suits you." Button: "Get Day Pass".
- Week Pass, ₦12,000: "7 days of full access. Build the habit and finish a Build." Badge: "Best for building a habit". Button: "Get Week Pass".
- Footnote on plan cards: "Passes don't renew automatically. Your Showcases and Portfolio stay yours, always."
- Welcome: "Welcome to Praxcamp. Your first Build is free. When you're ready to give it your time, pick a pass and learn anything, at any hour you choose."
- Quiz result: "Your Zero Path starts free. A pass unlocks the rest."
- Paywall: title "Unlock with a pass", body "Get full access to every Path, Course and Build, at any hour you like."
- Expired: "Your pass has ended. Pick up where you left off."
- Reminder: "Your Day Pass ends in 2 hours. Finish your Step?"

## Performance (many users are on mid-range phones and mobile data)

- Lazy-load images (`loading="lazy"`, `decoding="async"`, explicit width/height to avoid layout shift). Serve covers at sensible sizes.
- Skeletons instead of spinners; `wire:loading` on the control, not full-page blockers.
- Fonts are self-hosted only: Bricolage Grotesque (latin, latin-ext, vietnamese opsz faces) with the `Bricolage Grotesque Fallback` face, plus JetBrains Mono for code. Preload only the latin file. No Google Fonts, Bunny CDN or other font CDN at runtime. The three faces are required because ₦ lives in latin-ext and Yoruba/Igbo letters live in vietnamese.
- Prefer `wire:intersect` pagination over loading everything; keep Livewire payloads small (pass IDs/DTOs, not whole Eloquent graphs).
- No video hosting; embed with a click-to-load facade, never autoplay.

## Accessibility (non-negotiable)

- Tap targets at least 44x44px (extend hit area with padding where the visual is smaller).
- Text contrast at least 4.5:1 in both themes. Use `text-muted` for secondary text; `text-subtle` is icons/decoration only. White text is allowed only on `brand-600`, `brand-700` and `danger` fills; use `text-ink` on amber and success backgrounds and `text-canvas` on the inverted ink money button. Input/control borders use `border-edge` (about 3:1). Errors always show an icon plus text in danger tokens, never brand red.
- State is never colour alone: done = check icon, locked = lock icon, current = ring + "Current" for screen readers, errors = icon + text.
- Sheets/modals trap focus, close on Escape and backdrop tap, and return focus. Toasts use `aria-live="polite"`.
- Visible focus ring on everything focusable (`:focus-visible`, 2px `brand-fg`). Desktop must be fully keyboard-usable (player: arrow keys for prev/next step).
- Inputs have visible labels or `aria-label`. Code blocks are scrollable regions with a label and keyboard focus.
- `motion-safe:` for decorative motion; essential feedback works with reduced motion.

## Anti-patterns

- Brand red on anything that is not a primary action, active state, focus or logo; brand red for errors; `brand-500` as text; more than one primary button on a screen.
- Green shields, "Verified" or certificate styling on self-reported work.
- A phone layout stretched to desktop width, or a desktop table crammed onto a phone (use stacked cards on mobile).
- Showing a price on a Build, Course, Playlist or Path. Prices belong only to pass plans.
- Full-screen blocking spinners; auto-playing video; infinite animation.
- Raw colours, colour inversion, or sprinkling `dark:` overrides instead of semantic tokens.
- Every item in an identical decorated card with an uppercase eyebrow above each heading; use the card variants in the catalog and let hierarchy do the work.

## Pre-delivery checklist

- [ ] Only tokens and existing components used; vocabulary rules respected.
- [ ] One primary action per screen; money actions use the inverted ink `btn-commit` only for Get Day Pass, Get Week Pass or Pay.
- [ ] Access badge shows Free / Pass / nothing; no item shows a price.
- [ ] Plan prices only via `x-money`; no hardcoded amounts.
- [ ] Pass status, queue, expiry, paywall and billing states handled.
- [ ] Google button uses the official mark, sits above the email form, and has the consent line beneath it.
- [ ] Password setup is optional; create-password success, expired and used states exist.
- [ ] Mobile (360/390/430) and desktop (1024/1280) layouts both verified; tablet checked.
- [ ] **Light and dark** verified at 390 and 1280; `system` follows the device; theme persists across reload and `wire:navigate`.
- [ ] No raw colours or old tokens; contrast checked in both themes. Error UI uses danger plus an icon and never brand red.
- [ ] Loading skeleton, empty, error, offline states exist.
- [ ] Free, free-preview, locked, active pass, queued pass, expired and awaiting-payment states handled where relevant.
- [ ] Showcases labelled learner-documented; AI content labelled; visibility has no default.
- [ ] Tap targets, contrast, focus handling, keyboard use, and reduced motion verified.
- [ ] No setting values or prices hardcoded in markup.
- [ ] New components added to `references/components.md`.
- [ ] Public pages use the shared public layout, one h1, real-data-only proof, and no competitor copy or visuals.
