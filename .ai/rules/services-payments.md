---
paths:
  - 'app/Services/Payments/**'
---

# Services Payments

## Bachs webhook signature is provisional HMAC-SHA256
Bachs documents X-Bachs-Signature and a per-endpoint signing secret but not the algorithm. Verify HMAC-SHA256 of the raw request body and keep verification isolated in BachsClient::verifyWebhookSignature so it can be replaced. Webhooks must be stored by unique event id and processed idempotently; never grant access from a browser redirect.
