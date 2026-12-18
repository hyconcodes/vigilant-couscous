---
paths:
  - app/Notifications/**
---

# Notifications

## OTP emails use the branded template
All email one-time codes go through EmailOtpNotification and mail.otp. Never send a code as a link or log it. Codes are hashed, single-use, expire after 10 minutes, allow five attempts and use a 60-second resend cooldown. Transactional and admin email use the shared branded mail layout with the platform logo.
