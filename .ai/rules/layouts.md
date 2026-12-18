---
paths:
  - 'resources/views/layouts/**'
---

# Layouts

## Include the theme head first
Every layout must include @include('partials.theme-head') as the first thing inside <head>, before styles or content, so the stored theme is applied before paint.

## Show Beth to verified signed-in learners on every page
The app and public layouts render the Beth companion for authenticated, verified users. The learn player already renders its own Build/Step-aware companion, so global layouts must skip `learn.show` to avoid a duplicate bubble. General pages use the no-Build Beth context.

## Desktop navigation stays compact and includes logout
Use `text-sm` navigation links with `whitespace-nowrap`; keep primary links to Explore, Community, My learning and Pricing. Put Generate, Portfolio, Studio, Admin, Appearance and Log out in the account dropdown. Below `lg`, use the mobile menu. Never let the nav wrap or shrink the logo.
