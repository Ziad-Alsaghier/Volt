# 07 — Testing & Quality Rules (Pest v3, Filament & Livewire)

Target testing framework: **Pest v3 (or PHPUnit 11)**. React Testing Library and Node-based JS runners are eliminated.

---

## 1. Backend & Domain Testing

- **Feature Tests for Every Endpoint**: Happy path, validation failures, unauthorized access (forbidden role), and unauthenticated access (redirect/401).
- **Unit Tests for Actions & Services**: Test domain logic and calculations in isolation. Mock repository interfaces when DB access is unnecessary to maintain ultra-fast test runs.
- **Database Transactions**: Use `Illuminate\Foundation\Testing\RefreshDatabase` (or `DatabaseTransactions`) across all tests touching persistence. State must never leak between tests.
- **Factories with Deterministic States**: Factories must produce valid records respecting foreign keys and check constraints. Use explicit factory states (`->suspended()`, `->verified()`, `->forTenant($tenant)`).

---

## 2. Strict N+1 Query Budget Assertions

N+1 query regressions must be caught automatically in the test suite:

```php
test('order list table renders within strict query budget', function () {
    $tenant = Tenant::factory()->create();
    Order::factory()->count(20)->for($tenant)->create();

    $this->actingAs($tenant->owner);

    // Enforce maximum query budget for loading the resource table
    DB::enableQueryLog();

    livewire(\App\Filament\App\Resources\OrderResource\Pages\ListOrders::class)
        ->assertSuccessful();

    $queries = DB::getQueryLog();
    
    // An eager-loaded table of 20 orders should execute at most 5 queries
    // (session, user, tenant, orders + eager-loaded relationships)
    expect(count($queries))->toBeLessThanOrEqual(5);
});
```

---

## 3. Filament & Livewire Testing

Filament resources and Livewire components must be tested through their public APIs and test helpers:

### 1. Filament Resource Form & Action Testing
```php
use App\Filament\Admin\Resources\UserResource\Pages\CreateUser;
use function Pest\Livewire\livewire;

test('admin can create user through filament form', function () {
    $admin = User::factory()->superAdmin()->create();

    livewire(CreateUser::class)
        ->actingAs($admin)
        ->fillForm([
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'role' => 'manager',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas('users', [
        'email' => 'jane@example.com',
    ]);
});

test('non-admin cannot access administrative filament panel', function () {
    $regularUser = User::factory()->create();

    $this->actingAs($regularUser)
        ->get('/admin')
        ->assertForbidden();
});
```

### 2. Livewire Public Component Testing
```php
test('contact form validates input and throttles submissions', function () {
    livewire(\App\Livewire\ContactForm::class)
        ->set('email', 'invalid-email')
        ->call('submit')
        ->assertHasErrors(['email' => 'email']);
});
```

---

## 4. Mandatory Security Feature Tests

The following security test suites are required before any branch can be merged to `main`:

### 1. Tenant Data Isolation Gate
```php
test('tenant A cannot access or mutate tenant B resources', function () {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    $userA = User::factory()->forTenant($tenantA)->create();
    $documentB = Document::factory()->forTenant($tenantB)->create();

    $this->actingAs($userA);

    // 1. Direct GET must 404 or 403
    $this->getJson("/api/v1/documents/{$documentB->id}")
        ->assertNotFound();

    // 2. Eloquent query must not find it under the global scope
    expect(Document::find($documentB->id))->toBeNull();
});
```

### 2. IDOR (Insecure Direct Object Reference) Gate
```php
test('user cannot update another users profile via IDOR', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    $this->actingAs($user1)
        ->putJson("/api/v1/users/{$user2->id}", ['name' => 'Hacked Name'])
        ->assertForbidden();

    expect($user2->fresh()->name)->not->toBe('Hacked Name');
});
```

### 3. Rate Limiting Gate
```php
test('authentication endpoint enforces strict rate limit', function () {
    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/v1/auth/login', [
            'email' => 'victim@example.com',
            'password' => 'wrong-password',
        ])->assertStatus(422);
    }

    // 6th attempt must return 429 Too Many Requests
    $this->postJson('/api/v1/auth/login', [
        'email' => 'victim@example.com',
        'password' => 'wrong-password',
    ])->assertStatus(429);
});
```

---

## 5. Continuous Integration (CI) Gates

Pull requests must automatically pass all gates before merging:

1. **Pint**: `vendor/bin/pint --test` (fails on formatting violations).
2. **Larastan (PHPStan)**: `vendor/bin/phpstan analyse --level=8` (catches static typing errors, missing return types, and unsafe null dereferences).
3. **Pest Test Suite**: `vendor/bin/pest --parallel --coverage --min=80` (all feature, unit, and security tests must pass with >=80% domain coverage).
4. **Composer Audit**: `composer audit` (checks PHP dependencies for known CVEs).
