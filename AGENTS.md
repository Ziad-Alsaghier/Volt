# Zetech Laravel Engineering Guidelines (`AGENTS.md`)

Target stack: **Laravel 12/13, PHP 8.3+, Filament v4, Livewire 3/4, Alpine.js, Tailwind CSS v4, Blade, Pest v3 / PHPUnit 12**.

For full specifications, code patterns, and checklists, load:
- **`zetech-skills`** (Backend, Architecture, Security, Filament v4, Testing): [`.agents/skills/zetech-skills/SKILL.md`](./.agents/skills/zetech-skills/SKILL.md)
- **`zetech-ui`** (Obsidian Kinetic Design System, Stitch UI Blueprints, Responsive/RTL/WCAG Components): [`.agents/skills/zetech-ui/SKILL.md`](./.agents/skills/zetech-ui/SKILL.md)

---

## Non-Negotiable Core Rules

1. **Security Overrides Convenience**: Zero-trust rules in [`08-security-full-rules.md`](./.agents/skills/zetech-skills/references/08-security-full-rules.md) take precedence over any shortcut.
   - Zero hardcoded credentials or secrets anywhere in code or seeders (including the Support Super Admin account—use `config('zetech.support_admin.*')` backed by `.env`).
   - Enforce cryptographic 2FA (WebAuthn / TOTP) and immutable audit logging for all administrative accounts, including Support Super Admin.
   - Never interpolate variables into raw SQL (`whereRaw`, `DB::select`, `orderByRaw`); use parameter binding, `whereIntegerInRaw()`, and strict allow-lists.
   - Never use `$guarded = []` or pass `$request->all()` into `create()` / `update()`. Always use dedicated Form Requests and `$request->validated()`.
   - Never call `env()` outside `config/*.php`.
2. **Clean Layered Architecture**:
   - Every new PHP file begins with `declare(strict_types=1);`.
   - Keep Controllers, Filament Resources, and Livewire components thin; delegate mutations to Domain `Actions` / `Services` wrapped in `DB::transaction(..., attempts: 3)` with `lockForUpdate()` on critical rows.
   - Use PHP 8.3+ Backed Enums for fixed domain states, statuses, and roles.
3. **Zero Tolerated N+1 Queries**:
   - Enable `Model::shouldBeStrict(! app()->isProduction())` in `AppServiceProvider::boot()`.
   - Eager-load all Filament table relations (including `media`) via `modifyQueryUsing()` and verify query budgets in automated tests.
4. **Zetech Filament v4 & Media Standards**:
   - **Panel Width**: `->maxContentWidth(Width::Full)` (`Filament\Support\Enums\Width`) on every Panel Provider.
   - **Accessible Infinite Scroll**: `asignua/filament-infinite-scroll` with `InfiniteScrollMode::Button` ("Load More") and bounded page sizes (`[10, 25, 50]`, default `25`).
   - **RBAC**: `bezhansalleh/filament-shield` with standardized `Super Admin` role and `php artisan shield:generate --all`.
   - **Media Uploads**: `spatie/laravel-medialibrary` + `SpatieMediaLibraryFileUpload` on private disk with strict `acceptedFileTypes()` and `maxSize()`.
   - **Support Account Concealment**: Apply `->excludeSupport()` in `UserResource::getEloquentQuery()` and user selects, and enforce concealment in `UserPolicy`.
5. **UI, WCAG 2.1 AA Accessibility & RTL**:
   - Tailwind CSS v4 CSS-first `@theme` tokens; logical RTL utilities (`ms-*`, `me-*`, `ps-*`, `pe-*`, `start-*`, `end-*`).
   - Default Arabic font is **Cairo** (via Filament `GoogleFontProvider` and Tailwind `--font-arabic`, without `!important` so monospace/icon fonts remain intact).
   - Semantic HTML, visible focus rings, keyboard focus traps (`x-trap.inert`), single non-redundant accessible labels on icon-only buttons, and >= 4.5:1 text contrast.
6. **Testing & CI Quality Gates**:
   - Require feature/unit tests, N+1 query budget assertions, tenant-isolation & IDOR tests, `vendor/bin/pint --test`, static analysis, and `composer audit`.

---

## Domain Reference Index (`zetech-skills`)

Load only the reference file(s) needed for your current task:

- **Architecture & Patterns**: [`.agents/skills/zetech-skills/references/01-architecture-design-patterns.md`](./.agents/skills/zetech-skills/references/01-architecture-design-patterns.md)
- **Laravel Backend**: [`.agents/skills/zetech-skills/references/02-laravel-backend-rules.md`](./.agents/skills/zetech-skills/references/02-laravel-backend-rules.md)
- **Filament v4 & Livewire**: [`.agents/skills/zetech-skills/references/03-filament-livewire-rules.md`](./.agents/skills/zetech-skills/references/03-filament-livewire-rules.md)
- **REST API & Sanctum**: [`.agents/skills/zetech-skills/references/04-api-integration-rules.md`](./.agents/skills/zetech-skills/references/04-api-integration-rules.md)
- **Database & Multi-Tenancy**: [`.agents/skills/zetech-skills/references/05-database-multitenancy-rules.md`](./.agents/skills/zetech-skills/references/05-database-multitenancy-rules.md)
- **UI, Blade & WCAG 2.1 AA**: [`.agents/skills/zetech-skills/references/06-ui-blade-accessibility-rules.md`](./.agents/skills/zetech-skills/references/06-ui-blade-accessibility-rules.md)
- **Testing & CI Gates**: [`.agents/skills/zetech-skills/references/07-testing-quality-rules.md`](./.agents/skills/zetech-skills/references/07-testing-quality-rules.md)
- **Full Security Rulebook**: [`.agents/skills/zetech-skills/references/08-security-full-rules.md`](./.agents/skills/zetech-skills/references/08-security-full-rules.md)
- **Third-Party Integrations**: [`.agents/skills/zetech-skills/references/09-third-party-integrations-rules.md`](./.agents/skills/zetech-skills/references/09-third-party-integrations-rules.md)
