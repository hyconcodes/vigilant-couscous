---
paths:
  - 'resources/**'
---

# Resources

## Use PRODUCT.md glossary vocabulary only
UI copy and code names use only Path, Course, Build, Step, Block, Checkpoint, Playlist, Showcase, Portfolio, Mentor, Studio, Pass, Day Pass, Week Pass, Zero Path. Never use "Learnlist", "Proof" as a product name, "Secret Mission", camp metaphors, or any competitor name.

## Label self-reported work Learner-documented
Every Showcase is labelled "Learner-documented", never "Verified" or "Certified", and never with a shield/check-seal. AI-written text is labelled "AI-generated" or "AI-assisted". Lying labels are a product violation.

## Access badge and coral money rule
x-access-badge shows Free (mint), Pass with a lock icon, or nothing when the user has an active pass. No item shows a price. Coral is only for buying a pass: Get Day Pass, Get Week Pass and Pay. No withdrawal action exists.

## All UI colour uses semantic tokens
Use only semantic tokens from the praxcamp-ui skill for UI colour. Never use raw bg-white/bg-black/text-black, gray-*/slate-* utilities, hex or rgb() values in views, CSS or inline SVG. Allowed exceptions are the token definitions, cover/avatar gradients, theme files, and white/ink text on the specific fills documented by the skill.

## Fonts are self-hosted Bricolage Grotesque
Fonts are self-hosted only (no CDN). The UI font is Bricolage Grotesque with the "Bricolage Grotesque Fallback" face; keep the latin, latin-ext and vietnamese faces because ₦ and Yoruba/Igbo letters depend on them. Use tabular-nums for amounts and counters; use SVG icons, not arrow or check characters. Code uses JetBrains Mono.

## Brand is red; money actions use inverted ink; errors never use brand red
The palette is warm stone neutrals with one red working colour for primary actions, active states, focus and the logo; no cool blue or violet as a main colour. Money actions (Get Day Pass, Get Week Pass, Pay) use the inverted ink `.btn-commit` button (`bg-fg text-canvas`), never a coloured glow. Error UI always pairs an icon with text and uses danger tokens, never brand red. `brand-500` is never body text; text red is `brand-fg`. White text only on brand-600/brand-700 and danger fills; ink text only on amber and success fills.
