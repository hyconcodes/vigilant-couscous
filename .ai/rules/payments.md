---
paths:
  - 'app/Actions/Payments/**'
---

# Payments

## Snapshot commission and hold decisions on sales
Platform commission is 15% (1500 bps) and the earnings hold is 0 days, read from settings with those defaults. Snapshot commission_bps, commission_minor and publisher_earning_minor on every order item; changing settings later must never alter old sales. Use integer minor units and string math only.
