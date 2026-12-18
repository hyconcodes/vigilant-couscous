---
paths:
  - 'resources/views/components/public/**'
---

# Public

## Public pages use server-rendered Blade and the shared public layout
Build public marketing pages as server-rendered Blade on x-layouts.public with the public header, footer and section components. Do not load the app's full JavaScript bundle, and do not add Livewire unless the page already requires it.

## Footer learning-tips signup is a real form
The public footer posts `newsletter_email` to `newsletter.subscribe` with CSRF, validation and a hidden honeypot. Store subscribers in `newsletter_subscribers`; never use a Livewire component for this footer form. The superadmin can view, search and export the list.
