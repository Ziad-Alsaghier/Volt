---
name: zetech-ui
description: >-
  Obsidian Kinetic Athletic Luxury UI design system, Tailwind CSS v4 theme tokens,
  responsive layout rules, RTL/Arabic (Cairo) typography, WCAG 2.1 AA compliance,
  reusable Blade/Alpine components, and Filament v4 theme mapping derived from the
  Volt Gym Stitch design system. Use whenever designing, building, or reviewing UI
  layouts, dashboards, Blade components, Livewire views, reception tablet interfaces,
  or Filament v4 themes in Zetech applications.
---

# Zetech UI — Obsidian Kinetic Design System & Responsive Rules

Authoritative UI skill derived from the **Volt Gym Stitch Design System** (`stitch_volt_gym_management_system_design/`), upgraded for **Tailwind CSS v4**, **full responsiveness**, **RTL Arabic (`Cairo`)**, and **WCAG 2.1 AA accessibility**.

---

## Reference Guides (Load On Demand)

| # | Guide | Covers |
|---|---|---|
| 01 | [01-design-tokens-and-theming.md](./references/01-design-tokens-and-theming.md) | Complete Dark Obsidian & Light Fallback palette, typography scale, spacing, elevation tiers, 0px/chamfered geometry, Tailwind v4 `@theme` |
| 02 | [02-responsive-rtl-a11y-rules.md](./references/02-responsive-rtl-a11y-rules.md) | 12/8/4-column responsive breakpoints, off-canvas mobile drawer, logical RTL utilities, WCAG 2.1 AA fixes for raw Stitch HTML |
| 03 | [03-volt-components-and-filament-mapping.md](./references/03-volt-components-and-filament-mapping.md) | Reusable `<x-volt.*>` Blade + Alpine.js primitives and Filament v4 custom theme mapping |
| 04 | [04-stitch-screen-blueprints.md](./references/04-stitch-screen-blueprints.md) | Blueprint index for all 11 Stitch screens (7 Desktop Operations + 4 Reception Tablet/RTL screens) |

---

## Non-Negotiable UI Rules

1. **Technical Brutal-Luxury Aesthetic (Obsidian Kinetic)**:
   - **Dark-first** canvas (`#0E0E10` obsidian lowest, `#131315` surface, `#1B1B1D` low, `#1F1F21` container, `#2A2A2C` high) with working **Dark / Light / System** mode toggle (`#F7F7F8` / `#FFFFFF` / `#E4E4E7` light tokens).
   - **Kinetic Accents**: Volt Red Core (`#E01B1B`), Volt Red Glow (`#FF3B30`), Ice Blue Freeze (`#38BDF8` / `#00A6E0`), Success (`#22C55E`), Warning (`#F59E0B`).
   - **Sharp Geometry**: `0px` default border radius (`rounded-none`) for structural surfaces, buttons, and inputs; optional 45° chamfered corners (`.volt-chamfer`) on tactical cards/badges; subtle beveled borders & directional top-edge luminescence instead of soft drop shadows.
2. **Typography & Arabic RTL Parity**:
   - **Headlines, Labels & KPI Readouts (LTR)**: `Barlow Condensed` (600–800, uppercase, tight tracking).
   - **Body, Tables & Forms (LTR)**: `Inter` (400–600).
   - **Arabic / RTL (`dir="rtl"`, `lang="ar"`)**: Standardize on **Cairo** via CSS `@theme` (`--font-arabic`) — **never use `!important`** so monospace (`code`, `pre`, `kbd`) and icon fonts (`Material Symbols Outlined` / Heroicons) stay intact.
3. **True Responsive Engineering (Never Copy Stitch's Fixed Desktop Shell Verbatim)**:
   - **Desktop (`>=1280px` / `xl`)**: 12-column fluid grid, collapsible persistent sidebar (`w-72` / `w-20`), `24px` gutters.
   - **Tablet (`768px–1279px` / `md–lg`)**: 8-column grid, off-canvas slide-over sidebar drawer (`x-trap.inert`), touch targets `>=44px` (`min-h-11 min-w-11`).
   - **Mobile (`<768px`)**: 4-column / single-column stacked KPI & telemetry cards, sticky compact header with drawer trigger, horizontal scroll wrappers (`overflow-x-auto`) around dense tables.
4. **Logical RTL Utilities Only**:
   - Replace physical CSS (`left-0`, `right-0`, `pl-72`, `ml-*`, `mr-*`, `border-l-2`, `text-left`) with logical equivalents (`start-0`, `end-0`, `lg:ps-72`, `ms-*`, `me-*`, `border-s-2`, `text-start`).
5. **Mandatory Stitch-to-Production Accessibility & Security Fixes**:
   - Never use `cdn.tailwindcss.com` — compile all tokens via Tailwind CSS v4 `@theme` in `resources/css/app.css`.
   - Never use `user-scalable=no` or `maximum-scale=1.0` in `<meta name="viewport">`; preserve pinch-to-zoom (WCAG 2.1 AA).
   - Never hide scrollbars globally (`::-webkit-scrollbar { display: none }`) on main scrolling areas.
   - Every icon-only button gets **one** accessible label (`aria-label`) + `aria-hidden="true"` on the icon, and high-contrast `focus-visible:ring-2 focus-visible:ring-primary-container` focus rings.
   - No raw inline `onclick="..."` handlers or duplicate Google Fonts `<link>` tags; use Alpine.js directives and a single deduplicated font import.

---

## Blade Component Inventory (`resources/views/components/volt/`)

Use these shared primitives across Volt Blade/Livewire views:
- `<x-volt.layout>` — Responsive shell (mobile off-canvas drawer, desktop sidebar, sticky topbar with Dark/Light/System toggle & RTL/LTR support).
- `<x-volt.button variant="primary|secondary|freeze|ghost" size="sm|md|lg">` — Sharp 0px athletic buttons with accessible focus rings.
- `<x-volt.card accent="red|ice|none" chamfer>` — Obsidian Tier 1/2 surface panel with optional top accent stripe & chamfered corner.
- `<x-volt.kpi-card>` — High-density metric tile with Barlow Condensed readout and trend/status slot.
- `<x-volt.badge variant="active|frozen|delinquent|warning|neutral">` — All-caps status pill with optional live pulsing beacon.
- `<x-volt.segmented-bar :filled="7" :total="15" tone="ice|red|emerald">` — Mechanical segmented progress/occupancy gauge.
- `<x-volt.input>` — Terminal-style `#0E0E10` input with `#E01B1B` technical focus ring.
