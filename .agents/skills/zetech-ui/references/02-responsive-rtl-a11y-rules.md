# 02 — Responsive Layout, RTL & WCAG 2.1 AA Rules

Engineering rules for turning Stitch's static HTML prototypes into production-grade, responsive, bilingual, WCAG 2.1 AA interfaces.

---

## 1. Responsive Breakpoints & Reflow Strategy

| Viewport | Tailwind Prefix | Grid | Sidebar / Nav | Spacing |
|---|---|---|---|---|
| **Mobile Handheld** (`<768px`) | default | 4-col / 1-col stacked cards | Off-canvas drawer triggered from sticky topbar | `p-4`, `gap-4` |
| **Tablet / Counter POS** (`768px–1279px`) | `md:` / `lg:` | 8-col / 2-col KPI tiles | Off-canvas drawer on `<lg`, collapsible rail on `lg+` | `p-6`, `gap-5` |
| **Desktop / Terminal** (`>=1280px`) | `xl:` | 12-col fluid cockpit (`65% / 35%` splits) | Persistent sidebar (`w-72` expanded, `w-20` collapsed) | `px-8 py-6`, `gap-6` |

### Mobile & Tablet Rules
- **Off-Canvas Drawer**: On `<lg`, the sidebar must slide in from the logical start edge (`start-0`, `-translate-x-full` in LTR / `translate-x-full` in RTL via `rtl:translate-x-full`), trap keyboard focus (`x-trap.inert`), close on `Escape` or backdrop click, and return focus to the menu toggle button.
- **Touch Targets**: All interactive controls on Reception Tablet & Mobile views must be at least `44px × 44px` (`min-h-11 min-w-11`).
- **Dense Tables**: Always wrap tables in `<div class="w-full overflow-x-auto">` with `whitespace-nowrap` on numeric/status columns so mobile screens never cause horizontal page overflow (`overflow-x-hidden` on root).
- **Header Compression**: Hide secondary telemetry labels (`hidden sm:flex`, `hidden xl:flex`) and collapse the `Ctrl+K` search bar into an icon button on `<md`.

---

## 2. Logical RTL Utilities (Arabic & English Parity)

Never copy physical directional classes from Stitch HTML. Always convert:

| Physical (Forbidden) | Logical (Mandatory) |
|---|---|
| `left-0` / `right-0` | `start-0` / `end-0` |
| `pl-72` / `pr-4` | `lg:ps-72` / `pe-4` |
| `ml-2` / `mr-2` | `ms-2` / `me-2` |
| `border-l-2` | `border-s-2` |
| `text-left` / `text-right` | `text-start` / `text-end` |
| `bg-gradient-to-r` | Use `bg-gradient-to-r rtl:bg-gradient-to-l` |

### Arabic Typography Rule
- Use `Cairo` via `@theme` (`--font-arabic`), applied to `:is([dir="rtl"], html[lang="ar"], :lang(ar))` **without `!important`**.
- Reset `letter-spacing: 0` on Arabic labels (`[dir="rtl"] .tracking-widest, [dir="rtl"] .tracking-wider { letter-spacing: 0; }`) so Arabic glyphs stay connected.

---

## 3. Mandatory Stitch-to-Production Fixes Checklist

Raw Stitch exports contain prototype shortcuts that **must** be fixed before shipping:

1. **Remove Tailwind CDN (`cdn.tailwindcss.com`)**: Compile everything through Vite + `@tailwindcss/vite` (`resources/css/app.css`).
2. **Fix Viewport Meta**: Use `<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">` — **never** include `maximum-scale=1.0` or `user-scalable=no` (breaks WCAG 1.4.4 Resize Text).
3. **Restore Accessible Scrollbars**: Do **not** apply global `::-webkit-scrollbar { display: none; }`. Style thin dark/light scrollbars instead so users can see scroll position.
4. **Deduplicate Font & Icon Links**: Load `Barlow Condensed`, `Inter`, `Cairo`, and `Material Symbols Outlined` once in the layout `<head>` (with `preconnect`).
5. **Fix Non-Standard Grid Classes**: Replace Stitch's `grid-cols-15` / `grid-cols-30` with Tailwind v4 arbitrary grid templates (`grid-cols-[repeat(15,minmax(0,1fr))]`) or component CSS variables (`style="--segments: 15"`).
6. **Accessible Icon Buttons & Focus Rings**:
   - Every icon-only button has `type="button"`, a single `aria-label`, `aria-hidden="true"` on the icon span, and `focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-container focus-visible:ring-offset-2 focus-visible:ring-offset-surface`.
7. **Color Contrast**: Ensure light mode subdued text (`#52525B` on `#FFFFFF`) and dark mode outline text (`#AE8883` / `#A1A1AA` on `#1B1B1D`) maintain >= 4.5:1 contrast for body copy.
