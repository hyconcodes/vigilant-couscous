---
paths:
  - app/Http/Controllers/GoogleAuthController.php
---

# Controllers

## Never store Google tokens or request extra scopes
Use laravel/socialite with scopes openid, email and profile only. Never store access or refresh tokens, never use stateless(), and never log OAuth codes, tokens or full payloads.
