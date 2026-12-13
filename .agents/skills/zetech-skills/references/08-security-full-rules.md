# 08 — Full Security Rulebook (Laravel 12/13 + Filament v4)

A non-negotiable, zero-trust security specification for **Laravel 12/13, Filament v4, Livewire 3/4, and PHP 8.3+**. Rules in this file override any convenience shortcut implied elsewhere.

---

## 1. Authentication, MFA & Hardened Support Account

### 1. Phishing-Resistant Multi-Factor Authentication
- **Ban Insecure Channels for Admins**: SMS and email OTP are vulnerable to reverse-proxy phishing kits (e.g. Evilginx). All Filament administrative roles, Support Super Admins, and tenant owners must use cryptographic 2FA:
  - **FIDO2 / WebAuthn Passkeys**: Origin-bound authenticators (`RP_ID`) resistant to credential relaying.
  - **TOTP (RFC 6238)**: Authenticator apps (1Password, Google Authenticator, etc.).
- **Enforcement**: Unenrolled administrative users must be redirected immediately to 2FA enrollment before accessing panel resources.

### 2. Hardened Support Super Admin Account
- **Zero Hardcoded Credentials**: Never commit a default password (like `'password'`) or hardcoded email in seeders or `Gate::before`. Read credentials strictly from `config('zetech.support_admin.*')` backed by `.env` (`SUPPORT_ADMIN_EMAIL`, `SUPPORT_ADMIN_PASSWORD`).
- **Role-Based Authorization**: `Gate::before` checks `$user->hasRole('Super Admin')`—never bypass authorization based solely on a hardcoded email string.
- **Full MFA & Audit Accountability**: The support Super Admin account must enforce 2FA and log every mutation to the immutable `audit_logs` table.
- **UI Concealment & Policy Lock**: Exclude the support account from user tables/dropdowns via `scopeExcludeSupport()` and block viewing/editing/deleting/impersonating it in `UserPolicy`.

### 3. Password Hardening
- Enforce Laravel's strict password rules:
  ```php
  Password::min(12)
      ->letters()
      ->mixedCase()
      ->numbers()
      ->symbols()
      ->uncompromised(3);
  ```
- Hash passwords exclusively with `bcrypt` (cost >= 12) or `argon2id`.

### 4. Session Security & Anomaly Detection
- **Regenerate Session ID**: Regenerate on login (`$request->session()->regenerate()`) and privilege elevation.
- **Anomaly Detection (No False-Positive Mobile Kicks)**: Track initial `User-Agent` and IP/ASN metadata in session. Rather than hard-invalidating sessions when mobile users switch between Wi-Fi and 5G, **log a security event**, dispatch a suspicious-login email alert, and require step-up re-authentication (password/2FA) before critical actions (password change, billing, role edits).

---

## 2. Anti-Phishing Application Guards

### 1. Strict Open-Redirect Elimination
Validate both relative paths AND absolute URL schemes (`http`/`https` only) + allow-listed hosts:

```php
public function safeRedirect(Request $request, string $fallback = '/'): RedirectResponse
{
    $target = (string) $request->input('redirect_to', $fallback);

    // 1. Allow strictly relative paths (reject protocol-relative '//' or '/\' tricks)
    if (str_starts_with($target, '/') && ! str_starts_with($target, '//') && ! str_starts_with($target, '/\\')) {
        return redirect()->to($target);
    }

    // 2. For absolute URLs, enforce http/https scheme AND strict host allow-list
    $scheme = strtolower((string) parse_url($target, PHP_URL_SCHEME));
    $host = strtolower((string) parse_url($target, PHP_URL_HOST));
    $allowedHosts = array_map(
        'strtolower',
        config('auth.allowed_redirect_hosts', [(string) parse_url((string) config('app.url'), PHP_URL_HOST)])
    );

    if (in_array($scheme, ['https', 'http'], true) && $host !== '' && in_array($host, $allowedHosts, true)) {
        return redirect()->away($target);
    }

    return redirect()->to($fallback);
}
```

### 2. Anti-Bot Verification (Cloudflare Turnstile & Honeypot)
- Integrate invisible honeypots (`spatie/laravel-honeypot`) on public registration, contact, and login forms.
- Require Cloudflare Turnstile validation on high-risk unauthenticated forms.

### 3. Anti-Clickjacking & Frame Isolation
Block attackers from embedding Filament panels or public forms in iframes:
```php
$response->headers->set('X-Frame-Options', 'DENY');
// Combined with frame-ancestors 'none' in CSP below
```

### 4. Anti-Tamper Temporary Signed Routes
Use `URL::temporarySignedRoute(...)` with short expirations (<= 30 minutes) for email verifications, invitations, and sensitive approvals.

---

## 3. SQL Security & Query Injection Prevention

### 1. Zero Direct Interpolation in Raw Expressions
```php
// FORBIDDEN:
DB::select("SELECT * FROM invoices WHERE tenant_id = '$tenantId' AND code = '$code'");
Model::whereRaw("LOWER(email) = '" . strtolower($email) . "'");

// MANDATORY:
DB::select("SELECT * FROM invoices WHERE tenant_id = ? AND code = ?", [$tenantId, $code]);
Model::whereRaw("LOWER(email) = ?", [strtolower($email)]);
Model::orderBy($validatedColumn, $direction === 'asc' ? 'asc' : 'desc');
```
### 2. Large Integer Array Filters
Use `$model->whereIntegerInRaw('id', $validatedIds)->get()` for large integer ID sets.

### 3. Database Statement Timeouts
Enforce a 3000ms query timeout (`statement_timeout = 3000` in PostgreSQL or `MAX_EXECUTION_TIME = 3000` in MySQL 8+) to prevent slow-query DoS.

---

## 4. N+1 Query Elimination & Eloquent Strict Mode

- Enable `Model::shouldBeStrict(! app()->isProduction())` in `AppServiceProvider::boot()`.
- Eager-load all Filament table relations (including `media`) via `modifyQueryUsing(fn (Builder $q) => $q->with([...]))`.
- Enforce query budgets in automated feature tests.

---

## 5. DDoS & Resource Exhaustion Mitigation

### 1. Tiered Redis Rate Limiting (`AppServiceProvider::boot()`)
```php
RateLimiter::for('auth-throttle', fn (Request $request) => Limit::perMinute(5)
    ->by($request->ip() . '|' . strtolower((string) $request->input('email')))
    ->response(fn () => response()->json(['message' => 'Too many login attempts.'], 429)));

RateLimiter::for('livewire-throttle', fn (Request $request) => Limit::perMinute(100)
    ->by($request->session()->getId()));

RateLimiter::for('heavy-computation', fn (Request $request) => Limit::perMinute(6)
    ->by((string) ($request->user()?->id ?? $request->ip())));
```

### 2. Hard Pagination Bounds
- APIs: `$request->validate(['per_page' => ['nullable', 'integer', 'min:1', 'max:100']])`.
- Filament tables: `->defaultPaginationPageOption(25)->paginationPageOptions([10, 25, 50])->infiniteScroll(mode: InfiniteScrollMode::Button)`.

### 3. Cache Stampede Prevention (`Cache::flexible` + `Cache::lock`)
```php
$stats = Cache::flexible('dashboard_stats_' . $tenantId, [300, 600], function () use ($tenantId) {
    return Cache::lock('lock:dashboard_stats_' . $tenantId, 10)->block(3, function () use ($tenantId) {
        return Order::forTenant($tenantId)->selectRaw('COUNT(*) as total, SUM(amount) as revenue')->first();
    });
});
```

### 4. Mandatory Queue Offloading
Any operation exceeding ~50ms (PDFs, exports, webhooks, emails, push notifications, external HTTP calls) must run on a Redis queue worker.

---

## 6. Cross-Site Scripting (XSS) & Content Security Policy (CSP)

1. **Blade Escaping**: Always use `{{ $text }}`. Raw `{!! $html !!}` is strictly forbidden for user-supplied content unless sanitized.
2. **Server-Side Rich Text Sanitization**: Sanitize HTML from RichEditor on save using `mews/purifier` (HTMLPurifier) with a strict tag/attribute allow-list.
3. **Filament / Livewire / Alpine-Compatible CSP**:
   - Standard Alpine.js (bundled with Livewire/Filament) evaluates `x-data` / `x-on` expressions and requires `'unsafe-eval'` in `script-src` unless using Alpine's dedicated CSP build.
   - Keep `frame-ancestors 'none'` to block clickjacking, and explicitly allow-list `frame-src` only for trusted hosted payment iframes (e.g., Stripe/PayTabs) on checkout routes:
   ```http
   Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-...' 'unsafe-eval' https://challenges.cloudflare.com; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data: https:; frame-src 'self' https://challenges.cloudflare.com; frame-ancestors 'none'; base-uri 'self'; form-action 'self';
   ```

---

## 7. File Upload Hardening (Spatie MediaLibrary)

1. **MIME & Byte Inspection**: Validate actual file signatures (`mimetypes:image/jpeg,image/png,image/webp,application/pdf`, `max:10240`) alongside `SpatieMediaLibraryFileUpload::acceptedFileTypes([...])`.
2. **Non-Executable Private Storage**: Store uploads on private S3 or `storage/app/private` (`visibility('private')`). Serve sensitive files exclusively through temporary signed URLs or authenticated streaming controllers.
3. **Filename Randomization**: Never trust user filenames on disk; generate UUID filenames (`Str::uuid()`).

---

## 8. Data Encryption & Secret Hygiene

- **PII at Rest**: Encrypt sensitive columns (National IDs, tax numbers, API secrets) with Eloquent's `'encrypted'` cast.
- **Log Redaction**: Mask `password`, `password_confirmation`, `token`, `cvv`, `card_number`, `secret` in logs and exception trackers.
- **Production Debug Mode**: Enforce `APP_DEBUG=false` in CI/CD and health checks.

---

## 9. Pre-Deployment Security Audit Checklist

- [ ] `APP_DEBUG=false` and `APP_ENV=production` confirmed.
- [ ] `Model::shouldBeStrict(! app()->isProduction())` enabled.
- [ ] Support Super Admin uses `.env`-injected credentials (zero hardcoded passwords), enforces 2FA, is audited, and is concealed from UI.
- [ ] All Filament admin routes require cryptographic 2FA (Passkeys / TOTP).
- [ ] Open-redirect guard validates scheme + host allow-list.
- [ ] Tiered Redis rate limiters active on auth, Livewire, and API routes.
- [ ] All tables and APIs verified for N+1 eager loading (including `media`).
- [ ] CSP tested with Livewire/Alpine and payment checkout routes.
- [ ] Multi-tenant isolation and IDOR tests pass.
- [ ] `composer audit` clean with zero high/critical vulnerabilities.
