---
paths:
  - 'resources/views/layouts/**'
---

# Layouts

## Include the theme head first
Every layout must include @include('partials.theme-head') as the first thing inside <head>, before styles or content, so the stored theme is applied before paint.
