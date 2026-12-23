---
paths:
  - 'app/Services/Payments/**'
---

# Services Payments

## Bachs webhook signature is HMAC-SHA256 over the timestamp and raw body
Bachs sends `X-Bachs-Timestamp`, `X-Bachs-Signature` and the preferred `X-Bachs-Signature-V2`. Verify HMAC-SHA256 of `"{timestamp}.{raw_body}"`, reject timestamps outside the 300-second tolerance, and accept any matching `v1` signature during secret rotation. Keep verification isolated in `BachsClient::verifyWebhookSignature`. Webhooks must be stored by unique event id and processed idempotently; never grant access from a browser redirect.
