# OptiKOL (`kolab`) — Project Agent Rules

## UI & Form Proportions (Tailwind / DaisyUI)
- Size form inputs strictly to their content: keep short fields (dates, budgets, platform/type selects) compact, and give long-text fields (titles, creative concepts, brief notes) full-width rows or dedicated `<textarea>`s.
- Always use `select-sm` / `input-sm` with `leading-normal` on `<select>` elements; never use `select-xs` or `h-7` overrides that clip dropdown text.

## Livewire & Playwright Verification
- When testing authenticated OptiKOL pages in Playwright, wait for `domcontentloaded` (not `networkidle`, which hangs due to Livewire background polling such as `scraper-toast`).
- Target `dialog[open]` when interacting with MaryUI/DaisyUI modals so Playwright does not match inert closed dialogs.
