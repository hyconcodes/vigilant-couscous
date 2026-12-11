---
paths:
  - 'app/Actions/Payments/**'
---

# Payments

## Prices come from the plans tables
Pass prices come from plans and plan_prices, never hardcoded in markup, actions or config. Amounts are integer kobo. One order buys one pass; no per-item prices, commission, wallets or withdrawals.
