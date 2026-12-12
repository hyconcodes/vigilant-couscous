---
paths:
  - app/Jobs/DownloadAvatar.php
---

# Jobs

## Download avatars from googleusercontent hosts only
Fetch avatars only from HTTPS googleusercontent.com hosts, reject other-host redirects and private IPs, limit to 2 MB and JPEG/PNG/WebP, resize to 256x256 WebP, and serve from our storage. Never hotlink Google URLs.
