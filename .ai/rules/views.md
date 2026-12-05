---
paths:
  - 'resources/views/**'
---

# Views

## Use the correct text token
Generic text is text-fg, secondary text is text-muted, and icons use text-subtle. text-ink is only for text on coral and mint fills; text-white is only for brand-600, danger and inverted fg fills. Error text uses danger-ink.

## Verify UI in light and dark
Every new or changed UI surface must be checked in both light and dark at 390px and 1280px, including system mode, reload and wire:navigate. Use semantic tokens rather than dark: overrides.

## Use global toasts for action feedback
Short action feedback uses the global toast system: $this->dispatch('toast', type, message) from Livewire or window.toast(...) from JS. Keep field validation errors inline and persistent warnings/checklists in x-ui.alert. Do not add new inline success banners.
