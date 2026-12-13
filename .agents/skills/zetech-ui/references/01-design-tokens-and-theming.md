# 01 — Design Tokens & Theming (Obsidian Kinetic Athletic Luxury)

Complete design token specification extracted from `stitch_volt_gym_management_system_design/obsidian_kinetic_athletic_luxury/DESIGN.md` and adapted for **Tailwind CSS v4 (`@theme`)** with Light/Dark mode support.

---

## 1. Color System (CSS Custom Properties + Tailwind v4 `@theme`)

### Dark Mode (Primary Obsidian Canvas)
| Semantic Token | Hex | Usage |
|---|---|---|
| `--volt-surface-lowest` | `#0E0E10` | Deepest obsidian floor, sidebar rail, input wells, segmented track |
| `--volt-surface` | `#131315` | Primary page canvas |
| `--volt-surface-low` | `#1B1B1D` | Cards, panels, telemetry tiles |
| `--volt-surface-container` | `#1F1F21` | Hover card states, nested sub-panels |
| `--volt-surface-high` | `#2A2A2C` | Active nav items, elevated interactive blocks, borders |
| `--volt-surface-highest` | `#353437` | Badges, kbd chips, empty gauge segments |
| `--volt-on-surface` | `#E5E1E4` | Primary high-contrast text |
| `--volt-on-surface-variant` | `#E7BDB7` | Secondary text, inactive nav labels |
| `--volt-outline` | `#AE8883` | Metadata labels, table headers, subtle icons |
| `--volt-border` | `#2A2A2E` | Structural 1px steel stroke dividers |

### Light Mode Fallback (`:root:not(.dark)`)
| Semantic Token | Hex | Usage |
|---|---|---|
| `--volt-surface-lowest` | `#ECECEF` | Sidebar rail, input wells, segmented tracks |
| `--volt-surface` | `#F7F7F8` | Primary light canvas |
| `--volt-surface-low` | `#FFFFFF` | Cards and panels |
| `--volt-surface-container` | `#F1F1F4` | Nested panels and hover surfaces |
| `--volt-surface-high` | `#E4E4E7` | Active nav items, borders |
| `--volt-surface-highest` | `#D4D4D8` | Kbd chips, empty gauge ticks |
| `--volt-on-surface` | `#0E0E10` | Heavy primary text |
| `--volt-on-surface-variant` | `#3F3F46` | Secondary text |
| `--volt-outline` | `#52525B` | Subdued metadata (>= 4.5:1 contrast on white) |
| `--volt-border` | `#E4E4E7` | Structural dividers |

### Brand & Telemetry Accents (Shared Across Modes)
| Token | Hex | Semantic Meaning |
|---|---|---|
| `--color-primary-container` | `#E01B1B` | Volt Red Core — primary CTAs, critical alerts, high occupancy |
| `--color-primary-glow` | `#FF3B30` | Hover state, urgent highlights |
| `--color-on-primary-container` | `#FFF6F5` | Text on Volt Red buttons |
| `--color-secondary-container` | `#00A6E0` | Ice Blue Freeze — freeze states, active sync, recovery telemetry |
| `--color-secondary` | `#7BD0FF` | Ice Blue highlight text on dark surfaces |
| `--color-success` | `#22C55E` | Check-in verified, gate nominal, live active |
| `--color-warning` | `#F59E0B` | Expiring soon, capacity threshold line (80%) |

---

## 2. Typography Scale

| Role | LTR Font | Arabic Font | Size / Line-Height | Weight & Tracking |
|---|---|---|---|---|
| `display-lg` | Barlow Condensed | Cairo | `56px / 60px` (`40px / 44px` mobile) | `800`, `+0.02em`, uppercase |
| `headline-xl` | Barlow Condensed | Cairo | `36px / 40px` (`28px / 32px` mobile) | `700`, `+0.01em`, uppercase |
| `headline-lg` | Barlow Condensed | Cairo | `24px / 28px` | `700`, `+0.01em`, uppercase |
| `headline-md` | Barlow Condensed | Cairo | `20px / 24px` | `600`, `+0.02em`, uppercase |
| `label-lg` | Barlow Condensed | Cairo | `15px / 18px` | `700`, `+0.08em`, uppercase |
| `label-md` | Barlow Condensed | Cairo | `13px / 16px` | `600`, `+0.06em`, uppercase |
| `label-sm` | Barlow Condensed | Cairo | `11px / 14px` | `600`, `+0.08em`, uppercase |
| `body-lg` | Inter | Cairo | `16px / 24px` | `400` |
| `body-md` | Inter | Cairo | `14px / 20px` | `400` |
| `body-sm` | Inter | Cairo | `12px / 16px` | `400` |

> Note: In Arabic (`dir="rtl"`), disable excessive letter-spacing (`letter-spacing: 0`) on Arabic text so cursive letter joins render cleanly.

---

## 3. Elevation, Bevels & Sharp Geometry

- **Zero Default Radius**: Standard cards, buttons, inputs, and table containers use `0px` (`rounded-none`).
- **45° Chamfered Cut (`.volt-chamfer`)**:
  ```css
  .volt-chamfer {
    clip-path: polygon(0 0, calc(100% - 8px) 0, 100% 8px, 100% 100%, 0 100%);
  }
  [dir="rtl"] .volt-chamfer {
    clip-path: polygon(8px 0, 100% 0, 100% 100%, 0 100%, 0 8px);
  }
  ```
- **Tier 1 Panel**: `bg-surface-low border border-volt-border`.
- **Tier 2 Active Bevel**: Top/start highlight `border-t-zinc-700 border-s-zinc-700` paired with bottom/end depth.
- **Tier 3 Emergency / Modal Halo**: `shadow-[0_0_24px_-4px_rgba(224,27,27,0.35)]`.
- **Freeze State Luminescence**: `border-secondary-container/60 shadow-[0_0_20px_-4px_rgba(56,189,248,0.2)]`.
