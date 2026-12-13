# 01 — Architecture & Design Patterns (Laravel 12/13 + Filament v4)

## Layered Architecture (DDD-Lite + Filament Multi-Panel)

```text
app/
  Domain/
    <Module>/                  # e.g. Recruitment, Billing, Tenancy, Catalog
      Models/                  # Eloquent models, casts, scopes, relationships only
      Enums/                   # Backed PHP enums with domain methods
      Events/                  # Domain events (dispatched on state mutations)
      Exceptions/              # Domain-specific typed exceptions
      ValueObjects/            # Immutable value objects
      Actions/                 # Single-purpose Action classes (Execute state changes)
      DataTransferObjects/     # Strongly-typed DTOs (spatie/laravel-data or native PHP 8.3+)
  Filament/
    Admin/                     # Super-admin & operational backoffice panel
      Resources/               # Resource definitions (Schemas, Tables, Pages)
      Pages/                   # Custom administrative dashboard & setting pages
      Widgets/                 # Metric, chart, and overview widgets
      Clusters/                # Grouped resources for large administrative domains
    App/                       # Tenant / Customer / Client portal panel
      Resources/               # Tenant-scoped resources
      Pages/                   # Tenant dashboard and workspace management
      Widgets/                 # Tenant-specific analytics
  Http/
    Controllers/               # Thin guest/public or webhook controllers only
    Requests/                  # Form Request validation classes
    Resources/                 # API Resources (RFC 7807 compliant serialization)
    Middleware/                # Custom security, tenancy, and rate-limiting middleware
  Livewire/                    # Guest/Public custom interactive UI components (Livewire 3/4)
  Repositories/
    Contracts/<Model>RepositoryInterface.php
    Eloquent/<Model>Repository.php
  Services/
    <Module>/<Action>Service.php
  Traits/
  Providers/
```

### Architectural Responsibilities & Boundaries

1. **Filament Pages & Resources Stay Declarative**:
   - Resource classes define schemas (`form()`, `table()`, `infolist()`) and permissions.
   - Heavy mutations, multi-step approvals, or external integrations must **never** be coded inline inside Filament Action closures or Page methods. Delegate immediately to a domain `Action` or `Service` class.
2. **Controllers Stay Ultra-Thin**:
   - For any public/guest or API route: Validate (Form Request) -> Call one Action/Service -> Return a View or API Resource. No query building, no business branching.
3. **Actions & Services Own Business Logic**:
   - Single-responsibility Actions (`ApproveApplicationAction`, `ProcessSubscriptionRenewalAction`) or cohesive domain Services (`BillingService`).
   - Every mutation touching two or more records is wrapped in `DB::transaction(..., attempts: 3)`.
4. **Repositories & Query Classes Own Complex Persistence**:
   - Standard queries stay within Eloquent models using strict local scopes.
   - High-complexity queries, multi-table aggregations, or Filament table query modifiers go through dedicated Query classes or Repositories implementing interfaces.
5. **Models Stay Pure (Data + Relationships + Casts + Scopes)**:
   - Models contain attribute casts (`casts()`), relationship methods, and query scopes.
   - Business authorization belongs in Policies or Domain Specifications, not in models.

---

## Required GoF & Enterprise Architectural Patterns

| Pattern | Use Case | Implementation in Laravel + Filament |
|---|---|---|
| **Action / Command** | Discrete, repeatable business operations | Single-action classes (`app/Domain/<Module>/Actions/`) invoked by Filament Actions, Jobs, and Controllers. |
| **Repository + Service** | Abstraction over data access and multi-entity workflows | Interface bound in container via `RepositoryServiceProvider`; swapped in unit tests without database. |
| **Strategy** | Interchangeable algorithms (payment gateways, notification channels, discount math) | Strategy interface resolved via Laravel Service Container or Factory based on tenant/config. |
| **Singleton** | Request-lifecycle singletons (tenant resolver, feature flag manager, license validator) | Registered via `app()->singleton()` in a Service Provider; never static global variables. |
| **Observer / Event-Listener** | Cross-domain side-effects (audit logging, email notifications, search re-indexing) | Domain Events dispatched from Actions/Observers; listeners queued asynchronously. |
| **State Machine** | Strict multi-step workflow transitions (application state, order status, KYC) | Backed PHP Enums implementing transition guards, or `spatie/laravel-model-states`. |
| **Decorator** | Non-invasive caching or performance measurement | Decorator class wrapping a Repository interface with `Cache::remember()`. |
| **CQRS-Lite** | Separating heavy analytical read pipelines from write mutations | Filament table queries use dedicated read-optimized Query/Scope objects; mutations execute via Actions. |

---

## Traits — House Style

Traits are reserved for **cross-cutting, reusable capabilities**, never to artificially reduce file line counts.
- **Naming**: Capability-driven (`HasApprovalWorkflow`, `BelongsToTenant`, `HasAuditTrail`, `InteractsWithWebhooks`).
- **Contracts**: Explicitly declare required methods or property expectations using abstract methods:
  ```php
  abstract public function getTenantForeignKeyName(): string;
  ```
- **Encapsulation**: Traits must have zero knowledge of other traits or specific models using them.
- **Location**: `app/Traits/` for generic app capabilities, or `app/Domain/<Module>/Concerns/` for module-scoped capabilities.

---

## PHP 8.3+ Backed Enums

Never use raw strings, loose integers, or unvalidated database lookup tables for fixed domain states:
- Every status, role, permission group, and notification type must be a backed PHP Enum (typically `string`).
- Embed presentation and transition logic directly within the enum:
  ```php
  enum OrderStatus: string implements HasLabel, HasColor, HasIcon
  {
      case Pending = 'pending';
      case Processing = 'processing';
      case Completed = 'completed';
      case Cancelled = 'cancelled';

      public function getLabel(): string
      {
          return match ($this) {
              self::Pending => __('orders.status.pending'),
              self::Processing => __('orders.status.processing'),
              self::Completed => __('orders.status.completed'),
              self::Cancelled => __('orders.status.cancelled'),
          };
      }

      public function getColor(): string|array|null
      {
          return match ($this) {
              self::Pending => 'warning',
              self::Processing => 'info',
              self::Completed => 'success',
              self::Cancelled => 'danger',
          };
      }

      public function getIcon(): ?string
      {
          return match ($this) {
              self::Pending => 'heroicon-o-clock',
              self::Processing => 'heroicon-o-arrow-path',
              self::Completed => 'heroicon-o-check-circle',
              self::Cancelled => 'heroicon-o-x-circle',
          };
      }

      public function canTransitionTo(self $target): bool
      {
          return match ($this) {
              self::Pending => in_array($target, [self::Processing, self::Cancelled], true),
              self::Processing => in_array($target, [self::Completed, self::Cancelled], true),
              self::Completed, self::Cancelled => false,
          };
      }
  }
  ```

---

## Module Boundaries in Modular Architecture

When structuring large codebases (e.g. `nwidart/laravel-modules` or Domain modular folders):
1. **Public Contracts Only**: Module A may only consume Module B through its public interface, DTOs, or domain events. Never reach into another module's internal Eloquent queries or unexposed models.
2. **Cross-Module Communication via Events**: Side effects between modules must occur via Laravel Events dispatched to Queued Listeners, preserving loose coupling.
3. **Shared Core**: Base traits, global value objects, base service providers, and foundational rate limiters reside in `app/Domain/Shared/` or `app/Core/`.

---

## Architectural Red Flags (Immediate PR Rejection)

- **Business logic embedded inside Filament Resource / Page closures**: Violates testability and separation of concerns.
- **Direct database queries or heavy aggregations in Blade views or Livewire `render()` methods**: Causes severe performance bottlenecks.
- **Skipping Repository/Action layer**: Injecting raw Eloquent queries with multiple joins directly into controllers.
- **Unbounded queries**: Any query executing without explicit limit, pagination, or tenant scope.
- **Ignoring transactions**: Modifying multiple models or balances outside of `DB::transaction()`.
