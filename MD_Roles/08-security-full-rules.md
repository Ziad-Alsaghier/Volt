# 08 — Full Security Rulebook (Laravel 12 + Filament v3)

A non-negotiable, zero-trust security specification engineered directly for **Laravel 12, Filament v3, Livewire 3, and PHP 8.3+**. All server-side application protections are self-contained within Laravel code, middleware, policies, and service providers.

---

## 1. Authentication & Phishing-Resistant MFA ("Fesher" Defense)

### 1. Phishing-Proof Multi-Factor Authentication
- **Ban Insecure Channels for Admins**: SMS and email OTP are vulnerable to reverse-proxy phishing kits (e.g. Evilginx). All Filament administrative roles and tenant owners must use cryptographic 2FA:
  - **FIDO2 / WebAuthn Passkeys**: Authenticator keys bound cryptographically to the exact domain origin (`RP_ID`), making credential relaying impossible.
  - **TOTP (Time-based One-Time Passwords)**: RFC 6238 via apps like Google Authenticator / 1Password.
- **Enforcement via Middleware**:
  Unenrolled users attempting to access administrative panels must be redirected immediately to the 2FA enrollment wizard.

### 2. Password Hardening
- Use Laravel's strict password rules object:
  ```php
  Password::min(12)
      ->letters()
      ->mixedCase()
      ->numbers()
      ->symbols()
      ->uncompromised(3); // Queries haveibeenpwned k-anonymity API
  ```
- Passwords hashed exclusively using `bcrypt` (work factor 12) or `argon2id`.

### 3. Session Security & Anti-Hijacking
- **Regenerate Session ID**: Session IDs must regenerate on login (`$request->session()->regenerate()`) and privilege elevation.
- **Session Fingerprinting**: Store a cryptographic hash of the user's `User-Agent` and initial IP block in session. Invalidate session if fingerprint mismatch occurs during critical actions.
- **Suspicious Login Notifications**: Dispatch an immediate email alert whenever an authenticated session originates from an unrecognized IP or browser.

---

## 2. Anti-Phishing ("Fesher Attack") Application Guards

### 1. Strict Open-Redirect Elimination
Attackers use open redirects to disguise malicious destinations behind your trusted domain.
```php
// FORBIDDEN (Vulnerable to Open Redirect):
return redirect($request->input('return_to'));
return redirect()->intended($request->input('next'));

// MANDATORY (Relative-Only or Whitelisted Domain Sanitization):
public function safeRedirect(Request $request, string $fallback = '/'): RedirectResponse
{
    $target = $request->input('redirect_to', $fallback);

    // Ensure the target is relative and cannot resolve to an external domain
    if (str_starts_with($target, '/') && ! str_starts_with($target, '//') && ! str_starts_with($target, '/\\')) {
        return redirect()->to($target);
    }

    $allowedHosts = config('auth.allowed_redirect_hosts', [parse_url(config('app.url'), PHP_URL_HOST)]);
    $parsedHost = parse_url($target, PHP_URL_HOST);

    if ($parsedHost && in_array($parsedHost, $allowedHosts, true)) {
        return redirect()->away($target);
    }

    return redirect()->to($fallback);
}
```

### 2. Anti-Bot Verification (Cloudflare Turnstile & Honeypot)
- Integrate invisible honeypots (`spatie/laravel-honeypot`) on all public registration, contact, and login forms.
- Require Cloudflare Turnstile token validation on high-risk unauthenticated forms to defeat automated phishing harvest bots and brute-force tools.

### 3. Anti-Clickjacking & Frame Isolation
Block attackers from embedding Filament panels or public forms into hidden iframes to steal keystrokes:
```php
// Middleware headers:
$response->headers->set('X-Frame-Options', 'DENY');
$response->headers->set('Content-Security-Policy', "frame-ancestors 'none';");
```

### 4. Anti-Tamper Temporary Signed Routes
Password resets, email confirmations, and sensitive approvals must use tamper-proof HMAC signatures with tight expiration windows:
```php
URL::temporarySignedRoute(
    'verification.verify',
    now()->addMinutes(30),
    ['id' => $user->id, 'hash' => sha1($user->getEmailForVerification())]
);
```

---

## 3. SQL Security & Query Injection Prevention

### 1. Zero Direct Interpolation in Raw Expressions
Never concatenate variables into raw SQL fragments under any circumstances.
```php
// FORBIDDEN:
DB::select("SELECT * FROM invoices WHERE tenant_id = '$tenantId' AND code = '$code'");
Model::whereRaw("LOWER(email) = '" . strtolower($email) . "'");
Model::orderByRaw("created_at " . $request->input('dir'));

// MANDATORY (Parameter Binding):
DB::select("SELECT * FROM invoices WHERE tenant_id = ? AND code = ?", [$tenantId, $code]);
Model::whereRaw("LOWER(email) = ?", [strtolower($email)]);
Model::orderBy($validatedColumn, $direction === 'asc' ? 'asc' : 'desc');
```

### 2. Large Array Injections
When matching against arrays of integer keys, use `whereIntegerInRaw()` to prevent PDO memory exhaustion and SQL parameter overflow:
```php
$model->whereIntegerInRaw('id', $validatedIds)->get();
```

### 3. Database Statement Timeouts
Prevent slow-query denial-of-service where malicious payloads force heavy sequential scans. Enforce a 3000ms query timeout via database connection configuration or session initializers.

---

## 4. 1+N Query Elimination & Resource Protection

- **Global Strict Mode in `AppServiceProvider`**:
  ```php
  Model::preventLazyLoading(! app()->isProduction());
  Model::preventSilentlyDiscardingAttributes(! app()->isProduction());
  Model::preventAccessingMissingAttributes(! app()->isProduction());
  ```
- **Filament Table Optimization**:
  - Every relation displayed in a table column must be included in `modifyQueryUsing(fn ($query) => $query->with([...]))`.
  - Relation counts must use `->counts('relation')` rather than PHP closures.
- **Automated Query Budget Gates**:
  Pest tests must assert that list endpoints and table pages execute within an explicit query budget (e.g. `expect(count(DB::getQueryLog()))->toBeLessThanOrEqual(5)`).

---

## 5. DDoS & Resource Exhaustion Mitigation (Laravel Suite)

Denial of Service attacks target server CPU, RAM, and database concurrency. Protect the application layer using these concrete patterns:

### 1. Tiered Redis Rate Limiting
Define explicit limiters in `AppServiceProvider::boot()`:
```php
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Http\Request;

// 1. Auth Endpoint Limiter: 5 attempts/minute per IP + Email
RateLimiter::for('auth-throttle', function (Request $request) {
    return Limit::perMinute(5)
        ->by($request->ip() . '|' . $request->input('email'))
        ->response(fn () => response()->json(['message' => 'Too many login attempts.'], 429));
});

// 2. Global Livewire Action Limiter: 100 requests/minute per session
RateLimiter::for('livewire-throttle', function (Request $request) {
    return Limit::perMinute(100)->by($request->session()->getId());
});

// 3. Heavy Search / Export Limiter: 6 requests/minute
RateLimiter::for('heavy-computation', function (Request $request) {
    return Limit::perMinute(6)->by($request->user()?->id ?? $request->ip());
});
```

### 2. Hard Pagination Bounds
Unbounded queries crash application memory.
- Enforce strict maximums on pagination: `$request->validate(['per_page' => ['nullable', 'integer', 'min:1', 'max:100']])`.
- Filament tables must specify finite pagination ranges: `->paginationPageOptions([10, 25, 50, 100])`.

### 3. Cache Stampede Prevention (`Cache::lock`)
Prevent 5,000 concurrent requests from hammering the database when a cache key expires:
```php
$stats = Cache::flexible('dashboard_stats_' . $tenantId, [300, 600], function () use ($tenantId) {
    return Cache::lock('lock:dashboard_stats_' . $tenantId, 10)->block(3, function () use ($tenantId) {
        return Order::forTenant($tenantId)->selectRaw('COUNT(*) as total, SUM(amount) as revenue')->first();
    });
});
```

### 4. Mandatory Queue Offloading
Any web request executing logic that takes longer than 50ms (PDF generation, webhooks, notifications, external API requests) must be pushed to a Redis queue worker.

---

## 6. Cross-Site Scripting (XSS) & Content Security Policy (CSP)

1. **Blade Escaping**: Always use standard `{{ $text }}` escaping. Raw `{!! $html !!}` is strictly forbidden for any database content that originated from user input.
2. **Server-Side Rich Text Sanitization**: If rich text (HTML) is permitted (e.g. Filament RichEditor), sanitize on save using `mews/purifier` (HTMLPurifier) with a strict whitelist of elements (`<p>`, `<b>`, `<strong>`, `<a>`, `<ul>`, `<li>`):
   ```php
   $validated['content'] = clean($request->input('content'));
   ```
3. **CSP Middleware**: Set Content-Security-Policy headers restricting script sources and disallowing arbitrary inline evaluation:
   ```http
   Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-...' https://challenges.cloudflare.com; style-src 'self' 'unsafe-inline'; img-src 'self' data: https:; frame-ancestors 'none';
   ```

---

## 7. File Upload Hardening

1. **MIME & Byte Inspection**: Validate actual file signatures, not just file extensions:
   ```php
   $request->validate([
       'avatar' => ['required', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120'],
   ]);
   ```
2. **Non-Executable Private Storage**:
   - Store all uploaded assets in object storage (S3) or outside the public web root (`storage/app/private/`).
   - Never allow direct PHP or script execution in upload directories.
3. **Filename Randomization**: Discard the user's uploaded filename for storage. Use cryptographically random UUIDs (`Str::uuid() . '.' . $file->extension()`). Serve sensitive files via temporary signed URLs.

---

## 8. Data Encryption & Secret Hygiene

- **PII at Rest**: Encrypt sensitive data (National IDs, tax numbers, API tokens) using Eloquent's `'encrypted'` cast:
  ```php
  protected function casts(): array
  {
      return [
          'tax_number' => 'encrypted',
          'access_secret' => 'encrypted',
      ];
  }
  ```
- **Redacting Sensitive Parameters**: Ensure sensitive values are masked in error logs via `config/logging.php`:
  ```php
  'mask' => ['password', 'password_confirmation', 'token', 'cvv', 'card_number', 'secret'],
  ```
- **Production Debug Mode**: `APP_DEBUG=false` must be strictly validated during CI and deployment health checks.

---

## 9. Pre-Deployment Security Audit Checklist

- [ ] `APP_DEBUG=false` and `APP_ENV=production` confirmed.
- [ ] `Model::shouldBeStrict(!app()->isProduction())` enabled.
- [ ] All Filament panel routes protected by multi-factor authentication (Passkeys / TOTP).
- [ ] Open-redirect prevention verified on all redirect endpoints.
- [ ] Tiered Redis rate limiters active on auth, Livewire, and API routes.
- [ ] All table and API queries verified for N+1 eager loading.
- [ ] Cloudflare Turnstile / Honeypot active on public forms.
- [ ] Sensitive model attributes declared with `'encrypted'` casts.
- [ ] Multi-tenant isolation verified with Pest automated security test suite.
- [ ] `composer audit` clean with zero high/critical vulnerabilities.
