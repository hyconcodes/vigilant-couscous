---
paths:
  - app/Notifications/CreatePasswordNotification.php
---

# Notifications

## Password setup links come only from the setup broker
Create password setup links with Password::broker('setup'); they are single-use, expire after PASSWORD_SETUP_EXPIRE_MINUTES (default 7 days), and support on-demand resend from Settings. Never send a non-expiring password link.
