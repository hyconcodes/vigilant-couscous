# Screens: mobile web app (390x844 design frame)

Vertical budgets are targets, not pixels to hard-code. Components named here are in `components.md`. The same screens at tablet and desktop are in `screens-desktop.md` (same numbering).

Shell on mobile: top bar 56px + content + bottom tab bar 64px (learner: Home, Explore, Learn, Portfolio, Community; Studio: Dashboard, Content, Q&A, More). The step player and builder hide the tab bar to give room to their action bars. No Earnings tab. Every screen is designed in **both light and dark themes**; verify at 390px in both, plus system mode.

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
18. Studio: publish
19. Passes and Billing
20. Superadmin
21. States and PWA shell

---

## 1. Landing and auth

- **Landing (logged out):** `.wash` hero (about 55% height, with a dark variant that fades into `canvas`): logo, headline "Start from zero. Learn by building" (display), supporting line ("Small steps, real projects, a portfolio you can share."), primary `Get started`, text link `Log in`. SEO title `Praxcamp: Start from Zero. Learn by Building`; meta description names web, apps, data, marketing, cybersecurity and AI, then "Build real projects, get help from Beth, share your portfolio." Below: 3 topic chips rows (Web, Apps, Data, Marketing, Cybersecurity, Hardware, AI), 3 featured Course compact rows, a "How it works" rail, a **Pricing section** with `x-plan-card` Day Pass and Week Pass and a short FAQ ("Do passes renew? No."; "What stays free?"), footer links.
- **Welcome (first run):** "Welcome to Praxcamp. Your first Build is free. When you're ready to give it your time, pick a pass and learn anything, at any hour you choose."
- **Pricing:** two `x-plan-card`s (Day Pass ₦2,000, Week Pass ₦12,000 with the highlighted badge from settings), the no-renew footnote, FAQ, and `x-pass-status` when signed in. No currency toggle while only NGN exists.
- **Register:** official Google button first with the consent line directly below, then an “or” divider, then name, email, username (live availability, helper "You can change this once later"), password, confirm password and the Terms consent checkbox. One primary `Create account`.
- **Login:** official Google button first with the consent line directly below, then an “or” divider, then email, password, `Log in`, link `Forgot password?`. Cancel and invalid-state messages appear as a friendly alert above the form.
- **Profile completion:** centered card, "Finish your profile", shows only missing fields (name, username, terms) prefilled. Google users with no name see the email local part as a surname-style prefill and must confirm it. One primary `Continue`.
- **Create password:** centered card, email read-only, new password and confirmation with eye toggles. Expired/used state gives a friendly explanation and `Send a fresh link`.
- **Verify email / reset:** simple centered title + sentence + one CTA. Resend with countdown.

## 2. Onboarding quiz and recommended Path

Segmented progress at top (one segment per question), back icon left, `Skip` right. One question per screen; primary `Continue` pinned 16px above the safe area.
Questions: goal ("What do you want to do?": get a job, build a project, change careers, just curious) · current level (never coded / dabbled / some experience) · topics of interest (multi-select chips, cap 3) · weekly time (1-2h, 3-5h, 6h+) · device/tools (phone only, laptop, both).
Result screen: celebratory wash, "Your starting Path" card (Path card, large) with a one-line "why this", the copy “Your Zero Path starts free. A pass unlocks the rest.”, and a primary `Start this Path`; below, 2 alternative Path cards and a text link `Browse everything`. When the learner answered **never coded**, the **Zero Path** is the first recommendation and carries an `x-ui.badge` **Start here** label (existing doc badge, no new colour). Empty/skip: land on Home with a "Pick your first Path" card.

## 3. Home

Order: header (logo, bell, avatar, `x-pass-status` chip) → greeting line ("Hey, Tobi") → **Continue** card (current Build cover, title, Step X of Y, progress bar, primary `Continue`) → **Your Path** progress card (mini rail with phases) → "Generate from a job description" card (brand-50 tint, one line, `Try it`) → horizontal row "Recommended for you" (Course cards, snap scroll) → "Recently published" compact rows → Community strip (2 hot threads). Expired pass shows "Your pass has ended. Pick up where you left off."
States: new user without enrollment shows the quiz result or a `Take the 1-minute quiz` card instead of Continue; skeletons for each section. After the optional password email is sent, show a dismissible banner: "We emailed you a link to create a password. It's optional."

## 4. Explore

Content first: page title, compact search, topic chips and level chips are visible immediately, then the featured hero (published Zero Path, else newest free Build) and topic sections with 3 cards each. Advanced filters (Type, Duration, Mentor, Sort) live in a **Filters sheet**; they never block the initial content. `View all` on a section switches to a filtered Results grid. Search or any active filter shows Results instead of the hero/sections. Empty: "No results" + `Clear filters`; no published content: "Nothing is published yet". Cards use `x-ui.content-card`.

## 5. Path detail

Cover/wash header with title, goal line, total Builds, estimated time, overall progress. Primary `Start Path` / `Continue` / `Unlock with a pass`. The Zero Path shows an `x-ui.badge` **Start here** label next to its title. Body: **phase rail** (each phase = rail node, title, "why this phase", then compact rows of its items with Free / Pass access badges). No price panel and no per-item prices.

## 6. Course detail

Header: cover, topic chip, title, mentor row (avatar, name, `View profile`), meta (Builds, hours, level), access badge. **Start panel:** Free `Start for free`; pass-only `Unlock with a pass`; active pass `Continue`. Tabs (segmented): **Overview** (what you'll build, who it's for, requirements) · **Builds** (step-rail list; locked ones show lock + title only; free-preview ones labelled) · **Q&A** (latest questions). Sticky bottom CTA repeats the start/paywall action once the panel scrolls out of view.

## 7. Playlist detail

Collection header (cover, title, curator, count, access badge), description, ordered list of items as compact rows with a short curator note under each. Pass-only playlist uses the same start/paywall panel. No prices on items.

## 8. Build overview

Cover, title, level, est. time, Steps list as a rail (title + minutes, lock/preview states), "What you'll make" text, mentor or `AI-generated` badge. Primary `Start Build` / `Continue` / `Unlock with a pass`. Free-preview Steps open without a pass.

## 9. Step player

- Full-screen, tab bar hidden. **Top:** close/back icon, Build title (truncated), `Steps` icon button (opens Step list sheet with the rail), thin progress bar under the top bar.
- **Content:** Step title (title), minutes + "Step 3 of 8", then blocks in order in the reading column (16px side padding). Code blocks bleed to the screen edge with horizontal scroll.
- **Checkpoints** sit inline where the block is; `Required` label until answered; `Saving…/Saved` status. A screenshot checkpoint shows the uploaded image with `Remove` and a `Replace screenshot` file input (PNG/JPG/WebP, 30 MB).
- **Lesson images** render full-width in the reading column with their caption and open a tap-to-enlarge dialog.
- **Bottom action bar** (sticky, above safe area): `Previous` icon button · `Step 3 of 8` · primary `Mark step done`. Disabled with helper text ("Answer the required Checkpoint to continue") when required checkpoints are empty.
- **Q&A:** a `Questions` button at the end of the Step opens a sheet with the thread and composer.
- **Locked Step:** title + lock + `x-paywall-sheet` (title "Unlock with a pass", two plan cards, "Passes don't renew automatically…"). **Completed Build:** after the last Step, `Finish Build` leads to the Showcase editor.
- States: autosave offline banner; failed save keeps the text and shows `Offline, will retry`.

## 10. Generate a Build (AI)

Form on one screen: goal (textarea, "What do you want to build or learn?"), topic (chips), level, time available (chips), tools you have (chips). Primary `Generate my Build`; quota shown quietly ("2 of 3 left today").
Progress screen: skeleton of the outline filling in, status text ("Drafting your Steps…"), `Cancel` text link; polls the generation. Result: Build overview with the `AI-generated` badge, a short "Check anything important against trusted sources" note, `Start Build` primary and `Regenerate` secondary (counts against quota). Errors: friendly message, quota not consumed, `Try again`.

## 11. Finish: Showcase editor

Celebration moment (green wash pulse + check, "Build finished. Nice."). Then a single scroll with sections: **Title**, **Summary** (AI draft with `AI-assisted write-up` badge, editable), **What you practiced** (skill chips, add/remove), **Challenges and how you solved them** (editable), **Evidence** (links, screenshots). Sticky bottom: `Choose who can see it` → **visibility picker** (no default) → `Publish Showcase` (disabled until a visibility is chosen). Footer note: "Learner-documented: this is your own account of your work." AI draft in progress shows a skeleton; failed draft falls back to an empty editable form.

## 12. Portfolio and Showcase page

- **Portfolio:** header (avatar 96, name, `@username`, headline), counts (Showcases, Followers, Following), `Follow`/`Following` button, short bio, links. Segmented tabs: **Showcases** (single column Showcase cards) · **Learning** (current Paths/Builds, owner only or public if allowed) · **Activity**. Own portfolio shows Private/Unlisted Showcases with a visibility chip and an `Edit` icon.
- **Showcase page:** `.wash` header, title, author row, labels (`Learner-documented`, `AI-assisted write-up` when applicable), Build link, summary, skills chips, timeline as a **step rail** of completed Steps (titles + dates, optional learner notes), evidence list, comments. Actions: Share (native share sheet or copy link), Edit (owner). Open Graph tags are set for sharing.

## 13. Community

- **Community home:** segmented `Activity | Spaces`. Activity = feed of activity rows (infinite scroll). Spaces = list of space cards (icon, name, thread count).
- **Space:** header + `New thread` button, thread rows sorted by recent. **Thread:** title, author, body, replies, sticky reply composer above the safe area. Report in the overflow menu.
- **Profiles** use the Portfolio screen. Rate-limited actions show a quiet "Slow down a little" toast.

## 14. Checkout and purchase states

Checkout from `x-plan-card`: selected pass, NGN total via `x-money`, inverted ink `Pay`. Redirect/modal to Bachs.io per their docs. Return screen `/checkout/{order}`: **awaiting confirmation** (neutral, polls, never claims success), **success** (green check, pass end date, `Start learning`), **failed** (reason, `Try again`, `Contact support`), **already active** (new pass queued), **gateway not configured**. Receipts listed under Settings > Billing.

## 15. Notifications and settings

- **Notifications:** list with icon, one-line generic text, time-ago, unread dot; tap goes to the item. Empty state.
- **Settings** (grouped cards): **Appearance** (`x-theme-switcher`: Light / Dark / System, System default), Profile (username can change once; warn that `/u/username` changes), Sign-in methods (Google row with connected email and Connect/Disconnect; Password row with Not set + Create a password or Set + Change password; Disconnect disabled with the reason shown), Notifications (push on/off + per-event toggles), Billing (current pass, queued pass, receipts), Become a mentor (applies, shows status), Privacy (Showcase defaults are not offered: visibility is chosen per Showcase), Log out. The avatar menu includes the same quick Light / Dark / System row. Signed-in choices sync to the account; guests persist locally.
- **Mentor application sheet:** pitch, expertise, sample links, `Submit`; status chip afterwards (Pending, Approved, Not approved with note).

## 16. Studio: dashboard and content list

- **Dashboard:** greeting, learners, Steps completed, Builds completed, Q&A answers, `New Build` primary. Recent completions and Q&A inbox preview. No earnings cards or sales list.
- **Content:** segmented `Builds | Courses | Playlists | Paths`; rows with title, status chip (Draft, Published, Unpublished), access badge, learners, last edited; row actions in an overflow sheet (Edit, Preview, Unpublish, Duplicate). `New` FAB/button opens a type chooser sheet (including `Draft with AI`).

## 17. Studio: block builder (phone)

Works but is optimized for desktop; show a dismissible hint "Builds are easiest to edit on a larger screen."
- **Outline screen:** Build title/summary fields, ordered Step list with drag handles (long-press) and `Add Step`.
- **Step editor screen:** top bar with Step title, `Saved` status, `Preview`. Blocks stacked as cards with a drag handle and overflow menu (Duplicate, Delete). `Add block` opens a **block menu sheet** (Text, Image, Video, Code, Callout, Checkpoint) and `AI assist` (outline, draft this Step, simplify this block). AI output arrives as an editable draft flagged `AI-assisted`.
- **Checklist chip** in the top bar shows publish readiness and opens the publish sheet.
- The builder, the learner preview and the player respect the active theme (light, dark or system).

## 18. Studio: publish

Publish sheet: readiness checklist (title, summary, level, topic, at least 1 Step, every Step has a Checkpoint recommended, optional free-preview Steps) with icons + text, cover picker, visibility in catalogue, `Submit for review` / `Publish` primary. No price, access or earnings fields. After publishing: toast with `View` and `Share link`. Unpublish confirm explains owners keep access.

## 19. Passes and Billing

Current pass card with time left in `tabular-nums`, queued pass card, receipts list, and a renew action. **No wallet, ledger or withdrawal screen.**

## 20. Superadmin

Desktop-first (see desktop file). On phones show a simple list-and-detail version of the queues: Mentor applications, Content, Reports, Passes. Each detail has `Approve`/`Reject` (confirm sheet, "This is logged"), and passes support grant/revoke/refund. Plans, Revenue and Mentor usage are read/edit screens; Settings (including the Google sign-in toggle) and user management say "Best on a larger screen" and remain usable.

## 21. States and PWA shell

- **Loading:** skeletons shaped like content; control-level `wire:loading`. **Empty:** `x-empty` with one action. **Error:** inline for forms; failed loads show a card "Couldn't load. Try again" with retry; payments name the reason. **Offline:** amber banner; cached shell opens; network actions are disabled with a label; pass-gated Step content is never cached, so an offline Step shows only what is already on screen.
- **Manifest:** `display: standalone`, `theme_color` #FFFFFF (manifests cannot adapt), `background_color` #F7F8FC, name "Praxcamp", maskable icon.
- **Head:** viewport with `viewport-fit=cover`, `theme-color`, `apple-mobile-web-app-capable`, apple touch icon. The theme-head partial sets `<meta name="theme-color">` to `#11100F` in dark and `#FFFFFF` in light; both themes are supported.
- **Install prompt:** dismissible card after the first completed Step (never on first load). On iPhone show "Share → Add to Home Screen" instructions, since iOS web push only works for installed web apps.
- **Push pre-prompt sheet:** after the first completed Step or first comment ("Get notified when someone answers your question"), then the browser prompt. If denied, never re-ask automatically; settings shows how to enable.
- **Service worker:** cache the shell and static assets; never cache Livewire responses, pass-gated Step content, or private files.
- **Theme:** the shell, player, builder, sheets, toasts, empty states and skeletons are designed in light and dark; check 390px in both and confirm the choice survives reload and `wire:navigate`.
