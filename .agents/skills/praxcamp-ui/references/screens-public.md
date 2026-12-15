# Public pages

Public marketing pages are server-rendered Blade views on the shared public layout. They are mobile-first, work in light and dark mode, and never load the app’s full JavaScript bundle.

## Contents

1. Shell and navigation
2. Home
3. How it works
4. Pricing
5. Become a mentor
6. Contact and legal
7. Goal box
8. Components
9. Theming and responsive checks

## 1. Shell and navigation

- Use `<x-layouts.public>` with title, description, canonical, image, robots and a `schemas` array.
- Header is 64px mobile and 80px desktop: logo, How it works, Pricing, Become a mentor, Log in / Sign up. Signed-in visitors see **Open the app**.
- Mobile: logo, Sign up or Open the app, and a native `<details>` menu with the same links. Close it on Escape and outside click.
- Footer: brand, one-line tagline, optional WhatsApp button from `WHATSAPP_CHANNEL_URL`, Platform (How it works, Pricing, Zero Path), Account (Sign up / Open the app, Log in, Become a mentor), Company (Terms, Privacy, Contact), a small Light / Dark / System switcher, and the copyright year.
- Container max 1120px, 16px mobile side padding, 32px desktop.
- Section padding 56px mobile and 88px desktop.

## 2. Home

1. **Hero:** `Learn tech from zero.`; lead `Small steps, real projects, and a portfolio you can share. Start free with the Zero Path.`; goal box. Decorative `aria-hidden` shapes only from 768px: brand ring, success triangle, chip square, amber circle.
2. **Steps:** `From your first goal to your first Showcase` with four items: Tell us your goal, Follow your Path, Build and get help, Share your Showcase.
3. **Feature grid:** 2×2 alternating light and inverted cards: A Path built for beginners (path rail mock), Mentors when you are stuck (chat mock), Real projects, small steps (step mock), A portfolio that shows your work (Showcase mock).
4. **Free Builds:** up to three published free Builds; hide the whole section when empty. Button `Create a free account`.
5. **Show what you have built:** three lines about visibility, sharing and following; optional `See an example Showcase`; Showcase mock labelled Learner-documented.
6. **Passes:** active plans from the database with `x-money`, highlighted badge from the setting, inverted ink buttons, no-renew footnote. Hide the section if there are no plans.
7. **Mentor band:** inverted card, `Teach complete beginners`, primary `Become a mentor`.
8. **FAQ:** five items; contact line using the configured contact email.
9. **Final CTA:** `Tell us what you want to learn` with the goal box.

Leave one commented extension point for real social proof. It renders nothing until real records exist.

## 3. How it works

- Hero: `How it works`; lead `From your first goal to your first Showcase, one small step at a time.`
- Four steps expanded to two sentences each, with the step card mock.
- `What a Step looks like`: step mock plus small / ends with a checkpoint / saved as you go.
- `Help when you are stuck`: mentor Q&A mock.
- `Proof you can show`: Showcase mock, visibility choice, learner-documented explanation.
- `Passes in 30 seconds`: Day and Week summaries with a link to `/pricing`.
- Three FAQ items and the final CTA.

## 4. Pricing

- Hero: `Pick a pass. Learn at your own hours.`
- Two plan cards from `plans` and `plan_prices`; amounts only through `x-money`.
- `Included in every pass`: every Path, Course and Build; mentor answers; Showcases and Portfolio; community spaces.
- `What stays free` and the no-renew footnote.
- Four pass FAQs and the final CTA.
- Guests choose a pass and go to sign-up with the plan in session. Signed-in visitors use checkout when `features.pass_checkout` is on; otherwise the button is disabled with `Available at launch`.

## 5. Become a mentor

- Hero: `Teach complete beginners`; lead `Share what you know in small, clear steps.`
- Four benefit cards: reach beginners; Studio with Steps and checkpoints; help learners finish through Q&A; your name on every Build.
- `How it works`: Apply, We review, Publish your first Build.
- `Who we are looking for`.
- Visible pay/terms placeholder: `[CONFIRM: how mentors are paid]`. Never invent payment terms.
- Three FAQ placeholders.
- `Apply to teach`: signed-in visitors go to the mentor application; guests go to sign-up.

## 6. Contact and legal

- Terms and privacy render Markdown from `resources/legal/*.md` inside the public layout. Show a visible `[YOUR LEGAL TEXT]` banner and a last-updated placeholder.
- Contact renders Markdown, the configured `CONTACT_EMAIL`, and the existing contact form as a Livewire island. Push Livewire assets only on that page.
- No legal advice is written by the UI layer; the text must be reviewed.

## 7. Goal box

- Real `POST` form to `goal.capture`, CSRF, label, 3–160 characters, primary `Start learning`.
- Guests: strip tags, trim, store `pending_goal` in session, then go to sign-up.
- Logged-in visitors: `Continue learning` instead of the form.
- Invalid: stay on the page, inline `role="alert"` error, focus the input.
- Footnote: `Free to start. Your first Build is free.`
- Secondary `Continue with Google` uses `x-ui.google-button :public="true"`; when disabled it shows a plain inline note instead of an Alpine toast.
- No AI, external call, queue or database write before sign-up.
- The quiz shows the saved goal at the top, saves it with the answers, then clears the key.

## 8. Components

- `x-public.section`, `x-public.section-header`
- `x-public.goal-box`
- `x-public.steps`
- `x-public.feature-card` (`inverted` for the dark card)
- `x-public.plan-card`
- `x-public.faq`
- `x-public.cta-band`
- Mockups: `path-rail`, `mentor-chat`, `step-card`, `showcase-card`
- `x-public.theme-switcher` uses `data-theme-set` and `window.appTheme`, never Alpine.

## 9. Theming and responsive checks

- Public pages follow the device theme through `partials.theme-head`; the footer switcher changes it without Alpine.
- Check 360, 390, 768, 1024, 1280 and 1440 in light and dark.
- One `h1` per page, skip link, landmarks, visible focus, 44px targets, 4.5:1 text contrast, labelled inputs, announced errors, accessible `<details>`.
- Decorative shapes are `aria-hidden`; no colour-only meaning.
- No invented proof, certificates, leaderboards, tokens or AI mentor characters.
