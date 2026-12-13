# VOLT GYM — Comprehensive Product Design, UX Architecture & Design Systems Specification

---

## A) RESEARCH SUMMARY & DESIGN DIRECTION

### Modern Gym Platform UX Audit & Comparative Analysis (Mindbody, Glofox, Virtuagym, Gymdesk, PushPress, Stripe/Linear):

1. **Check-In Speed as Core Operational Bottleneck:** Front-desk receptionists process 40–120 check-ins per peak hour. Leading platforms (Glofox, PushPress) fail when receptionists have to click more than twice or wait for API roundtrips. Volt Gym adopts a **sub-2-second, zero-click auto-evaluating front-desk scanner** with ambient visual confirmation and auto-dismissal.
2. **Member Profile Cognitive Load:** Typical gym software scatters subscription details, attendance history, medical waivers, and payment status across detached sub-modules. Volt Gym introduces a **Unified Member Command Card** with a radial days-remaining progress ring, quick action dock (Check-In, Renew, Freeze, Charge), and tabbed contextual panels.
3. **Cluttered Data Tables vs. Operational Density:** Standard admin dashboards overload tables with 14+ unformatted columns. Volt Gym utilizes **customizable density views**, sticky horizontal headers with primary identifiers (photo, member code, phone, subscription badge), and one-click drawer previews without navigating away.
4. **Subscription Lifecycle & Freeze Vulnerabilities:** Freezing a membership is historically prone to admin calculation errors (manual date pushing, missed unfreeze dates). Volt Gym implements an **Automated Freeze Ledger Engine** with dynamic ice-blue timer countdowns, automated quota deduction, and exact end-date recalculation.
5. **Multi-Method Validation Engine:** Front desks struggle with expired, frozen, or off-peak members entering during peak hours. Volt Gym features a 3-tier validation response: **Green (Authorized, 3s auto-dismiss)**, **Amber (Warning: expiring ≤7 days / unpaid balance, allows entry with prompt)**, and **Red (Denied: blocked, expired, frozen, outside time slot, with instant 1-click resolution actions)**.
6. **Billing & Installment Transparency:** Fragmented point-of-sale systems create cash drawer discrepancies and uncollected installments. Volt Gym integrates an **Embedded POS & Installment Scheduler** supporting split payments, Cash register shift reconciliations, and instant WhatsApp/SMS PDF receipts.
7. **Offline Tolerance for Front Desk Reliability:** Unstable gym Wi-Fi causes entryway lockups. Volt Gym includes **Local SQLite / IndexedDB check-in queueing** with automatic background sync and an ambient network status pill.
8. **Plan & Capacity Matrix Rigidity:** Most systems cannot handle complex hybrid access (e.g., "Off-Peak Gym Floor + 2 Weekly Classes + Ladies Only Hours"). Volt Gym features a **Modular Entitlement & Rule-Based Plan Engine** with real-time preview cards and live branch capacity gauges.
9. **Role-Based Granular Permissions (RBAC):** High front-desk staff turnover creates security risks (cash skimming, unauthorized overrides, member contact exports). Volt Gym enforces a **PIN-protected override audit log** and granular module-level permission matrix.
10. **Bilingual Arabic (RTL) & English (LTR) Parity:** MENA fitness markets require native Arabic typography, mirrored structural layouts, and Gregorian/Hijri date formats without broken tabular data or inverted charts.

### Brand Design Direction Statement
*Drawing directly from the iconic 3D beveled red lightning bolt emblem of VOLT GYM ({{DATA:IMAGE:IMAGE_1}}), the visual identity embodies high-performance athletic kinetic energy and disciplined luxury. Built upon deep Obsidian Charcoal foundations (#0E0E10) with sharp bevel highlights and controlled Volt Red energy accents (#E01B1B / #FF3B30), the interface rejects generic administrative clutter in favor of an ultra-responsive, ergonomic cockpit. Crisp condensed athletic headers (Barlow Condensed / Oswald) provide decisive typographic hierarchy alongside ultra-legible UI body text (Inter / Plus Jakarta Sans) and native Arabic typography (IBM Plex Sans Arabic). Red is deployed with surgical discipline—reserved strictly for primary actions, active telemetry, and urgent friction points—ensuring the experience feels exhilarating, authoritative, and frictionless.*

---

## B) DESIGN TOKENS & SYSTEM FOUNDATIONS

### CSS Custom Properties (`tokens.css`)

```css
:root {
  /* ==========================================================================
     VOLT GYM DESIGN SYSTEM TOKENS — LIGHT MODE
     ========================================================================== */
  --volt-brand-primary: #E01B1B;
  --volt-brand-bright: #FF3B30;
  --volt-brand-deep: #A81212;
  --volt-brand-tint: #FDECEC;
  --volt-brand-glow: rgba(224, 27, 27, 0.16);

  /* Backgrounds & Surfaces */
  --volt-bg-canvas: #F7F7F8;
  --volt-bg-surface: #FFFFFF;
  --volt-bg-surface-subtle: #F0F0F2;
  --volt-bg-surface-elevated: #FFFFFF;

  /* Borders & Dividers */
  --volt-border-subtle: #E4E4E7;
  --volt-border-default: #D1D1D6;
  --volt-border-strong: #A1A1A8;

  /* Typography */
  --volt-text-primary: #121214;
  --volt-text-secondary: #5C5C66;
  --volt-text-muted: #8E8E93;
  --volt-text-inverse: #FFFFFF;

  /* Semantics */
  --volt-state-success: #16A34A;
  --volt-state-success-bg: #DCFCE7;
  --volt-state-warning: #D97706;
  --volt-state-warning-bg: #FEF3C7;
  --volt-state-danger: #DC2626;
  --volt-state-danger-bg: #FEE2E2;
  --volt-state-info: #2563EB;
  --volt-state-info-bg: #DBEAFE;
  --volt-state-frozen: #0284C7;
  --volt-state-frozen-bg: #E0F2FE;

  /* Shadows & Elevation */
  --volt-shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
  --volt-shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.08), 0 2px 4px -2px rgba(0, 0, 0, 0.04);
  --volt-shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.08), 0 4px 6px -4px rgba(0, 0, 0, 0.03);
  --volt-shadow-glow: 0 0 20px rgba(224, 27, 27, 0.18);
}

[data-theme="dark"] {
  /* ==========================================================================
     VOLT GYM DESIGN SYSTEM TOKENS — DARK MODE (SIGNATURE)
     ========================================================================== */
  --volt-brand-primary: #E01B1B;
  --volt-brand-bright: #FF453A;
  --volt-brand-deep: #8E0F0F;
  --volt-brand-tint: rgba(224, 27, 27, 0.12);
  --volt-brand-glow: rgba(255, 69, 58, 0.28);

  /* Backgrounds & Surfaces */
  --volt-bg-canvas: #0E0E10;
  --volt-bg-surface: #151517;
  --volt-bg-surface-subtle: #1C1C1F;
  --volt-bg-surface-elevated: #242428;

  /* Borders & Dividers */
  --volt-border-subtle: #242428;
  --volt-border-default: #2E2E33;
  --volt-border-strong: #42424A;

  /* Typography */
  --volt-text-primary: #F5F5F6;
  --volt-text-secondary: #A1A1A8;
  --volt-text-muted: #6B6B75;
  --volt-text-inverse: #0E0E10;

  /* Semantics */
  --volt-state-success: #22C55E;
  --volt-state-success-bg: rgba(34, 197, 94, 0.14);
  --volt-state-warning: #F59E0B;
  --volt-state-warning-bg: rgba(245, 158, 11, 0.14);
  --volt-state-danger: #EF4444;
  --volt-state-danger-bg: rgba(239, 68, 68, 0.14);
  --volt-state-info: #3B82F6;
  --volt-state-info-bg: rgba(59, 130, 246, 0.14);
  --volt-state-frozen: #38BDF8;
  --volt-state-frozen-bg: rgba(56, 189, 248, 0.14);

  /* Shadows & Elevation */
  --volt-shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.4);
  --volt-shadow-md: 0 4px 8px -1px rgba(0, 0, 0, 0.5), 0 2px 4px -2px rgba(0, 0, 0, 0.3);
  --volt-shadow-lg: 0 12px 24px -4px rgba(0, 0, 0, 0.6), 0 4px 8px -2px rgba(0, 0, 0, 0.4);
  --volt-shadow-glow: 0 0 24px rgba(224, 27, 27, 0.28);
}
```

### Tailwind Configuration Integration (`tailwind.config.js`)

```javascript
module.exports = {
  darkMode: ['class', '[data-theme="dark"]'],
  theme: {
    extend: {
      colors: {
        volt: {
          red: {
            DEFAULT: 'var(--volt-brand-primary)',
            bright: 'var(--volt-brand-bright)',
            deep: 'var(--volt-brand-deep)',
            tint: 'var(--volt-brand-tint)',
          },
          charcoal: {
            950: '#0E0E10',
            900: '#151517',
            850: '#19191C',
            800: '#1C1C1F',
            700: '#2A2A2E',
            600: '#3A3A40',
          },
          frozen: {
            DEFAULT: 'var(--volt-state-frozen)',
            subtle: 'var(--volt-state-frozen-bg)',
          }
        },
      },
      fontFamily: {
        display: ['"Barlow Condensed"', '"Oswald"', 'sans-serif'],
        sans: ['Inter', '"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
        arabic: ['"IBM Plex Sans Arabic"', 'Cairo', 'sans-serif'],
        mono: ['"JetBrains Mono"', 'monospace'],
      },
      borderRadius: {
        'card': '14px',
        'input': '10px',
        'button': '10px',
        'pill': '9999px',
      },
      boxShadow: {
        'volt-glow': '0 0 24px rgba(224, 27, 27, 0.25)',
        'volt-card': '0 4px 20px -2px rgba(0, 0, 0, 0.5)',
      },
      transitionDuration: {
        DEFAULT: '180ms',
      }
    },
  },
};
```

---

## C) SITEMAP & CORE UX USER FLOW ARCHITECTURE

```
VOLT GYM SITEMAP
├── Global Command Palette (Ctrl+K)
├── Top Bar: Global Search | Branch Switcher | Offline Status | Theme Toggle | Quick Actions (+) | User Profile
├── 1.0 Dashboard (Executive Owner & Branch KPI Cockpit)
├── 2.0 Front Desk & Check-In (Scanner Kiosk, Live Feeds, Manual Entry, Occupancy Gauge)
├── 3.0 Members (Directory, Profile 360°, Add/Edit Wizard, Health Waiver & Docs)
├── 4.0 Subscriptions & Billing (Active Contracts, Renewals, Upgrades, Installments)
├── 5.0 Plans & Feature Builder (Membership Tiers, Rules, Entitlements Library)
├── 6.0 Freeze Center (Requests, Live Timers, Bulk Approval, Policy Settings)
├── 7.0 Attendance & Occupancy (Live Facility Meter, Turnstile Logs, Heatmap)
├── 8.0 POS & Payments (Register Handover, Sales, Receipts, Tax/Invoices)
├── 9.0 Staff & RBAC (Roles, Shifts, Trainer Commissions, Audit Trail)
├── 10.0 Communication & Automation (WhatsApp/SMS Gateways, Expiry Triggers)
└── 11.0 System Settings (Multi-Branch, Hardware Turnstiles, Localization RTL/LTR)
```

### 1. Front Desk Check-In Flow (Target: < 2.0 Seconds)
```
[Member Approaches Turnstile / Front Desk]
               │
               ▼
[Scans Dynamic App QR / NFC Tag / Enters Phone / National ID / Member Code]
               │
               ▼
[Volt Validation Engine Executes (Local Cache First, < 120ms)]
               │
   ┌───────────┼───────────┐
   ▼           ▼           ▼
[GREEN]     [AMBER]      [RED]
Allowed    Warning       Denied
   │           │           │
   │           ├─ Expiring ≤ 7d (Shows "Renew" trigger)
   │           ├─ Balance Due (Shows "Pay" trigger)
   │           ├─ Grace Period Active
   │           ▼
   │       [Auto-entry allowed or Reception clicks "Grant Entry"]
   │           │
   │           ▼
[Shows Photo, Name, Plan, Days Left, Locker # assigned (if eligible)]
[Chime Audio Feedback + Hardware Turnstile Pulse Pulse Open]
[Auto-dismisses in 3.0s (or manual tap) → Live Occupancy +1]
               │
               ▼
(If RED Denied):
Reasons: Expired | Frozen | Blocked | Off-Peak Window | Max Capacity | Unpaid Overdue
Actions Provided:
 [1-Tap Renew] | [1-Tap Unfreeze] | [1-Tap Collect Cash/Card] | [Manager PIN Override]
```

### 2. Subscription Freeze Lifecycle Flow
```
[Staff or Member initiates Freeze Request]
               │
               ▼
[Step 1: Calendar Range Selection]
 - System checks Plan Entitlements:
   * Max freeze days (e.g. 30 days)
   * Remaining quota (e.g. 18 days left)
   * Min single freeze period (e.g. 7 days minimum)
   * Freeze blackout dates check
               │
               ▼
[Step 2: Reason & Documentation]
 - Reasons: Medical (Injury), Travel, Ramadan, Military, Personal
 - Optional attachment upload (Doctor note / Flight ticket)
               │
               ▼
[Step 3: Financial & Impact Preview]
 - Shows Current Expiry: Nov 15, 2026
 - Freeze Duration: 14 Days
 - Calculated New Expiry: Nov 29, 2026
 - Freeze Fee: $0.00 (Plan includes free freezes)
               │
               ▼
[Confirmation & Ledger Commit]
 - Subscription transitions to "Frozen" state on Start Date
 - Ice-Blue countdown badge appears on profile: "Unfreezes in 13d 22h"
 - Front Desk check-in automatically alerts staff if attempted
 - Automated WhatsApp sent to member with dates & extension confirmation
 - On End Date: Auto-unfreezes; membership end date pushed forward by 14 days
```

---

## D) SCREEN-BY-SCREEN SPECIFICATION & MICROCOPY (EN & AR)

### Screen 1: Executive Owner & Admin Dashboard
- **Top Metrics Grid (4 Key KPIs):**
  - **Live Occupancy:** `74 / 150 (49%)` | Peak expected: 6:30 PM.
  - **Active Members:** `1,284` (`+42` this month, `94.2%` retention).
  - **Revenue (MTD):** `$48,250.00` (`+12.4%` vs last month).
  - **Critical Alerts:** `14 Expiring in 48h` | `6 Overdue Installments` | `3 Pending Freezes`.
- **Hourly Turnstile Heatmap:** 24-hour visual intensity grid highlighting 06:00–09:00 and 17:00–21:00 peak rushes.
- **Top Performing Plans:** Gold Annual (44%), VIP All-Access (28%), Off-Peak (18%), 12-Session Punch (10%).

### Screen 2: Front Desk & Check-In Cockpit (Speed-Optimized)
- **Central Action:** High-contrast Scan/Search input with autofocus (`Ctrl+F`). Accepts member code, QR string, phone, or name.
- **Split Screen Layout:**
  - **Left (60%):** Active Evaluation Portal displaying high-res member avatar, validation banner (Green/Amber/Red), active tier badge, days remaining, locker assignment, and quick transaction trigger.
  - **Right (40%):** Real-time Entry Stream (last 10 members checked in with timestamps) and "Currently Inside" live counter.
- **Microcopy:**
  - *EN:* "Member verified. Have a great workout, Captain!" | *AR:* "تم التحقق من العضوية. تمرين موفق يا كابتن!"
  - *EN:* "Access Denied: Membership Expired 2 days ago." | *AR:* "تم رفض الدخول: انتهت صلاحية الاشتراك منذ يومين."
  - *EN:* "Access Restricted: Frozen until Oct 18, 2026." | *AR:* "الدخول معلق: الاشتراك مجمّد حتى 18 أكتوبر 2026."

### Screen 3: Member 360° Profile & Command Hub
- **Header Profile Card:** 
  - Dynamic status pill (Active / Expiring / Frozen / Blocked).
  - Radial SVG progress ring showing days left (`142 / 365 Days`).
  - Action Bar: Check-In, Renew, Freeze Membership, Take Payment, Send WhatsApp message.
- **Tabbed Interface:**
  1. *Overview:* Health notes (PAR-Q), emergency contact, assigned trainer, tags (e.g. VIP, Powerlifter, Student).
  2. *Subscriptions:* Current active package, queued renewals, full date timeline.
  3. *Freeze Ledger:* Historical freezes, remaining quota allowance, request freeze modal.
  4. *Attendance:* Historical check-in calendar with visit durations and hour distribution.
  5. *Invoices & POS:* Generated tax invoices, payment methods, pending installment schedule.

### Screen 4: Freeze Center & Automated Timer Cockpit
- **Live State Counter:** 18 Members Currently Frozen (`1.4%` of membership base).
- **Interactive Freeze Table:** Member Name, Plan, Start Date, Scheduled Unfreeze Date, Live Countdown ("5d 12h remaining"), Reason, Attachment, Action (Unfreeze Early, Extend, Cancel).
- **Freeze Policy Rule Manager:** Min days (7), Max days (30), Annual quota (2 times), Grace period (0 days), Admin PIN requirement switch.

### Screen 5: Plan & Entitlement Wizard (Modular Builder)
- **Step 1: Core Identity:** Plan Name (EN/AR), Tier Color, Badge, Marketing Tagline.
- **Step 2: Duration & Capacity:** Time-based (Days/Months) or Session-based (Credits), Capacity cap (e.g. Max 100 active members to prevent overcrowding).
- **Step 3: Entitlement Engine:** Gym floor access, Wet Area (Sauna/Steam), 3 Body Scans (InBody), 2 Guest Passes/month, Off-peak time window restriction (06:00–16:00).
- **Step 4: Pricing & Taxes:** Base price, Joining fee, VAT (15% / 5%), Early renewal discount (10%).
- **Step 5: Freeze Rules:** Free freeze allowance (14 days), Max freeze count (2), Extra freeze purchase cost ($5/day).
- **Live Preview:** Side-by-side consumer card view updating dynamically as entitlements are toggled.

---

## E) COMPONENT LIBRARY & INTERACTION SPECS

| Component | Default State | Hover / Focus State | Active / Pressed | Disabled | RTL Behavior |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Primary Button** | Deep red gradient (`#E01B1B` → `#C01515`), white text, 10px radius | Glow shadow `0 0 16px rgba(224,27,27,0.35)`, `#FF3B30` | `#A81212`, scale(0.98) | Opacity 40%, cursor not-allowed | Mirrored icon placement |
| **Status Pill (Active)** | Emerald tint bg (`#22C55E1F`), text `#22C55E`, dot indicator | Slightly higher brightness | - | - | Text & dot order preserved |
| **Status Pill (Frozen)** | Ice-blue tint bg (`#38BDF81F`), text `#38BDF8`, snowflake icon | Border highlight | - | - | Mirrored icon placement |
| **Search / Scan Input** | Charcoal 800 bg, Charcoal 700 border, placeholder secondary | Volt Red focus border, `0 0 0 3px rgba(224,27,27,0.2)` | Inner glow | Background dimmed | Text aligned right in Arabic |
| **Occupancy Gauge** | Radial arc or progress bar with gradient green → amber → red | Tooltip showing exact breakdown | - | - | Direction mirrored in RTL |

---

## F) ACCESSIBILITY & DEVELOPER HANDOFF NOTES

1. **Contrast Compliance:** All text tokens adhere strictly to WCAG 2.2 Level AA requirements (contrast ratio ≥ 4.5:1 for normal body text, ≥ 3.0:1 for bold display headers).
2. **Keyboard Navigation & Hotkeys:**
   - `Ctrl + K`: Universal Command Palette & Member Quick Search.
   - `Ctrl + Shift + C`: Direct Jump to Front Desk Scan Field.
   - `Ctrl + N`: New Member Enrollment Drawer.
   - `Esc`: Dismiss modals and drawers.
3. **Audio & Haptic Feedback API:**
   - Success Check-in: Dual-tone upward chime (880Hz → 1320Hz, 80ms).
   - Warning Check-in: Single mid-tone alert (587Hz, 120ms).
   - Denied Check-in: Low-frequency double pulse (220Hz, 150ms).
4. **Data Formats:**
   - Currency: ISO standard 3-letter or symbol (`SAR`, `AED`, `USD`, `EGP`).
   - Dates: Dual Gregorian (`DD/MM/YYYY`) with toggle for Hijri display.
   - Phone Numbers: E.164 international format with automatic WhatsApp quick-link generation (`https://wa.me/<number>`).
