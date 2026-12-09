# Screens: tablet and desktop

Same screens and numbering as `screens-mobile.md`. This file says only what **changes** at wider widths; if a screen is not mentioned, it follows mobile with the grid and spacing rules below. Design frames: tablet 820x1180, desktop 1440x900. Every screen is designed in **both light and dark themes**; verify at 1280px in both, plus system mode.

## Contents

Shell and global rules · 1-2 Landing, auth, quiz · 3 Home · 4 Explore · 5-8 Path, Course, Playlist, Build · 9 Step player · 10 Generate · 11 Showcase editor · 12 Portfolio and Showcase · 13 Community · 14 Checkout · 15 Settings · 16 Studio dashboard and content · 17 Block builder · 18 Publish and pricing · 19 Wallet · 20 Superadmin · 21 Interaction notes

## Shell and global rules

| Width | Shell |
|---|---|
| 768-1023 (tablet) | 72px **icon rail** on the left (tooltips + `aria-label`), 64px top bar, no bottom tab bar, content max 720px centered (grids max 960px) |
| 1024-1279 | 264px **sidebar** + 64px top bar, content max 1120px |
| >= 1280 | Sidebar + content max 1200px; the step player and Q&A may use a right panel (320px) |

- **Sidebar (learner):** logo · Home · Explore · My learning · Portfolio · Community · divider · `Generate a Build` · Notifications · Settings · user card at the bottom with role switch. **Studio sidebar:** Dashboard · Content · Earnings · Q&A · Settings. **Admin sidebar:** Applications · Content · Reports · Withdrawals · Users · Settings · AI usage.
- **Top bar:** global search (`/` focuses it), bell, wallet pill (mentors), avatar menu (includes the quick Light / Dark / System theme row). Page title lives in the content area, not the top bar.
- **Grids:** 2 columns at tablet, 3 at 1024, 4 at 1280 for cards; gap 20px. Use the vertical Course card, not the compact row (compact rows are for dense lists and the Studio).
- **Sheets become modals** (480px, centered). Explore filters use the same modal, not a permanent left panel, so content stays first.
- Buttons are auto width (44px tall) and right-aligned in forms and modals; the primary action is the right-most button.
- Hover and focus states exist on every interactive element; hover never carries information that focus or tap doesn't.

## 1-2 Landing, auth, quiz

- **Landing:** two-column hero (copy left, a calm illustrated Showcase/step-rail composition right) on `.wash` (dark variant fades into `canvas`); headline "Learn tech from zero." with supporting line "Small steps, real projects, a portfolio you can share." and SEO title `Praxcamp: Learn Tech from Zero`; sections for Topics (7 tiles), How it works (3-step rail laid out horizontally), featured Courses (4-up), "Become a mentor" band with `Apply` secondary button, footer.
- **Auth:** centered 440px card on `surface`, logo above; no split-screen imagery needed.
- **Quiz:** centered card max 640px, progress segments above, one question per view, `Back` and `Continue` buttons side by side; keyboard: number keys select options, Enter continues. Result page shows the recommended Path large on the left and alternatives stacked on the right. A **never coded** answer makes the **Zero Path** the first recommendation, with an `x-ui.badge` **Start here** label (existing doc badge, no new colour).

## 3 Home

Two columns at >= 1024: main (about 2/3) with Continue card (horizontal: cover left, details right), Path progress, Recommended row (4-up grid, no scroller); side column (about 1/3) with Generate a Build card, activity, hot threads, and (mentors) a small earnings card.

## 4 Explore

Content first: title and compact search share the header row, topic/level chips sit below, then the featured hero (published Zero Path, else newest free Build) and topic sections with 3 cards each. Advanced filters (Type, Price, Duration, Mentor, Sort) open in a centered **Filters modal**; never a blocking form above the content. `View all` switches to a filtered Results grid. Active filters are removable chips; search/filters replace the hero with Results. Cards use `x-ui.content-card`; 4-up Results grid at >= 1280.

## 5-8 Path, Course, Playlist, Build

- **Detail pages:** header spans the full content width (cover left 40%, text right). Below, two columns: left (about 2/3) tabs and content; right (about 1/3) a **sticky Price/Start panel** holding the access badge, the single CTA (coral Buy / indigo Start / Continue), what's included, and the mentor card. No second sticky bar needed.
- **Path:** horizontal phase navigation (phases as tabs with a progress dot) above a vertical rail of items; a "Path map" at the top showing all phases as nodes joined by the rail line. The Zero Path shows an `x-ui.badge` **Start here** label next to its title.
- **Build overview:** Steps rail on the left, "What you'll make" and details on the right.

## 9 Step player

Layout at >= 1280: `grid-cols-[280px_minmax(0,1fr)_320px]`.
- **Left:** Build title, overall progress, **step rail** (scrolls independently, current Step kept in view, locked/preview states). Collapsible to a thin rail at 1024-1279, where the right panel becomes tabs under the content.
- **Center:** the reading column (`max-w-[720px]`), Step title, blocks, Checkpoints; code blocks use the full column width. **Action row** at the end of the content: `Previous` secondary, `Mark step done` primary (becomes `Next step`), plus a keyboard hint (`←` `→`).
- **Right panel:** tabs **Questions** (thread for this Step, composer) and **Notes** (private scratchpad, autosaved). Hidden below 1280.
- The player hides the sidebar by default (a `Menu` button restores it) to maximise focus; top bar stays minimal (back to Build, progress, avatar). The player respects the active theme in both light and dark.

## 10 Generate a Build

Two columns: form left (max 520px), live preview right. While generating, the right side shows the outline skeleton filling in; after success it shows the draft outline with `Start Build` and `Regenerate`. The quota line sits under the primary button.

## 11 Showcase editor

Two columns: editor left (title, summary, practiced skills, challenges, evidence), live **Showcase preview** right (how it will look to visitors, with the labels). Visibility picker and `Publish Showcase` sit in a sticky card at the bottom of the left column (or top of the right) and never default to a value.

## 12 Portfolio and Showcase

- **Portfolio:** header row (avatar 96, name, headline, counts, Follow, links), tabs, Showcase grid 3-up (2-up at tablet). Owner sees a visibility filter chip row (All, Public, Unlisted, Private).
- **Showcase page:** reading column max 720px centered, with a sticky right column (author card, Share, Copy link, labels) from 1024. Timeline rail uses the full column width.

## 13 Community

Two columns: Activity feed (main) + Spaces list and trending threads (side). Space page: thread table-like list (title, replies, last activity) with hover rows; thread page has the composer at the bottom of the column, not fixed.

## 14 Checkout

Buy modal (480px) from any price panel; the full return page `/checkout/{order}` is a centered 560px card with the same five states. Receipt has a `Print`/`Download PDF` secondary action (OPEN: phase 2).

## 15 Settings

Left sub-navigation (Appearance, Profile, Currency, Notifications, Purchases, Mentor, Payout, Account), content in cards to the right (max 720px). Appearance holds the Light / Dark / System segmented control (System default); the avatar menu repeats it as a quick row. Push settings explain per-event toggles and show a test-notification button.

## 16 Studio dashboard and content

- **Dashboard:** KPI row (Available, Pending per currency; Sales; Learners), earnings chart (simple SVG/CSS bars, with a text table alternative), recent sales table, Q&A inbox.
- **Content:** a real **table** (`card` + sticky header, 48px rows): Title (with cover thumb), Type, Status chip, Access badge, Learners, Updated, row menu. Bulk select for Unpublish. On mobile this becomes stacked rows (never scroll a wide table sideways on phones).

## 17 Block builder

Layout at >= 1280: `grid-cols-[280px_minmax(0,1fr)_320px]`; at 1024-1279 the right inspector collapses into a tab.
- **Left: outline** (Build title/summary, drag-sortable Step list, `Add Step`, step status dots).
- **Center: canvas** (the Step as learners will see it, in the reading column): blocks as editable cards with drag handle, hover toolbar (Move, Duplicate, Delete), inline editing; `+` insertion points between blocks open the **block menu popover** (Text, Image, Video, Code, Callout, Checkpoint, `AI assist`). Markdown editing with a live preview toggle for text blocks.
- **Right: inspector** for the selected Step/block: block options (code language, filename; callout tone; checkpoint kind and required), Step options (minutes, free preview toggle), and **AI assist** (outline from topic, draft this Step, simplify/rewrite selection). AI output arrives as a draft with an `AI-assisted` badge and Accept/Discard buttons; nothing is applied silently.
- **Top bar:** title, `Saved` status, `Preview as learner` (opens the player in a panel), readiness chip, `Publish` primary. The builder, preview and player respect the active theme.
- Keyboard: `Cmd/Ctrl+S` forces save, `Cmd/Ctrl+Enter` adds a block after the current one, `Alt+↑/↓` moves a block.

## 18 Publish and pricing

A 560px modal: checklist (left icons + text), price editor, cover, catalogue visibility, earnings preview, `Publish` primary. Paid items require at least one price; show the commission value from settings. After publish the modal turns into a success state with `View` and `Copy link`.

## 19 Wallet

Two currency cards side by side, ledger table below (Date, Type, Reference, Status, Amount) with filters (type, status, date range), `Export CSV` secondary. Withdrawal modal as on mobile; a right-aligned status timeline for a selected request.

## 20 Superadmin (desktop-first, still on tokens)

`surface` background, `canvas` `card` panels, tables with sticky headers and 48px rows, status chips with icon + text. Master-detail layouts (list left, detail right) for **Applications**, **Reports**, **Withdrawals**.
- **Applications:** applicant pitch, expertise, sample links, Approve / Reject (note) with confirm modal.
- **Content:** search any item, preview, `Unpublish` with reason.
- **Reports:** reported item in context, actions (Dismiss, Remove, Warn user).
- **Withdrawals:** request details, wallet balance check, payout account (masked), Approve / Reject / Mark paid (adds payout reference).
- **Settings:** commission %, hold days, minimum withdrawal per currency, AI quotas; each change shows the old and new value and says "This is logged."
- **Users and AI usage:** filterable tables; AI usage shows counts, failures, and token totals.
Destructive or money-affecting actions always confirm in a modal and write the audit log.

## 21 Interaction notes

- Focus order follows reading order; sidebar and top bar have a `Skip to content` link.
- The step player supports `←` `→` for Steps, `Esc` to close panels, and `?` for a shortcuts modal.
- Use `wire:navigate` for page transitions; keep scroll position when going back to Explore or lists. Re-apply the stored theme after navigation.
- At 1440+ do not stretch content: respect the max widths above and let `surface` show on the sides.
- Theme persists across reload and `wire:navigate`; verify light, dark and system at 1280px.
- Print styles are out of scope for v1 (Showcase PDF export is phase 2).
