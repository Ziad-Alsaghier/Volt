# 03 — Volt Blade Components & Filament v4 Theme Mapping

## 1. Reusable Blade UI Primitives (`resources/views/components/volt/`)

All custom Volt views (dashboards, reception tablet cockpits, modals, public portals) compose these atomic primitives:

| Component | Key Props | Purpose |
|---|---|---|
| `<x-volt.layout>` | `title`, `active`, `branch`, `terminalId` | Responsive obsidian shell: collapsible desktop sidebar, mobile off-canvas drawer, sticky topbar with Dark/Light/System toggle & language/RTL toggle |
| `<x-volt.button>` | `variant` (`primary\|secondary\|freeze\|ghost`), `size` (`sm\|md\|lg`), `type` | Sharp `0px` athletic button with Volt Red glow / Ice Blue freeze outline |
| `<x-volt.card>` | `accent` (`red\|ice\|emerald\|none`), `chamfer` (`bool`), `padding` (`sm\|md\|lg`) | Obsidian Tier 1/2 panel with optional 2px directional top accent & 45° chamfer |
| `<x-volt.kpi-card>` | `label`, `value`, `unit`, `accent` | High-density KPI tile with `Barlow Condensed` metric readout |
| `<x-volt.badge>` | `variant` (`active\|frozen\|delinquent\|warning\|neutral`), `pulse` (`bool`) | All-caps micro-label status chip with optional pulsing beacon |
| `<x-volt.segmented-bar>` | `filled`, `total`, `tone` (`ice\|red\|emerald`), `label` | Mechanical segmented occupancy/quota gauge with ARIA `role="progressbar"` |
| `<x-volt.input>` | `label`, `name`, `icon`, `error` | Obsidian terminal input (`#0E0E10`) with `#E01B1B` technical focus ring |

### Usage Example
```blade
<x-volt.kpi-card label="Real-Time Occupancy" value="74" unit="/ 150 Athletes" accent="ice">
    <x-slot:badge>
        <x-volt.badge variant="active" :pulse="true">Live</x-volt.badge>
    </x-slot:badge>

    <x-volt.segmented-bar :filled="7" :total="15" tone="ice" label="Gym occupancy 49.3%" />
</x-volt.kpi-card>
```

---

## 2. Filament v4 Custom Panel Theme Mapping

When installing **Filament v4** (`filament/filament:^4.0`), map the Obsidian Kinetic system directly in each Panel Provider and custom panel CSS theme (`resources/css/filament/admin/theme.css`):

```php
use Filament\FontProviders\GoogleFontProvider;
use Filament\Panel;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;

$panel
    ->maxContentWidth(Width::Full)
    ->darkMode(true)
    ->colors([
        'primary' => Color::hex('#E01B1B'), // Volt Red Core
        'info' => Color::hex('#00A6E0'),    // Ice Blue Freeze
        'success' => Color::hex('#22C55E'),
        'warning' => Color::hex('#F59E0B'),
        'danger' => Color::hex('#E01B1B'),
        'gray' => Color::Zinc,
    ])
    ->font(
        family: fn (): string => app()->getLocale() === 'ar' ? 'Cairo' : 'Inter',
        provider: GoogleFontProvider::class,
    )
    ->viteTheme('resources/css/filament/admin/theme.css');
```

### Filament v4 Theme CSS Overrides (`resources/css/filament/admin/theme.css`)
- Import `@import '../../../../vendor/filament/filament/resources/css/theme.css';` and share `@theme` tokens from `resources/css/app.css`.
- Enforce sharp `0px` radii on `.fi-section`, `.fi-ta-ctn`, `.fi-btn`, `.fi-input-wrp`, and `.fi-modal-window` to match Obsidian Kinetic geometry.
- Map dark canvas variables (`--gray-950: #0E0E10`, `--gray-900: #131315`, `--gray-800: #1B1B1D`) so Filament tables, widgets, modals, and slide-overs inherit the exact Stitch Obsidian palette seamlessly.
- Combine with `zetech-skills` Filament standards: `InfiniteScrollMode::Button`, `FilamentShieldPlugin`, `SpatieMediaLibraryFileUpload`, and `->excludeSupport()`.
