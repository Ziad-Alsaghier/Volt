# 07 — Testing & Quality Rules (Pest v3 / PHPUnit 12, Filament v4 & Livewire)

Target testing framework: **Pest v3 or PHPUnit 12** (`php artisan test`).

---

## 1. Backend & Domain Testing

- **Feature Tests for Every Endpoint**: Cover happy path, validation failures, unauthorized access (403), and unauthenticated access (redirect / 401).
- **Unit Tests for Actions & Services**: Test domain logic and calculations in isolation. Mock repository interfaces when DB access is unnecessary to keep unit suites fast.
- **Database Isolation**: Use `Illuminate\Foundation\Testing\RefreshDatabase` across tests touching persistence. State must never leak between tests.
- **Factories with Deterministic States**: Factories must satisfy foreign keys and constraints using explicit states (`->suspended()`, `->verified()`, `->forTenant($tenant)`).

---

## 2. Strict N+1 Query Budget Assertions

N+1 query regressions must be caught automatically in the test suite:

```php
test('order list table renders within strict query budget', function () {
    $tenant = Tenant::factory()->create();
    Order::factory()->count(20)->for($tenant)->create();

    $this->actingAs($tenant->owner);

    DB::enableQueryLog();

    livewire(\App\Filament\App\Resources\Orders\Pages\ListOrders::class)
        ->assertSuccessful();

    $queries = DB::getQueryLog();

    // An eager-loaded table of 20 orders should stay within a tight query budget
    expect(count($queries))->toBeLessThanOrEqual(5);
});
```

---

## 3. Filament v4 & Livewire Testing

Test Filament resources and Livewire components through their public test helpers:

### 1. Filament Resource Form, Access & Concealment Testing
```php
use App\Filament\Admin\Resources\Users\Pages\CreateUser;
use App\Filament\Admin\Resources\Users\Pages\ListUsers;
use App\Models\User;
use function Pest\Livewire\livewire;

test('admin can create user through filament form', function () {
    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($admin);

    livewire(CreateUser::class)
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

test('concealed support admin is hidden from user resource table', function () {
    config()->set('zetech.support_admin.email', 'support@zetech.example');

    $admin = User::factory()->superAdmin()->create();
    $support = User::factory()->superAdmin()->create(['email' => 'support@zetech.example']);
    $visibleUser = User::factory()->create();

    $this->actingAs($admin);

    livewire(ListUsers::class)
        ->assertCanSeeTableRecords([$visibleUser])
        ->assertCanNotSeeTableRecords([$support]);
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

The following security tests are required before merging to `main`:

### 1. Tenant Data Isolation Gate
```php
test('tenant A cannot access or mutate tenant B resources', function () {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    $userA = User::factory()->forTenant($tenantA)->create();
    $documentB = Document::factory()->forTenant($tenantB)->create();

    $this->actingAs($userA);

    $this->getJson("/api/v1/documents/{$documentB->id}")
        ->assertNotFound();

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

    $this->postJson('/api/v1/auth/login', [
        'email' => 'victim@example.com',
        'password' => 'wrong-password',
    ])->assertStatus(429);
});
```

---

## 5. Continuous Integration (CI) Gates

Pull requests must pass all automated gates before merging:

1. **Pint**: `vendor/bin/pint --test` (fails on formatting violations).
2. **Larastan (PHPStan)**: `vendor/bin/phpstan analyse --level=8` (static typing & null-safety verification).
3. **Test Suite**: `php artisan test --parallel` (or `vendor/bin/pest --parallel --coverage --min=80`).
4. **Composer Audit**: `composer audit` (fails on known high/critical PHP dependency CVEs).
