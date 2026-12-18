---
paths:
  - 'app/**'
---

# App

## Money in integer kobo
Store every amount as an integer in minor units (kobo, cents) with an explicit currency. Never use floats. Convert to decimal major units only at the Bachs.io API boundary, and never mix currencies in one value.

## Check free access or an active pass on the server
Before sending any Step content, the server must check free access or an active pass (or admin grant/staff exception). Learners' own Showcases, Portfolio and saved responses are never locked. Never rely on hidden Blade controls or client state. Use Policies for every model.

## Verify and deduplicate payment webhooks
Verify the gateway signature, store every webhook event with a unique provider event id, and process idempotently inside a transaction. The browser redirect is never proof of payment; re-verify with Bachs.io when possible.

## Route AI calls through one queued gateway
All AI calls go through a single App\Ai\AiGateway interface with task classes, run as queued jobs, and return structured output validated against the Block schema before saving. Never hardcode a vendor/model in feature code and never publish AI output automatically.

## Screenshots are private evidence
A screenshot Checkpoint stores one file on R2 under step-evidence and only metadata in StepProgress.responses. Serve it through the authenticated evidence route, never a public URL, and show it only to its learner or a superadmin. A required screenshot blocks Step completion until it is uploaded. Uploads are capped at 30 MB.
