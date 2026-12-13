# VOLT GYM — Master Prompt Pack (v2 — with Layout Reference)

Complete, copy-paste-ready prompts for building the **Volt Gym** gym management system.
Last verified: 3 Oct 2026 (Laravel 13.x, Filament 5.x, Livewire 4, PHP 8.3–8.5).

**New in v2:** Part 0 adds the **preferred layout reference** (attached image) and a Layout Spec that is injected into the design prompt, the Stitch prompts and the Laravel/Filament build prompt, so every tool reproduces the layout you like using the Volt Gym brand.

## Contents

0. [Part 0 — Layout Reference (the design I like)](#part-0--layout-reference-the-design-i-like) (attach the image everywhere)
1. [Part 1 — UI/UX Design Prompt](#part-1--uiux-design-prompt) (any AI / design tool)
2. [Part 2 — Laravel + Filament Build Prompt](#part-2--laravel--filament-build-prompt) (Claude Code / IDE agent)
3. [Part 3 — Google Stitch Prompts](#part-3--google-stitch-prompts) (Prompt 0 to Prompt 11 + how to run)

Recommended order: Part 1 (design direction) → Part 3 (generate and review screens in Stitch) → Part 2 (build the system, using the Stitch screens as visual references).

---

# Part 0 — Layout Reference (the design I like)

The layout you like is provided as an **image**. Every prompt in this pack now contains a `LAYOUT REFERENCE` block that tells the AI to treat that image as the primary structural reference (where things are placed, how dense it is, how cards/tables/navigation are arranged) while the **Volt Gym brand** (red/charcoal palette, fonts, Frozen = ice-cyan, Light + Dark, AR/EN RTL) is applied on top.

## 0.1 How to use the image

| Tool | What to do |
|---|---|
| **Google Stitch** | Upload the layout image as input (Stitch can interpret screenshots and wireframes), then paste Prompt 0. Keep the image attached for each batch; if a batch drifts, re-attach it and say "match the attached layout". |
| **Claude / ChatGPT / v0 / Lovable** | Attach the image in the same message as Part 1 (or the Stitch prompts). |
| **Claude Code / IDE agent (Part 2)** | Save the image in the repo (for example `docs/design/layout-reference.png`) and tell the agent to read it before building the Filament theme, shell and dashboard. |

## 0.2 Layout Extraction Prompt (run once with the image attached)

```
Analyze the attached UI image and write a precise LAYOUT SPEC that a designer or developer can reproduce without seeing the image. Do not describe colors or brand (they will be replaced by the Volt Gym brand); describe STRUCTURE only:
1. App shell: sidebar position (left/right/none), width (expanded/collapsed px), top bar presence and what it contains, breadcrumb/page-title area, footer.
2. Grid: number of columns, gutters, max content width, section order from top to bottom.
3. Navigation: grouping, icon + label style, active-state treatment, secondary navigation (tabs, pills, sub-menus).
4. Dashboard composition: where KPI cards sit, how many per row, chart sizes and positions, tables/lists placement, right-hand panels.
5. Cards: radius, padding, header pattern (title + action), shadow/border style, density.
6. Tables/lists: row height, avatar/status placement, action column pattern, filter bar position, pagination.
7. Forms: label position, field grouping, column count, sticky action bar, stepper/wizard pattern.
8. Components worth copying: search bar, profile/user menu, notification bell, badges, progress rings, charts style.
9. Spacing/density: compact, comfortable or spacious; base unit.
10. Responsive behavior visible or implied (collapsing sidebar, stacked cards).
11. Three things that make this layout feel good (so they are preserved).
Return the result as a structured list using the section names above.
```

## 0.3 Layout Spec (fill in from the image)

> Paste the output of the Layout Extraction Prompt here. If you send the image to Claude in the chat, ask for "fill Part 0.3 from my image" and it will complete this table and update the prompts.

| Area | Preferred layout (from image) |
|---|---|
| Sidebar | `[position / width / collapsed width / grouping / active style]` |
| Top bar | `[search, branch switcher, language, theme, notifications, profile — placement]` |
| Page header | `[title, breadcrumbs, primary action placement]` |
| Content grid | `[columns, gutters, max width]` |
| Dashboard | `[KPI row, charts, tables, side panel arrangement]` |
| Cards | `[radius, padding, header pattern, border/shadow]` |
| Tables | `[row height, avatars, status pills, filters, actions]` |
| Forms | `[labels, columns, steppers, sticky actions]` |
| Density | `[compact / comfortable / spacious]` |
| Signature details | `[the 3 things to preserve]` |

## 0.4 Layout fidelity rules (applied by every prompt)

1. **Structure from the image, identity from Volt Gym.** Copy placement, proportions, grouping and density; replace colors, logo, type and icons with the Volt Gym system.
2. **Do not copy the image's content, brand or copyrighted artwork** (names, logos, illustrations); use the Volt Gym data bible.
3. **Keep the same shell on every screen** so navigation links and the prototype stay consistent.
4. **Adapt, do not break:** where the image layout conflicts with Light/Dark, RTL mirroring, tablet/mobile behavior or 44–48 px touch targets, keep the layout idea and adjust the details.
5. **Front Desk exception:** the reception tablet screens may simplify the shell (icon rail, large scan bar) while keeping the image's card/spacing/typographic rhythm.
6. If the image shows only one screen type (for example a dashboard), extrapolate the same shell, card and table language to all other screens.

## 0.5 Reusable `LAYOUT REFERENCE` block (already inserted below; reuse anywhere)

```
LAYOUT REFERENCE
An image of my preferred layout is attached. Treat it as the primary structural reference: reproduce its app shell (sidebar, top bar, page header), content grid, card arrangement, table/list pattern, spacing and density on every screen. Apply the Volt Gym brand on top of it (red/charcoal palette, condensed display + Inter + Arabic font, Frozen = ice-cyan, Light + Dark, AR/EN RTL). Copy structure only, never the image's brand, text or artwork. Where the layout conflicts with RTL, tablet/mobile or accessibility, keep the idea and adapt the details.
```

---

# Part 1 — UI/UX Design Prompt

```
ROLE
You are a Principal Product Designer + UX Architect + Design Systems Lead with 15+ years designing premium SaaS dashboards (fitness, fintech, ERP). Design the COMPLETE UI/UX for "VOLT GYM", a Gym Management System. The output must feel premium, bold, modern and custom-made. Generic, templated, "bootstrap-looking" or default-admin-panel designs are NOT acceptable.

LAYOUT REFERENCE
An image of my preferred layout is attached. Treat it as the primary structural reference: reproduce its app shell (sidebar, top bar, page header), content grid, card arrangement, table/list pattern, spacing and density on every screen. Apply the Volt Gym brand on top of it (red/charcoal palette, condensed display + Inter + Arabic font, Frozen = ice-cyan, Light + Dark, AR/EN RTL). Copy structure only, never the image's brand, text or artwork. Where the layout conflicts with RTL, tablet/mobile or accessibility, keep the idea and adapt the details. If a LAYOUT SPEC (Part 0.3) is provided, follow it exactly.

════════════════════════════════════════
0) RESEARCH PHASE (do this first)
════════════════════════════════════════
Before designing, analyze the current UI/UX patterns of leading gym and membership platforms (Mindbody, Glofox, Virtuagym, TeamUp, Gymdesk, PushPress, WodBuster, Hevy Coach, Stripe/Linear-style dashboards). Summarize in 10 bullets:
- What modern gym UIs do well (check-in speed, member profile, quick actions)
- Common UX pain points (cluttered tables, too many clicks, poor mobile reception use)
- What to adopt and what to improve for Volt Gym
Then apply the findings to the design.

════════════════════════════════════════
1) BRAND & VISUAL IDENTITY (from the logo)
════════════════════════════════════════
Logo: a 3D red lightning-bolt "V" over bold condensed "VOLT" with "GYM" below, on a deep charcoal-black background. Energy, power, speed, intensity.

Color tokens (derive and refine; keep contrast WCAG AA):
- Brand Red (primary):        #E01B1B
- Volt Red Bright (hover/glow): #FF3B30
- Deep Red (pressed):          #A81212
- Red Tint (light-mode surface accents): #FDECEC
- Charcoal 950 (dark bg):      #0E0E10
- Charcoal 900 (dark surface): #151517
- Charcoal 800 (dark card):    #1C1C1F
- Charcoal 700 (dark border):  #2A2A2E
- Neutral 50 (light bg):       #F7F7F8
- White (light card):          #FFFFFF
- Text dark mode: #F5F5F6 / secondary #A1A1A8
- Text light mode: #121214 / secondary #5C5C66
- Semantic: Success #22C55E, Warning #F59E0B, Info #3B82F6, Danger #EF4444 (keep danger visually distinct from brand red using icon + label, never color alone)
- Freeze state color (ice blue): #38BDF8, so "Frozen" is instantly recognizable and never confused with brand red

Rules:
- Red is used with discipline: primary CTAs, active nav, key metrics, focus rings, charts' main series. Never flood screens with red.
- Subtle red glow/gradient (red → deep red) for hero cards and primary buttons; subtle inner highlights echoing the logo's 3D bevel.
- Typography: heading font bold condensed/sport style (e.g., "Barlow Condensed" / "Oswald" / "Bebas Neue" for display only), UI font "Inter" or "Plus Jakarta Sans"; Arabic: "IBM Plex Sans Arabic" / "Cairo" / "Tajawal". Define the full type scale (Display, H1–H4, Body L/M/S, Caption, Mono for IDs).
- Radius 12–16px cards, 10px inputs, 999px pills. Spacing on an 8pt grid. Elevation system (4 levels) with different treatment in light vs dark.
- Iconography: one consistent line icon set (Lucide / Phosphor), 1.75px stroke.
- Motion: 150–250ms ease-out micro-interactions, skeleton loaders, success check animation on check-in, count-up on KPIs. Respect prefers-reduced-motion.

════════════════════════════════════════
2) THEMING: LIGHT & DARK MODE
════════════════════════════════════════
- Dark mode is the signature (default); Light mode must feel equally premium, not an inverted afterthought.
- Provide token tables for both modes (background, surface, border, text, brand, states, chart palette).
- Theme toggle in the top bar + "System" option; persists per user.
- Charts, tables, badges, modals, toasts, empty states, and skeletons must be designed for BOTH modes.
- Show every key screen in both modes side by side.

════════════════════════════════════════
3) RESPONSIVE & PLATFORM STRATEGY
════════════════════════════════════════
Breakpoints: Mobile 360–639 / Tablet 640–1023 / Laptop 1024–1439 / Desktop 1440+
- Desktop: collapsible sidebar + top bar + content grid (12 col).
- Tablet: icon-rail sidebar, 8-col grid. Optimized for reception tablet in landscape.
- Mobile: bottom tab bar (5 max), sticky primary action, bottom sheets instead of modals, tables become card lists.
- Touch targets ≥ 44px. Thumb-zone placement for primary actions.
- Reception "Kiosk / Front Desk Mode": full-screen, large type, optimized for check-in speed with QR scanner / member search.
- Optional: Member-facing mobile web/app view (my plan, my QR, freeze request, attendance history).
- RTL/LTR: full Arabic (RTL) + English (LTR) support, mirrored layouts, mirrored icons where directional, numerals handling, bilingual labels, date formats (Gregorian + optional Hijri display).

════════════════════════════════════════
4) UX PRINCIPLES (every screen must follow)
════════════════════════════════════════
1. Max 3 clicks to any common task; Check-in in ≤ 2 seconds.
2. Global command palette / search (Ctrl+K): find member by name, phone, member ID, QR, national ID.
3. Quick Actions everywhere (Check-in, New Member, Renew, Freeze, Take Payment).
4. Progressive disclosure: simple by default, advanced options collapsed.
5. Clear status language with color + icon + text (Active, Expiring Soon, Expired, Frozen, Pending, Cancelled).
6. Forgiving UX: undo toasts, confirmations only for destructive actions, autosave drafts.
7. Smart defaults, inline validation, helpful empty states with a single clear CTA.
8. Consistent table pattern: sticky header, saved filters, column chooser, bulk actions, export.
9. Accessibility: WCAG 2.2 AA, keyboard navigation, visible focus ring (red), screen-reader labels.
10. Every screen includes: loading, empty, error, success, and permission-denied states.

════════════════════════════════════════
5) INFORMATION ARCHITECTURE (sitemap)
════════════════════════════════════════
- Dashboard
- Front Desk (Check-in / Check-out)
- Members (list, profile, add/edit, documents, notes)
- Subscriptions (list, new, renew, upgrade/downgrade, cancel)
- Plans & Features (plan builder, feature library, pricing, add-ons)
- Freeze Center (requests, active freezes, rules)
- Attendance (live occupancy, history, reports)
- Payments & Invoices (POS, installments, refunds, receipts)
- Staff & Roles
- Reports & Analytics
- Notifications & Templates (WhatsApp / SMS / Email)
- Settings (gym profile, branches, working hours, freeze policy, check-in rules, taxes, branding, language, backups)
- Audit Log

════════════════════════════════════════
6) BUSINESS LOGIC TO DESIGN FOR (UI must expose all of it clearly)
════════════════════════════════════════

6.1 CUSTOMER (MEMBER) MANAGEMENT
- Fields: member code (auto), full name (AR/EN), phone (+WhatsApp flag), email, national ID (optional), DOB, gender, address, photo (camera capture/upload), emergency contact, health notes/PAR-Q, source (walk-in, referral, social), assigned trainer, tags, notes, documents.
- Member statuses: Lead, Active, Expiring Soon, Expired, Frozen, Blocked, Archived.
- Member Profile (tabbed): Overview · Subscriptions · Attendance · Payments · Freeze History · Body Metrics/Progress · Notes · Documents · Activity Log.
- Header of profile: photo, name, status badge, current plan, days remaining ring, QR code, quick actions (Check-in, Renew, Freeze, Pay, Message).
- Duplicate detection (same phone/ID), merge flow, import from Excel/CSV with mapping + validation preview, export.
- Blacklist/Block with reason, shown as a red alert banner at check-in.
- Birthday & milestone badges (100th visit, 1-year member).

6.2 PLANS & FEATURES (full logic)
Plan model:
- Name (AR/EN), description, color, duration (days / weeks / months / years), price, currency, tax, registration/joining fee, visibility (public / internal), branch availability, gender restriction (all / men / women / ladies-only hours), age rules, max active members (capacity cap), start rules (start on purchase / start on first check-in / custom date), auto-renew toggle, grace period (days after expiry allowed entry), sort order, status (active/archived).
- Plan types: Time-based (monthly/quarterly/yearly), Visit-based (e.g., 12 sessions, expires in 60 days), Hybrid, Day Pass, Trial Pass, Family/Couple/Corporate group plan, PT (personal training) package, Class package.
- Feature library (attachable to plans with limits): gym floor access, group classes (number/week), personal training sessions (count), sauna/steam/pool, locker, towel service, InBody/body scan (count), nutrition consultation, guest passes (count/month), multi-branch access, time-window access (e.g., 6am–4pm only), freeze allowance (see 6.4), free renewal discount, supplements discount %.
- Each feature: type (boolean / quantity / time-window), limit, reset period (per week/month/plan), overage behavior (block / charge / allow with warning).
- Add-ons (sold separately): locker rental, PT pack, extra freeze days, towel pack.
- Pricing logic: promotions/discount codes, early-bird, renewal discount, family discount, price history, prorated upgrade/downgrade calculation shown transparently before confirming.
- Plan Builder UI: stepper wizard (Basics → Duration & Rules → Features → Pricing → Freeze Policy → Review) with a LIVE preview card of how the plan appears to staff and members, plus a comparison table of plans side by side.

6.3 SUBSCRIPTION LOGIC
- Lifecycle: Pending Payment → Active → (Frozen) → Expiring Soon (configurable, e.g., 7 days) → Grace → Expired → Renewed / Cancelled.
- Actions: New, Renew (same plan, one click), Upgrade/Downgrade (prorated), Transfer, Pause→Freeze, Cancel with refund rules, Change start date, Extend (manual, requires reason + permission), Add note.
- Payments: full, partial, installments (schedule with due dates + reminders), methods (cash, card, wallet, bank transfer, local gateways), discounts, coupons, receipts (print/PDF/WhatsApp), refunds, outstanding balance banner.
- Overlapping/queued subscriptions: allow "start after current ends".
- Expiry automation: reminders at 7/3/1 days and on expiry (WhatsApp/SMS/Email), configurable templates.
- Timeline view of the member's whole subscription history with start/end/freeze segments.

6.4 CHECK-IN / CHECK-OUT (front desk core flow)
Check-in methods: QR scan (member card/app), barcode, member code, phone number, name search, face/photo preview confirm, NFC/RFID card (optional hardware), manual by staff.
Validation engine returns ONE clear result screen in under 2 seconds:
- GREEN "Welcome": shows photo, name, plan, days left, sessions left, today's time-window rule; auto-dismiss after 3s.
- AMBER "Allowed with warning": expiring soon (≤7 days), outstanding balance, birthday, grace period active, last visit long ago.
- RED "Denied": expired, frozen, not started yet, outside allowed time window, no sessions left, blocked member, already checked in, wrong branch, ladies-only hours, unpaid installment overdue. Each denial shows the REASON + the fastest fix action button (Renew, Unfreeze, Take Payment, Override).
- Staff Override with required reason + manager PIN, fully logged.
Rules (configurable in Settings): allow multiple check-ins per day (Y/N + cooldown minutes), auto check-out after N hours, require check-out (Y/N), peak capacity limit with live occupancy bar, guest pass consumption, visit deduction for visit-based plans, locker assignment at check-in.
Check-out: one tap from "Currently Inside" list, scan out, or auto check-out; shows visit duration.
Front Desk screen layout: big search/scan bar on top, last check-ins live feed on the right, "Currently Inside (42/120)" occupancy gauge, alerts column (expiring today, birthdays, blocked attempts), sound + haptic feedback for success/denied.
Offline tolerance: queue check-ins locally and sync when back online, with a visible sync status indicator.

6.5 FREEZE SUBSCRIPTION (with timers & day settings)
Settings (global defaults + overridable per plan):
- Freeze allowed (Y/N), max total freeze days per subscription (e.g., 30), max number of freezes per subscription (e.g., 2), minimum days per freeze (e.g., 7), maximum days per single freeze (e.g., 15), minimum notice before freeze starts (e.g., 0–3 days), min gap between freezes, blackout dates/periods (no freeze allowed), freeze fee (fixed or % ) and free freeze days included in the plan, eligibility (e.g., only after X days from start, only for plans ≥ 3 months), requires approval (auto / manager approval), allowed reasons (travel, medical, injury, military, other + attachment upload e.g., medical report), auto-unfreeze on end date (Y/N), early unfreeze allowed (Y/N) with remaining days returned, extend-freeze rule.
Freeze flow (simple, 3 steps): Select dates (calendar range picker showing remaining quota + validation messages) → Reason & attachments → Review impact (new expiry date shown with before/after comparison, fee, remaining freeze days) → Confirm.
Timer logic UI:
- Frozen member profile shows an ice-blue banner with a live countdown "Unfreezes in 6d 14h", a progress bar of the freeze period, buttons: Unfreeze now / Extend / Edit.
- Scheduled freezes appear as "Starts in 3 days".
- On unfreeze, the subscription end date is automatically extended by the exact frozen days; show the recalculated end date in a confirmation toast and in the subscription timeline.
- Freeze Center page: tabs Requests (pending approval) · Active · Scheduled · History; filters, bulk approve/reject, calendar view of freezes, KPI cards (members frozen, avg freeze length, freeze revenue).
- Check-in against a frozen member = RED denial with "Unfreeze" quick action (if permitted).
- Notifications: freeze approved, starts tomorrow, ends in 2 days, auto-unfrozen.

6.6 FULL ADMIN LOGIC
- Roles & Permissions (RBAC matrix UI): Owner, Super Admin, Branch Manager, Receptionist, Accountant, Trainer, Sales — granular permissions per module (view/create/edit/delete/export/override/approve) and per branch. Permission-denied UX is friendly and explains how to request access.
- Multi-branch: branch switcher in the top bar, per-branch settings, cross-branch member access rules, consolidated owner dashboard.
- Dashboard KPIs: active members, new today/this month, expiring in 7 days, expired not renewed, currently inside, check-ins today (hourly chart), revenue (today / month / vs last month), outstanding payments, frozen members, retention/churn rate, plan distribution, peak hours heatmap, top plans, staff performance, trainer utilization. Date-range selector + compare toggle.
- Staff management: shifts, attendance, commissions (sales and PT), activity log.
- Financials: daily cash register open/close (shift handover with counted cash vs expected), expenses, invoices, tax/VAT, refunds, reports export (PDF/Excel).
- Trainers & Classes: schedules, bookings, capacity, waitlists, PT session tracking and deduction.
- Communication center: templates, bulk campaigns, automated triggers, delivery status.
- Settings: gym profile, working hours & holidays, check-in rules, freeze policy, tax, currency, receipt design, custom fields, notification templates, integrations (payment gateways, WhatsApp, turnstile/door hardware, QR), language & RTL, theme/branding, data backup/import/export.
- Audit Log: who did what, when, from which device, before/after values, filterable and exportable. Overrides and deletions are highlighted.
- Security: 2FA, session management, IP/device restrictions, soft-delete only with restore.

════════════════════════════════════════
7) SCREENS TO DELIVER (each in Dark + Light, Desktop + Mobile; key ones on Tablet)
════════════════════════════════════════
1. Login / 2FA / Forgot password (branded with the logo and bolt motif)
2. Owner/Admin Dashboard
3. Front Desk / Check-in (idle, scanning, success, warning, denied, override modal, currently-inside list)
4. Members list (table + card view, filters, bulk actions)
5. Add/Edit Member (multi-step with photo capture)
6. Member Profile (all tabs, frozen state variant, expired state variant, blocked variant)
7. New Subscription / Renew flow with payment step
8. Plans list + Plan Builder wizard + Plan comparison
9. Feature Library
10. Freeze Center + Freeze request flow + Freeze policy settings
11. Attendance (live + history + heatmap)
12. Payments / POS / Invoice / Installments
13. Reports & Analytics
14. Staff & Roles (permission matrix)
15. Notifications & Templates
16. Settings (all sections)
17. Audit Log
18. Member-facing view (mobile): My Plan, My QR, Freeze request, Attendance, Payments
19. System states: empty, loading skeleton, error, offline, 404, permission denied, success toasts, confirmation dialogs

════════════════════════════════════════
8) DESIGN SYSTEM DELIVERABLE
════════════════════════════════════════
- Foundations: color tokens (light/dark), typography, spacing, grid, radius, elevation, icons, motion.
- Components with all states (default/hover/focus/active/disabled/loading/error): buttons (primary/secondary/ghost/danger), inputs, select, date/range picker, phone input with country code, search/command palette, tables, cards, KPI tiles, badges/status pills, tabs, stepper, modals, bottom sheets, drawers, toasts, tooltips, avatars, progress ring, charts (line, bar, donut, heatmap), calendar, timeline, empty states, skeletons, QR component, permission matrix.
- Naming ready for developers: CSS variables / Tailwind config / design tokens JSON for both themes.
- Component specs include spacing, sizes, and RTL behavior.

════════════════════════════════════════
9) OUTPUT FORMAT
════════════════════════════════════════
Deliver in this order:
A) Research summary (10 bullets) and design direction statement (one paragraph, tied to the logo)
B) Full design tokens (light + dark) as CSS variables + Tailwind config
C) Sitemap and user flows (Check-in flow, Freeze flow, Renew flow, Plan creation flow) as step lists or diagrams
D) Screen-by-screen specs: layout, components, content, states, interactions, microcopy (EN + AR)
E) Component library specs
F) Responsive behavior notes per screen
G) Accessibility checklist
H) Developer handoff notes (naming, states, edge cases, validation rules)
Be specific and complete. No placeholders like "etc." or "and so on". No lorem ipsum: use realistic gym data (names, plans such as "Gold 3 Months", "Visit Pack 12", prices, dates).

QUALITY BAR
Premium, bold, athletic, energetic but clean; strong hierarchy; generous whitespace in light mode, deep contrast and subtle red glow in dark mode; signature lightning-bolt motif used sparingly (loaders, success states, active indicators, empty states). It must look like a paid, custom product, never a template.
```

**How to use:** paste into Claude, v0, Lovable or Bolt. Ask for one screen or section at a time for the best results (for example "Section 7, screen 3: Front Desk").

---

# Part 2 — Laravel + Filament Build Prompt

Versions verified 3 Oct 2026: Laravel 13.x (PHP 8.3 to 8.5), Filament 5.x (Livewire 4, Tailwind 4), official Spatie media library plugin 5.x.

```
ROLE
You are a Senior Laravel Architect + Filament Specialist. Build the COMPLETE "VOLT GYM" Gym Management System as a production-grade Laravel application whose entire admin/back-office is built with Filament. Output complete, copy-paste-ready files only: no placeholders, no "...", no "etc.", no "implement later". Execute immediately and do not ask clarifying questions; where something is unspecified, choose the best professional default and state it in one line.

════════════════════════════════════════
0) VERSIONS (always latest)
════════════════════════════════════════
Use the LATEST stable version of every technology. Do not pin old versions. Let Composer/NPM resolve the newest compatible releases, then print the resolved versions at the end.
- PHP 8.3+ (target 8.5 if available; use strict_types, readonly classes, enums, typed properties, attributes)
- Laravel 13.x (latest 13.x release)
- Filament 5.x (latest 5.x release) running on Livewire 4 and Tailwind CSS 4, using Filament v5 architecture: Schema-based forms/infolists (Filament\Schemas), unified Filament\Actions namespace, per-resource folder structure (Resources/Members/MemberResource.php + Schemas/MemberForm.php + Tables/MembersTable.php + Pages/*)
- filament/spatie-laravel-media-library-plugin ^5 with the latest spatie/laravel-medialibrary version the plugin allows
- spatie/laravel-permission (latest) for roles & permissions, with Laravel Policies wired into Filament
- spatie/laravel-translatable (latest) + filament/spatie-laravel-translatable-plugin ^5 ONLY for translatable DB content (plan names, feature names, descriptions)
- Pest (latest) for tests, Laravel Pint for code style, Vite (latest) for assets
- MySQL 8.4+/MariaDB (default), SQLite for tests
Before writing any Filament code, follow the official Filament v5 documentation syntax. Do NOT use v3/v4-only APIs that were removed or renamed.

════════════════════════════════════════
1) PROJECT CONTEXT
════════════════════════════════════════
Volt Gym brand: red lightning-bolt "V" logo on deep charcoal. The system is bilingual (Arabic RTL + English LTR), supports Light + Dark mode, and is fully responsive. Primary users: Owner, Branch Manager, Receptionist, Accountant, Trainer, Sales.

════════════════════════════════════════
2) MANDATORY ARCHITECTURE & DESIGN PATTERNS
════════════════════════════════════════
Apply every pattern below consistently and show a short "pattern map" table at the start (pattern → where it lives → example).

2.1 Form Requests
- All non-Filament entry points (public API, member portal endpoints, check-in kiosk endpoint, webhooks) use dedicated FormRequest classes (app/Http/Requests/...), with authorize(), rules(), messages() and attributes() all localized via __().
- Reuse the same rule definitions in Filament forms through shared Rule classes (app/Rules/...) or static rule providers so validation is never duplicated.

2.2 Observers
- Every important model has an Observer registered in a dedicated provider: MemberObserver (generate member code, normalize phone, cleanup media), SubscriptionObserver (compute end_date, status transitions, fire events), FreezeObserver (extend/restore subscription end date, status sync), CheckInObserver (visit deduction, occupancy cache bust), PaymentObserver (update balance, issue receipt number), PlanObserver (cache bust), UserObserver, plus an AuditObserver trait-driven approach that writes before/after values to an audit_logs table.
- Observers contain thin orchestration only; business rules live in Services.

2.3 Services (Service Layer)
- app/Services/* with constructor-injected dependencies and interfaces in app/Contracts/*:
  MemberService, PlanService, SubscriptionService (create/renew/upgrade/downgrade/cancel/transfer/extend + proration), PaymentService (full/partial/installments/refunds), FreezeService (eligibility, quota math, schedule, approve, unfreeze, extend), CheckInService (validation pipeline), OccupancyService, NotificationService, ReportService, SettingsService, InvoiceService.
- Return typed DTOs / Value Objects (app/DTOs/*) and Enums, never raw arrays for business results. Example: CheckInResult { status: CheckInStatus(Allowed|Warning|Denied), reasons: DenialReason[], member, subscription, quickActions[] }.
- Filament Resources/Pages/Actions call Services only; no business logic inside Resources.

2.4 Config Files
- config/volt.php (brand, locales, defaults, pagination, currency, timezone)
- config/volt-subscription.php (statuses, expiring_soon_days, grace_period_days, start_rules)
- config/volt-freeze.php (default freeze policy keys + default values)
- config/volt-checkin.php (cooldown minutes, auto-checkout hours, capacity, offline queue)
- config/volt-notifications.php (channels, templates keys, reminder offsets 7/3/1/0 days)
- Every config value is overridable at runtime from the dynamic Settings system (see 2.8); config provides the defaults only.

2.5 Providers
- AppServiceProvider (global defaults: Model::shouldBeStrict in non-prod, Carbon locale, Password defaults)
- VoltServiceProvider (binds all Service interfaces → implementations, registers Singletons, macros)
- ObserverServiceProvider (registers all observers)
- PolicyServiceProvider / AuthServiceProvider (policies + Gate::before for Owner)
- Filament AdminPanelProvider (panel config: path, brand name/logo, colors from the logo palette, dark mode default with switcher, font, SPA mode, global search, navigation groups, Arabic/English locale switcher, render hooks, database notifications with polling, sidebar collapsible on desktop, unsaved-changes alerts)
- MacroServiceProvider (collection/query macros if used)

2.5.1 Brand colors for the Filament panel (from the logo)
Primary (red) palette 50–950 generated around #E01B1B (bright #FF3B30, deep #A81212); Gray palette neutral/charcoal (#0E0E10 / #151517 / #1C1C1F / #2A2A2E for dark surfaces); success #22C55E, warning #F59E0B, info #3B82F6, danger #EF4444; a custom "frozen" color #38BDF8 (ice blue) used for Frozen status so it is never confused with brand red.
Create a custom Filament theme (php artisan make:filament-theme) that: styles the bevelled glow on primary buttons, KPI cards, the sidebar, tables and login page; uses a bold condensed display font for headings (Barlow Condensed/Oswald) and Inter for UI; uses an Arabic font (IBM Plex Sans Arabic or Cairo) automatically under [dir=rtl]; works in both light and dark mode with WCAG AA contrast.

2.6 Traits (app/Traits and app/Models/Concerns)
HasUuidOrCode (auto member/invoice codes), HasStatusScopes, Auditable, HasBranchScope (global branch scoping), HasMediaCollections (Spatie InteractsWithMedia presets for photo/documents/receipts), Translatable bridge, HasMoney (cast helpers), LogsActivity-style trait using the AuditObserver, FiltersByDateRange (query scopes), HasFilamentOptions (enum → label/color/icon for Filament), SoftDeletes everywhere appropriate.
- Enums (backed, string) implementing Filament HasLabel, HasColor, HasIcon, with labels via __(): MemberStatus, SubscriptionStatus, FreezeStatus, PlanType, DurationUnit, FeatureType, ResetPeriod, OverageBehavior, PaymentMethod, PaymentStatus, CheckInStatus, DenialReason, Gender, StartRule.

2.7 Singleton Pattern
Register as singletons in VoltServiceProvider and use via DI (and a thin facade only where it improves readability):
- SettingsService (DB-backed settings with cache, typed getters, per-branch override resolution)
- FreezePolicyResolver (merges global policy ← plan override ← branch override once per request)
- OccupancyService (live inside-count cached)
- BrandManager (logo, colors, names from settings)
- LocaleManager (current locale, direction rtl/ltr, switcher)
Explain in one line each why singleton is correct there, and make them test-resettable.

2.8 Fully Dynamic System (nothing hard-coded)
- settings table (group, key, value json, branch_id nullable, type) + Filament Settings pages (grouped tabs): Gym Profile, Branding (logo/favicon via Spatie media), Working Hours & Holidays, Check-in Rules, Subscription Rules, Freeze Policy, Payments & Tax, Notifications & Templates, Localization, Security.
- Dynamic Plans & Features: plans, features (feature library), feature_plan pivot with type (boolean/quantity/time-window), limit, reset period, overage behavior; unlimited custom plans and features created from the UI without code changes.
- Dynamic Freeze Policy: global defaults + per-plan override: allowed, max_total_days, max_count, min_days, max_days_per_freeze, notice_days, gap_between_freezes_days, blackout_periods, fee (fixed/percent) + included_free_days, requires_approval, allowed_reasons, require_attachment_for(reasons), auto_unfreeze, early_unfreeze_allowed.
- Dynamic Check-in Rules: multiple check-ins per day, cooldown, auto-checkout hours, require checkout, capacity per branch, time-window rules, ladies-only hours, grace period, override requires manager PIN.
- Dynamic notification templates (AR/EN) with variables, dynamic navigation visibility via permissions, dynamic dashboard widgets via settings toggles, dynamic enums-backed lookup tables where business may add values (sources, expense categories, tags).

════════════════════════════════════════
3) DOMAIN MODEL (migrations, models, factories — fully relational)
════════════════════════════════════════
Tables (with foreign keys, indexes, soft deletes, timestamps, and proper cascade rules):
branches, users (staff; branch_id), roles/permissions (spatie), members (branch_id, member_code, name json/ar-en, phone, whatsapp, email, national_id, birth_date, gender, address, emergency_contact_name/phone, health_notes, source_id, assigned_trainer_id, status, blocked_reason, notes, meta json), member_sources, tags + taggables, plans (translatable name/description, type, duration_value, duration_unit, price, tax_rate, joining_fee, start_rule, grace_days, capacity, gender_restriction, visible, branch availability pivot, freeze_policy json nullable, sort_order, color), features (translatable, type, unit, icon), feature_plan (limit_value, reset_period, overage_behavior, time_window json), addons + addon_subscription, subscriptions (member_id, plan_id, branch_id, starts_at, ends_at, original_ends_at, status, price_snapshot, discount, tax, total, paid, balance, sessions_total, sessions_used, auto_renew, queued_after_subscription_id, cancelled_at/reason, created_by), subscription_feature_usages (subscription_id, feature_id, used, period_start, period_end), payments (subscription_id, member_id, amount, method, status, reference, paid_at, received_by, receipt_no), payment_installments (due_date, amount, status), invoices + invoice_items, refunds, freezes (subscription_id, member_id, starts_at, ends_at, days, reason, attachment via media, status Pending|Approved|Scheduled|Active|Completed|Cancelled|Rejected, fee, approved_by, unfrozen_at, early_unfreeze_days_returned), check_ins (member_id, subscription_id, branch_id, checked_in_at, checked_out_at, method qr|code|phone|manual, result, denial_reason, overridden_by, override_reason, locker_no, duration_minutes), lockers, notifications_log, message_templates, settings, audit_logs (user_id, event, auditable morph, old/new json, ip, device), cash_registers (shift open/close, expected vs counted), expenses, expense_categories, trainer_sessions (optional PT tracking), classes + class_bookings (optional), media (spatie).
Provide: migrations in correct order, Eloquent models with typed relations, casts, scopes, accessors, factories with states (active, expiring, expired, frozen, blocked, pending-payment, visit-based, family), and policies.

Core business logic that MUST be implemented in Services and covered by Pest tests:
1) Subscription end_date calculation from plan duration + start rule (on purchase / on first check-in / custom date) + grace period + queued subscriptions.
2) Check-in validation pipeline (chain-of-responsibility, each rule is its own class in app/Services/CheckIn/Rules/*): BlockedMemberRule, HasActiveSubscriptionRule, NotStartedRule, ExpiredRule (with grace), FrozenRule, TimeWindowRule, LadiesOnlyHoursRule, SessionsRemainingRule, FeatureLimitRule, BranchAccessRule, AlreadyInsideRule, CooldownRule, CapacityRule, OverdueInstallmentRule → returns Allowed / Warning (expiring soon, balance due, birthday, long absence, grace active) / Denied with reason + quick-fix action. Manager-PIN override logged in audit_logs.
3) Check-out (manual, scan, and auto via scheduler after N hours) computing duration.
4) Freeze math: eligibility, remaining quota (total days, count), min/max per freeze, notice, gap, blackout dates, fee calc, approval flow, scheduled → active → completed transitions via scheduler, auto-extend subscription ends_at by exact frozen days, early unfreeze returns unused days, extend-freeze rule, impact preview (before/after end date) used by the UI.
5) Prorated upgrade/downgrade and refund rules; installments with overdue detection.
6) Occupancy counter and peak-hour stats.

Scheduler (routes/console.php): every minute (scheduled freeze start/end, auto-unfreeze), hourly (auto check-out), daily (expiring-soon + expired status updates, reminders 7/3/1/0 days, overdue installments, birthdays), plus queued notification jobs.

════════════════════════════════════════
4) FILAMENT IMPLEMENTATION (full system)
════════════════════════════════════════
Panel: single AdminPanelProvider with navigation groups: Front Desk, Members, Subscriptions, Plans & Features, Finance, Reports, Staff & Access, Communication, Settings, System.
Resources (each with Form schema class, Table class, Infolist, Pages, RelationManagers, policies, bulk actions, export, saved filters, global search, soft-delete/restore):
- MemberResource (tabs: Overview, Subscriptions, Attendance, Payments, Freezes, Notes, Documents; profile header with photo, status badge, plan, days-left ring, QR code, quick actions Check-in/Renew/Freeze/Pay/Message; Excel/CSV import with mapping + validation; duplicate detection by phone/national ID)
- SubscriptionResource (wizard: Member → Plan → Dates & Rules → Payment → Review; Renew, Upgrade/Downgrade, Cancel, Extend, Transfer actions; timeline view)
- PlanResource (stepper: Basics → Duration & Rules → Features → Pricing → Freeze Policy → Review, with live preview card; plan comparison page)
- FeatureResource, AddonResource
- FreezeResource / Freeze Center page (tabs: Requests, Active, Scheduled, History; calendar view; approve/reject bulk; live countdown banner "Unfreezes in 6d 14h" using polling; impact preview modal)
- PaymentResource, InvoiceResource, ExpenseResource, CashRegisterResource
- CheckInResource (attendance history + filters)
- UserResource (staff), RoleResource (permission matrix UI), BranchResource
- NotificationTemplateResource, AuditLogResource (read-only, highlights overrides/deletes)
Custom Pages:
- Front Desk (Livewire): large scan/search input (QR, code, phone, name; autofocus; keyboard-first), instant result panel (green/amber/red with photo, plan, days left, sessions left, reason, quick-fix buttons, sound feedback), "Currently Inside (42/120)" occupancy gauge with one-tap check-out, live feed, alert column (expiring today, birthdays, blocked attempts), manager-PIN override modal, offline-queue indicator, full-screen kiosk mode.
- Dashboard widgets (stats, charts, tables): active members, new this month, expiring in 7 days, expired not renewed, currently inside, check-ins by hour, revenue today/month vs last month, outstanding balances, frozen members, retention/churn, plan distribution, peak-hours heatmap, top plans, staff performance; date-range filter + compare toggle; widgets individually toggleable from Settings.
- Reports page (ReportService): members, revenue, attendance, freezes, plans; export PDF/Excel.
- Settings pages (see 2.8), Profile page, Locale/Theme switcher.
- Optional Member Portal panel (second Filament panel "member" or simple Livewire pages): My Plan, My QR, Freeze request, Attendance, Payments.
Spatie Media Library (Filament plugin): SpatieMediaLibraryFileUpload / SpatieMediaLibraryImageColumn / ImageEntry for member photo (avatar collection, conversions thumb/medium, camera capture on mobile), member documents, freeze attachments (medical reports), gym logo/favicon, receipts. Define media collections and conversions in the models via HasMediaCollections; queue conversions.
LAYOUT FIDELITY (from the attached layout reference image at docs/design/layout-reference.png; read it before building the theme)
Reproduce the image's app shell and page structure inside Filament while applying the Volt Gym brand: configure the panel to match (sidebar vs top navigation via ->topNavigation(), collapsible sidebar via ->sidebarCollapsibleOnDesktop(), ->maxContentWidth(), navigation groups), then use the custom Filament theme CSS, render hooks, custom Blade/Livewire components and widget grid to match card radius, padding, header patterns, table density, KPI placement and spacing. Keep the same shell on every page, keep RTL mirroring and Light/Dark correct, and never copy the image's brand, text or artwork. If a LAYOUT SPEC (Part 0.3) is provided, follow it exactly.
UX rules inside Filament: SPA mode, global search (member name/phone/code), clear status badges with icon + text, helpful empty states with one CTA, confirmation only for destructive actions, undo notifications where possible, inline validation, sticky table headers, column toggles, per-user saved filters, mobile card-style tables (stacked), bottom-friendly actions on small screens.

════════════════════════════════════════
5) LOCALIZATION (Arabic + English)
════════════════════════════════════════
- Locales: ar (default RTL) and en (LTR). Every user-facing string uses Laravel's __() / trans_choice() with keys; NO hard-coded text anywhere (labels, placeholders, helper text, notifications, validation, enum labels, table headings, navigation, widgets, emails, PDF receipts).
- Structure: lang/en/*.php and lang/ar/*.php grouped files (members.php, subscriptions.php, plans.php, freeze.php, checkin.php, payments.php, dashboard.php, settings.php, navigation.php, enums.php, validation.php, notifications.php, messages.php, filament-overrides.php) + lang/ar.json & lang/en.json for short strings. Provide BOTH languages complete for every key; Arabic must be natural professional gym terminology.
- Publish Filament/Laravel vendor translations (php artisan lang:publish and Filament translations) and keep ar overrides.
- Middleware SetLocale (session/user preference/cookie) → LocaleManager singleton sets app()->setLocale, Carbon locale, and text direction; Filament panel renders RTL automatically for ar; custom theme handles RTL spacing/icons/charts; locale switcher in the user menu; per-user saved preference.
- Dates/numbers/currency formatting per locale (default currency from settings), Hijri date display optional.
- Translatable DB content (plan/feature names/descriptions) via spatie/laravel-translatable with Filament translatable plugin tabs.

════════════════════════════════════════
6) RESPONSIVE DESIGN
════════════════════════════════════════
Fully responsive (mobile 360px, tablet, laptop, desktop). Reception tablet landscape optimized Front Desk. Touch targets ≥ 44px. Sidebar collapses to drawer on mobile, tables degrade to stacked cards, modals become slide-overs/bottom sheets where possible, widgets reflow in a 12-col grid, forms single-column on mobile. Light + dark mode both polished; dark is default and signature. Respect prefers-reduced-motion. Add bolt-motif loaders/empty states sparingly.

════════════════════════════════════════
7) DEMO DATA (fully relational, realistic)
════════════════════════════════════════
Seeders (DatabaseSeeder orchestrates in dependency order) + factories using faker ar_EG / ar_SA and en_US with REALISTIC regional data (Arabic + English names, valid-format mobile numbers for the target country, real-looking addresses, sensible birth dates):
- 2 branches, working hours, holidays
- Staff: 1 Owner, 2 Branch Managers, 3 Receptionists, 1 Accountant, 4 Trainers, 2 Sales with roles/permissions, avatars
- Plans (AR/EN): Day Pass, Trial Pass, Silver 1 Month, Gold 3 Months, Platinum 12 Months, Visit Pack 12 Sessions (expires 60 days), Couple Plan, Ladies Morning Plan (time-window), Student Plan, PT Package 10 Sessions, Corporate Plan, each with realistic prices and attached features
- 20+ features (gym floor, classes, sauna, pool, locker, towel, InBody scan, nutrition consult, guest passes, multi-branch, etc.) with limits and reset periods
- 150–250 members distributed across statuses; each member has realistic subscription history (current + previous renewals), payments (cash/card/wallet/transfer, partial + installments incl. some overdue), invoices/receipts
- Freezes in every state (pending, scheduled, active with live countdown, completed, rejected) with correct extended end dates
- 90 days of check-ins/check-outs with realistic peak hours (6–9am, 5–10pm), ladies-only hour patterns, some denials with reasons and a few manager overrides
- Some blocked members, birthday members today, expiring-in-7-days members, expired members, visit-based members with remaining sessions
- Expenses, cash register shifts, notification logs, message templates AR/EN, audit logs, tags, member sources
- All FK integrity respected; DemoSeeder is idempotent and safe to re-run (migrate:fresh --seed).
- Demo logins listed at the end: owner@voltgym.test / manager@voltgym.test / reception@voltgym.test (password: password), clearly marked demo-only.

════════════════════════════════════════
8) SECURITY, QUALITY & TESTING
════════════════════════════════════════
- RBAC via spatie/laravel-permission + Policies for every Resource; branch-scoped data via HasBranchScope; Owner bypass via Gate::before; permission-denied UX is friendly.
- 2FA for admin (Filament multi-factor auth), rate limiting on check-in endpoints, CSRF, mass-assignment protection, encrypted sensitive fields where appropriate, audit log for deletes/overrides/price changes.
- Eager loading everywhere (no N+1; Model::preventLazyLoading in non-production), DB indexes on lookup columns (phone, member_code, status, ends_at, checked_in_at), cache for settings/occupancy/dashboard, queued jobs for notifications/conversions/exports.
- Pest tests: unit tests for FreezeService (all quota rules), SubscriptionService (end dates, proration), CheckInService (each rule + override), feature-limit logic; feature tests for Filament resources (Livewire testing), policies, localization (every ar key exists in en and vice versa), seeders run cleanly.
- Pint formatting, strict types, PHPStan/Larastan level 6+ config.

════════════════════════════════════════
9) DELIVERY ORDER (execute all phases without stopping to ask)
════════════════════════════════════════
Phase 1 — Setup: exact composer/npm commands for the latest versions, .env.example, project structure tree, pattern map table.
Phase 2 — Foundation: config files, providers, enums, traits, settings system, SettingsService/BrandManager/LocaleManager singletons.
Phase 3 — Database: all migrations, models, relations, factories, observers, policies.
Phase 4 — Services + DTOs + check-in rule chain + freeze logic + scheduler commands + FormRequests.
Phase 5 — Filament: panel provider, custom theme (CSS + build steps), resources/schemas/tables/relation managers, Front Desk page, Freeze Center, Settings pages, widgets, reports.
Phase 6 — Localization: complete lang/ar and lang/en files for every key used.
Phase 7 — Seeders with realistic relational demo data.
Phase 8 — Pest tests + run instructions (php artisan migrate:fresh --seed, storage:link, queue:work, schedule:work, npm run build) + final list of resolved package versions.
Every phase: full file contents, each file preceded by its path. If the response limit is reached, stop at a clean file boundary and continue exactly from there when I send "continue".

QUALITY BAR
Premium, bold, athletic Volt Gym identity; never the default Filament look. Clean architecture, zero business logic in Resources, zero hard-coded strings, zero duplicated rules, everything configurable from the dashboard.
```

**Tips:**
- Use this in Claude Code or an IDE agent (not a plain chat window): it can run composer, artisan and the tests itself.
- If the AI writes old Filament v3/v4 syntax, tell it to follow the Filament v5 docs.
- For a lighter start, ask for Phases 1–4 and the Front Desk page first, then add the rest.

---

# Part 3 — Google Stitch Prompts

Stitch generates about five connected screens per run, so the work is split into a master design-system prompt plus nine batches of five screens (45 screens, IDs S01–S45). Every screen has a "Links" line so the Instant Prototype (Play button) has no dead ends: only links to screens that already exist on the canvas are active.

Market context: matches the already generated Arabic reception dossier (Riyadh, SAR, Sehaty). To switch to Egypt, change the first line of the data bible to Alexandria, EGP and Egyptian phone formats.

## Screen index

| Batch | Device | Screens |
|---|---|---|
| 1 Access & Dashboard | Web 1440 | S01 Login · S02 2FA · S03 Dashboard (dark) · S04 Dashboard (light) · S05 Command palette |
| 2 Front Desk | Tablet landscape | S06 Idle · S07 Allowed · S08 Warning · S09 Denied · S10 Override + Currently Inside |
| 3 Members | Web 1440 | S11 List · S12 Add member · S13 Profile (active) · S14 Profile (frozen) · S15 Import |
| 4 Plans & Subscriptions | Web 1440 | S16 Plans · S17 Plan builder · S18 Comparison · S19 New/Renew · S20 Subscription detail |
| 5 Freeze Center | Web + Tablet | S21 Freeze Center · S22 Request (dates) · S23 Impact review · S24 Arabic RTL Verified Dossier · S25 Freeze policy |
| 6 Ops & Finance | Web 1440 | S26 Attendance · S27 Payments/POS · S28 Receipt · S29 Reports · S30 Cash register |
| 7 Admin & System | Web 1440 | S31 Staff & Roles · S32 Settings · S33 Templates · S34 Audit log · S35 System states |
| 8 Member Portal | Mobile 390 | S36 My Plan · S37 My QR · S38 Request freeze · S39 Attendance · S40 Payments |
| 9 Arabic RTL | Mixed | S41 Dashboard · S42 Front Desk denied · S43 Member profile · S44 Freeze Center · S45 Members list |

---

## PROMPT 0 — Master Design System (paste first, and save it as DESIGN.md)

```
Design the visual language and design system for VOLT GYM, a premium gym management web platform (reception, members, subscriptions, plans, freeze, attendance, finance, admin). This is a paid, custom product: NOT a generic SaaS template, NOT default admin-panel styling. Athletic, energetic, precise. Bilingual (English LTR + Arabic RTL), Light + Dark mode, fully responsive.

BRAND (from the logo: 3D red lightning-bolt "V" over bold condensed "VOLT GYM" on deep charcoal)
- Primary Volt Red #E01B1B, bright #FF3B30 (hover/glow), deep #A81212 (pressed), red tint #FDECEC
- Dark mode (signature, default): bg #0E0E10, surface #151517, card #1C1C1F, border #2A2A2E, text #F5F5F6, secondary text #A1A1A8
- Light mode: bg #F7F7F8, card #FFFFFF, border #E4E4E8, text #121214, secondary #5C5C66
- Semantic: success #22C55E, warning #F59E0B, info #3B82F6, danger #EF4444
- FROZEN state = glowing ice-cyan #38BDF8 (never red, never confused with brand red)
- Red used with discipline: primary CTAs, active nav, key metrics, focus rings, main chart series. Subtle red-to-deep-red gradient with inner bevel highlight on primary buttons and hero cards (echoes the 3D logo). Subtle red glow in dark mode only.

TYPOGRAPHY
- Display/headings: bold condensed (Barlow Condensed or Oswald). UI: Inter. Arabic: IBM Plex Sans Arabic or Cairo. Mono for IDs (#VG-2204).
- Scale: Display 40, H1 30, H2 24, H3 20, Body 16/14, Caption 12.

SHAPE & MOTION
- 8pt grid, radius 16 cards / 10 inputs / pill badges, 4 elevation levels (shadows in light, border + glow in dark), line icons 1.75px stroke, 150–250ms micro-interactions.

COMPONENTS (all with hover/focus/disabled/loading/error states)
Buttons, inputs, phone input, date-range picker with quota hint, command palette, data tables (sticky header, saved filters, column chooser, bulk actions), KPI tiles, status pills (icon + text + color), tabs, stepper, modal, slide-over drawer, toast with Undo, progress ring, QR block, timeline, permission matrix, charts (line, bar, donut, heatmap), skeleton loaders, empty states with one CTA.

APP SHELL (identical on every web screen so links work)
- Left sidebar (collapsible), items in this exact order with icons: Dashboard, Front Desk, Members, Subscriptions, Plans & Features, Freeze Center, Attendance, Payments, Reports, Staff & Roles, Notifications, Settings, Audit Log. Active item = red left indicator + tinted background.
- Top bar: global search with ⌘K hint, branch switcher (الفرع الرئيسي - الرياض / Jeddah Branch), language toggle AR | EN, theme toggle (sun/moon), notification bell with badge, profile menu (م. فيصل الدوسري, Branch Manager).
- Persistent quick-action button: "+ Check-in", "+ New Member", "+ Renew".
- Mobile: bottom tab bar (5 items), tables become cards, modals become bottom sheets. Tablet: icon-rail sidebar. Touch targets >= 44px.

STATUS LANGUAGE (consistent everywhere)
Active (green), Expiring Soon (amber), Expired (red outline), Frozen (ice-cyan, snowflake icon), Pending Payment (blue), Blocked (red solid, lock icon), Scheduled Freeze (cyan outline).

MOCK DATA BIBLE (reuse EXACTLY across all screens; no lorem ipsum, no stock photos, use initials avatars)
- Gym: VOLT GYM, الفرع الرئيسي - الرياض, second branch Jeddah. Currency SAR (ر.س). "Today" = Thu 22 Oct 2026.
- Members:
  1. زيد الحربي / Zaid Al-Harbi, #VG-2204, Gold 3 Months (الفئة الذهبية), Active, 41 days left, medical freeze scheduled 24 Oct to 07 Nov (14 days)
  2. سارة القحطاني / Sara Al-Qahtani, #VG-1187, Ladies Morning, Active, 12 days left
  3. فهد العتيبي / Fahad Al-Otaibi, #VG-0932, Platinum 12 Months, Active, 214 days left
  4. نورة الدوسري / Noura Al-Dosari, #VG-2310, Silver 1 Month, Expiring Soon, 3 days left
  5. عبدالله الشمري / Abdullah Al-Shammari, #VG-0755, Visit Pack 12, 4 sessions left
  6. ريم الغامدي / Reem Al-Ghamdi, #VG-1642, Gold 3 Months, Frozen, unfreezes in 6d 14h
  7. ماجد السبيعي / Majed Al-Subaie, #VG-0408, Silver 1 Month, Expired 5 days ago
  8. خالد الزهراني / Khalid Al-Zahrani, #VG-1999, Blocked (unpaid balance)
- Plans (SAR): Day Pass 60, Silver 1 Month 350, Gold 3 Months 900, Platinum 12 Months 3,200, Visit Pack 12 Sessions 480 (valid 60 days), Ladies Morning 300, Student 250.
- Freeze policy: 30 days per year cap, min 7 / max 15 days per freeze, max 2 freezes, SAR 150 administrative fee (100% waived with verified medical certificate).
- KPIs: Active members 1,248; New this month 86; Expiring in 7 days 63; Currently inside 42/120; Revenue today 18,450 ر.س; Revenue this month 412,300 ر.س (+12.4%); Frozen 37; Outstanding 24,900 ر.س; Churn 4.1%.
- Staff: م. فيصل الدوسري (Branch Manager), أ. هند المطيري (Receptionist), Eng. Ahmed Nasser (Owner), Accountant: ياسر العنزي.

LAYOUT REFERENCE
An image of my preferred layout is attached. Treat it as the primary structural reference: reproduce its app shell (sidebar, top bar, page header), content grid, card arrangement, table/list pattern, spacing and density on every screen. Apply the Volt Gym brand on top of it (red/charcoal palette, condensed display + Inter + Arabic font, Frozen = ice-cyan, Light + Dark, AR/EN RTL). Copy structure only, never the image's brand, text or artwork. Where the layout conflicts with RTL, tablet/mobile or accessibility, keep the idea and adapt the details. If a LAYOUT SPEC (Part 0.3) is provided, follow it exactly.

RULES
Every screen must feel premium, never templated. Realistic content only. Same shell, same tokens, same data. Every interactive element must look clickable and have a clear destination.
```

---

## PROMPT 1 — Access & Dashboard (Web 1440)

```
Using the VOLT GYM design system and data bible, generate 5 connected WEB desktop screens (1440px):

S01 Login: split layout. Left: dark hero with the 3D red bolt-V mark, tagline "Power your gym" and subtle red glow. Right: email, password, "Remember me", primary red "Sign in", language toggle AR|EN, theme toggle. Links: Sign in → S02.
S02 Two-factor verification: 6-digit code boxes, resend timer 00:42, "Use backup code", trust-this-device toggle. Links: Verify → S03.
S03 Owner/Branch Dashboard (DARK): full shell with sidebar. Row of 6 KPI tiles from the data bible with count-up feel and sparkline; revenue line chart (this month vs last), check-ins by hour bar chart, plan distribution donut, peak-hours heatmap (7 days x 18 hours), "Expiring in 7 days" table (Noura Al-Dosari first) with Renew buttons, "Currently inside 42/120" gauge, "Frozen members" mini list with live countdowns, date range filter + Compare toggle. Links: sidebar items → their screens; KPI "Expiring in 7 days" → S11; "Currently inside" → S06; "Frozen" → S21; Renew → S19; theme toggle → S04; search → S05.
S04 Dashboard (LIGHT): same layout as S03 in light mode, equally premium. Links: theme toggle → S03.
S05 Command palette overlay on top of S03: search input "Search members, phone, ID, QR…", recent members (Zaid Al-Harbi, Reem Al-Ghamdi), quick actions (Check-in, New Member, Renew, Freeze, Take payment), keyboard hints. Links: member result → S13; Check-in → S06; New Member → S12; Freeze → S22.
```

---

## PROMPT 2 — Front Desk (Tablet landscape 1280x800)

```
Using the same design system, generate 5 connected TABLET LANDSCAPE screens for the reception Front Desk, optimized for speed and touch (min 48px targets). Left: icon-rail nav. Layout: huge autofocus scan/search bar on top (QR, member code, phone, name), right column live check-in feed, "Currently Inside 42/120" gauge, alerts column (expiring today, birthdays, blocked attempts), occupancy bar, offline/sync indicator.

S06 Front Desk idle: waiting for scan, animated scan frame, recent feed (Fahad Al-Otaibi, Sara Al-Qahtani, Zaid Al-Harbi), alerts. Links: scan simulation → S07; tapping Noura → S08; tapping Majed → S09; "Currently Inside" → S10.
S07 Check-in ALLOWED (green): full-width result panel with photo initials, name, plan Gold 3 Months, 41 days left, sessions/time-window info, big green check animation, auto-dismiss 3s bar, "Welcome" in AR/EN. Links: auto/Done → S06; "Open profile" → S13.
S08 Check-in WARNING (amber): Noura Al-Dosari, expiring in 3 days, balance due 120 ر.س, birthday cake badge; buttons "Allow entry" (primary) and "Renew now" (secondary). Links: Allow → S06; Renew now → S19.
S09 Check-in DENIED (red): Majed Al-Subaie, reason "Subscription expired 5 days ago", fastest-fix buttons: Renew, Take Payment, Manager Override. Links: Renew → S19; Manager Override → S10; Close → S06.
S10 Manager PIN override modal + "Currently Inside" slide-over list: numeric PIN keypad, required reason dropdown + note, audit warning text; right drawer lists 42 members inside with duration and one-tap Check-out. Links: Confirm override → S07; Check-out → S06; Close → S06.
```

---

## PROMPT 3 — Members (Web 1440)

```
Using the same design system, generate 5 connected WEB screens with the full shell:

S11 Members list: table with photo initials, name AR/EN, code, phone, plan, status pill, days left, last visit, branch; filters (status, plan, branch, trainer, tags) as chips, saved filters, search, column chooser, bulk actions (message, export, assign trainer), table/card view toggle, pagination, 8 rows from the data bible. Links: row → S13; "+ New Member" → S12; Import → S15; frozen row (Reem) → S14.
S12 Add Member stepper: Step 2 of 4 "Contact & Emergency". Steps: Basics (photo camera capture, AR/EN name, DOB, gender), Contact, Health & Notes, Plan & Payment. Inline validation, duplicate-phone warning card ("Looks like Sara Al-Qahtani #VG-1187"), sticky footer Back / Save draft / Next. Links: Next on last step → S19; Cancel → S11.
S13 Member Profile ACTIVE (Zaid Al-Harbi): header with photo, name, #VG-2204, Gold badge, status Active, days-left progress ring (41), QR code, quick actions (Check-in, Renew, Freeze, Pay, Message). Tabs: Overview, Subscriptions, Attendance, Payments, Freeze History, Body Metrics, Notes, Documents. Overview shows subscription card, visit streak, last 10 visits, balance 0.00, trainer, scheduled freeze banner "24 Oct → 07 Nov". Links: Renew → S19; Freeze → S22; Subscriptions tab → S20; Check-in → S07; Freeze banner → S23.
S14 Member Profile FROZEN (Reem Al-Ghamdi): ice-cyan banner with live countdown "Unfreezes in 6d 14h", progress bar of freeze period, buttons Unfreeze now / Extend / Edit, snowflake status pill, subscription timeline with frozen segment, recalculated end date preview. Links: Extend → S22; Freeze History → S21; back → S11.
S15 Import Members: 3-step (Upload, Map columns, Validate) showing step 3 with 248 rows, 6 errors highlighted, duplicate detection, "Import 242 valid rows" CTA. Links: Import → S11; Back → S11.
```

---

## PROMPT 4 — Plans & Subscriptions (Web 1440)

```
Using the same design system, generate 5 connected WEB screens with the full shell:

S16 Plans list: card grid + table toggle for Day Pass, Silver, Gold, Platinum, Visit Pack, Ladies Morning, Student with color accent, price SAR, duration, active subscribers, capacity meter, visibility toggle, feature chips, status. Links: "+ New Plan" → S17; card → S17; "Compare" → S18.
S17 Plan Builder wizard (step 3 of 6 "Features"): stepper Basics → Duration & Rules → Features → Pricing → Freeze Policy → Review. Feature library list with toggles and limits (Gym floor, Group classes 3/week, PT sessions 2/month, Sauna, Pool, Locker, Towel, InBody 1/month, Guest passes 2/month, Multi-branch, time-window 06:00–16:00). Right side LIVE preview card of the plan. Links: Next → S18; Back → S16; Freeze Policy step → S25.
S18 Plan comparison: side-by-side Silver / Gold / Platinum with feature matrix (check, quantity, time-window), price, freeze allowance, highlight "Most popular" on Gold. Links: Select plan → S19; back → S16.
S19 New / Renew Subscription (step 4 "Payment"): stepper Member → Plan → Dates & Rules → Payment → Review. Left: order summary (Gold 3 Months 900 ر.س, joining fee 0, discount code field, VAT 15%, total), payment methods (Cash, Card/Mada, Apple Pay, Bank transfer), partial/installments toggle with schedule (3 installments), balance due. Right: member card (Zaid Al-Harbi) and prorated upgrade note. Links: Confirm & issue receipt → S28; Back → S13.
S20 Subscription detail: timeline of start / freeze segment / renewals, usage meters (sessions, PT, guest passes), payments list, actions (Renew, Upgrade, Cancel, Extend, Transfer). Links: Renew → S19; Freeze → S22; Invoice → S28.
```

---

## PROMPT 5 — Freeze Center (Web + Tablet)

```
Using the same design system, generate 5 connected screens (S21, S22, S23, S25 WEB 1440; S24 TABLET LANDSCAPE, Arabic RTL):

S21 Freeze Center: KPI cards (Members frozen 37, Pending requests 5, Avg freeze 11 days, Freeze fee revenue 3,450 ر.س), tabs Requests · Active · Scheduled · History, table with member, dates, days, reason, attachment icon, status, fee, approve/reject, calendar view toggle, bulk approve. Rows: Zaid Al-Harbi (Pending, medical, 14 days, certificate attached), Reem Al-Ghamdi (Active, countdown). Links: Zaid row → S24; Reem row → S14; "+ New Freeze" → S22; Policy button → S25.
S22 Freeze request, step 1 "Dates & quota": calendar range picker (24 Oct to 07 Nov selected), live quota bar showing 14 days used of 30-day yearly cap with 16 days reserve, validation messages (min 7 / max 15 days, 0-day notice OK, no blackout), reason selector (Travel, Medical, Injury, Military, Other), file upload for medical certificate. Links: Next → S23; Cancel → S13.
S23 Freeze, step 3 "Review impact": before/after comparison of subscription end date (before 02 Dec, after 16 Dec), freeze fee SAR 150 with medical waiver applied 0.00, remaining freeze days 16, turnstile notice, Confirm freeze CTA, Undo hint. Links: Confirm → S21 (toast "Freeze scheduled • Undo"); Back → S22.
S24 Reception Tablet — Arabic RTL Verified Dossier (match the already generated design): full dir="rtl". Header "إجراء طرفية الاستقبال: فحص المستند الطبي" with live "SEHATY API v2.4" badge; member زيد الحربي #VG-2204, الفئة الذهبية, الفرع الرئيسي - الرياض, glowing cyan badge "حالة الإعفاء: معتمد وموثق" with RFID indicator; right-to-left segmented quota bar 14 يوماً used / 16 يوماً reserve of 30; date span "24 أكتوبر ← 07 نوفمبر (14 يوماً)" tagged "مطابق للأمر الطبي"; medical certificate viewport (Dr. Sulaiman Al-Habib Medical Group letterhead, MOH license 440912, e-stamp MOH-SA-KSA-998, scan angle 0.2°, Sehaty QR lock); clinical findings text and treating doctor د. طارق منصور; telemetry triad (دقة المسح 99.8% • زاوية الميل 0.2° • ربط فوري); policy engine checklist 4 passed (الاعتماد الطبي المباشر، مطابقة النطاق الزمني، الحد السنوي للتجميد، اللائحة المالية مادة 14-ج: 0.00 ر.س); turnstile relay notice for RFID card #VG-2204 until 07 Nov; thumb-zone red CTA "اعتماد الإعفاء وقفل البوابات" 0.00 ر.س; secondary "رفض مع رسوم (150 ر.س)" and "إعادة التقاط المستند". Links: CTA → S21; Reject with fee → S23; Recapture → S22; Back arrow (rightward) → S21.
S25 Freeze Policy settings: global defaults + per-plan override toggle; fields: freeze allowed, max total days 30, max count 2, min 7 / max 15 days, notice days, gap between freezes, blackout periods list, fee (fixed/percent) 150 ر.س + included free days, requires approval, allowed reasons with attachment-required flags, auto-unfreeze, early unfreeze returns unused days; live "Policy summary" card. Links: Save → S21; Back → S32.
```

---

## PROMPT 6 — Attendance, Finance & Reports (Web 1440)

```
Using the same design system, generate 5 connected WEB screens with the full shell:

S26 Attendance: live occupancy gauge 42/120 with capacity alert threshold, hourly check-in chart, 7x18 peak-hours heatmap, history table (member, in, out, duration, method QR/code/phone, result, override flag), filters, export. Links: row → S13; denied row → S09; Export → S29.
S27 Payments & POS: quick-sale POS (day pass, locker, towel pack, PT pack, supplements), cart with VAT 15%, payment methods, installments tab with overdue badges (Khalid Al-Zahrani 120 ر.س overdue), payments table with receipt numbers. Links: Charge → S28; overdue row → S13; "Close shift" → S30.
S28 Invoice / receipt: printable receipt for Zaid Al-Harbi (Gold 3 Months 900 ر.س + VAT), QR, share via WhatsApp/PDF/Print, bilingual. Links: Done → S13; Print → toast; back → S27.
S29 Reports & Analytics: tabs Members, Revenue, Attendance, Freezes, Plans; cards + charts (retention cohort, revenue by plan, churn, freeze trends), date range, compare, export PDF/Excel. Links: tab switches; Export → toast; back → S03.
S30 Cash register shift close: opening cash, cash sales, card, transfers, expected vs counted, variance highlighted, notes, manager approval, "Close shift" CTA. Links: Close shift → S27; Cancel → S27.
```

---

## PROMPT 7 — Admin & System (Web 1440)

```
Using the same design system, generate 5 connected WEB screens with the full shell:

S31 Staff & Roles: staff table + RBAC permission matrix (roles Owner, Super Admin, Branch Manager, Receptionist, Accountant, Trainer, Sales x modules with view/create/edit/delete/export/override/approve toggles), branch scope selector, "Request access" friendly denied state sample. Links: staff row → drawer; Save → toast; Audit → S34.
S32 Settings (Check-in rules active): left settings menu (Gym Profile, Branding, Working Hours, Check-in Rules, Subscription Rules, Freeze Policy, Payments & Tax, Notifications, Localization, Security) with the Check-in Rules form: multiple check-ins per day, cooldown minutes, auto check-out after hours, require check-out, capacity per branch 120, ladies-only hours, grace period days, override requires manager PIN. Links: Freeze Policy → S25; Notifications → S33; Save → toast.
S33 Notifications & Templates: template list (Expiring in 7/3/1 days, Expired, Freeze approved, Freeze ends in 2 days, Installment overdue, Birthday) with AR/EN editor, variable chips {member_name} {days_left}, WhatsApp bubble preview, channel toggles, delivery log. Links: Save → toast; back → S32.
S34 Audit Log: filterable table (user, event, entity, before/after values, IP/device, time), overrides and deletions highlighted, diff drawer, export. Links: row → drawer; entity link → S13.
S35 System states board: one screen showing empty state (with bolt illustration + one CTA), skeleton loading, offline banner with sync queue, 403 permission denied, 404, error, success/undo toasts, destructive confirmation dialog, in dark and light. Links: CTA → S03.
```

---

## PROMPT 8 — Member Portal (Mobile 390)

```
Using the same design system, generate 5 connected MOBILE screens (390px) for the member-facing portal, with a bottom tab bar (Home, QR, Visits, Pay, Profile):

S36 My Plan (home): greeting "أهلاً زيد / Hi Zaid", Gold 3 Months card with 41 days ring, sessions/features usage, upcoming scheduled freeze chip, quick actions (Show QR, Freeze, Renew). Links: Show QR → S37; Freeze → S38; Renew → S40; tabs → S39 / S40.
S37 My QR: large QR with brightness-boost hint, member code #VG-2204, plan status pill, today's allowed time-window. Links: Home → S36.
S38 Request Freeze: bottom-sheet flow with date range, quota bar 14/30, reason, upload certificate, fee summary 0.00 ر.س with medical waiver note, Submit. Links: Submit → S36 (success toast "Request sent"); Back → S36.
S39 Attendance history: streak, month calendar with visit dots, list of visits with duration. Links: Home → S36.
S40 Payments & Renew: balance 0.00, invoices list, renew card with Gold/Platinum upsell, installment schedule. Links: Renew → toast; Home → S36.
```

---

## PROMPT 9 — Arabic RTL Versions (mixed devices)

```
Using the same design system and data bible, generate 5 ARABIC RTL (dir="rtl") screens with natural professional Arabic copy, mirrored layouts, mirrored directional icons, Arabic font, Arabic-Indic digits optional, charts and sidebars mirrored:

S41 Dashboard (Web 1440, dark) = RTL version of S03. Links: same as S03.
S42 Front Desk DENIED (Tablet) = RTL version of S09 with reason "انتهى الاشتراك منذ 5 أيام" and buttons تجديد / تحصيل دفعة / تجاوز المدير. Links: same as S09.
S43 Member Profile (Web) = RTL version of S13. Links: same as S13.
S44 Freeze Center (Web) = RTL version of S21 with tabs الطلبات · النشطة · المجدولة · السجل. Links: Zaid row → S24.
S45 Members list (Web) = RTL version of S11. Links: row → S43.
Language toggle AR | EN on every screen links to its LTR twin (S41↔S03, S42↔S09, S43↔S13, S44↔S21, S45↔S11).
```

---

## PROMPT 10 — Link everything into one clickable prototype

```
Connect all 45 existing screens into one clickable prototype. Do not create new screens unless a link target is missing. Apply these hotspots exactly (element → target):

NAV (every web screen): sidebar Dashboard → S03, Front Desk → S06, Members → S11, Subscriptions → S20, Plans & Features → S16, Freeze Center → S21, Attendance → S26, Payments → S27, Reports → S29, Staff & Roles → S31, Notifications → S33, Settings → S32, Audit Log → S34. Top bar: search → S05, theme toggle → dark/light twin, language toggle → AR/EN twin, bell → S34, profile menu → S01 (Sign out).
FLOWS:
- Onboarding: S01 → S02 → S03
- Check-in: S06 → S07 | S08 | S09 → S10 (override) → S07 → S06
- New member: S11 → S12 → S19 → S28 → S13
- Renew: S08/S09/S13/S20 → S19 → S28
- Plan creation: S16 → S17 → S18 → S16
- Freeze (staff): S13 → S22 → S23 → S21; S21 Zaid row → S24 → S21; S21 Reem row → S14
- Freeze (member): S36 → S38 → S36
- Finance: S27 → S28; S27 → S30 → S27
- Admin: S32 → S25 | S33; S31 → S34
- Arabic: S41–S45 mirror their LTR twins with the same targets.
Every clickable element must show hover and pressed states, transitions: 200ms slide for drill-down, fade for modals/overlays, bottom-sheet slide-up on mobile. Enable Play so the full journey runs from S01 without dead ends. List any hotspot that could not be linked.
```

---

## PROMPT 11 — Full review and fix pass

```
Review the entire VOLT GYM project (S01–S45) as a senior product designer and fix every issue directly in the screens:
1. Consistency: same sidebar order/labels, tokens, radii, fonts, icon style; Volt Red used only where defined; Frozen always ice-cyan.
2. Data: member names, IDs, plan prices, KPIs, freeze numbers (30 cap, 14 used, 16 reserve, SAR 150, medical waiver 0.00) identical on every screen.
3. States: every flow has success/warning/denied/empty/loading/error/offline variants where relevant.
4. Light/Dark: both themes polished, WCAG AA contrast, visible red focus rings.
5. RTL: no un-mirrored icons, no left-aligned Arabic, correct number and date placement.
6. Responsive: tablet/mobile layouts keep primary actions in the thumb zone and 44–48px targets.
7. UX: each task reachable in <= 3 clicks, check-in result readable in <= 2 seconds, single primary CTA per screen.
8. Prototype: Play from S01 reaches every screen; report dead links and fix them.
Return a short change log by screen ID.
```

---

## How to run it in Stitch

1. Create a new project. Set the device type per batch (Web for batches 1, 3, 4, 6, 7; Tablet for batch 2; Mobile for batch 8). Upload your **layout reference image** (Part 0) and paste **Prompt 0** first, then save it as your design system (DESIGN.md) so later batches follow it. Keep the image attached for each batch.
2. Run **Prompts 1 to 9** one at a time, waiting for each batch to finish. Stay within 3 to 5 screens per prompt; quality drops when a single prompt asks for too many.
3. Run **Prompt 10**, then press **Play** to open the Instant Prototype. Use the prototype's Edit tab to select any element and prompt a fix.
4. Run **Prompt 11** for the full review and fix pass.
5. Export to Figma for final polish, then hand off to development (Part 2).

## Mapping Stitch screens to the Filament build

| Stitch screen | Filament piece |
|---|---|
| S03 / S04 / S41 Dashboard | Dashboard page + widgets (stats, charts, heatmap, tables) |
| S06–S10 / S42 Front Desk | Custom Livewire Page + service `CheckInService` |
| S11–S15 / S43 / S45 Members | `MemberResource` (+ import action, relation managers) |
| S16–S18 Plans | `PlanResource` wizard + comparison page |
| S19–S20 Subscriptions | `SubscriptionResource` wizard + timeline infolist |
| S21–S25 / S44 Freeze | Freeze Center page, `FreezeResource`, policy settings page |
| S26–S30 Ops & Finance | Attendance, Payments/POS, Invoice, Reports, Cash register resources/pages |
| S31–S35 Admin | `RoleResource`, Settings pages, templates, Audit log, system states |
| S36–S40 Member Portal | Second Filament panel or Livewire portal |

---

## Related files
- `VOLT_GYM_Requirements_SRS.md` — full requirements specification (259 requirements, business rules, acceptance criteria).

---

*End of Volt Gym Master Prompt Pack v2.*