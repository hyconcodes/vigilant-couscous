---
paths:
  - 'app/Http/Controllers/Marketing/**'
---

# Marketing

## The goal box makes no AI call before sign-up
The public goal box only strips tags, trims, validates and stores the goal in the session. It makes no AI or external HTTP call and writes nothing to the database before sign-up.
