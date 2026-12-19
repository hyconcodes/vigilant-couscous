# Component catalog

Blade components live in `resources/views/components/`. Snippets are **reference recipes**: adapt names to the real classes, Livewire components and DTOs, and keep class lists on tokens. Add every new component here when you create it.

## Contents

1. Primitives: button, icon button, chip, access badge, label badges, money, progress, time-ago
2. Navigation: bottom tabs, sidebar and rail, top bar, Studio/Admin shells
3. Cards: course, build, path, playlist, showcase
4. Learning: step rail, block renderer, code, checkpoint, video embed, step action bar
5. Overlays: sheet, toast, confirm
6. Forms: visibility picker, quiz option, field, Google button
7. Passes: access badge, plan card, pass status, pass timer, paywall, order summary, billing
8. Community: comment, thread row, activity row
9. States: skeleton, empty, offline banner, save status
10. Theming: theme switcher, illustrations, charts, code panel

---

## 1. Primitives

```blade
{{-- x-ui.button: variants primary|secondary|commit|danger|ghost --}}
@props(['variant' => 'primary', 'type' => 'button'])
<button type="{{ $type }}" {{ $attributes->class([
  'btn' => $variant === 'primary',
  'btn btn-secondary' => $variant === 'secondary',
  'btn btn-commit' => $variant === 'commit',   {{-- money actions: inverted ink button for Get Day Pass, Get Week Pass, Pay --}}
  'btn btn-danger' => $variant === 'danger',
  'btn btn-ghost' => $variant === 'ghost',
]) }} wire:loading.attr="disabled" wire:loading.class="opacity-60">
  {{ $slot }}
</button>
```

- **Icon button:** `.icon-btn` (44px mobile, 40px desktop with 44px hit area), icon 20px stroke 1.75, `aria-label` required.
- **Chip:** `.chip`, selected adds `chip-on` and `aria-pressed="true"`.
- **Money** (the only way to print an amount):

```blade
{{-- x-money: integer minor units + currency. NGN => ₦12,500  USD => $15.00 --}}
@props(['amountMinor', 'currency'])
<span {{ $attributes->class('tabular-nums') }}>{{ \App\Support\MoneyFormatter::format($amountMinor, $currency) }}</span>
```
Create `MoneyFormatter` if missing: no floats, whole naira without decimals when the amount is whole, dollars always two decimals.

- **Google button** (`x-ui.google-button`): official four-colour G mark from `/brand/google-g.svg`, "Continue with Google", 48px mobile / 44px desktop, white official light button and `#131314` official dark button through `--google-*` tokens. Loading label "Connecting…", `aria-busy`, disabled/opacity state. Never recolour the mark. Use it above the email form, with the consent line directly below. When `google_login_enabled` is off, render a button that dispatches the toast "Google sign-in is coming soon. Please use the normal registration or login."

- **Access badge** (on every sellable item):

```blade
@props(['item', 'user' => null])
@php
  $viewer = $user ?? auth()->user();
  $isFree = ($item->access ?? null) === \App\Enums\AccessType::Free;
  $canOpen = $viewer ? $viewer->canAccessContent($item) : $isFree;
@endphp
@if($isFree) <span class="badge badge-free">Free</span>
@elseif(! $canOpen) <span class="badge badge-locked">{lock icon} Pass</span>
@endif
{{-- no price is ever shown --}}
```
- **Label badges:** `x-badge.ai` (`badge-ai`, text "AI-generated" or "AI-assisted"), `x-badge.documented` (`badge-doc`, text "Learner-documented", icon = pencil/notebook, never a shield or check-seal), `x-badge.locked` (`badge-locked` + lock icon + "Locked"), `x-badge.preview` ("Free preview").
- **Progress:**

```blade
@props(['value' => 0, 'label' => 'Progress'])
<div class="progress" role="progressbar" aria-label="{{ $label }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $value }}">
  <span style="width: {{ $value }}%"></span> {{-- dynamic width is the one allowed inline style --}}
</div>
```
Add a text value next to it ("40%" or "3 of 8 Steps"); the bar is not the only signal.
- **Time ago** (`x-time-ago`): `now`, `5m`, `3h`, `2d`, `Nov 26`, `Nov 26, 2025`.

## 2. Navigation

- **Bottom tab bar** (`x-nav.bottom`, mobile only, learner): Home, Explore, Learn, Portfolio, Community. Studio variant: Dashboard, Content, Q&A, More.

```blade
<nav class="fixed inset-x-0 bottom-0 z-40 border-t border-line bg-canvas/95 pb-safe backdrop-blur md:hidden" aria-label="Main">
  <ul class="mx-auto grid h-16 max-w-xl grid-cols-5">
    @foreach($tabs as $tab)
      <li>
        <a wire:navigate href="{{ $tab['href'] }}" @if($tab['active']) aria-current="page" @endif
           @class(['flex h-full flex-col items-center justify-center gap-0.5 text-xs font-semibold',
                   'text-brand-fg' => $tab['active'], 'text-muted' => ! $tab['active']])>
          <span @class(['grid h-7 w-12 place-items-center rounded-pill', 'bg-brand-50' => $tab['active']])>{{-- 22px icon --}}</span>
          {{ $tab['label'] }}
        </a>
      </li>
    @endforeach
  </ul>
</nav>
```
Pages add bottom padding `pb-24` so content clears the bar.
- **Sidebar** (`x-nav.sidebar`, `lg`+): 264px, logo, nav groups, a "Generate a Build" button at the bottom, role switch (Learner / Studio) for mentors. **Icon rail** at `md`: 72px, icons with tooltips and `aria-label`.
- **Top bar:** mobile 56px (logo or back button, page title, pass status, bell, avatar). Desktop 64px (search field, pass status, bell, avatar menu).
- **Avatar menu:** Portfolio, Settings/Billing, Switch to Studio/Learner, Admin (superadmin), Log out. A sheet on mobile, a popover on desktop.

## 3. Cards (use the variants; do not invent new card shapes)

All cards: `.card`, whole card is one link (`wire:navigate`), min tap height 44px, title 2-line clamp, `wire:key`.

| Card | Anatomy |
|---|---|
| **Course card** (vertical) | 16:9 cover (topic gradient fallback + topic icon) · topic chip · title · mentor avatar+name · meta line `8 Builds · 4h · Beginner` · access badge · progress bar if enrolled |
| **Compact row** (mobile lists) | 96x72 cover left · title · meta · access badge right-aligned |
| **Build card** | like Course card with `est_minutes` and Step count; AI-generated badge if `origin = ai_learner` |
| **Path card** | title, goal line, mini step rail with up to 4 phases, total items, overall progress |
| **Playlist card** | cover with a second offset layer behind it to hint a collection, item count, curator |
| **Showcase card** | cover (screenshot or gradient), title, author avatar+name, date, `Learner-documented` badge, up to 3 skill chips |
| **Explore content card** | `x-ui.content-card`: 16:9 cover, level badge top-left, access badge top-right, duration bottom-right, type/topic eyebrow, title, summary, mentor avatar+name. Use 3 per topic section. |
| **Generated content card** | `x-ui.generated-content`: compact 80px cover, type chip, draft/published status, title, summary, generated date. Use on My learning and Generate so learner-created drafts never disappear. |
| **Avatar with flag** | `x-ui.avatar` overlays the user's self-hosted SVG country flag at bottom-right. Standard sizes are `sm` 28px, `md` 40px, `lg` 56px and `xl` 96px; explicit width/height and lazy loading. No country means no flag. Google avatars are served from our storage, never hotlinked. |

`x-ui.cover` supports `fill` + `label` props for hero backgrounds: `fill` makes it an absolute full-bleed image/gradient, `label=false` hides the topic label. Hero overlays use `from-code` gradients and `text-code-fg`.

Grid wrapper: `grid grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-5 lg:grid-cols-3 xl:grid-cols-4`. On phones, prefer the compact row inside long lists. Infinite scroll: `<div wire:intersect="loadMore" class="h-px"></div>` plus 3 skeleton cards while loading.

## 4. Learning

- **Step rail** (`x-step-rail :steps :current`): `<ol class="rail">` with `<li class="rail-item" data-state="done|current|todo">`. Done = green dot with check icon, current = red `brand-fg` ring with `brand-50` fill (also `aria-current="step"`), upcoming = hollow. Each item: title, minutes, lock icon if not entitled, "Free preview" chip if applicable. Clicking a locked item opens the buy sheet.
- **Block renderer** (`x-block`): switches on block type. `text` receives **server-rendered, sanitized HTML** (never raw user HTML).

```blade
@props(['block', 'response' => null])
@switch($block['type'])
  @case('text')     <div class="lesson">{!! $block['html'] !!}</div> @break
  @case('image')    <x-block.image :data="$block['data']" /> @break
  @case('video')    <x-block.video :data="$block['data']" /> @break
  @case('code')     <x-block.code :data="$block['data']" /> @break
  @case('callout')  <x-block.callout :data="$block['data']" /> @break
  @case('checkpoint') <x-block.checkpoint :block="$block" :response="$response" /> @break
@endswitch
```
- **Code block:** header row (filename or language, **Copy** button, 44px hit area) + `<pre class="ink-panel" tabindex="0" role="region" aria-label="Code: {{ $lang }}"><code>...</code></pre>`. Copy uses Alpine + `navigator.clipboard` with a "Copied" state announced politely. Long lines scroll horizontally; never wrap code on mobile.
- **Callout:** tone `tip` (`bg-success-soft text-success-ink`), `note` (`bg-chip text-fg-soft`), `warning` (`bg-amber-soft text-amber-ink`), each with an icon and a visible label.
- **Image:** `x-block.image` renders a `figure` with a lazy, `w-full` image, optional caption and a click/tap-to-enlarge native `<dialog>` (labelled "Image preview", form-method close and backdrop close). Use the stored `width` and `height` when present to avoid layout shift; uploads are capped at 30 MB. In Studio an AI-suggested block starts with no `path`, an author-only `suggestion` and an editable `alt`/`caption` placeholder until the publisher uploads the file. Displayed images may come from any Step, so the same component serves Builds, Courses, Playlists and Paths.
- **Checkpoint:** a `card` with `ring-1 ring-brand-100`, label "Checkpoint", the prompt, and an input by kind: `reflect` textarea, `short_answer` field, `link` URL field, `confirm` checkbox ("I did this"), or `screenshot` file upload (PNG/JPG/WebP, 30 MB, one per checkpoint, shown to the learner and the superadmin only). Autosave with `wire:model.live.debounce.800ms`; show **Required** until answered, then a check icon. A screenshot checkpoint blocks "Mark step done" until a file is uploaded. Render `x-save-status` beneath.
- **Beth companion** (`x-beth-companion`): fixed launcher opens a 420px right drawer on desktop and a bottom sheet on mobile. The header has Saved conversations (clock) and New chat (plus) actions; history is an owner-only list of auto-titled conversations with the original Step and date. The chat thread uses right-aligned `bg-brand-50` user bubbles and left `bg-chip` assistant bubbles rendered as sanitized Markdown. Hide the composer while history is open; selecting a saved conversation returns to the chat and continues it.
- **Video embed** (`x-block.video`): click-to-load facade (poster + play button), loads the iframe only after tap; fallback "Open video" link. Allowlisted hosts only.
- **Step action bar:** mobile = sticky bar above the safe area (above the tab bar is hidden in the player): `Previous` icon button · progress text `Step 3 of 8` · primary `Mark step done` (becomes `Next step` after done; `Finish Build` on the last Step). Desktop = same actions at the end of the content column plus keyboard arrows.

## 5. Overlays

`x-sheet`: Alpine + Livewire event. Bottom sheet on mobile, centered 480px modal from `md` (the `.sheet` class handles both). `role="dialog" aria-modal="true"`, focus trap, Escape and backdrop close, returns focus.

```blade
<div x-data="{ open:false }" x-on:open-sheet.window="if($event.detail.name==='{{ $name }}'){ open=true }"
     x-on:keydown.escape.window="open=false" x-show="open" x-cloak class="fixed inset-0 z-50">
  <div class="absolute inset-0 bg-scrim" x-on:click="open=false" aria-hidden="true"></div>
  <div class="sheet sheet-enter" role="dialog" aria-modal="true" aria-labelledby="{{ $name }}-title" x-trap.noscroll="open">
    <div class="sheet-handle"></div>
    {{ $slot }}
  </div>
</div>
```
Sheets in use: Pass checkout, Paywall, Mentor apply, Visibility help, Report, Confirm (unpublish, delete, revoke pass), Filters, Avatar menu, Step list (mobile player), Push pre-prompt.
- **Toast (`x-ui.toast-container`):** global, queued, one at a time, `aria-live="polite"`, 4s (6s for errors), optional action. The store is `resources/js/toasts.js`; the container lives once in the layout inside `@persist('toasts')`. Types: `success`, `error`, `warning`, `info`; aliases `danger`, `warn`, `notice`; unknown types fall back to `info`. It lives once in the layout inside `@persist('toasts')` so it survives `wire:navigate`. Trigger it from Alpine/JS with `window.toast('Saved.')` or `window.toast('Try again.', { type: 'error' })`; from Livewire use `$this->dispatch('toast', type: 'success', message: 'Saved.')`. The toast surface is `bg-raised text-fg shadow-lift`; only the icon bubble uses the type tint. Do not use a toast for validation errors that belong on a field, or for a persistent lock/price state.
- **Confirm sheet:** names the consequence in one sentence; destructive confirm uses `btn-danger`; admin actions say "This is logged."

## 6. Forms

- **Field:** `.field` (`border-edge bg-canvas text-fg placeholder:text-muted`), visible label above, helper text below, error = `field-error` + icon + message tied with `aria-describedby`. Password fields include an eye toggle (`data-password-toggle`) with Show/Hide labels and `aria-pressed`.
- **One-time code** (`x-ui.otp`): six 44x56 boxes (`rounded-control border-edge bg-canvas text-center text-xl font-semibold tabular-nums`, `gap-2`) over a single hidden `wire:model` input. Each box is `inputmode="numeric"`, `aria-label="Digit N of 6"`, the first carries `autocomplete="one-time-code"`. Alpine (`otpInput`) auto-advances, merges a pasted or autofilled code across boxes, handles Backspace/Delete/arrows, and writes the joined value back into the hidden input. Error state borders every box with `border-danger-bright` and shows the message below. Used on verify email, reset password and create password.
- **Country selector:** Settings-only searchable picker using `/flags/4x3/{iso}.svg`, country name and ISO validation from `config/countries.php`. Required after registration. No currency selector.
- **Review statuses:** `pending_review` uses the paid/amber badge tone; `declined` uses danger. The admin review queue shows the note field, Approve and publish, Decline with note, and Ban mentor.
- **Visibility picker** (`x-visibility-picker`, no default):

```blade
@props(['value' => null])
<fieldset class="grid gap-3" aria-describedby="vis-help">
  <legend class="mb-2 text-lg font-semibold">Who can see this Showcase?</legend>
  @foreach([['public','Public','Anyone can find it on your Portfolio.'],['unlisted','Unlisted','Only people with the link.'],['private','Private','Only you.']] as [$v,$t,$d])
    <label @class(['card flex cursor-pointer items-start gap-3 p-4 ring-2', 'ring-brand-600' => $value === $v, 'ring-transparent' => $value !== $v])>
      <input type="radio" class="mt-1 size-5 accent-brand-600" wire:model.live="visibility" value="{{ $v }}">
      <span><span class="block font-semibold">{{ $t }}</span><span class="text-sm text-muted">{{ $d }}</span></span>
    </label>
  @endforeach
</fieldset>
```
The publish button is `disabled` until `visibility` is set.
- **Quiz option card:** selectable `card` with ring + check icon, `role="radio"`; multi-select variant uses chips with a cap.

## 7. Passes and access

- **`x-access-badge`:** `Free` (`success-soft`) for free Builds; `Pass` + lock icon for pass-only content the viewer cannot open; nothing when the viewer has an active pass. No item shows a price.
- **`x-plan-card`:** name, `x-money` price, one-line benefit, optional highlight badge (`Best for building a habit`), and one inverted ink purchase button (`btn-commit`: `Get Day Pass` / `Get Week Pass`). Footnote: "Passes don't renew automatically. Your Showcases and Portfolio stay yours, always." Money actions are the only place the inverted ink button appears.
- **`x-pass-status`:** states: none; active with time left in `tabular-nums`; ending soon in amber; expired in muted with a renew action. Shown as a header chip on mobile, the top bar on desktop and the Home hero.
- **`x-pass-timer`:** accessible countdown using `tabular-nums`; announces only at thresholds, never every second.
- **`x-paywall-sheet`:** title "Unlock with a pass"; body "Get full access to every Path, Course and Build, at any hour you like."; two plan cards; no per-item price.
- **Order summary:** plan, total in kobo, "Pay with Bachs.io" inverted ink button (`btn-commit`), terms link. States: awaiting confirmation ("We're confirming your payment…" + Check again), success (green check, Start learning), failed (reason + Try again), already active (new pass queued), gateway not configured.
- **Billing page:** current pass with time left, queued pass, receipts and a renew action. No payout account, wallet or withdrawal panel.

## 8. Community

- **Comment:** avatar, name, role chip (Mentor), time-ago, body, actions (Reply, Report). A comment marked as a question shows a "Question" chip; an accepted answer shows a green "Answer" chip with a check icon.
- **Thread row:** title, space chip, reply count, last activity time-ago, author avatar.
- **Activity row:** avatar, sentence ("Ada finished Build: HTML basics"), time-ago, optional Showcase card preview. Only shows activities the viewer is allowed to see.

## 9. States

- **Skeleton:** `.skeleton` blocks shaped like the real component (card: cover 16:9 + 2 lines + chip row). No spinners for page loads.
- **Empty state** (`x-empty`): 96px simple SVG on `.wash`, headline, one sentence, one action ("No Showcases yet. Finish a Build to create your first one." + `Browse Builds`).
- **Offline banner:** slim `amber-soft` bar under the header, "You're offline. Your progress will sync when you're back." Network actions disabled with a label, not hidden.
- **Save status** (`x-save-status`): `Saving…`, `Saved`, `Offline, will retry`; small muted text with an icon, `aria-live="polite"`.

## 10. Theming

`x-theme-switcher` is an Alpine + Livewire segmented control. It changes the theme instantly through the Alpine store, then persists the choice for signed-in users; guests only touch `localStorage`. Default is System. Use it in Settings > Appearance and as a quick row in the avatar menu.

```blade
{{-- resources/views/components/⚡theme-switcher.blade.php --}}
@props(['variant' => 'settings'])

@php
    $initial = auth()->user()?->profile?->theme ?? 'system';
    $options = [
        ['value' => 'light', 'label' => 'Light', 'icon' => 'sun'],
        ['value' => 'dark', 'label' => 'Dark', 'icon' => 'moon'],
        ['value' => 'system', 'label' => 'System', 'icon' => 'device'],
    ];
@endphp

<div
    x-data="{ mode: @js($initial), choose(value) { this.mode = value; $store.theme.set(value); $wire.save(value); } }"
    role="radiogroup"
    aria-label="Appearance"
    @class(['flex gap-1 rounded-control bg-chip p-1', 'w-full' => $variant === 'settings'])
>
    @foreach ($options as $option)
        <button
            type="button"
            role="radio"
            aria-checked="{{ $initial === $option['value'] ? 'true' : 'false' }}"
            x-on:click="choose('{{ $option['value'] }}')"
            x-bind:aria-checked="mode === '{{ $option['value'] }}'"
            x-bind:class="mode === '{{ $option['value'] }}' ? 'bg-raised text-fg shadow-soft' : 'text-muted hover:text-fg'"
            class="inline-flex min-h-11 flex-1 items-center justify-center gap-1.5 rounded-control px-3 text-xs font-semibold transition"
        >
            <x-theme-icon :name="$option['icon']" />
            {{ $option['label'] }}
        </button>
    @endforeach
</div>
```

The Livewire `save(string $mode)` method validates `light|dark|system`, calls `UpdateThemePreference` only when authenticated, and never writes for guests. The head partial mirrors the server value into `localStorage` so the choice survives reload and `wire:navigate`.

Rules for themed assets:
- Illustrations and empty-state art use `currentColor` or the semantic tokens, never fixed hex.
- Charts use token colours and include a text/table alternative; verify both themes.
- Code panels are `bg-code text-code-fg` in both themes and must pass 4.5:1.
- User-uploaded images and topic cover gradients are not themed; small labels over covers may use `bg-code/35 text-code-fg`.
- Test every screen in light and dark at 390px and 1280px, including system mode and reload.

## 11. Public page components

- `<x-layouts.public>`: server-rendered shell with theme head, SEO tags, JSON-LD stack, public header/footer and `@stack('head')` / `@stack('scripts')`.
- `<x-public.section>` and `<x-public.section-header>`: 1120px container, 56/88px vertical rhythm, optional canvas or wash tone.
- `<x-public.goal-box>`: real POST form, labelled input, inline error focus, Google fallback, hidden for signed-in visitors.
- `<x-public.steps>`: four-up desktop steps; a connected rail on mobile. Supports a three-step variant.
- `<x-public.feature-card>`: light card or inverted `bg-fg text-canvas` card.
- `<x-public.plan-card>`: database price through `x-money`, highlighted badge, inverted ink purchase button, launch-disabled state.
- `<x-public.faq>`: native `<details>` / `<summary>`, first item optionally open.
- `<x-public.cta-band>`: wash card with the goal box.
- `<x-public.theme-switcher>`: framework-free Light / Dark / System buttons using `data-theme-set` and `window.appTheme`. Never Alpine.
- `<x-public.theme-toggle>`: navbar quick light/dark toggle. Xmas tree default with twinkling lights; two-cord electric lamp (pull one cord for light, the other for dark); or sun/moon celestial toggle with an orbit cross-fade. Chosen by `public_theme_toggle` in Admin → Settings.
- Mockups: `path-rail`, `beth-chat`, `step-card`, `showcase-card`, all markup and tokens, no image files.
- **Ops dashboard** (`/admin/ops`): `x-ops.tile` (label, value, optional percentage bar, tone `brand|success|amber|danger`) and `x-ops.chart` (server-rendered SVG area chart, `points` of nullable floats, token stroke, no chart library). Cards over a 15s `wire:poll`; degraded states are explicit (`MCP not configured`, `Waiting for the first sample`) rather than blank.
