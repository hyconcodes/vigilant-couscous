## Praxcamp

Praxcamp (praxcamp.app) is a tech learning platform: **Learn tech from zero.** Small steps, real projects, a portfolio you can share. Learners work through **Builds** (hands-on projects made of Steps), **Courses**, **Playlists** and **Paths**, then publish **Showcases** to a **Portfolio**. The **Zero Path** is the starter Path for absolute beginners. Approved mentors and the superadmin publish content that is free or paid (one-time purchase, NGN and USD, Bachs.io payments).

- **Product source of truth:** `docs/PRODUCT.md`. Before any feature task, read sections 1-4 (what Praxcamp is, principles, glossary, roles) and the section for the feature you are touching. If an item is marked OPEN, ask the owner instead of guessing, then log the answer in section 15.
- **UI work:** load the `praxcamp-ui` skill first (palette, tokens, components, mobile and desktop layouts). Use only the glossary vocabulary (Path, Course, Build, Step, Playlist, Showcase, Portfolio, Checkpoint, Studio, Mentor, Zero Path); never name or imitate other learning platforms, and do not add camp metaphors.
- **Light and dark UI:** support light and dark mode with semantic tokens from the `praxcamp-ui` skill; never use raw colours or `dark:` overrides.
- **Fonts:** Bricolage Grotesque for UI and headings, JetBrains Mono for code. Fonts are self-hosted only; keep the latin, latin-ext and vietnamese faces because ₦ and Yoruba/Igbo letters depend on them.
- **Payments (Bachs.io):** read `docs/integrations/bachs-io/` before writing payment code. Do not invent endpoints, fields or webhook formats. Amounts are integers in minor units (NGN, USD); webhooks are signature-verified and idempotent.
- **AI features:** Laravel AI SDK with the project's custom provider, behind one gateway interface, queued, with structured output validated against the Block schema in `docs/PRODUCT.md` section 8.
- **Access control:** the server decides entitlements; never send paid Step content to a user without one. Use Policies for every model.
- **Working style:** plan first for anything touching money, auth or the data model; keep changes small; add tests for money, entitlements and policies; run Pint and the tests before finishing; do not add packages without saying why. Record durable decisions as project rules with Boost's `record-rule` tool.
