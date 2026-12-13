---
name: Obsidian Kinetic Athletic Luxury
colors:
  surface: '#131315'
  surface-dim: '#131315'
  surface-bright: '#39393b'
  surface-container-lowest: '#0e0e10'
  surface-container-low: '#1b1b1d'
  surface-container: '#1f1f21'
  surface-container-high: '#2a2a2c'
  surface-container-highest: '#353437'
  on-surface: '#e5e1e4'
  on-surface-variant: '#e7bdb7'
  inverse-surface: '#e5e1e4'
  inverse-on-surface: '#303032'
  outline: '#ae8883'
  outline-variant: '#5d3f3b'
  surface-tint: '#ffb4aa'
  primary: '#ffb4aa'
  on-primary: '#690003'
  primary-container: '#e01b1b'
  on-primary-container: '#fff6f5'
  inverse-primary: '#c0000c'
  secondary: '#7bd0ff'
  on-secondary: '#00354a'
  secondary-container: '#00a6e0'
  on-secondary-container: '#00374d'
  tertiary: '#ffb4aa'
  on-tertiary: '#690003'
  tertiary-container: '#de211c'
  on-tertiary-container: '#fff6f4'
  error: '#ffb4ab'
  on-error: '#690005'
  error-container: '#93000a'
  on-error-container: '#ffdad6'
  primary-fixed: '#ffdad5'
  primary-fixed-dim: '#ffb4aa'
  on-primary-fixed: '#410001'
  on-primary-fixed-variant: '#930007'
  secondary-fixed: '#c4e7ff'
  secondary-fixed-dim: '#7bd0ff'
  on-secondary-fixed: '#001e2c'
  on-secondary-fixed-variant: '#004c69'
  tertiary-fixed: '#ffdad5'
  tertiary-fixed-dim: '#ffb4aa'
  on-tertiary-fixed: '#410001'
  on-tertiary-fixed-variant: '#930005'
  background: '#131315'
  on-background: '#e5e1e4'
  surface-variant: '#353437'
typography:
  display-lg:
    fontFamily: Barlow Condensed
    fontSize: 56px
    fontWeight: '800'
    lineHeight: 60px
    letterSpacing: 0.02em
  display-lg-mobile:
    fontFamily: Barlow Condensed
    fontSize: 40px
    fontWeight: '800'
    lineHeight: 44px
    letterSpacing: 0.02em
  headline-xl:
    fontFamily: Barlow Condensed
    fontSize: 36px
    fontWeight: '700'
    lineHeight: 40px
    letterSpacing: 0.01em
  headline-xl-mobile:
    fontFamily: Barlow Condensed
    fontSize: 28px
    fontWeight: '700'
    lineHeight: 32px
    letterSpacing: 0.01em
  headline-lg:
    fontFamily: Barlow Condensed
    fontSize: 24px
    fontWeight: '700'
    lineHeight: 28px
    letterSpacing: 0.01em
  headline-md:
    fontFamily: Barlow Condensed
    fontSize: 20px
    fontWeight: '600'
    lineHeight: 24px
    letterSpacing: 0.02em
  body-lg:
    fontFamily: Inter
    fontSize: 16px
    fontWeight: '400'
    lineHeight: 24px
  body-md:
    fontFamily: Inter
    fontSize: 14px
    fontWeight: '400'
    lineHeight: 20px
  body-sm:
    fontFamily: Inter
    fontSize: 12px
    fontWeight: '400'
    lineHeight: 16px
  label-lg:
    fontFamily: Barlow Condensed
    fontSize: 15px
    fontWeight: '700'
    lineHeight: 18px
    letterSpacing: 0.08em
  label-md:
    fontFamily: Barlow Condensed
    fontSize: 13px
    fontWeight: '600'
    lineHeight: 16px
    letterSpacing: 0.06em
  label-sm:
    fontFamily: Barlow Condensed
    fontSize: 11px
    fontWeight: '600'
    lineHeight: 14px
    letterSpacing: 0.08em
spacing:
  gutter: 1rem
  gutter-desktop: 1.5rem
  margin: 1rem
  margin-desktop: 2rem
  space-xs: 0.25rem
  space-sm: 0.5rem
  space-md: 1rem
  space-lg: 1.5rem
  space-xl: 2rem
---

## Brand & Style

This design system establishes an aggressive, high-precision aesthetic tailored for elite athletic management. It merges modern technical luxury with high-performance telemetry, inspired directly by an angular 3D beveled lightning emblem. 

### Brand Personality & Target Audience
- **Tone**: Kinetic, disciplined, elite, high-precision, commanding.
- **Audience**: Luxury health club operators, athletic directors, strength coaches, and concierge receptionists executing split-second desk check-ins.
- **Emotional Response**: Raw physical power restrained by technical precision—communicating structural permanence, high stakes, and instant responsiveness.

### Design Movement: Technical Brutal-Luxury
A hybrid of technical brutalism and high-end automotive telemetry. Interfaces avoid gentle, rounded conventions in favor of sharp, angular silhouettes, faceted bevel highlights, structural framing, high-density data surfaces, and deep obsidian depth punctuated by electric warning and status hues.

## Colors

The palette is engineered primarily for an aggressive, low-glare dark environment optimized for high-contrast visibility under gym floor lighting and front-desk monitors, with an ultra-clean neutral grey light mode for back-office accounting.

### Dark Mode (Primary Palette)
- **Base Surfaces**:
  - `Surface Obsidian`: `#0E0E10` (Primary canvas background)
  - `Surface Carbon`: `#151517` (Cards, drawers, navigation rails)
  - `Surface Titanium`: `#1C1C1F` (Elevated components, table headers, modals)
  - `Surface Steel Stroke`: `#2A2A2E` (Structural borders, dividers, bounding boxes)
- **Kinetic Accents**:
  - `Volt Red Core`: `#E01B1B` (Primary brand action, critical alerts, live occupancy caps)
  - `Volt Red Glow`: `#FF3B30` (Hover states, active lightning glyph highlights)
  - `Ice Blue Freeze`: `#38BDF8` (Membership freeze states, cold plunge metrics, recovery telemetry)
- **Data States**:
  - `Success`: `#22C55E` (Check-in verified, active gate clearance)
  - `Warning`: `#F59E0B` (Payment pending, renewal approaching)
  - `Danger`: `#E01B1B` (Delinquent subscription, unauthorized access)

### Light Mode Fallback
- `Surface Light Ground`: `#F7F7F8`
- `Surface Light Raised`: `#FFFFFF`
- `Surface Light Border`: `#E4E4E7`
- `Text Heavy`: `#0E0E10`
- `Text Subdued`: `#52525B`

## Typography

Typography prioritizes fast scannability during split-second reception workflows and hardware terminal validation.

### Typographic Hierarchy
- **Headlines & Metric Readouts (`Barlow Condensed`)**: Uppercase-driven, athletic, and compact. High vertical cadence allows massive operational numbers (e.g., live occupancy "284/300") without excessive horizontal consumption.
- **Data Tables & Administrative Prose (`Inter`)**: Neutral, utilitarian, optimized for dense administrative member data, audit records, and contracts.
- **Bilingual Strategy (Arabic - `IBM Plex Sans Arabic`)**: For Arabic locales, replace headlines and labels with `IBM Plex Sans Arabic` set to Bold/SemiBold. Body copy maps 1:1 using medium and regular weights, preserving horizontal baseline parity with Latin numbers.

## Layout & Spacing

The layout is built on a high-density, 12-column fluid grid system engineered for terminal displays, wall-mounted operational displays, and point-of-sale tablets.

### Responsive Breakpoints & Reflow
- **Desktop / Terminal (>1280px)**: 12 columns, 24px (`space-lg`) gutters, 32px (`space-xl`) outer margin. Front desk operates on a fixed split: 35% check-in feed and rapid RFID scanner, 65% interactive capacity/member management workspace.
- **Tablet / Counter POS (768px - 1279px)**: 8 columns, 16px (`space-md`) gutters, 24px (`space-lg`) margin. Check-in actions convert into persistent lower sheets or docked drawer modes.
- **Mobile Handheld (<768px)**: 4 columns, 12px gutters, 16px (`space-md`) margin. Single-column stacked telemetry cards with edge-to-edge scanner triggers.

## Elevation & Depth

Visual hierarchy does not use diffuse, floating drop shadows. Instead, it relies on beveled edge reflections, layered surface contrast, and controlled directional luminescence.

### Elevation Tiers
- **Tier 0 (Floor)**: `#0E0E10` canvas. Zero elevation.
- **Tier 1 (Panels & Data Grids)**: `#151517` backed with a 1px solid stroke of `#2A2A2E`.
- **Tier 2 (Active Cards & Overlays)**: `#1C1C1F` featuring a dual-layer beveled border: top/left border 1px solid `#3F3F46`, bottom/right border 1px solid `#18181B`.
- **Tier 3 (Modals & Emergency Actions)**: `#1C1C1F` anchored with an intense hard-edge halo: `0 0 24px -4px rgba(224, 27, 27, 0.35)`.

### Freeze State Depth
Membership freeze instances override neutral bevels with an ice-blue luminescence: an ambient edge illumination using `rgba(56, 189, 248, 0.15)` and crisp 1px strokes of `#38BDF8`.

## Shapes

The shape system is strictly sharp (`roundedness: 0`), taking direct inspiration from the beveled edges of the lightning bolt emblem.

### Edge Geometry
- Standard elements use exact `0px` radius for a chisel-cut, structural aesthetic.
- Interactive cards, scan badges, and active state containers incorporate intentional 45-degree chamfered cuts (clip-path `polygon(...)`) on top-right or bottom-left corners (4px to 8px chamfers) to reinforce athletic armor framing.

## Components

### Buttons
- **Primary (Volt Shock)**: Background `#E01B1B`, text `#FFFFFF`, font `Barlow Condensed` Bold, uppercase, letter-spacing `0.08em`. Hover transitions to `#FF3B30` with a sharp inset top highlight `inset 0 1px 0 rgba(255, 255, 255, 0.3)`. No rounded corners.
- **Secondary (Obsidian Core)**: Background `#1C1C1F`, border 1px solid `#2A2A2E`, text `#FFFFFF`. Hover reveals a 1px solid `#E01B1B` border.
- **Freeze Action**: Background `transparent`, border 1px solid `#38BDF8`, text `#38BDF8`. Hover fills with `rgba(56, 189, 248, 0.1)`.

### Chips & Status Badges
- Displayed in all-caps micro-type (`label-sm`).
- **Live Active**: Border 1px solid `#22C55E`, background `rgba(34, 197, 94, 0.1)`, text `#22C55E`, accompanied by a 4px square pulsing green beacon.
- **Frozen**: Border 1px solid `#38BDF8`, background `rgba(56, 189, 248, 0.12)`, text `#38BDF8`.
- **Delinquent**: Border 1px solid `#E01B1B`, background `rgba(224, 27, 27, 0.15)`, text `#FF3B30`.

### Form Inputs & Search Terminals
- Background `#0E0E10`, border 1px solid `#2A2A2E`, text `#FFFFFF`.
- Focus state instantly replaces border with 1px solid `#E01B1B` and an inner technical glow: `inset 0 0 0 1px #E01B1B`.
- Integrated scan-ready indicators: NFC/Barcode barcode targets feature bracketed corner marks (`┌ ┐ └ ┘`).

### Checkboxes & Radios
- Square 16px geometry (`0px` border radius).
- Unchecked: `#151517` background with `#2A2A2E` 1px border.
- Checked: `#E01B1B` solid fill with an angular white lightning-style check stroke.

### Data Cards & Live Occupancy Gauge
- `#151517` surface with 1px `#2A2A2E` bounding border.
- Occupancy gauges utilize segmented mechanical progress bars rather than smooth curves: blocks of 20 segments filling progressively from white to `#FF3B30` when exceeding 90% facility capacity.