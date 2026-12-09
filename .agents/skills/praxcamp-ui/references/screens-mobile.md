# Screens: mobile web app (390x844 design frame)

Vertical budgets are targets, not pixels to hard-code. Components named here are in `components.md`. The same screens at tablet and desktop are in `screens-desktop.md` (same numbering).

Shell on mobile: top bar 56px + content + bottom tab bar 64px (learner: Home, Explore, Learn, Portfolio, Community; Studio: Dashboard, Content, Earnings, Q&A, More). The step player and builder hide the tab bar to give room to their action bars. Every screen is designed in **both light and dark themes**; verify at 390px in both, plus system mode.

## Contents

1. Landing and auth
2. Onboarding quiz and recommended Path
3. Home
4. Explore
5. Path detail
6. Course detail
7. Playlist detail
8. Build overview
9. Step player
10. Generate a Build (AI)
11. Finish: Showcase editor
12. Portfolio and Showcase page
13. Community
14. Checkout and purchase states
15. Notifications and settings
16. Studio: dashboard and content list
17. Studio: block builder
18. Studio: publish and pricing
19. Studio: wallet and withdrawals
20. Superadmin
21. States and PWA shell

---

## 1. Landing and auth

- **Landing (logged out):** `.wash` hero (about 55% height, with a dark variant that fades into `canvas`): logo, headline "Learn tech from zero." (display), supporting line ("Small steps, real projects, a portfolio you can share."), primary `Get started`, text link `Log in`. SEO title `Praxcamp: Learn Tech from Zero`; meta description names web, apps, data, marketing, cybersecurity and AI, then "Build real projects, follow mentors, share your portfolio." Below: 3 topic chips rows (Web, Apps, Data, Marketing, Cybersecurity, Hardware, AI), 3 featured Course compact rows, a "How it works" rail with 3 items (Pick a goal · Build in small steps · Share your Showcase), footer links.
- **Register:** name, email, username (live availability, helper "You can't change this later"), password. One primary `Create account`. No social login row at launch.
- **Login:** email, password, `Log in`, link `Forgot password?`.
- **Verify email / reset:** simple centered title + sentence + one CTA. Resend with countdown.

## 2. Onboarding quiz and recommended Path

Segmented progress at top (one segment per question), back icon left, `Skip` right. One question per screen; primary `Continue` pinned 16px above the safe area.
Questions: goal ("What do you want to do?": get a job, build a project, change careers, just curious) · current level (never coded / dabbled / some experience) · topics of interest (multi-select chips, cap 3) · weekly time (1-2h, 3-5h, 6h+) · device/tools (phone only, laptop, both).
Result screen: celebratory wash, "Your starting Path" card (Path card, large) with a one-line "why this" and a primary `Start this Path`; below, 2 alternative Path cards and a text link `Browse everything`. When the learner answered **never coded**, the **Zero Path** is the first recommendation and carries an `x-ui.badge` **Start here** label (existing doc badge, no new colour). Empty/skip: land on Home with a "Pick your first Path" card.

## 3. Home

Order: header (logo, bell, avatar) → greeting line ("Hey, Tobi") → **Continue** card (current Build cover, title, Step X of Y, progress bar, primary `Continue`) → **Your Path** progress card (mini rail with phases) → "Generate a Build" card (indigo tint, one line, `Try it`) → horizontal row "Recommended for you" (Course cards, snap scroll) → "Recently published" compact rows → Community strip (2 hot threads).
States: new user without enrollment shows the quiz result or a `Take the 1-minute quiz` card instead of Continue; skeletons for each section.

## 4. Explore

Content first: page title, compact search, topic chips and level chips are visible immediately, then the featured hero (published Zero Path, else newest free Build) and topic sections with 3 cards each. Advanced filters (Type, Price, Duration, Mentor, Sort) live in a **Filters sheet**; they never block the initial content. `View all` on a section switches to a filtered Results grid. Search or any active filter shows Results instead of the hero/sections. Empty: "No results" + `Clear filters`; no published content: "Nothing is published yet". Cards use `x-ui.content-card`.

## 5. Path detail

Cover/wash header with title, goal line, total Builds, estimated time, overall progress. Primary `Start Path` / `Continue`. The Zero Path shows an `x-ui.badge` **Start here** label next to its title. Body: **phase rail** (each phase = rail node, title, "why this phase", then compact rows of its items with access badges). Paid Path shows the Price panel above the phases (see Course detail). Items by other mentors that are paid show their own price badge.

## 6. Course detail

Header: cover, topic chip, title, mentor row (avatar, name, `View profile`), meta (Builds, hours, level), access badge. **Price panel** (components 7): Free `Start for free`; Paid coral `Buy ₦12,500` (sheet); Owned `Continue`. Tabs (segmented): **Overview** (what you'll build, who it's for, requirements) · **Builds** (step-rail list; locked ones show lock + title only; free-preview ones labelled) · **Q&A** (latest questions). Sticky bottom CTA bar repeats the price action once the panel scrolls out of view.

## 7. Playlist detail

Collection header (cover, title, curator, count, access badge), description, ordered list of items as compact rows with a short curator note under each. Paid playlist: Price panel as above; inside, other publishers' paid items show their own price and are not included in the playlist price (say so in one line).

## 8. Build overview

Cover, title, level, est. time, Steps list as a rail (title + minutes, lock/preview states), "What you'll make" text, mentor or `AI-generated` badge. Primary `Start Build` / `Continue` / `Buy` per entitlement. Free-preview Steps open without purchase.

## 9. Step player

- Full-screen, tab bar hidden. **Top:** close/back icon, Build title (truncated), `Steps` icon button (opens Step list sheet with the rail), thin progress bar under the top bar.
- **Content:** Step title (title), minutes + "Step 3 of 8", then blocks in order in the reading column (16px side padding). Code blocks bleed to the screen edge with horizontal scroll.
- **Checkpoints** sit inline where the block is; `Required` label until answered; `Saving…/Saved` status.
- **Bottom action bar** (sticky, above safe area): `Previous` icon button · `Step 3 of 8` · primary `Mark step done`. Disabled with helper text ("Answer the required Checkpoint to continue") when required checkpoints are empty.
- **Q&A:** a `Questions` button at the end of the Step opens a sheet with the thread and composer.
- **Locked Step:** title + lock + Price panel (coral Buy). **Completed Build:** after the last Step, `Finish Build` leads to the Showcase editor.
- States: autosave offline banner; failed save keeps the text and shows `Offline, will retry`.

## 10. Generate a Build (AI)

Form on one screen: goal (textarea, "What do you want to build or learn?"), topic (chips), level, time available (chips), tools you have (chips). Primary `Generate my Build`; quota shown quietly ("2 of 3 left today").
Progress screen: skeleton of the outline filling in, status text ("Drafting your Steps…"), `Cancel` text link; polls the generation. Result: Build overview with the `AI-generated` badge, a short "Check anything important against trusted sources" note, `Start Build` primary and `Regenerate` secondary (counts against quota). Errors: friendly message, quota not consumed, `Try again`.

## 11. Finish: Showcase editor

Celebration moment (mint wash pulse + check, "Build finished. Nice."). Then a single scroll with sections: **Title**, **Summary** (AI draft with `AI-assisted write-up` badge, editable), **What you practiced** (skill chips, add/remove), **Challenges and how you solved them** (editable), **Evidence** (links, screenshots). Sticky bottom: `Choose who can see it` → **visibility picker** (no default) → `Publish Showcase` (disabled until a visibility is chosen). Footer note: "Learner-documented: this is your own account of your work." AI draft in progress shows a skeleton; failed draft falls back to an empty editable form.

## 12. Portfolio and Showcase page

- **Portfolio:** header (avatar 96, name, `@username`, headline), counts (Showcases, Followers, Following), `Follow`/`Following` button, short bio, links. Segmented tabs: **Showcases** (single column Showcase cards) · **Learning** (current Paths/Builds, owner only or public if allowed) · **Activity**. Own portfolio shows Private/Unlisted Showcases with a visibility chip and an `Edit` icon.
- **Showcase page:** `.wash` header, title, author row, labels (`Learner-documented`, `AI-assisted write-up` when applicable), Build link, summary, skills chips, timeline as a **step rail** of completed Steps (titles + dates, optional learner notes), evidence list, comments. Actions: Share (native share sheet or copy link), Edit (owner). Open Graph tags are set for sharing.

## 13. Community

- **Community home:** segmented `Activity | Spaces`. Activity = feed of activity rows (infinite scroll). Spaces = list of space cards (icon, name, thread count).
- **Space:** header + `New thread` button, thread rows sorted by recent. **Thread:** title, author, body, replies, sticky reply composer above the safe area. Report in the overflow menu.
- **Profiles** use the Portfolio screen. Rate-limited actions show a quiet "Slow down a little" toast.

## 14. Checkout and purchase states

Buy sheet from any price panel: item summary, currency toggle (if both), total, coral `Pay ₦12,500`. Redirect/modal to Bachs.io per their docs. Return screen `/checkout/{order}`: **awaiting confirmation** (neutral, polls, never claims success), **success** (mint check, receipt summary, `Start learning`), **failed** (reason, `Try again`, `Contact support`), **already owned** (`Continue`), **price changed** (new total, confirm again). Receipts listed under Settings > Purchases.

## 15. Notifications and settings

- **Notifications:** list with icon, one-line generic text, time-ago, unread dot; tap goes to the item. Empty state.
- **Settings** (grouped cards): **Appearance** (`x-theme-switcher`: Light / Dark / System, System default), Profile, Preferred currency, Notifications (push on/off + per-event toggles), Purchases, Become a mentor (applies, shows status), Payout account (mentors, masked), Privacy (Showcase defaults are not offered: visibility is chosen per Showcase), Log out. The avatar menu includes the same quick Light / Dark / System row. Signed-in choices sync to the account; guests persist locally.
- **Mentor application sheet:** pitch, expertise, sample links, `Submit`; status chip afterwards (Pending, Approved, Not approved with note).

## 16. Studio: dashboard and content list

- **Dashboard:** greeting, earnings cards per currency (Available / Pending, small), sales this month, learners, `New Build` primary. Recent sales list and Q&A inbox preview.
- **Content:** segmented `Builds | Courses | Playlists | Paths`; rows with title, status chip (Draft, Published, Unpublished), access badge, learners, last edited; row actions in an overflow sheet (Edit, Preview, Unpublish, Duplicate). `New` FAB/button opens a type chooser sheet (including `Draft with AI`).

## 17. Studio: block builder (phone)

Works but is optimized for desktop; show a dismissible hint "Builds are easiest to edit on a larger screen."
- **Outline screen:** Build title/summary fields, ordered Step list with drag handles (long-press) and `Add Step`.
- **Step editor screen:** top bar with Step title, `Saved` status, `Preview`. Blocks stacked as cards with a drag handle and overflow menu (Duplicate, Delete). `Add block` opens a **block menu sheet** (Text, Image, Video, Code, Callout, Checkpoint) and `AI assist` (outline, draft this Step, simplify this block). AI output arrives as an editable draft flagged `AI-assisted`.
- **Checklist chip** in the top bar shows publish readiness and opens the publish sheet.
- The builder, the learner preview and the player respect the active theme (light, dark or system).

## 18. Studio: publish and pricing

Publish sheet: readiness checklist (title, summary, level, topic, at least 1 Step, every Step has a Checkpoint recommended, price valid) with icons + text, **price editor** (Free | Paid, per-currency amounts, earnings preview), cover picker, visibility in catalogue, `Publish` primary. After publishing: toast with `View` and `Share link`. Unpublish confirm explains owners keep access.

## 19. Studio: wallet and withdrawals

Currency cards stacked (NGN, USD): Available (big), Pending, coral `Request withdrawal`. Ledger below grouped by day with ledger rows and a filter chip row. **Withdrawal sheet:** amount (stepper/field, shows min and max), payout account (masked, `Change`), summary, coral `Request withdrawal`; status chips afterwards (Pending, Approved, Paid, Rejected with reason). No payout account yet: card "Add a bank account to withdraw" with a primary button.

## 20. Superadmin

Desktop-first (see desktop file). On phones show a simple list-and-detail version of the queues: Mentor applications, Reports, Withdrawals. Each detail has `Approve`/`Reject` (confirm sheet, "This is logged"). Settings and user management say "Best on a larger screen" and remain usable.

## 21. States and PWA shell

- **Loading:** skeletons shaped like content; control-level `wire:loading`. **Empty:** `x-empty` with one action. **Error:** inline for forms; failed loads show a card "Couldn't load. Try again" with retry; payments name the reason. **Offline:** amber banner; cached shell opens; network actions are disabled with a label; paid Step content is never cached, so an offline Step shows only what is already on screen.
- **Manifest:** `display: standalone`, `theme_color` #FFFFFF (manifests cannot adapt), `background_color` #F7F8FC, name "Praxcamp", maskable icon.
- **Head:** viewport with `viewport-fit=cover`, `theme-color`, `apple-mobile-web-app-capable`, apple touch icon. The theme-head partial sets `<meta name="theme-color">` to `#0E1020` in dark and `#FFFFFF` in light; both themes are supported.
- **Install prompt:** dismissible card after the first completed Step (never on first load). On iPhone show "Share → Add to Home Screen" instructions, since iOS web push only works for installed web apps.
- **Push pre-prompt sheet:** after the first completed Step or first comment ("Get notified when someone answers your question"), then the browser prompt. If denied, never re-ask automatically; settings shows how to enable.
- **Service worker:** cache the shell and static assets; never cache Livewire responses, entitlement-gated Step content, or private files.
- **Theme:** the shell, player, builder, sheets, toasts, empty states and skeletons are designed in light and dark; check 390px in both and confirm the choice survives reload and `wire:navigate`.
