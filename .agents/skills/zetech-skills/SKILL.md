---
name: zetech-skills
description: >-
  Enterprise engineering, architecture, security, Filament v4, and UI/WCAG 2.1 AA
  standards for Zetech Laravel applications (Laravel 12/13, PHP 8.3+, Filament v4,
  Livewire 3/4, Tailwind CSS v4). Use whenever designing, building, reviewing, or
  refactoring Laravel backend code, Filament panels/resources, Livewire components,
  Blade UI, APIs, multi-tenant schemas, third-party integrations, or security/test suites.
---

# Zetech Engineering & Architecture Skills

Mandatory engineering, security, UI/a11y, and Filament v4 standards for all **Zetech** Laravel applications.
Keep context lean: follow the core standards below and open the matching file in [`references/`](./references/) whenever working in that domain.

---

## Reference Rulebooks (Load On Demand)

| # | Domain | Reference File |
|---|---|---|
| 01 | Architecture, DDD-Lite, GoF Patterns, Enums | [01-architecture-design-patterns.md](./references/01-architecture-design-patterns.md) |
| 02 | Laravel 12/13 Backend, Strict Eloquent, Queues | [02-laravel-backend-rules.md](./references/02-laravel-backend-rules.md) |
| 03 | Filament v4 Multi-Panel, Livewire 3/4, Alpine.js | [03-filament-livewire-rules.md](./references/03-filament-livewire-rules.md) |
| 04 | Hardened REST API, Sanctum, Rate Limits, RFC 7807 | [04-api-integration-rules.md](./references/04-api-integration-rules.md) |
| 05 | Database Indexing, Multi-Tenancy, Audit Logging | [05-database-multitenancy-rules.md](./references/05-database-multitenancy-rules.md) |
| 06 | UI, Tailwind CSS v4, Blade Primitives, WCAG 2.1 AA, RTL | [06-ui-blade-accessibility-rules.md](./references/06-ui-blade-accessibility-rules.md) |
| 07 | Testing (Pest v3 / PHPUnit 12), Query Budgets, CI Gates | [07-testing-quality-rules.md](./references/07-testing-quality-rules.md) |
| 08 | Full Security Rulebook (OWASP, MFA, CSP, DDoS, Uploads) | [08-security-full-rules.md](./references/08-security-full-rules.md) |
| 09 | Third-Party Integrations (FCM, Payments, Socialite) | [09-third-party-integrations-rules.md](./references/09-third-party-integrations-rules.md) |

---

## Core Zetech Platform Standards

### 1. Hardened Support Super Admin Account (UI-Concealed, Zero Hardcoded Secrets)

Every Zetech application may provision a concealed technical support Super Admin account, subject to strict security controls:

- **Environment-Driven Credentials Only**: Never hardcode an email or password (such as `'password'`) in seeders or code. Configure via `config/zetech.php` backed by `.env`:
  ```php
  // config/zetech.php
  return [
      'support_admin' => [
          'email' => env('SUPPORT_ADMIN_EMAIL'),
          'password' => env('SUPPORT_ADMIN_PASSWORD'),
          'name' => env('SUPPORT_ADMIN_NAME', 'Zetech Support'),
      ],
  ];
  ```
- **Idempotent Seeding with Fail-Safe Guard**: Only seed when both `config('zetech.support_admin.email')` and a strong `config('zetech.support_admin.password')` (min 16 chars in production) are set:
  ```php
  $email = config('zetech.support_admin.email');
  $password = config('zetech.support_admin.password');

  if (filled($email) && filled($password)) {
      $supportUser = User::firstOrCreate(
          ['email' => $email],
          [
              'name' => config('zetech.support_admin.name', 'Zetech Support'),
              'password' => Hash::make($password),
              'email_verified_at' => now(),
          ]
      );

      if (method_exists($supportUser, 'assignRole') && Role::where('name', 'Super Admin')->exists()) {
          $supportUser->assignRole('Super Admin');
      }
  }
  ```
- **Authorization & Mandatory Auditability**:
  - Grant access via Spatie / Filament Shield `Super Admin` role (`Gate::before` checks `$user->hasRole('Super Admin')`, never a hardcoded email string alone).
  - **Mandatory 2FA (WebAuthn / TOTP)** and **immutable audit logging** apply equally to the support account—never exempt it from MFA or audit trails.
- **Strict UI Concealment**:
  - Add a `scopeExcludeSupport(Builder $query)` scope on `User` filtering `config('zetech.support_admin.email')` when set.
  - Apply `->excludeSupport()` in `UserResource::getEloquentQuery()`, select dropdowns, and customer-facing listings.
  - Enforce in `UserPolicy` that non-support users cannot view, update, impersonate, or delete the support account.

---

### 2. Filament v4 Panel & Table Standards

- **Full Content Width**: Every Filament v4 Panel Provider must configure:
  ```php
  use Filament\Support\Enums\Width;

  $panel->maxContentWidth(Width::Full);
  ```
- **WCAG-Accessible Infinite Scroll (`asignua/filament-infinite-scroll`)**:
  - Use `InfiniteScrollMode::Button` ("Load More") instead of auto-scroll so keyboard users can reach footers and screen readers maintain predictable focus, combined with bounded chunk sizes to prevent memory exhaustion:
  ```php
  use Asignua\FilamentInfiniteScroll\InfiniteScrollMode;
  use Filament\Tables\Table;

  public static function table(Table $table): Table
  {
      return $table
          ->defaultPaginationPageOption(25)
          ->paginationPageOptions([10, 25, 50])
          ->infiniteScroll(mode: InfiniteScrollMode::Button);
  }
  ```
- **Filament Shield RBAC (`bezhansalleh/filament-shield`)**:
  - Register `FilamentShieldPlugin::make()` in Panel Providers.
  - Standardize the super-admin role name as `Super Admin` across `config/filament-shield.php`, seeders, policies, and `Gate::before`.
  - Run `php artisan shield:generate --all` after adding new resources or pages.

---

### 3. Hardened Spatie Media Library (`spatie/laravel-medialibrary`)

- Never store raw file paths in ad-hoc database columns; implement `HasMedia` + `InteractsWithMedia`.
- Combine `SpatieMediaLibraryFileUpload` with strict security constraints (private disk, explicit MIME whitelist, max file size):
  ```php
  use Filament\Forms\Components\SpatieMediaLibraryFileUpload;

  SpatieMediaLibraryFileUpload::make('document')
      ->collection('documents')
      ->disk('s3_private') // or 'local' (storage/app/private)
      ->visibility('private')
      ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])
      ->maxSize(10240); // 10 MB
  ```
- Use `SpatieMediaLibraryImageColumn::make('avatar')->collection('avatar')` in tables and eager-load `media` (`with(['media'])`) to prevent N+1 queries.

---

### 4. Arabic Typography (Cairo Font — RTL-Safe)

- **Filament Panel Providers**:
  ```php
  use Filament\FontProviders\GoogleFontProvider;

  $panel->font(
      family: fn (): string => app()->getLocale() === 'ar' ? 'Cairo' : 'Inter',
      provider: GoogleFontProvider::class,
  );
  ```
- **Tailwind CSS v4 (`resources/css/app.css`)**:
  - Define `--font-arabic: 'Cairo', system-ui, -apple-system, sans-serif;` inside `@theme`.
  - Scope Cairo to RTL/Arabic body text **without `!important`** so monospace (`code`, `pre`, `kbd`, `samp`) and icon fonts remain intact:
  ```css
  :is([dir="rtl"], html[lang="ar"], :lang(ar)) {
      font-family: var(--font-arabic);
  }

  :is([dir="rtl"], html[lang="ar"], :lang(ar)) :is(code, pre, kbd, samp) {
      font-family: var(--font-mono);
  }
  ```

---

## Verification Checklist

Before completing any feature or PR, verify:

1. **Security overrides convenience**: Rules in [08-security-full-rules.md](./references/08-security-full-rules.md) take precedence over any shortcut.
2. **Support Super Admin**: Credentials come exclusively from `config('zetech.support_admin.*')` / `.env`, 2FA + audit logs are active, and UI listings + `UserPolicy` conceal the account.
3. **Zero N+1 queries**: `Model::shouldBeStrict(! app()->isProduction())` is enabled and all Filament tables eager-load relations (including `media`).
4. **Filament v4 standards**: `->maxContentWidth(Width::Full)`, `InfiniteScrollMode::Button` with bounded page sizes, and `FilamentShieldPlugin` are configured.
5. **Uploads & Media**: Every file/image uses Spatie MediaLibrary with private storage, MIME validation, and size limits.
6. **UI & a11y**: WCAG 2.1 AA contrast/keyboard/ARIA compliance, logical RTL Tailwind utilities (`ms-*`, `me-*`, `ps-*`, `pe-*`), and Cairo font for Arabic without `!important`.
7. **Quality Gates**: `vendor/bin/pint --test`, static analysis, test suite (`php artisan test` / Pest), and `composer audit` pass cleanly.
