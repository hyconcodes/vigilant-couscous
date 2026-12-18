---
paths:
  - 'app/Actions/Auth/**'
---

# Auth

## Trust a Google email only when verified
Never link a Google account or create an account from an unverified Google email. When a verified Google email matches an existing unverified local account, wipe the local password, mark the email verified, link, and write a security audit entry.

## Email proof uses 6-digit OTPs, never links
Email/password registration stays unverified until a hashed 6-digit code is accepted. Password setup and reset use the same OTP service. Codes are single-use, expire in 10 minutes, allow five attempts and have a 60-second resend cooldown. Never reveal whether an email exists. New verified accounts receive one branded welcome email and land on Explore; the authenticated app, Studio and Admin require `verified`.
