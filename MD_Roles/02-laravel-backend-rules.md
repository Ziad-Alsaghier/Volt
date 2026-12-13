# 02 — Laravel Backend Rules (Laravel 12 + PHP 8.3+)

Target stack: **Laravel 12, PHP 8.3+, Sanctum, Spatie Permission, Livewire 3, Filament v3, Pest v3**.

---

## 1. Project Setup & Strict Typing

- **Strict Types**: Every new PHP file must start with `declare(strict_types=1);`.
- **PHP Version**: Pin PHP version in `composer.json` (`"php": "^8.3"`). Ensure CI runs the identical minor version.
- **Environment Parity**: `.env.example` must contain every required key. Missing environment variables must fail early during container build/boot, never at runtime during a customer request.
- **Config Caching**: Read config values strictly via `config('key')`. Calling `env()` outside `config/*.php` is completely forbidden because `php artisan config:cache` turns all `env()` calls into `null`.

---

## 2. Eloquent Strict Mode & 1+N Query Elimination

### Zero Tolerance for N+1 Queries
N+1 queries are defects, not post-launch optimizations. Strict mode must be enabled globally in `AppServiceProvider::boot()`:

```php
public function boot(): void
{
    Model::shouldBeStrict(! $this->app->isProduction());

    // Explicit breakdown of what shouldBeStrict enforces:
    // 1. Throws LazyLoadingViolationException if an un-eager-loaded relationship is accessed.
    Model::preventLazyLoading(! $this->app->isProduction());

    // 2. Throws exception if an unfillable attribute is passed to fill/create.
    Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

    // 3. Throws exception if accessing a column/attribute that was not selected in the query.
    Model::preventAccessingMissingAttributes(! $this->app->isProduction());
}
```

### Eager Loading Rules
- Always eager-load relationships at the query definition site using `with()`.
- When loading relations conditionally, use `loadMissing()`, never bare lazy properties (`$model->relation`).
- For counts, always use `withCount(['relation'])` rather than retrieving collections to call `->count()` in PHP.
- For aggregate values, use `withSum()`, `withAvg()`, `withMin()`, `withMax()` at the database query level.

---

## 3. Database Security & Mass Assignment

### Mass Assignment Hardening
- Every model must explicitly declare `$fillable` with the exact set of permissible fields.
- **`$guarded = []` is strictly forbidden** on any model handling request inputs.
- Never pass `$request->all()` into `Model::create()` or `Model::update()`. Always pass validated data: `$request->validated()`.

### SQL Injection Prevention
- **Parameter Binding**: Never concatenate variables into raw SQL fragments.
  ```php
  // FORBIDDEN (Vulnerable to SQL Injection):
  DB::statement("UPDATE users SET status = '$status' WHERE id = $id");
  User::whereRaw("email = '$email'")->first();
  User::orderByRaw("FIELD(status, '$status')");

  // MANDATORY:
  DB::statement("UPDATE users SET status = ? WHERE id = ?", [$status, $id]);
  User::whereRaw("email = ?", [$email])->first();
  User::whereIntegerInRaw('id', $ids)->get(); // Safe integer array binding
  ```
- Use `whereIntegerInRaw()` instead of `whereIn()` when dealing with large integer ID sets to avoid PDO parameter overhead while preventing injection.
- Validate sorting and column direction against strict allow-lists before passing to `orderBy()`.

---

## 4. Concurrency & Transaction Integrity

- **Database Transactions**: Any mutation updating more than one record or executing external actions must use `DB::transaction()`:
  ```php
  DB::transaction(function () use ($orderId, $userId) {
      $order = Order::where('id', $orderId)->lockForUpdate()->firstOrFail();
      $order->update(['status' => OrderStatus::Processing]);
      // Deduct balance or dispatch side-effects
  }, attempts: 3);
  ```
- **Pessimistic Locking**: Use `lockForUpdate()` on critical rows (wallet balances, inventory counters, booking slots) to prevent race conditions and double-spending.
- **Deadlock Handling**: Always supply the `attempts` parameter (e.g. `attempts: 3`) to `DB::transaction()` to handle deadlocks cleanly.

---

## 5. Validation Architecture

- **Dedicated Form Requests**: Every write endpoint (POST, PUT, PATCH, DELETE) uses a dedicated Form Request class (`app/Http/Requests/...`). Inline `$request->validate()` in controllers is forbidden.
- **Authorize in Form Request or Policy**: Gate checks must execute in `authorize()`:
  ```php
  public function authorize(): bool
  {
      return $this->user()?->can('update', $this->route('candidate')) ?? false;
  }
  ```
- **Typed Rules**: Use rule objects over string syntax (`['email' => ['required', 'string', 'email', 'max:255']]` rather than `'required|email|max:255'`).
- **Domain Rules**: Complex business validation (e.g. unique within tenant, valid national ID, IBAN checksum) lives in custom Rule classes (`app/Rules/`).

---

## 6. Authentication & Session Security

- **Filament & Web Authentication**: Stateful, session-based auth utilizing encrypted cookies, CSRF protection, and session regeneration on authentication.
- **API Authentication (Laravel Sanctum)**:
  - Personal Access Tokens (Bearer) for external/mobile clients.
  - Strict token expiration (`config('sanctum.expiration') = 60 * 24 * 7` minutes max).
  - Explicit abilities attached to each token:
    ```php
    $token = $user->createToken('mobile-app', ['orders:read', 'orders:create'], now()->addDays(7));
    ```
  - Abilities checked via middleware: `middleware('ability:orders:read')`.
- **Session Protection**:
  - `SESSION_SECURE_COOKIE=true` in production.
  - `SESSION_HTTP_ONLY=true`.
  - `SESSION_SAME_SITE=lax` (or `strict`).

---

## 7. Authorization (Spatie Permission + Laravel Policies)

- **Role / Permission Separation**:
  - Permissions are atomic (`orders.create`, `orders.refund`, `users.ban`).
  - Roles are collections of permissions (`super-admin`, `tenant-owner`, `cashier`).
  - Assign permissions to roles; assign roles to users. Direct user-permission assignments require explicit documented business justification.
- **Policies Are the Single Source of Truth**:
  - Every Eloquent model exposed to Filament or APIs must have a matching Policy.
  - Filament resources automatically discover and respect model policies.
  - Controllers call `$this->authorize('view', $model)` or use route middleware `can:view,model`.

---

## 8. Background Jobs, Queues & Reliability

- **Synchronous HTTP Cycle Protection**: Any operation exceeding ~50ms (emails, PDF/export rendering, external API calls, webhook dispatches) must be queued (`ShouldQueue`).
- **Idempotency**: All jobs must be idempotent. If a job executes twice due to a network glitch or worker restart, the outcome must remain identical:
  ```php
  class ProcessInvoiceJob implements ShouldQueue
  {
      use Queueable;

      public int $tries = 3;
      public int $backoff = 60;

      public function handle(PaymentService $payment): void
      {
          if ($this->invoice->isPaid()) {
              return; // Guard against duplicate execution
          }
          // Process payment
      }
  }
  ```
- **Queue Drivers**: Use `redis` in production. Database queue is permitted only for low-traffic staging. Never use `sync` in production.
- **Dead Letter Queue (Failed Jobs)**: Horizon or alerting must monitor `failed_jobs`. Silent job failure is prohibited.

---

## 9. Code Quality & Formatting

- **Pint**: Run `vendor/bin/pint` on every commit and enforce Pint in CI.
- **Type Declarations**: Full parameter, return, and property typing are mandatory. Avoid `mixed` unless interfacing with uncontrolled third-party libraries.
- **Constructor Promotion**: Use constructor property promotion for all Services, DTOs, and Actions.
