# 04 — API & Integration Rules (Hardened REST API + Sanctum)

Standards for public, mobile, or external integration APIs built alongside Filament and Laravel.

---

## 1. API Architecture & Versioning

- **Mandatory URL Versioning**: All APIs must be versioned in the URI: `/api/v1/...`.
- **Breaking Changes**: Changing a field name, altering types, or removing an endpoint mandates a new version (`/api/v2/...`). Never alter an active endpoint's contract.
- **RESTful Resource Naming**:
  - Plural, kebab-case (`/api/v1/job-applications`, `/api/v1/tenant-invoices`).
  - Maximum nesting: 1 level (`/api/v1/tenants/{tenant}/users`). For deeper relationships, use query parameter filters (`/api/v1/payments?order_id=123`).
- **Strict DTO & Resource Boundary**:
  - Never return an Eloquent model, collection, or raw DB row directly (`return $user` is strictly forbidden).
  - Every API response must serialize through an `Http\Resources` class or typed DTO to prevent accidental column leaks (e.g. `remember_token`, hashed passwords, tenant keys).

---

## 2. Authentication & Token Security (Laravel Sanctum)

For headless external, mobile, and third-party consumers:

### Token Expiration & Granular Abilities
- **Bearer Tokens Only**: Authenticated via `Authorization: Bearer <token>`.
- **Granular Token Abilities**: Every token must be issued with explicit abilities matching the principle of least privilege:
  ```php
  $token = $user->createToken(
      name: 'mobile-client',
      abilities: ['orders:read', 'orders:create'],
      expiresAt: now()->addDays(14)
  );
  ```
- **Ability Enforcement**: Every protected route must verify abilities via middleware:
  ```php
  Route::middleware(['auth:sanctum', 'ability:orders:create'])->post('/orders', ...);
  ```
- **Strict Token Expiration**: Set global expiration in `config/sanctum.php` (`'expiration' => 1440` // 24 hours). Expired tokens must be automatically pruned via scheduled job:
  ```bash
  php artisan sanctum:prune-expired --hours=24
  ```

---

## 3. Tiered Rate Limiting & DDoS Defense

To prevent volumetric abuse, credential-stuffing, and Denial of Service:

### Rate Limiter Configuration (`AppServiceProvider::boot()`)
Configure tiered Redis-backed rate limiters in `boot()`:

```php
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Http\Request;

// 1. Strict Auth / Token Generation Limiter (5 requests per minute per IP + Email)
RateLimiter::for('api-login', function (Request $request) {
    $throttleKey = Str::transliterate(Str::lower($request->input('email')).'|'.$request->ip());
    return Limit::perMinute(5)->by($throttleKey)->response(function () {
        return response()->json([
            'type' => 'https://tools.ietf.org/html/rfc7807',
            'title' => 'Too Many Requests',
            'status' => 429,
            'detail' => 'Too many authentication attempts. Please try again later.',
        ], 429);
    });
});

// 2. Authenticated API Consumer Limiter (120 req/min per User/Token)
RateLimiter::for('api-user', function (Request $request) {
    return $request->user()
        ? Limit::perMinute(120)->by($request->user()->id)
        : Limit::perMinute(30)->by($request->ip());
});

// 3. Heavy Mutation / Search Limiter (10 req/min)
RateLimiter::for('api-heavy', function (Request $request) {
    return Limit::perMinute(10)->by($request->user()?->id ?? $request->ip());
});
```

---

## 4. Query Injection Prevention in API Filters & Sorting

Do not allow arbitrary user parameters to dictate database query building.

### Strict Whitelisting for Filters & Sorts
```php
// FORBIDDEN (Vulnerable to SQL Injection or Column Probing):
$query->orderBy($request->query('sort_by'), $request->query('direction'));

// MANDATORY (Strict Allow-list):
$allowedSorts = ['created_at', 'total_amount', 'status'];
$sortColumn = in_array($request->query('sort'), $allowedSorts, true) ? $request->query('sort') : 'created_at';

$direction = strtolower($request->query('direction', 'desc')) === 'asc' ? 'asc' : 'desc';
$query->orderBy($sortColumn, $direction);
```
- Alternatively, use a battle-tested package like `spatie/laravel-query-builder` with explicit `allowedFilters()`, `allowedSorts()`, and `allowedFields()` strictly declared.

---

## 5. Webhook Security (HMAC-SHA256 Signatures)

All incoming webhooks (Stripe, GitHub, payment aggregators, external partners) must be cryptographically validated before execution:

1. **HMAC Signature Verification**: Compute the hash using the shared secret and compare using `hash_equals()` to prevent timing attacks:
   ```php
   $signature = $request->header('X-Webhook-Signature');
   $computed = hash_hmac('sha256', $request->getContent(), config('services.webhook.secret'));

   if (! hash_equals($computed, (string) $signature)) {
       abort(401, 'Invalid webhook signature.');
   }
   ```
2. **Replay Attack Prevention**: Require a timestamp header (`X-Webhook-Timestamp`). Reject requests older than 300 seconds (5 minutes).
3. **Idempotency Guarantee**: Extract a unique event identifier from the payload. Store processed event IDs in Redis or database (`processed_webhooks`) to discard duplicates.

---

## 6. RFC 7807 Compliant Error Format

All API errors must return consistent RFC 7807 Problem Details headers and JSON shapes:

```json
{
  "type": "https://example.com/errors/validation-failed",
  "title": "Unprocessable Entity",
  "status": 422,
  "detail": "The provided payload failed domain validation.",
  "errors": {
    "email": [
      "The email field is required."
    ]
  },
  "instance": "/api/v1/orders"
}
```

- **HTTP Status Codes**:
  - `400 Bad Request`: Malformed syntax or non-parseable payload.
  - `401 Unauthorized`: Missing or invalid Bearer token.
  - `403 Forbidden`: Authenticated, but lacking required permission or ability.
  - `404 Not Found`: Model or route does not exist.
  - `422 Unprocessable Content`: Domain/Form validation failure.
  - `429 Too Many Requests`: Rate limit threshold exceeded.
  - `500 Internal Server Error`: Generic unhandled server error (no stack traces in production).
