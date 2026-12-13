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
  - Every API response must serialize through an `Http\Resources` class or typed DTO to prevent accidental column leaks (`remember_token`, hashed passwords, internal keys).

---

## 2. Authentication & Token Security (Laravel Sanctum)

For headless external, mobile, and third-party consumers:

### Token Expiration & Granular Abilities
- **Bearer Tokens Only**: Authenticated via `Authorization: Bearer <token>`.
- **Consistent Token TTL Policy**:
  - Global default expiration in `config/sanctum.php`: `'expiration' => 1440` (24 hours).
  - Explicit mobile/session tokens may request up to **7 days maximum** (`now()->addDays(7)`), never indefinite (`null`).
  - Prune expired tokens via scheduled command: `php artisan sanctum:prune-expired --hours=24`.
- **Granular Token Abilities**: Every token must be issued with explicit least-privilege abilities:
  ```php
  $token = $user->createToken(
      name: 'mobile-client',
      abilities: ['orders:read', 'orders:create'],
      expiresAt: now()->addDays(7),
  );
  ```
- **Ability Enforcement**: Every protected route must verify abilities via middleware:
  ```php
  Route::middleware(['auth:sanctum', 'ability:orders:create'])->post('/orders', ...);
  ```

---

## 3. Tiered Rate Limiting & DDoS Defense

Configure tiered Redis-backed rate limiters in `AppServiceProvider::boot()`:

```php
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

// 1. Strict Auth / Token Generation Limiter (5 requests/minute per IP + Email)
RateLimiter::for('api-login', function (Request $request) {
    $throttleKey = Str::transliterate(Str::lower((string) $request->input('email')) . '|' . $request->ip());

    return Limit::perMinute(5)->by($throttleKey)->response(function () {
        return response()->json([
            'type' => 'https://tools.ietf.org/html/rfc7807',
            'title' => 'Too Many Requests',
            'status' => 429,
            'detail' => 'Too many authentication attempts. Please try again later.',
        ], 429);
    });
});

// 2. Authenticated API Consumer Limiter (120 req/min per User, 30 req/min per IP)
RateLimiter::for('api-user', function (Request $request) {
    return $request->user()
        ? Limit::perMinute(120)->by((string) $request->user()->id)
        : Limit::perMinute(30)->by((string) $request->ip());
});

// 3. Heavy Mutation / Search Limiter (10 req/min)
RateLimiter::for('api-heavy', function (Request $request) {
    return Limit::perMinute(10)->by((string) ($request->user()?->id ?? $request->ip()));
});
```

---

## 4. Query Injection Prevention in API Filters & Sorting

Never allow arbitrary user parameters to dictate database query columns or directions.

### Strict Whitelisting for Filters & Sorts
```php
// FORBIDDEN (Vulnerable to SQL Injection or Column Probing):
$query->orderBy($request->query('sort_by'), $request->query('direction'));

// MANDATORY (Strict Allow-list):
$allowedSorts = ['created_at', 'total_amount', 'status'];
$sortColumn = in_array($request->query('sort'), $allowedSorts, true)
    ? $request->query('sort')
    : 'created_at';

$direction = strtolower((string) $request->query('direction', 'desc')) === 'asc' ? 'asc' : 'desc';
$query->orderBy($sortColumn, $direction);
```
- Alternatively, use `spatie/laravel-query-builder` with explicit `allowedFilters()`, `allowedSorts()`, and `allowedFields()`.

---

## 5. Webhook Security (HMAC-SHA256 Signatures)

All incoming webhooks must be cryptographically validated before processing:

1. **Timestamp Replay Check**: Require a timestamp header (`X-Webhook-Timestamp`) and reject payloads older than 300 seconds (5 minutes) or skewing into the future.
2. **HMAC Signature Verification**: Bind both timestamp and raw body into the HMAC signature and compare with `hash_equals()`:
   ```php
   $timestamp = (int) $request->header('X-Webhook-Timestamp', 0);
   if (abs(time() - $timestamp) > 300) {
       abort(401, 'Expired webhook timestamp.');
   }

   $signature = (string) $request->header('X-Webhook-Signature', '');
   $computed = hash_hmac('sha256', $timestamp . '.' . $request->getContent(), (string) config('services.webhook.secret'));

   if (! hash_equals($computed, $signature)) {
       abort(401, 'Invalid webhook signature.');
   }
   ```
3. **Idempotency Guarantee**: Store processed event IDs in Redis or a `processed_webhooks` table with a unique index to discard duplicate deliveries atomically.

---

## 6. RFC 7807 Compliant Error Format

All API errors must return consistent RFC 7807 Problem Details JSON with `Content-Type: application/problem+json`:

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
