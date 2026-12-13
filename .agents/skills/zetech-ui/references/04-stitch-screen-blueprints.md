# 04 — Stitch Screen Blueprints Catalog (Volt Gym OS)

Complete index of the 11 reference screens in [`stitch_volt_gym_management_system_design/`](../../../../stitch_volt_gym_management_system_design/) and how each maps to responsive Volt Blade/Filament modules.

---

## A. Desktop Operations Cockpit (7 Screens — 12-Column Responsive Shell)

| # | Screen Folder | Route / Module | Core UI Patterns |
|---|---|---|---|
| 1 | `executive_operations_dashboard` | `/volt/dashboard` (Admin Dashboard) | 4 KPI tiles (Occupancy segmented gauge, Active Roster, Gross Revenue MTD, Desk Attention queue), 8-col 24h Turnstile Velocity bar chart + 4-col Tier Distribution donut, 2-col bottom grid (Urgent Attention table + Zone Utilization) |
| 2 | `front_desk_check_in_cockpit` | `/volt/check-in` (Front Desk) | Desktop 35% RFID/QR live check-in feed + 65% active athlete clearance card & gate controls; collapses to stacked tabs on `<lg` |
| 3 | `member_360_profile_active_freeze_timer` | `/volt/members/{member}` (Member 360) | Member header dossier, active Ice-Blue freeze countdown timer, subscription & attendance timeline, quick actions |
| 4 | `freeze_center_automated_timer_cockpit` | `/volt/freeze-center` (Freeze Cockpit) | Ice-Blue ambient telemetry cards, live countdown timers, quota segmented bars, automated unfreeze queue |
| 5 | `freeze_center_pending_requests_waivers` | `/volt/freeze-center/requests` | Pending freeze & medical waiver approval table with inline approve/reject actions and policy status badges |
| 6 | `freeze_request_modal_policy_engine` | Modal / Slide-over | Tier 3 modal with red/ice halo, dynamic freeze policy calculator, duration slider/input, proof attachment (`SpatieMediaLibraryFileUpload`) |
| 7 | `medical_proof_document_preview_hospital_verification` | Modal / Split Inspector | Split-screen signed private document preview + hospital/Sehaty verification checklist + audit trail |

---

## B. Reception Tablet & Handheld Mobile (4 Screens — Touch-First `>=44px` Targets)

| # | Screen Folder | Mode | Core UI Patterns |
|---|---|---|---|
| 8 | `reception_tablet_qr_scanner_camera_overlay` | Camera Overlay | Full-viewport viewfinder with bracketed corner targets (`┌ ┐ └ ┘`), flashlight/switch-camera controls, manual RFID fallback |
| 9 | `reception_tablet_scan_success_verified_dossier` | LTR Verified Dossier | Instant green/ice clearance banner, athlete photo + RFID badge, 30-segment freeze quota bar, sticky bottom action bar |
| 10 | `reception_tablet_arabic_rtl_verified_dossier` | Arabic RTL (`dir="rtl"`) | Full RTL mirror of verified dossier with **Cairo** typography, Sehaty API live badge, Arabic quota & approval actions |
| 11 | `reception_tablet_quick_document_verification` | Touch Verifier | High-contrast mobile document inspection sheet with pinch-to-zoom enabled and 48px approve/reject bottom CTA bar |

---

## Implementation Notes
- Always preserve the visual tokens from `01-design-tokens-and-theming.md` and responsive/RTL/WCAG rules from `02-responsive-rtl-a11y-rules.md` when porting any screen above.
- Never hardcode external temporary `lh3.googleusercontent.com` URLs in production views; use Spatie MediaLibrary avatars with initials fallbacks.
