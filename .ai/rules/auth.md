---
paths:
  - 'app/Actions/Auth/**'
---

# Auth

## Trust a Google email only when verified
Never link a Google account or create an account from an unverified Google email. When a verified Google email matches an existing unverified local account, wipe the local password, mark the email verified, link, and write a security audit entry.
