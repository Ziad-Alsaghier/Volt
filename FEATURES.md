# VOLT GYM — System Features & Modules Ledger (`FEATURES.md`)

Complete feature inventory for **VOLT GYM** (Laravel 13, PHP 8.4, Filament 5, Livewire 4, Tailwind CSS v4, MySQL 8+).

---

## 1. Creative Obsidian Glassmorphism UI & Animations
- **Obsidian Glassmorphism Theme**: Deep obsidian canvas (`#0B0B0E`) with subtle ambient Volt Red (`#E01B1B`) & Ice Cyan (`#00A6E0`) radial depth, frosted glass cards (`backdrop-filter: blur(18px)`), specular `1px` borders, and modern rounded geometry (`12px` cards, `8px` buttons/inputs).
- **Creative Buttons & Filament Tables**: Luminous bevel buttons with smooth hover lift & glow, glass table containers with elevated hover rows, pill status badges, and smooth fade/slide micro-animations (respecting `prefers-reduced-motion`).
- **Full Bilingual RTL/LTR**: Arabic (`ar`, Cairo font) default with instant 1-click `EN | AR` topbar switcher (`Barlow Condensed` + `Inter` in LTR) and Dark/Light mode support.
- **Responsive Design**: Full desktop cockpit, tablet landscape reception mode, and mobile-first member portal (`>=44px` touch targets).

---

## 2. Front Desk Check-In Cockpit (Full 360° Profile + Live Actions)
- **Instant Multi-Identifier Scan**: Scan or search by QR code, Member Code (`VG-2204`), Phone number, or encrypted National ID (via HMAC hash lookup).
- **Full 360° Member Profile on Scan**: Displays member identity, status badge, active subscription & days/sessions remaining, attached package features, remaining guest invitations quota, active/scheduled freeze timer, and recent visits/payments.
- **Validation Pipeline**: Checks Blocked, NoSubscription, NotStarted, Frozen, Expired/Grace, NoSessionsLeft, BranchAccess, TimeWindow, LadiesOnlyHours, OverdueInstallment, AlreadyInside, Cooldown, and Branch Capacity — plus non-blocking Warnings (Expiring Soon, Balance Due, Birthday, Grace).
- **Live Inline Actions**:
  - **Redeem Guest Invitation** directly from the scanned member profile.
  - **Quick Freeze / Quick Unfreeze** with automatic end-date recalculation.
  - **Manager PIN Override** (role-gated + 5/min brute-force rate limit + immutable audit log).
  - **Live Floor Occupancy Gauge** + 1-click **Check-Out**.

---

## 3. Package & Subscription Engine
- **Full Package Builder (`PlanResource`)**: Time-based, Visit-based, Hybrid, Day Pass, Trial, Group, and PT packages with SAR pricing (integer halalas), 15% VAT, grace period, gender/time-window rules, **attached Package Features**, and **Guest Invitations quota (`invitations_count`)**.
- **Subscription Lifecycle (`SubscriptionResource`)**: Snapshots plan price, VAT, sessions, and `invitations_total` on creation inside `DB::transaction(..., attempts: 3)` with `lockForUpdate()`.
- **Add-ons (`AddonResource`)** & **Feature Library (`FeatureResource`)**.

---

## 4. Guest Invitations System (`GuestInvitationResource` + `InvitationService`)
- Tracks `invitations_total` and `invitations_used` per subscription.
- Enforces active subscription status and remaining quota with pessimistic row locking (`lockForUpdate()`) to prevent double-redemption.
- Generates unique invite codes (`INV-XXXXXX`), logs guest name, phone, branch, redeeming staff member, and timestamp.
- Supports both pre-issued invitations and 1-click Front Desk redemption.

---

## 5. Full Freezing System (`FreezeResource` + `FreezeService`)
- Dynamic policy resolution: Global defaults <- DB Settings <- Per-Plan override.
- Enforces annual cap (30 days), min/max per freeze (7–15 days), max freeze count (2), notice period, and gap between freezes.
- Automatic fee calculation (150 SAR) with **100% Medical/Injury Waiver (0.00 SAR)** and private Spatie MediaLibrary proof upload.
- Lifecycle actions: **Request**, **Approve**, **Reject**, **Extend**, **Early Unfreeze** (automatically extends subscription `ends_at` by exact frozen days and returns unused days to quota), plus scheduled minute-by-minute activation & auto-unfreeze.

---

## 6. Finance, Operations, Governance & Member Portal
- **Finance**: `PaymentResource`, `InvoiceResource`, `ExpenseResource`, `CashRegisterResource` (shift open/close with expected vs counted cash variance), and `VoltReports` (+ CSV export).
- **Operations**: `BranchResource`, `GymClassResource`, `CheckInResource`, `NotificationTemplateResource` (bilingual AR/EN), and `VoltSettings` (live dynamic configuration).
- **Member Self-Service Portal (`/portal`)**: Rate-limited Member Code + Phone login, live Plan & Days Remaining card, Self-Service Freeze Request, and Attendance history.
- **Security & Governance**:
  - Granular Spatie RBAC (`RoleResource`) + 17 Model Policies with branch-level IDOR isolation.
  - Hardened env-driven concealed Support Super Admin (`excludeSupport()` + `UserPolicy`).
  - Filament 5 TOTP 2FA (`AppAuthentication` + recovery codes), `SecurityHeaders` + CSP, `SafeRedirect` open-redirect guard, encrypted Member PII (`national_id`, `health_notes`), and strictly append-only immutable `AuditLog`.
