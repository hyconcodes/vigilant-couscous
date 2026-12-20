# Praxcamp: Product Spec for the Coding Agent

Domain: praxcamp.com. Owner: Hycon (Brimbytes). This file is the source of truth for **what** to build. The UI skill `praxcamp-ui` covers **how it looks**. `AGENTS.md` (Laravel Boost) covers Laravel/Livewire coding conventions.

How to use this file: read sections 1-4 before any task; read the section for the feature you are touching; when this file and your assumptions disagree, this file wins. If something is missing or marked **OPEN**, ask the owner instead of guessing, then record the answer in section 15.

---

## 1. What Praxcamp is

**Start from zero. Learn by building.** Small steps, real projects, a portfolio you can share. Praxcamp is a web app where **anyone can learn any technology topic from absolute zero, in baby steps**, by building real things. Topics span web dev, app dev, data, marketing, cybersecurity, software, hardware and AI. It is **not** an AI-only product.

Approved **mentors** and the **superadmin** publish Builds, Courses, Playlists and Paths. Learners buy a **Day Pass** or **Week Pass** that unlocks every published item for that window. They finish Builds, document their work, and publish **Showcases** to a **Portfolio**. The Portfolio and proof of work are the core product.

Paying for a short window makes people dedicate time to learn.

Originality rule: Praxcamp is inspired by project-based learning platforms but must not reuse any competitor's name, terms, copy, visuals, or project content. Never mention other platforms anywhere in the UI, code comments, seeds or docs. Use only the vocabulary in section 3. The name is a camp for learning, not a theme: do not add camp metaphors (campfire, summit, tents).

## 2. Principles

1. **Baby steps.** A Step takes about 5-10 minutes and ends with something the learner did or wrote.
2. **Mobile first, low bandwidth.** Many users are on mid-range Android phones and mobile data in Nigeria. Small payloads, lazy images, skeleton loaders, no heavy animation, no video hosting (embeds only).
3. **Honest proof.** Proof of work is self-reported. The UI must say **learner-documented**, never "verified".
4. **Money must be exact.** Integers in kobo, idempotent webhooks, server-side plan prices, no client-supplied amounts.
5. **Server decides access.** Never send Step content to a user without free access or an active pass.
6. **One obvious action per screen.**

## 3. Glossary (use these words in code, UI and copy)

| Term | Meaning |
|---|---|
| **Build** | Atomic unit of learning: a hands-on project made of ordered Steps |
| **Step** | One small task inside a Build, made of Blocks |
| **Block** | Content unit in a Step: `text`, `image`, `video`, `code`, `callout`, `checkpoint` |
| **Checkpoint** | A block where the learner records what they did (reflection, short answer, link, "I did this" check) |
| **Course** | A mentor's ordered set of Builds with an intro; included with a pass |
| **Playlist** | A curated, ordered list of Builds/Courses; included with a pass |
| **Path** | A goal-level roadmap ("Become a web developer") made of phases containing Courses/Builds/Playlists |
| **Zero Path** | The starter Path for absolute beginners; the first recommendation for learners who say they have never coded |
| **Pass** | A time-boxed right to open all published learning content |
| **Day Pass** | ₦2,000 for 24 hours of full access |
| **Week Pass** | ₦12,000 for 7 days (168 hours) of full access |
| **Showcase** | A learner's documented, finished Build page |
| **Portfolio** | All of a learner's Showcases at `/u/{username}` |
| **Mentor** | Approved publisher. **Superadmin** = platform owner, can also publish |
| **Studio** | The mentor/superadmin workspace |
| **Access** | Free content, an active pass, or an admin grant |

**Banned in UI copy and code names:** "Learnlist", "Proof" (as a product name), "Secret Mission", any competitor brand. Say "Path", "Playlist", "Showcase", "Checkpoint".

## 4. Roles and permissions

| Capability | Learner | Mentor | Superadmin |
|---|---|---|---|
| Browse, buy a Day Pass or Week Pass, open every published item while active | yes | yes | yes |
| Generate a private Build with AI from a job description | yes (quota) | yes (Studio) | yes |
| Create Showcase, follow, comment, post in spaces | yes | yes | yes |
| Apply to become a mentor | yes | n/a | n/a |
| Create/submit Builds, Courses, Playlists, Paths; use AI assist | no | yes (own, review required) | yes (any, direct publish) |
| See their own learner, completion and Q&A counts | n/a | yes (own content only) | yes (all) |
| Approve/decline content with a note; ban mentor accounts | no | no | yes |
| Manage plans and prices; grant, revoke or refund passes | no | no | yes |
| View revenue and export the mentor usage report | no | no | yes |

A mentor is a learner with extra rights; one account, role `learner|mentor|superadmin`. Enforce with Laravel **Policies**, never with Blade `@if` alone.

---

## 5. Features by pillar

### 5.1 Project-based learning
- **Build player** shows one Step at a time with progress, previous/next, a step list, and a "Mark step done" action.
- A Step is complete when every required Checkpoint has a response. Save responses automatically (debounced) so nothing is lost on a dropped connection.
- Block rules: `text` is Markdown (sanitized, section 12); `image` has alt text, an optional caption, and an accessible tap-to-enlarge dialog, and may start as an author placeholder with a suggestion until the publisher uploads the file; `video` is an embed from an allowlist (YouTube, Vimeo) with a link fallback; `code` has language, copy button and optional filename; `callout` has tone `tip|note|warning`; `checkpoint` types: `reflect` (text), `short_answer`, `link`, `confirm` (checkbox), and `screenshot` (the learner uploads one image before completing the Step). Images live at Step level and appear in Builds, Courses, Playlists and Paths.
- Free access: Builds flagged `access = free` by the superadmin only (for example the first Build of the Zero Path); Steps flagged `is_free_preview` by mentors, up to `settings.free_previews_per_build` per Build (default 2); public Path overviews and public Showcases; and the learner's own Showcases, Portfolio and saved responses.
- Everything else needs an active pass. A learner's own Showcases, Portfolio and saved Checkpoint responses are never locked.
- Lesson **Q&A**: every Step has a comments thread; learners mark a comment as a question; mentors and the asker can mark an answer.
- Resume: "Continue" always returns to the last unfinished Step.

### 5.2 Paths, Courses, Playlists
- **Onboarding quiz** (5-7 short questions: goal, current level, topics of interest, weekly time, device/tools): recommends 1 main Path and 2 alternatives. Skippable; retakeable from settings. A learner who answers **never coded** gets the **Zero Path** first, labelled **Start here**. Result copy: “Your Zero Path starts free. A pass unlocks the rest.”
- A Path has phases; each phase lists items with a short "why this next" line. Progress rolls up from Builds to Courses to Paths.
- A Playlist is ordered, has a cover and description, and may be created by any approved mentor or the superadmin.
- Discovery: Explore is content-first. Search, topic/level chips, a featured hero (published Zero Path, else newest free Build) and topic sections show before any advanced filter. Type, duration, mentor and sort live in a Filters sheet.

### 5.3 AI generation (both learners and publishers)
See section 8 for rules. Summary:
- **Learner:** paste a **job description** → a private Build, Playlist or Path draft that targets the evidence that role asks for. The learner “own goal” mode is hidden for now; mentors generate their own goals from Studio Create Build.
- **Publisher:** topic → outline; outline → Step blocks; rewrite/simplify a block. Output always lands as an editable draft flagged `ai_assisted`; the publisher must review before publishing.
- **Showcase write-up:** drafted from the learner's own Checkpoint responses.
- **Job-description planner:** paste a job description (treated as untrusted input) and generate a private Build, Playlist or phased Path of Builds that produces relevant evidence. Never publish automatically.
- **Learning companion (`Beth`):** on learning pages, highlight text or code and ask "Explain this", "Break this down" or "Give me step by step". Beth streams an answer grounded in the current Build, Step, completed and remaining Steps, Paths, recent Builds, Portfolio and owned content. Her name and avatar are admin-editable (PNG/JPG/WebP/GIF) with a bundled default avatar. Every exchange is saved in an auto-titled conversation; the Beth panel lists the learner's saved conversations, and continuing one sends its earlier messages as context while keeping the Build and Step where it started.
- **Generated content stays visible:** learner-generated Builds, Playlists and Paths are always listed on My learning and the Generate page, even while draft/private and after a pass ends. Owners keep access to their own generated content.

### 5.4 Portfolio and proof of work (core product)
- On finishing a Build the learner reaches the **Showcase editor**: AI drafts a summary, skills practiced, and challenges/how solved, **only from the learner's own responses**. The learner edits everything.
- Learner adds optional **evidence links** and screenshots.
- At completion the learner **picks visibility per Showcase**: `public`, `unlisted` (link only), or `private`. There is no silent default; the picker must be an explicit choice before publishing.
- Labels on every Showcase: **Learner-documented**; if AI drafted text: **AI-assisted write-up**.
- Portfolio page `/u/{username}`: profile header, Showcase grid, follower counts. Showcase page is shareable, has Open Graph tags, and can be exported to Markdown/PDF (OPEN: phase 2).
- Only owners see private Showcases.

### 5.5 Community (launch scope)
- **Profiles with follow and an activity feed** ("Ada finished a Build", "Tobi published a Showcase"). Activities respect Showcase visibility.
- **Comments and Q&A** on every Step and Showcase.
- **Topic spaces:** discussion threads grouped by topic (Web dev, Data, Cybersecurity...). Created by superadmin, who can open or close a space; closed spaces stay readable but cannot receive new threads.
- Comment rate limit: 5 posts per minute per user. Thread replies and Step/Showcase comments share the same behaviour.
- Moderation from day one: report button on comments, threads and replies; reports carry a reason and optional details. Superadmin resolves from `/admin/reports` by hiding the content (`hidden` status, audit-logged) or dismissing the report. Hiding is reversible at the data level but is presented as a moderation decision, not a user delete.
- Not in launch scope: mentor live sessions, direct messages.

### 5.6 Mentor Studio
- Apply → superadmin approves → Studio unlocked. Mentors then publish freely; the superadmin can unpublish anything.
- **Review before public:** mentor/publisher Builds, Courses, Playlists, Paths and AI-generated drafts go to `pending_review` when submitted. Superadmin content publishes directly. The review queue supports approve, decline with a note, and account ban. Existing published content stays public until its next republish.
- **Block builder:** drag to reorder blocks and steps, add-block menu, autosave drafts, preview as learner, choose optional free-preview Steps, publish checklist (title, summary, level, topic, at least 1 Step, free previews optional).
- **No pricing controls:** mentors do not set prices, access type or earnings. Free Builds are flagged by the superadmin only.
- **Publisher guide:** first-time publishers get a Studio prompt to read a guide covering the platform overview, Build/Step/Course/Playlist/Path definitions, how to write a Course, quality rules, publishing/access, and how Beth assists. They can agree or decline (recorded with version/timestamp), change the answer, and reopen the guide from Studio anytime. Declining never blocks Studio.
- Dashboard and Studio navigation: Dashboard, Content, Q&A, More. Show learners, completion counts and Q&A only. No Earnings, wallet or withdrawal screens.

### 5.7 Notifications (Web Push) and PWA
- Uses `laravel-notification-channels/webpush` with VAPID keys in env (`VAPID_SUBJECT`, `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`) and `/sw.js` as the service worker. Notifications are queued.
- Events: reply to your comment, answer to your question, new follower, pass receipt, pass ending reminder, mentor application result, Showcase published (only for publicly listed Showcases). Legacy sale/withdrawal events are removed from the active flow.
- Ask permission only **after a meaningful action** (first completed Step, first comment or first reply) through a pre-prompt card; the browser prompt opens only when the user taps Enable. Dismissing the card is remembered in `localStorage`.
- On iPhone, push works only for an installed (Add to Home Screen) web app, so Settings shows install instructions and an Install app action when the browser offers `beforeinstallprompt`.
- Payloads are minimal and generic; no payment amounts, names of buyers, or private content in the push text. Users can toggle each event type under Settings > Notifications; preferences live in `profiles.notification_preferences` and default to on.
- PWA shell: `/manifest.webmanifest` (standalone, shortcuts for Explore, Community, My learning), 192/512 PNG icons plus a maskable SVG, theme colours and an app install prompt. The app remains fully usable without installing.
- **Appearance:** light, dark or system (default system). The choice is per user (`profiles.theme`) and syncs across devices; guests persist locally in the browser. All UI uses semantic tokens from the `praxcamp-ui` skill; no raw colours or per-component `dark:` overrides.

### 5.8 SEO requirements (implemented 2026-12-09)
- Every public page has a unique `<title>` and meta description. Pattern: `<Page>: Praxcamp`; home is `Praxcamp: Start from Zero. Learn by Building`.
- Home meta description: "Praxcamp helps beginners start from zero and learn by building real projects across web, apps, data, marketing, cybersecurity and AI. Get help from Beth and share your portfolio."
- Canonical URLs on every public page, generated from `APP_URL`; never hardcode a domain.
- `sitemap.xml` and `robots.txt` are served by controllers. The sitemap lists public static pages, active spaces and threads, published public Builds, published Courses/Playlists/Paths, portfolios with public Showcases and public Showcases. `robots.txt` disallows private application paths and points at the sitemap.
- Open Graph and Twitter tags on every page, with a default icon image and cover images where available.
- Schema.org `Course` JSON-LD on Course and Build pages, marked as part of the Praxcamp pass. Public Showcases use `CreativeWork` JSON-LD.
- Public Showcases are indexable only when visibility is `public`; unlisted and private Showcases are `noindex`.
- Draft content viewed by its owner is `noindex`. Private pages (`/learn`, `/me`, `/settings`, `/studio`, `/admin`, `/checkout`, `/generate`, auth pages) default to `noindex, nofollow`.

### 5.9 Passes and access
- Only two passes launch: **Day Pass** ₦2,000 / 24 hours and **Week Pass** ₦12,000 / 7 days (168 hours). The highlighted plan is a setting, not hardcoded.
- A pass starts when payment is confirmed. A learner with an active pass cannot buy another until it ends; only a pass granted by the superadmin queues and starts when the current one ends.
- Time is stored in UTC and shown in Africa/Lagos.
- Gate every Step on the server: free Build, free-preview Step, active pass, staff, or admin grant. Never send locked blocks to the browser.
- Expiry never cuts off mid-keystroke. Already-loaded content stays visible until the next navigation, then the paywall shows. Checkpoint responses always save, even during expiry.
- The learner's Showcases, Portfolio and saved responses stay open with no pass.
- Reminder lead times are settings (defaults: Day Pass 2 hours, Week Pass 24 hours). Push copy stays generic and contains no amounts.
- Billing page shows the current pass, queued pass and receipts. Expired state copy: “Your pass has ended. Pick up where you left off.”
- Superadmin can grant, revoke and refund passes with an audit note. Refunds revoke the pass; the refund policy is OPEN.
- Copy: Day Pass ₦2,000 — “24 hours of full access. Learn anything, at any hour that suits you.” Button “Get Day Pass”. Week Pass ₦12,000 — “7 days of full access. Build the habit and finish a Build.” Badge “Best for building a habit”, button “Get Week Pass”. Footnote: “Passes don't renew automatically. Your Showcases and Portfolio stay yours, always.” Paywall: “Unlock with a pass” / “Get full access to every Path, Course and Build, at any hour you like.” Expired: “Your pass has ended. Pick up where you left off.”

### 5.10 Authentication and sign-in
- **Google is the primary sign-in.** One “Continue with Google” button serves sign-up and login. The email and password form sits below an “or” divider.
- The consent line sits directly under the Google button: “By continuing you agree to the Terms and Privacy Policy.” Local `/terms` and `/privacy` pages exist.
- Google uses `laravel/socialite` with scopes `openid`, `email`, `profile` only. No Google access or refresh tokens are stored, and `stateless()` is never used.
- A new Google user gets: Google name, or an empty name that the profile-completion form must confirm (prefilled from the email local part); email verified only when Google says the email is verified; no password; an auto-generated username; terms accepted timestamp and version; and a downloaded local avatar.
- A returning Google user logs in through `social_accounts`.
- Account linking: a Google email is trusted only when Google marks it verified. If a local account has the same email and is verified, link and log in. If it is unverified, wipe its password, mark the email verified, link, log in, and write a security log entry. If Google does not mark the email verified, refuse and never link.
- Usernames are public at `/u/{username}`. `GenerateUsername` lowercases the email local part, drops `+tags`, replaces dots/hyphens with underscores, keeps `a-z0-9_`, trims, truncates to 20, pads to at least 3, blocks reserved names, and appends a numeric suffix on collision with unique-index retry. A learner may change their username once in Settings, with a warning that the public link changes.
- Required profile fields are computed, not stored as a boolean: name, username and `terms_accepted_at`. The `profile.complete` middleware redirects to `/welcome/profile`, which shows only missing fields, prefilled. Legal pages and logout are exempt. After completion, continue to the intended URL, otherwise Explore.
- **Email/password registration must verify before entering the app.** Registration creates an unverified account, queues a branded 6-digit code, and redirects to `/verify-email`. The learner is not signed in until the code is accepted; then the account is marked verified, the welcome email is queued, and the learner lands on Explore. The `verified` middleware protects the authenticated app, Studio and Admin.
- **Password setup and reset use 6-digit codes, not links.** The optional password setup flow sends a code to Google-only users after profile completion and from Settings > Sign-in methods. The setup page asks for the code and a new password. Forgot password always sends a code when an account matches and never reveals whether the email exists; the reset page exchanges the code for a new password, signs the learner in and sends them to Explore. Codes are hashed, single-use, expire in 10 minutes, allow five attempts and have a 60-second resend cooldown.
- **Welcome email:** the first successful verification (or a new verified Google account) queues a branded welcome email. It greets the learner, repeats their stated goal when present, introduces Beth, and links to Explore and the Zero Path. `users.welcome_email_sent_at` prevents duplicates.
- Avatar: a queued `DownloadAvatar` job accepts only HTTPS URLs on `googleusercontent.com` hosts, rejects other-host redirects and private IPs, enforces 2 MB and JPEG/PNG/WebP, resizes to 256×256 WebP, stores `avatars/{user_id}.webp` on R2, and sets `avatar_source = google`. Later Google logins refresh only if the source is still Google. User uploads set the source to `upload` and also use R2. Google URLs are never hotlinked.
- Settings > Sign-in methods shows Google with its connected email and Connect/Disconnect, plus Password with Not set/Create a password or Set/Change password. Disconnect is disabled, with the reason shown, when it would leave no sign-in method.
- The redirect and callback routes are throttled. Cancel/`access_denied` and invalid OAuth state show a friendly login message. Tokens, codes and full OAuth payloads are never logged. Google secrets stay in `.env`. Admin and staff accounts are not special-cased.
- The superadmin can turn Google sign-in on or off in Admin > Settings. When it is off, the Google buttons stay visible but show a toast telling the learner to use the normal registration or login. Keys are still required before the toggle can work.

### 5.11 Public pages

- **Pages and routes:** `/` Home, `/how-it-works`, `/pricing`, `/terms`, `/privacy`, `/contact`. `/become-a-mentor` is retired and redirects home. `POST /goal` captures a goal; `POST /plans/{plan}/select` remembers a chosen pass before sign-up; `POST /newsletter` stores a learning-tips subscriber. `/sitemap.xml` and `/robots.txt` are generated by controllers.
- **Learning tips signup:** the public footer asks for an email under “Get learning tips and updates”. Subscribers are stored in `newsletter_subscribers`; duplicates are safe and resubscribing clears an old unsubscribe date. The superadmin can see, search and export the list.
- **Rendering:** public pages use server-rendered Blade with the shared public layout, header, footer and section components. Livewire is used only where a page already needs it (contact form, auth, quiz, checkout). Public pages do not load the app’s full JavaScript bundle.
- **Public help story:** Beth, the learning companion, is the public help story. Do not promote mentors, mentor Q&A or “become a mentor” on public pages. The team and superadmin publish content; mentor applications stay behind sign-in.
- **Legal pages:** Terms and Privacy use the shared legal layout with a sticky “On this page” index, last-updated date, original platform-specific sections and a contact block. The copy reflects the built product and must be reviewed by a Nigerian legal adviser before launch.
- **Branding:** the brand name comes from the platform settings, which default to `config('app.name')`. The domain comes from `APP_URL`; no domain is hardcoded.
- **Goal box:** a real CSRF-protected form with a 3–160 character goal. The server strips tags, trims, recommends 20 requests per minute, stores `pending_goal` in the session, then sends guests to sign-up. It makes no AI or external call and writes nothing to the database. Logged-in visitors see **Continue learning** instead.
- **Quiz handoff:** the onboarding quiz shows a saved `pending_goal` at the top as an editable field, stores it in `quiz_attempts.answers.stated_goal`, then clears the session key. Email registration and login now land on Explore; the pending goal is used by the welcome email and is still available if the learner opens the quiz from Settings.
- **Data-driven sections:** Home shows up to three free published Builds; the whole section hides when none exist. Pricing and Home read active plans and NGN prices from the database with `x-money`; no amount is hardcoded. The highlighted plan comes from `plans.is_highlighted`. The example Showcase button appears only when a public published Showcase exists.
- **Social proof:** no learner counts, testimonials, ratings, logos or certificates render. Each page has one commented extension point for real records only.
- **SEO:** one `h1` per page, unique title and description, canonical URL, Open Graph and Twitter tags, Organization and WebSite JSON-LD on Home, FAQPage JSON-LD only where the FAQ is visible, sitemap from public routes, and robots rules for app, Studio, admin, API, checkout, auth and account paths. No review or rating markup.
- **Legal content:** terms and privacy copy live in `resources/legal/*.md`; they are marked placeholders and need reviewed legal text. Contact shows `CONTACT_EMAIL` when set.
- **Theme:** public pages follow the device theme through the existing theme head. The navbar has a quick light/dark toggle using the `public_theme_toggle` setting: Xmas tree by default (lights twinkle on tap), a two-cord electric lamp (one cord turns light mode on, the other dark mode), or a sun/moon celestial toggle. The footer keeps the framework-free Light / Dark / System switcher backed by `window.appTheme`. The WhatsApp footer button renders only when `WHATSAPP_CHANNEL_URL` is set.

---

## 6. Money

### 6.1 Pass rules
- Access is sold **only as passes**. No per-item prices, no mentor-set prices, no renewing subscriptions, and no free/paid choice for publishers.
- Launch passes: **Day Pass** ₦2,000 / 24 hours and **Week Pass** ₦12,000 / 7 days (168 hours).
- Prices and durations live in `plans` and `plan_prices`, are editable by the superadmin, and a price change affects only new purchases. Seed NGN only; amounts are integer kobo (`200000`, `1200000`). USD is not offered now; keep the schema multi-currency and hide currency UI while only NGN exists.
- Passes expire on their own. There is no auto-renew.
- A pass starts when payment is confirmed. A learner with an active pass cannot buy another until it ends; only a superadmin-granted pass queues and starts when the current one ends.
- Time is stored in UTC and shown in Africa/Lagos.
- Superadmin always has access. Mentors get access to their own content for authoring; whether mentors learn for free is OPEN.
- The server computes the price from the plan. The client sends only the plan and (when more than one currency exists) the currency.

### 6.2 Plans, prices, orders and passes
- `plans`: slug, name, duration_hours, is_active, is_highlighted, sort.
- `plan_prices`: plan_id, currency, amount_minor; unique per plan + currency.
- `orders`: user_id, plan_id, currency, amount_minor, status, gateway, gateway_reference (unique), paid_at. One order = one pass purchase.
- `passes`: user_id, plan_id, order_id nullable, source (`purchase|admin_grant|promo`), starts_at, ends_at, revoked_at.
- Access checks: free content OR active pass OR admin grant OR staff/own-content exception. Learning content and Q&A require access. Landing, Explore, public Portfolios/Showcases and community browsing stay open.
- Billing page shows the current pass, queued pass and receipts.

### 6.3 Checkout flow
- Payments through **Bachs.io** one-off checkout. Read `docs/integrations/bachs-io/`; do not invent endpoints or fields.
- Order states: `pending` → (webhook) `paid` | `failed` | `expired`; later `refunded`.
- Verify webhook signatures, store every event (`payment_webhook_events`, unique provider event id), process idempotently, and never trust the browser redirect as proof of payment.
- On `paid`: create the pass (or queue it after the active pass), send the receipt, notify the learner.
- UI states: awaiting confirmation, success, failed with reason, already active (queued), gateway not configured.

### 6.4 Refunds and admin operations
- A superadmin refund is an admin action that revokes the pass and writes an audit entry.
- The refund policy and window are OPEN.
- No wallets, ledger, payouts, withdrawals, commission or per-item money are built or kept.

---

## 7. Content model rules
- Statuses: `draft → published → unpublished`. Unpublishing never removes access for people who already own it.
- Learner-generated Builds: `origin = ai_learner`, `visibility = private`, owner-only, not searchable, not part of the public catalogue.
- Slugs are unique, human-readable, and stable after publishing.
- Deleting content that has orders is a soft delete only.

## 8. AI rules

- Use the **Laravel AI SDK with a custom provider** (owner's choice). Check the installed version's docs (Boost `search-docs` if available) before writing code. Do not hardcode a model or vendor name in feature code; wrap calls in one interface (e.g. `App\Ai\AiGateway`) with task classes per use case.
- Run all generations as **queued jobs** with progress state the UI can poll (`ai_generations.status`: `queued|running|succeeded|failed`). Never block a request on the model.
- Use **structured output** and validate it against the Block schema before saving; reject and retry once on invalid output.
- Prompts live in version-controlled files (`resources/prompts/`), not inline strings.
- Quotas: per-user daily limits from `settings`; a failed generation does not consume quota. Add per-user rate limiting.
- Safety: moderate learner goals and publisher inputs; refuse harmful-cyber content that goes beyond defensive/educational scope; no medical/legal/financial advice.
- Grounding: the Showcase write-up may only use facts present in the learner's responses, step titles and links. No invented tools, results or metrics.
- Images: AI may add `image` blocks only for publisher/mentor content and only when the “Suggest images where they would help” option is on (default on). An AI image block is a placeholder: it carries `suggestion`, `alt` and optional `caption`, never a path, URL or binary data. The publisher uploads the real file. Learner Builds and job plans never receive image blocks, and the AI never uses `screenshot` checkpoints for learner content.
- Label AI output in the UI (`AI-generated` for learner Builds, `AI-assisted` for publisher drafts and write-ups). A human must publish; AI never publishes.
- Log `kind`, model id, token counts, latency and errors in `ai_generations`. Do not log secrets.

### 8.1 Build draft shape (validate against this)
```json
{
  "title": "string",
  "summary": "string",
  "level": "beginner|intermediate|advanced",
  "est_minutes": 60,
  "steps": [
    {
      "title": "string",
      "est_minutes": 8,
      "blocks": [
        {"type": "text", "data": {"markdown": "..."}},
        {"type": "code", "data": {"language": "php", "filename": "optional", "code": "..."}},
        {"type": "callout", "data": {"tone": "tip", "markdown": "..."}},
        {"type": "image", "data": {"suggestion": "A screenshot of the finished form", "alt": "The form with two fields", "caption": "Your form should look like this."}},
        {"type": "checkpoint", "data": {"kind": "screenshot", "prompt": "Upload a screenshot of your finished form", "required": true}}
      ]
    }
  ]
}
```
Every Step must end with at least one required `checkpoint`. An AI `image` block has an empty `path` and is a placeholder until the publisher uploads a file; a published image needs a real path and alt text. A `screenshot` checkpoint stores one image per checkpoint, visible only to its learner and the superadmin.

---

## 9. Data model (main tables; add `created_at/updated_at`, indexes and foreign keys)

- `users`: name, username (unique), username_changed_at, email, email_verified_at, welcome_email_sent_at, password nullable, password_set_at, password_setup_sent_at, `role`, country (ISO alpha-2, set in Settings; drives the avatar flag), `banned_at`, `banned_reason`, `banned_by`. `preferred_currency` remains as a legacy column but is not user-selectable.
- `profiles`: user_id, headline, bio, avatar_path, avatar_source (`google|upload`), terms_accepted_at, terms_version, links (json), notification_preferences (json), mentor_bio, theme (`light|dark|system`, default `system`).
- `social_accounts`: user_id, provider, provider_user_id, email; unique provider + provider_user_id and unique user_id + provider.
- `mentor_applications`: user_id, pitch, expertise, sample_links (json), status, reviewed_by, reviewed_at, note.
- `topics`: name, slug, parent_id.
- `builds`: owner_id, origin (`mentor|ai_learner`), title, slug, summary, level, topic_id, cover_path, access (`free|pass`), status (`draft|pending_review|published|declined|unpublished`), visibility, ai_assisted, published_at.
- Review fields on `builds`, `courses`, `playlists`, `paths`: `review_note`, `submitted_at`, `reviewed_at`, `reviewed_by`.
- `steps`: build_id, position, title, est_minutes, is_free_preview, blocks (json). Free-preview Steps are capped by `settings.free_previews_per_build`.
- `courses` / `course_items(course_id, build_id, position)`.
- `playlists` / `playlist_items(playlist_id, itemable_type, itemable_id, position, note)`.
- `paths` / `path_phases(path_id, position, title)` / `path_items(phase_id, itemable_type, itemable_id, position, why)`.
- `plans`: slug, name, duration_hours, is_active, is_highlighted, sort.
- `plan_prices`: plan_id, currency, amount_minor; unique per plan + currency. NGN seeded only.
- `orders`: user_id, plan_id, currency, amount_minor, status (`pending|paid|failed|expired|refunded`), gateway, gateway_reference (unique), paid_at.
- `passes`: user_id, plan_id, order_id nullable, source (`purchase|admin_grant|promo`), starts_at, ends_at, revoked_at.
- `learning_events`: user_id, build_id, step_id, mentor_id denormalized, type (`step_opened|step_completed|heartbeat`), seconds, occurred_at.
- `beth_conversations`: user_id, nullable build_id/step_id, title, build_title/step_title snapshots, last_message_at. Every conversation belongs to one learner and keeps the Build/Step where it started.
- `beth_messages`: beth_conversation_id, role (`user|assistant`), content, optional prompt (the exact context sent to the model), action, selection, optional ai_generation_id.
- `email_otps`: user_id, email, purpose (`email_verification|password_reset|password_setup`), code_hash, expires_at, consumed_at, attempts.
- `newsletter_subscribers`: email (unique), name, source, subscribed_at, unsubscribed_at, ip_address.
- `admin_emails`: user_id, subject, body_markdown, recipients (json), recipients_count, attachments (json: R2 path, name, mime, size), status (`queued|sent|failed`), error, sent_at.
- `payment_webhook_events`: provider_event_id (unique), payload (json), processed_at.
- `publisher_guide_acknowledgements`: user_id (unique), status (`agreed|declined`), version, acknowledged_at.
- `enrollments`: user_id, enrollable_type/id, last_step_id, started_at, completed_at.
- `step_progress`: user_id, step_id, status, responses (json keyed by block id), completed_at.
- `showcases`: user_id, build_id, slug, title, summary_final, summary_ai, skills (json), challenges, evidence_links (json), visibility, status, ai_generation_id, published_at (unique user+build).
- `ai_generations`: user_id, kind, input (json), output (json), status, model, tokens_in, tokens_out, error.
- `quiz_attempts`: user_id, answers (json), recommended_path_id.
- Community: `follows`, `activities`, `comments` (commentable, parent_id, is_question, is_answer, status), `spaces`, `threads`, `thread_posts`, `reports`.
- Platform: `settings` (key/value: platform_name, platform_logo_path, contact_email, public_theme_toggle, google_login_enabled, assistant_name, assistant_avatar_path, free_previews_per_build, Day/Week Pass reminder lead times, highlighted plan, ai quotas), `audit_logs` (admin actions), web-push subscriptions table from the package.

Learning events rules: heartbeat every 30 seconds ONLY while the Step page is visible and the user was active in the last 2 minutes; never store content, only ids and seconds; retention period is OPEN.

Mentor usage report (superadmin, CSV export): per mentor and date range: unique learners, active minutes, Steps completed, Builds completed, Q&A answers. No money is calculated in the app. Mentors see only their own counts.## 10. Routes (Livewire full-page components)

`/` landing · `/how-it-works` · `/pricing` · `/terms` · `/privacy` · `/contact` · `/goal` goal capture · `/plans/{plan}/select` pass interest · `POST /newsletter` learning-tips signup · `/start` quiz · `/explore` · `/paths/{slug}` · `/courses/{slug}` · `/playlists/{slug}` · `/builds/{slug}` · `/learn/{build}/{step?}` player · `/generate` · `/me` My learning · `/u/{username}` Portfolio · `/u/{username}/{showcase}` · `/community` · `/community/{space}` · `/community/{space}/{thread}` · `/notifications` · `/settings` (includes Sign-in methods) · `/auth/google/redirect` · `/auth/google/callback` · `/verify-email` · `/welcome/profile` · `/account/create-password` · `/account/billing` · `/checkout/{order}` · `/studio` · `/studio/builds/{build}/edit` · `/admin/plans` · `/admin/passes` · `/admin/subscribers` · `/admin/emails` · `/admin/mentor-usage` · `/admin/revenue` · `/admin/...` (applications, content, reports, settings, users, AI usage). There is no `/studio/wallet` and no earnings or withdrawal route.

## 11. Code conventions
- Follow `AGENTS.md` (Laravel Boost). Check `composer.json`/`package.json` for the actual Laravel, Livewire and Tailwind versions before writing code.
- Thin Livewire components; business logic in **Action** classes (`app/Actions/...`) and services; pass, order and access logic in dedicated, heavily tested classes. Value objects/enums for `Currency`, `Money`, `Role`, statuses.
- Policies for every model; Form validation via Livewire form objects or Form Requests; no logic in Blade.
- Wrap multi-table writes (orders and passes) in DB transactions with row locks where needed.
- Queues for AI, push, receipts, webhook processing.
- Use the repo's test framework (see `phpunit.xml`). **Feature tests are mandatory** for: webhook idempotency, pass activation/expiry/queueing, access gates, plan and price admin CRUD, and AI output validation.
- Run the formatter and tests before reporting a task done. Do not add packages unless needed; explain why when you do.
- Seeds and examples use realistic local content (names like Tobi, Amaka, Chidi, Zainab; ₦ prices). No lorem ipsum.

## 12. Security and privacy
- Markdown: render with raw HTML stripped and unsafe links disabled. Embeds only from the allowlist, using privacy-friendly domains where available.
- Uploads: validate type and size, randomize names, private disk with signed URLs for private files.
- Rate-limit AI, comments, auth, push subscription and webhook endpoints.
- Google OAuth: scopes `openid email profile` only; never store access or refresh tokens; trust the Google email only when verified; never log OAuth codes, tokens or full payloads.
- Password setup and reset use 6-digit email codes, single-use and expiring; avatars are downloaded only from allowlisted `googleusercontent.com` hosts and served from our storage.
- Authorization on every read of Step content (free access or active pass), not only on the page.
- Never log card, bank or crypto data, tokens or full payloads containing secrets.
- Admin actions (approve/decline content, ban an account, unpublish, plan/price changes, grant/revoke/refund passes) write `audit_logs` and confirm in the UI.
- Show only minimal personal data on public pages (username, name, headline, Showcases).

## 13. Build order (milestones)
0. **Theming foundation (before milestone 1 features):** light/dark/system semantic tokens, anti-flash head, theme switcher in Settings > Appearance and the avatar menu, persisted `profiles.theme`. **Done.**
1. **Foundation:** auth, Google sign-in + optional password setup, roles, policies, profile completion, mentor application + admin approval, `settings` (including platform name/logo), audit log, real landing, About, Contact, Terms and Privacy pages.
2. **Content core:** topics, block schema, Studio block builder, Builds/Steps, Courses, preview.
3. **Learning loop:** Build player, progress, autosaved Checkpoints, enrollments, Q&A comments, `learning_events` heartbeats and completion events.
4. **Discovery:** onboarding quiz, Paths, Playlists, Explore.
5. **Passes and payments:** `plans`/`plan_prices`, pricing page, Bachs.io one-off checkout, webhooks, pass activation and queueing, access gate, billing page, reminders, admin plan/pass management, revenue view. The mentor usage report follows this milestone.
6. **Proof of work:** Showcase editor, visibility picker, Portfolio and public Showcase pages.
7. **AI:** gateway, learner Build generation, Showcase write-up, publisher assist.
8. **Community + push:** follows, feed, spaces, reports/moderation, Web Push, PWA install. **Done.**
9. **SEO pass:** per-page titles/descriptions, canonicals, OG/Twitter tags, `sitemap.xml`, `robots.txt`, schema.org `Course` data and Showcase indexing rules. **Done.**
Each milestone is done when it works at 390px and desktop, has empty/loading/error states, has the tests listed in section 11, and this file is updated if a decision changed.

## 14. Working agreement for the agent
- Plan first for tasks that touch money, auth, or the data model; show the plan, then implement.
- Prefer small, reviewable changes. Never rewrite unrelated files.
- Do not invent product decisions. Ask, then log the answer below.
- For any UI, load the `praxcamp-ui` skill first.
- Do not edit the Laravel Boost managed block in `AGENTS.md`. Durable decisions and traps are recorded with Boost's `record-rule` tool (into `.ai/rules`), not by hand-editing rule files.

## 15. Decisions log and OPEN items

| # | Item | Status |
|---|---|---|
| 1 | Publishing: approved mentors only; publish freely after approval | Decided |
| 2 | Access sold only as time-boxed passes (no per-item purchases, no renewals) | Decided (2026-12-11) |
| 3 | Currencies NGN and USD in schema; NGN only at launch | Decided (2026-12-11) |
| 4 | Proof of work = self-reported + AI write-up; visibility chosen per Showcase | Decided |
| 5 | Wallet with withdrawal requests | Removed; never built |
| 6 | Flat commission percentage | Removed; never built |
| 7 | Hold period before earnings are withdrawable | Removed; never built |
| 8 | Refund policy and window | OPEN |
| 9 | Bachs.io: USD support, payouts, split support, sandbox | Confirmed in docs: sandbox, NGN+USD, payouts, splits via transfers/platform fees/connected accounts. Signature algorithm still OPEN (#16) |
| 10 | Mentor identity/tax and written agreements | OPEN (no in-app wallet or payout) |
| 11 | Later additions to a purchased container: included or not | OPEN (default: included, same owner) |
| 12 | Certificates / export of Showcases to PDF | OPEN (phase 2) |
| 13 | Asset storage: all uploads and project assets (covers, logos, assistant avatar) live on Cloudflare R2; Google profile avatars are copied to the public disk at `avatars/{user_id}.webp` | Decided (2026-12-11) |
| 14 | Platform name and logo come from admin settings; never hardcoded | Decided (2026-12-04) |
| 15 | Milestone 1 includes real landing, About and Contact pages | Decided (2026-12-04) |
| 16 | Bachs.io webhook signature algorithm | Provisional: **HMAC-SHA256 of the raw body**, isolated in one verifier; revisit if Bachs confirms a different algorithm (2026-12-05) |
| 17 | Contact destination/support email | Decided: `hello@praxcamp.com` on the `praxcamp.com` domain (2026-12-19) |
| 18 | Username format, reserved names, email verification policy | Decided: public username is lowercase `a-z0-9_`, 3–20 chars, reserved names blocked, generated from email with suffix retry, and changeable once in Settings (2026-12-11) |
| 19 | AI provider and model choice | Decided: config-driven `AI_PROVIDER` / `AI_MODEL`; feature code never hardcodes a vendor or model (2026-12-08) |
| 20 | Default daily AI quotas | Decided: 3 learner Build generations and 10 publisher assists per day; editable in Platform settings (2026-12-08) |
| 21 | AI job-description planner | Decided: paste a job description and generate a private Build, Playlist or phased Path of Builds; never published automatically (2026-12-08) |
| 22 | Typography | Decided: Space Grotesk for UI and headings, JetBrains Mono for code (2026-12-08) |
| 23 | Learning companion identity | Decided: default name Beth; name and avatar (PNG/JPG/WebP/GIF) editable by the superadmin; bundled default avatar (2026-12-08) |
| 24 | Beth context | Decided: she may use the learner's current Build/Step, progress, Paths, recent Builds, Portfolio and owned content, but never private account or payment data (2026-12-08) |
| 25 | Publisher guide | Decided: first-time publishers see a Studio guide prompt with agree/decline stored per user; the guide can be reopened and the response changed anytime; declining does not block Studio (2026-12-08) |
| 26 | Community moderation | Decided: reports are reviewed by the superadmin; hide sets the content status to `hidden` and dismiss leaves it published; both write an audit log entry (2026-12-09) |
| 27 | Community rate limit | Decided: 5 comments/replies per minute per user across Step and Showcase Q&A (2026-12-09) |
| 28 | Push permission timing | Decided: pre-prompt card appears after the first completed Step or first comment/reply; the browser permission prompt only opens on Enable; dismissal is remembered locally (2026-12-09) |
| 29 | Push event preferences | Decided: all eight event types default on; users can toggle each under Settings > Notifications; stored in `profiles.notification_preferences` (2026-12-09) |
| 30 | PWA and VAPID | Decided: custom `public/sw.js` and `manifest.webmanifest`; VAPID keys are environment values, not database settings; push is optional and the app works without installation (2026-12-09) |
| 31 | Product name and starter Path | Decided: renamed from Praxmind to **Praxcamp**; tagline **"Learn tech from zero."**; supporting line **"Small steps, real projects, a portfolio you can share."**; starter Path is **Zero Path**, first recommendation for learners who have never coded (2026-12-09) |
| 32 | UI font | Decided: **Bricolage Grotesque**, self-hosted (opsz build); code font JetBrains Mono. Supersedes the 2026-12-08 typography row (2026-12-09) |
| 33 | Monetization | Decided: two time-boxed passes only. Day Pass ₦2,000 / 24h; Week Pass ₦12,000 / 7 days. No renewals. Prices and durations are editable data, seeded NGN only. A new pass queues after the active pass. Free content and free-preview Steps remain; learners' own Showcases, Portfolio and saved responses are never locked (2026-12-11) |
| 34 | Content review and generator roles | Decided: learner /generate is job-description only; mentor own-goal AI stays in Studio Create Build. All publisher/mentor content, including AI-generated drafts, requires superadmin approval before public. Review supports approve, decline with a note, and account ban. Existing published content stays public until republished. Passwords use an eye toggle on all password fields (2026-12-10) |
| 35 | Country, flags and currency | Decided: registration asks for no country or currency. Country is set in Settings with a self-hosted SVG flag selector and is shown as a small flag on every avatar. Currency selection is removed from users; launch checkout uses NGN only, and Bachs displays enabled payment methods (2026-12-11) |
| 36 | Mentor compensation | Decided: mentors are paid by the owner outside the app. Never build mentor prices, commission, wallets, ledger, withdrawals, payout accounts, per-item orders or earnings screens. Build a superadmin mentor usage report and CSV export instead (2026-12-11) |
| 37 | USD pricing | OPEN (recommended: add when international demand is proven; schema stays multi-currency) |
| 38 | Refund policy and window | OPEN (recommended default: no refunds after the pass starts; admin may refund and revoke before use) |
| 39 | Mentor free access | OPEN (recommended: mentors get free access while their content is published) |
| 40 | Pass stacking and upgrade proration | OPEN (recommended: queue the next pass; no proration at launch) |
| 41 | Auto-renew later | OPEN (needs Bachs.io recurring support; not launch scope) |
| 42 | Week Pass price test | OPEN (recommended: test a lower Week Pass price after launch, tracked from seeded data) |
| 43 | learning_events retention | OPEN (recommended: aggregate after 24 months, delete raw events after 36 months) |
| 44 | Written mentor agreements | OPEN (recommended: publish a simple agreement covering content rights, review and external payment) |
| 45 | Google sign-in | Decided: `laravel/socialite`, scopes `openid email profile` only, no stored Google tokens, session state (never `stateless()`), trust Google email only when verified, copy avatar to our storage (2026-12-11) |
| 46 | Password setup link | Superseded by #55: optional password setup now uses a single-use 6-digit email code (2026-12-18) |
| 47 | Google account linking | Decided: link only when the Google email is verified; wipe an unverified local password and mark it verified; refuse unverified Google email; security-log the unverified takeover recovery (2026-12-11) |
| 48 | Google sign-in availability | Decided: superadmin toggle in Admin > Settings; off by default; when off buttons stay visible and show a toast to use email registration/login (2026-12-14) |
| 49 | Colour palette | Decided: warm stone neutrals, one red working colour (`brand-500/600/700`, `brand-fg`), green for progress and Free, amber for AI/caution, danger for errors, and inverted ink for money actions. No cool blue or violet brand hues; `brand-500` is never body text (2026-12-14) |
| 50 | Public marketing pages | Decided: server-rendered Blade on a shared public layout; goal capture is session-only before sign-up; quiz stores the stated goal; social proof renders only from real records; legal pages use reviewed-text placeholders; no competitor copy or visuals (2026-12-15) |
| 51 | Public help story | Decided: public pages promote Beth, the learning companion, not mentor recruitment. `/become-a-mentor` redirects home; the team and superadmin publish content, while mentor applications stay behind sign-in (2026-12-17) |
| 52 | Public theme toggle | Decided: the public navbar has a quick light/dark toggle. Xmas tree is the default, with twinkling lights on tap; the superadmin can switch to a two-cord electric lamp or a sun/moon celestial toggle in Admin > Settings. The footer keeps Light / Dark / System (2026-12-17) |
| 53 | Lesson images and screenshot checkpoints | Decided: images live at Step level and open in an accessible tap-to-enlarge dialog. AI may suggest upload placeholders (`suggestion`, `alt`, `caption`) for publisher content only and never supplies a path or URL. A screenshot checkpoint takes one learner screenshot, required before completion, visible only to that learner and the superadmin. Every asset/image upload is capped at 30 MB (2026-12-17) |
| 54 | Beth saved conversations | Decided: every Beth exchange is saved in an owner-only conversation titled automatically from the first message. The companion panel lists past conversations, can start a new chat, and can reopen and continue any saved chat. Continuing sends the earlier messages as model context and keeps the original Build/Step context. History is owner-only (2026-12-18) |
| 55 | Email OTP and verification | Decided: keep Google and email/password login. Replace password setup, email verification and password reset links with hashed 6-digit codes (10-minute expiry, 5 attempts, 60-second resend). Email/password registration is unverified until the code is accepted; the authenticated app, Studio and Admin require a verified email. New verified accounts get one branded welcome email that introduces Beth and links to Explore. After login and verification, land on Explore, not My learning (2026-12-18) |
| 56 | Learning tips and admin email | Decided: the public footer captures learning-tips subscribers, and the superadmin can see, search and export them. Admin has a Gmail-style Markdown composer with live preview, user/mentor/subscriber selection (including select/deselect all), images or video attachments, queued branded sending and a recent-send log (2026-12-18) |
| 57 | Branded email theme and global Beth | Decided: transactional and admin email use one modern, table-based branded layout with the platform logo and palette. The Beth bubble appears for verified signed-in learners on app and public pages, and works without a Build/Step on general pages (2026-12-18) |
| 58 | Brand tagline | Decided: tagline changed from **"Learn tech from zero."** to **"Start from zero. Learn by building"** so marketing leads with real projects, baby steps and portfolio evidence; hero, footer, email, SEO and docs updated (2026-12-20) |
