---
paths:
  - 'app/**'
---

# App

## Money in integer minor units
Store every amount as an integer in minor units (kobo, cents) with an explicit currency (NGN, USD). Never use floats. Convert to decimal major units only at the Bachs.io API boundary, and never mix currencies in one value.

## Check entitlements on the server
Before sending any paid Step content, the server must resolve the user's entitlement (purchase, free claim, or admin grant). Never rely on hidden Blade controls or client state. Use Policies for every model.

## Verify and deduplicate payment webhooks
Verify the gateway signature, store every webhook event with a unique provider event id, and process idempotently inside a transaction. The browser redirect is never proof of payment; re-verify with Bachs.io when possible.

## Route AI calls through one queued gateway
All AI calls go through a single App\Ai\AiGateway interface with task classes, run as queued jobs, and return structured output validated against the Block schema before saving. Never hardcode a vendor/model in feature code and never publish AI output automatically.
