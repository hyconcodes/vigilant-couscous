# Praxcamp: Product Spec for the Coding Agent

Domain: praxcamp.app. Owner: Hycon (Brimbytes). This file is the source of truth for **what** to build. The UI skill `praxcamp-ui` covers **how it looks**. `AGENTS.md` (Laravel Boost) covers Laravel/Livewire coding conventions.

How to use this file: read sections 1-4 before any task; read the section for the feature you are touching; when this file and your assumptions disagree, this file wins. If something is missing or marked **OPEN**, ask the owner instead of guessing, then record the answer in section 15.

---

## 1. What Praxcamp is

**Learn tech from zero.** Small steps, real projects, a portfolio you can share. Praxcamp is a web app where **anyone can learn any technology topic from absolute zero, in baby steps**, by building real things. Topics span web dev, app dev, data, marketing, cybersecurity, software, hardware and AI. It is **not** an AI-only product.

Approved **mentors** and the **superadmin** publish Builds, Courses, Playlists and Paths. Each is **free** or **paid** (one-time purchase). Learners finish Builds, document their work, and publish **Showcases** to a **Portfolio**. The Portfolio and proof of work are the core product.

Originality rule: Praxcamp is inspired by project-based learning platforms but must not reuse any competitor's name, terms, copy, visuals, or project content. Never mention other platforms anywhere in the UI, code comments, seeds or docs. Use only the vocabulary in section 3. The name is a camp for learning, not a theme: do not add camp metaphors (campfire, summit, tents).

## 2. Principles

1. **Baby steps.** A Step takes about 5-10 minutes and ends with something the learner did or wrote.
2. **Mobile first, low bandwidth.** Many users are on mid-range Android phones and mobile data in Nigeria. Small payloads, lazy images, skeleton loaders, no heavy animation, no video hosting (embeds only).
3. **Honest proof.** Proof of work is self-reported. The UI must say **learner-documented**, never "verified".
4. **Money must be exact.** Integers in minor units, ledgers, idempotent webhooks, server-side price checks.
5. **Server decides access.** Never send paid step content to a user without an entitlement.
6. **One obvious action per screen.**

## 3. Glossary (use these words in code, UI and copy)

| Term | Meaning |
|---|---|
| **Build** | Atomic unit of learning: a hands-on project made of ordered Steps |
| **Step** | One small task inside a Build, made of Blocks |
| **Block** | Content unit in a Step: `text`, `image`, `video`, `code`, `callout`, `checkpoint` |
| **Checkpoint** | A block where the learner records what they did (reflection, short answer, link, "I did this" check) |
| **Course** | A mentor's ordered set of Builds with an intro; sellable |
| **Playlist** | A curated, ordered list of Builds/Courses; sellable under the ownership rule in 6.2 |
| **Path** | A goal-level roadmap ("Become a web developer") made of phases containing Courses/Builds/Playlists |
| **Zero Path** | The starter Path for absolute beginners; the first recommendation for learners who say they have never coded |
| **Showcase** | A learner's documented, finished Build page |
| **Portfolio** | All of a learner's Showcases at `/u/{username}` |
| **Mentor** | Approved publisher. **Superadmin** = platform owner, can also publish |
| **Studio** | The mentor/superadmin workspace |
| **Entitlement** | The right of a user to access a sellable item |

**Banned in UI copy and code names:** "Learnlist", "Proof" (as a product name), "Secret Mission", any competitor brand. Say "Path", "Playlist", "Showcase", "Checkpoint".

## 4. Roles and permissions

| Capability | Learner | Mentor | Superadmin |
|---|---|---|---|
| Browse, enroll in free items, buy paid items | yes | yes | yes |
| Generate a private Build with AI | yes (quota) | yes | yes |
| Create Showcase, follow, comment, post in spaces | yes | yes | yes |
| Apply to become a mentor | yes | n/a | n/a |
| Create/publish Builds, Courses, Playlists, Paths; set price; use AI assist | no | yes (own) | yes (any) |
| See earnings, wallet, request withdrawal | no | yes | yes |
| Approve mentors, unpublish content, handle reports, approve withdrawals, set commission | no | no | yes |

A mentor is a learner with extra rights; one account, role `learner|mentor|superadmin`. Enforce with Laravel **Policies**, never with Blade `@if` alone.

---

## 5. Features by pillar

### 5.1 Project-based learning
- **Build player** shows one Step at a time with progress, previous/next, a step list, and a "Mark step done" action.
- A Step is complete when every required Checkpoint has a response. Save responses automatically (debounced) so nothing is lost on a dropped connection.
- Block rules: `text` is Markdown (sanitized, section 12); `image` has alt text and a caption; `video` is an embed from an allowlist (YouTube, Vimeo) with a link fallback; `code` has language, copy button and optional filename; `callout` has tone `tip|note|warning`; `checkpoint` types: `reflect` (text), `short_answer`, `link`, `confirm` (checkbox), optional screenshot upload.
- Paid items may expose **free preview steps** (`is_free_preview`).
- Lesson **Q&A**: every Step has a comments thread; learners mark a comment as a question; mentors and the asker can mark an answer.
- Resume: "Continue" always returns to the last unfinished Step.

### 5.2 Paths, Courses, Playlists
- **Onboarding quiz** (5-7 short questions: goal, current level, topics of interest, weekly time, device/tools): recommends 1 main Path and 2 alternatives. Skippable; retakeable from settings. A learner who answers **never coded** gets the **Zero Path** first, labelled **Start here**.
- A Path has phases; each phase lists items with a short "why this next" line. Progress rolls up from Builds to Courses to Paths.
- A Playlist is ordered, has a cover and description, and may be created by any approved mentor or the superadmin.
- Discovery: Explore is content-first. Search, topic/level chips, a featured hero (published Zero Path, else newest free Build) and topic sections show before any advanced filter. Type, price, duration, mentor and sort live in a Filters sheet.

### 5.3 AI generation (both learners and publishers)
See section 8 for rules. Summary:
- **Learner:** goal + topic + level + time available → a **private** Build draft (never listed, never sold).
- **Publisher:** topic → outline; outline → Step blocks; rewrite/simplify a block. Output always lands as an editable draft flagged `ai_assisted`; the publisher must review before publishing.
- **Showcase write-up:** drafted from the learner's own Checkpoint responses.
- **Job-description planner:** paste a job description (treated as untrusted input) and generate a private Build, Playlist or phased Path of Builds that produces relevant evidence. Never publish automatically.
- **Learning companion (`Beth`):** on learning pages, highlight text or code and ask "Explain this", "Break this down" or "Give me step by step". Beth streams an answer grounded in the current Build, Step, completed and remaining Steps, Paths, recent Builds, Portfolio and owned content. Her name and avatar are admin-editable (PNG/JPG/WebP/GIF) with a bundled default avatar.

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
- **Block builder:** drag to reorder blocks and steps, add-block menu, autosave drafts, preview as learner, publish checklist (title, summary, level, topic, at least 1 Step, price valid).
- **Pricing:** free ($0) or paid with NGN and/or USD prices (section 6).
- **Publisher guide:** first-time publishers get a Studio prompt to read a guide covering the platform overview, Build/Step/Course/Playlist/Path definitions, how to write a Course, quality rules, publishing/access, and how Beth assists. They can agree or decline (recorded with version/timestamp), change the answer, and reopen the guide from Studio anytime. Declining never blocks Studio.
- Dashboard: sales, learners, earnings per currency, Q&A inbox.

### 5.7 Notifications (Web Push) and PWA
- Uses `laravel-notification-channels/webpush` with VAPID keys in env (`VAPID_SUBJECT`, `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`) and `/sw.js` as the service worker. Notifications are queued.
- Events: reply to your comment, answer to your question, new follower, sale made (mentor), purchase receipt, withdrawal status change, mentor application result, Showcase published (only for publicly listed Showcases).
- Ask permission only **after a meaningful action** (first completed Step, first comment or first reply) through a pre-prompt card; the browser prompt opens only when the user taps Enable. Dismissing the card is remembered in `localStorage`.
- On iPhone, push works only for an installed (Add to Home Screen) web app, so Settings shows install instructions and an Install app action when the browser offers `beforeinstallprompt`.
- Payloads are minimal and generic; no payment amounts, names of buyers, or private content in the push text. Users can toggle each event type under Settings > Notifications; preferences live in `profiles.notification_preferences` and default to on.
- PWA shell: `/manifest.webmanifest` (standalone, shortcuts for Explore, Community, My learning), 192/512 PNG icons plus a maskable SVG, theme colours and an app install prompt. The app remains fully usable without installing.
- **Appearance:** light, dark or system (default system). The choice is per user (`profiles.theme`) and syncs across devices; guests persist locally in the browser. All UI uses semantic tokens from the `praxcamp-ui` skill; no raw colours or per-component `dark:` overrides.

### 5.8 SEO requirements (implemented 2026-12-09)
- Every public page has a unique `<title>` and meta description. Pattern: `<Page>: Praxcamp`; home is `Praxcamp: Learn Tech from Zero`.
- Home meta description: "Praxcamp is where beginners learn tech from zero: web, apps, data, marketing, cybersecurity and AI. Build real projects, follow mentors, share your portfolio."
- Canonical URLs on every public page, generated from `APP_URL`; never hardcode a domain.
- `sitemap.xml` and `robots.txt` are served by controllers. The sitemap lists public static pages, active spaces and threads, published public Builds, published Courses/Playlists/Paths, portfolios with public Showcases and public Showcases. `robots.txt` disallows private application paths and points at the sitemap.
- Open Graph and Twitter tags on every page, with a default icon image and cover images where available.
- Schema.org `Course` JSON-LD on Course and Build pages, including price offers for paid items. Public Showcases use `CreativeWork` JSON-LD.
- Public Showcases are indexable only when visibility is `public`; unlisted and private Showcases are `noindex`.
- Draft content viewed by its owner is `noindex`. Private pages (`/learn`, `/me`, `/settings`, `/studio`, `/admin`, `/checkout`, `/generate`, auth pages) default to `noindex, nofollow`.

---

## 6. Money

### 6.1 Rules
- Store all amounts as **integer minor units** (kobo, cents) with an explicit currency (`NGN`, `USD`). Never floats.
- Display `₦12,500` and `$15.00`; never mix currencies in one number. Learner chooses a preferred currency; show that price first when both exist.
- Each paid item has one `prices` row per currency it supports. Free = no price required (`access = free`).
- **Commission:** flat percentage in basis points from `settings.commission_bps`, fixed at **15% (1500 bps)** as of 2026-12-05. Snapshot `commission_bps`, `commission_minor` and `publisher_earning_minor` on every `order_item`; later changes never alter old sales.
- Payments through **Bachs.io**. The API reference is at `docs/integrations/bachs-io/bachs_api_reference.md` (confirmed). **Do not invent endpoints or fields**; read those docs, and ask if USD, payouts or splits are not covered. The reference confirms sandbox, NGN+USD, payouts, and split support through transfers/platform fees/connected accounts.
- Webhooks: verify signature, store every event (`payment_webhook_events`, unique provider event id), process **idempotently**, never trust the browser redirect as proof of payment. Re-verify with the gateway before granting access if the docs allow. The reference documents the `X-Bachs-Signature` header and per-endpoint signing secret but **not the signature algorithm**; confirm it before implementing verification.
- Server computes price and total; the client sends only item ids and currency.

### 6.2 Selling and bundling rule (avoids split payments)
A paid container (Course, Playlist, Path) grants entitlement only to items **owned by the same publisher**. Another publisher's paid item stays separately priced and is shown with its own price badge inside the container. Free items from anyone may be listed.
Buying a container creates entitlements for the container and its included same-owner items **as they exist at purchase time** (OPEN: whether later additions are included; default: yes for the same Course/Playlist).

### 6.3 Order flow
`pending` → (webhook) `paid` | `failed` | `expired`; later `refunded`. On `paid`: create entitlements, write wallet ledger credits for the publisher (status `pending` until the hold ends), send receipt, notify mentor.
UI states to design for: awaiting confirmation (webhook delay), success, failed with reason, already owned, price changed since page load.

### 6.4 Wallet and withdrawals
- One wallet per user **per currency**. Truth is `wallet_ledger_entries`; balances are sums (cached only if needed).
- Entry types: `sale_credit` (pending), `release` (pending → available after `settings.hold_days`), `withdrawal_debit`, `refund_debit`, `adjustment` (admin, with reason).
- Mentor requests a withdrawal ≤ available balance and ≥ `settings.min_withdrawal` for that currency; status `pending → approved → paid | rejected`. Superadmin approves; if Bachs.io supports payouts, the agent proposes automation after the manual flow works.
- Bank details live in `payout_accounts`, `encrypted` casts, never logged or shown in full (mask to last 4).
- **OPEN:** refund policy and window; mentor identity/KYC; tax handling; whether holding funds needs regulatory review. Do not assume; ask the owner.

---

## 7. Content model rules
- Statuses: `draft → published → unpublished`. Unpublishing never removes access for people who already own it.
- Learner-generated Builds: `origin = ai_learner`, `visibility = private`, owner-only, not searchable, not sellable.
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
        {"type": "checkpoint", "data": {"kind": "reflect", "prompt": "What happened when you ran it?", "required": true}}
      ]
    }
  ]
}
```
Every Step must end with at least one required `checkpoint`.

---

## 9. Data model (main tables; add `created_at/updated_at`, indexes and foreign keys)

- `users`: name, username (unique), email, password, `role`, `preferred_currency`, country.
- `profiles`: user_id, headline, bio, avatar_path, links (json), notification_preferences (json), mentor_bio, theme (`light|dark|system`, default `system`).
- `mentor_applications`: user_id, pitch, expertise, sample_links (json), status, reviewed_by, reviewed_at, note.
- `topics`: name, slug, parent_id.
- `builds`: owner_id, origin (`mentor|ai_learner`), title, slug, summary, level, topic_id, cover_path, access (`free|paid`), status, visibility, ai_assisted, published_at.
- `steps`: build_id, position, title, est_minutes, is_free_preview, blocks (json).
- `courses` / `course_items(course_id, build_id, position)`.
- `playlists` / `playlist_items(playlist_id, itemable_type, itemable_id, position, note)`.
- `paths` / `path_phases(path_id, position, title)` / `path_items(phase_id, itemable_type, itemable_id, position, why)`.
- `prices`: sellable_type, sellable_id, currency, amount_minor (unique per sellable+currency).
- `orders`: user_id, currency, total_minor, status, gateway, gateway_reference (unique), paid_at.
- `order_items`: order_id, sellable_type/id, publisher_id, unit_price_minor, commission_bps, commission_minor, publisher_earning_minor.
- `payment_webhook_events`: provider_event_id (unique), payload (json), processed_at.
- `entitlements`: user_id, sellable_type/id, source (`purchase|free_claim|admin_grant`), order_id, granted_at, revoked_at.
- `wallets`: user_id, currency (unique pair). `wallet_ledger_entries`: wallet_id, type, amount_minor (signed), status, available_at, order_item_id, withdrawal_request_id, reference.
- `withdrawal_requests`: user_id, currency, amount_minor, status, reviewed_by, payout_reference. `payout_accounts`: user_id, bank_code, account_number (encrypted), account_name.
- `publisher_guide_acknowledgements`: user_id (unique), status (`agreed|declined`), version, acknowledged_at.
- `enrollments`: user_id, enrollable_type/id, last_step_id, started_at, completed_at.
- `step_progress`: user_id, step_id, status, responses (json keyed by block id), completed_at.
- `showcases`: user_id, build_id, slug, title, summary_final, summary_ai, skills (json), challenges, evidence_links (json), visibility, status, ai_generation_id, published_at (unique user+build).
- `ai_generations`: user_id, kind, input (json), output (json), status, model, tokens_in, tokens_out, error.
- `quiz_attempts`: user_id, answers (json), recommended_path_id.
- Community: `follows`, `activities`, `comments` (commentable, parent_id, is_question, is_answer, status), `spaces`, `threads`, `thread_posts`, `reports`.
- Platform: `settings` (key/value: platform_name, platform_logo_path, contact_email, assistant_name, assistant_avatar_path, commission_bps, hold_days, min_withdrawal_ngn/usd, ai quotas), `audit_logs` (admin actions), web-push subscriptions table from the package.

## 10. Routes (Livewire full-page components)

`/` landing · `/start` quiz · `/explore` · `/paths/{slug}` · `/courses/{slug}` · `/playlists/{slug}` · `/builds/{slug}` · `/learn/{build}/{step?}` player · `/generate` · `/me` My learning · `/u/{username}` Portfolio · `/u/{username}/{showcase}` · `/community` · `/community/{space}` · `/community/{space}/{thread}` · `/notifications` · `/settings` · `/checkout/{order}` · `/studio` · `/studio/builds/{build}/edit` · `/studio/wallet` · `/admin/...` (applications, content, reports, withdrawals, settings, users, AI usage).

## 11. Code conventions
- Follow `AGENTS.md` (Laravel Boost). Check `composer.json`/`package.json` for the actual Laravel, Livewire and Tailwind versions before writing code.
- Thin Livewire components; business logic in **Action** classes (`app/Actions/...`) and services; money and ledger logic in dedicated, heavily tested classes. Value objects/enums for `Currency`, `Money`, `Role`, statuses.
- Policies for every model; Form validation via Livewire form objects or Form Requests; no logic in Blade.
- Wrap multi-table writes (orders, ledger, entitlements) in DB transactions with row locks where needed.
- Queues for AI, push, receipts, webhook processing. Scheduled job for releasing wallet holds.
- Use the repo's test framework (see `phpunit.xml`). **Feature tests are mandatory** for: webhook idempotency, entitlement checks, commission math, wallet ledger, withdrawal limits, policy gates, and AI output validation.
- Run the formatter and tests before reporting a task done. Do not add packages unless needed; explain why when you do.
- Seeds and examples use realistic local content (names like Tobi, Amaka, Chidi, Zainab; ₦ prices). No lorem ipsum.

## 12. Security and privacy
- Markdown: render with raw HTML stripped and unsafe links disabled. Embeds only from the allowlist, using privacy-friendly domains where available.
- Uploads: validate type and size, randomize names, private disk with signed URLs for private files.
- Rate-limit AI, comments, auth, push subscription and webhook endpoints.
- Authorization on every read of step content (entitlement check), not only on the page.
- Encrypt bank details; never log card/bank data, tokens or full payloads containing secrets.
- Admin actions (unpublish, ban, adjust wallet, approve withdrawal) write `audit_logs` and confirm in the UI.
- Show only minimal personal data on public pages (username, name, headline, Showcases).

## 13. Build order (milestones)
0. **Theming foundation (before milestone 1 features):** light/dark/system semantic tokens, anti-flash head, theme switcher in Settings > Appearance and the avatar menu, persisted `profiles.theme`. **Done.**
1. **Foundation:** auth, roles, policies, profile, mentor application + admin approval, `settings` (including platform name/logo), audit log, real landing, About and Contact pages.
2. **Content core:** topics, block schema, Studio block builder, Builds/Steps, Courses, preview.
3. **Learning loop:** Build player, progress, autosaved Checkpoints, enrollments, Q&A comments.
4. **Discovery:** onboarding quiz, Paths, Playlists, Explore.
5. **Money:** prices, orders, Bachs.io checkout + webhooks, entitlements, wallet ledger, withdrawals, admin review.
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
| 2 | One-time purchases only (no subscriptions) | Decided |
| 3 | Currencies NGN and USD | Decided |
| 4 | Proof of work = self-reported + AI write-up; visibility chosen per Showcase | Decided |
| 5 | Wallet with withdrawal requests | Decided |
| 6 | Flat commission percentage | Decided; **15% (1500 bps)** as of 2026-12-05 |
| 7 | Hold period before earnings are withdrawable | Decided: **0 days** as of 2026-12-05 |
| 8 | Refund policy and window | OPEN |
| 9 | Bachs.io: USD support, payouts, split support, sandbox | Confirmed in docs: sandbox, NGN+USD, payouts, splits via transfers/platform fees/connected accounts. Signature algorithm still OPEN (#16) |
| 10 | Mentor KYC / identity checks, tax, regulatory review of wallets | OPEN |
| 11 | Later additions to a purchased container: included or not | OPEN (default: included, same owner) |
| 12 | Certificates / export of Showcases to PDF | OPEN (phase 2) |
| 13 | Asset storage: all uploads and project assets (avatars, covers, logos) live on Cloudflare R2 | Decided (2026-12-04) |
| 14 | Platform name and logo come from admin settings; never hardcoded | Decided (2026-12-04) |
| 15 | Milestone 1 includes real landing, About and Contact pages | Decided (2026-12-04) |
| 16 | Bachs.io webhook signature algorithm | Provisional: **HMAC-SHA256 of the raw body**, isolated in one verifier; revisit if Bachs confirms a different algorithm (2026-12-05) |
| 17 | Contact destination/support email | OPEN (provisional default `hello@praxcamp.app`) |
| 18 | Username format, reserved names, email verification policy | OPEN (provisional defaults applied for milestone 1) |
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
