# 05 — Database & Multi-Tenancy Rules

High-performance schema design, multi-tenant data isolation, query indexing, and tamper-resistant audit logging.

---

## 1. Schema Architecture & Data Integrity

- **Primary Keys**:
  - Internal Primary Key: `id` (bigint unsigned auto-increment) for fast B-tree index traversal and joins.
  - External / Public Identifier: `ulid` or `uuid` indexed column for URLs, API parameters, and public tokens to prevent sequential ID enumeration and scraping attacks.
- **Foreign Keys**:
  - Always use `$table->foreignId('tenant_id')->constrained()->cascadeOnDelete();` or `restrictOnDelete()`. Never leave deletion cascading undefined.
- **Database Statement Timeouts (Slow-Query DDoS Protection)**:
  - Configure statement timeouts in database connection settings (`config/database.php`) to automatically kill runaway queries or malicious regex/LIKE queries that attempt to lock CPU/memory:
    ```php
    // In PostgreSQL options:
    'options' => [
        PDO::ATTR_TIMEOUT => 3, // 3 seconds timeout
    ],
    // Or set in database session:
    // SET statement_timeout = 3000; (3000ms max)
    ```

---

## 2. Query Performance & Composite Indexing

Indexes must mirror the exact WHERE, JOIN, and ORDER BY patterns in application queries.

### Indexing Rules
1. **Foreign Keys Must Be Indexed**: Every foreign key column must be indexed.
2. **Composite Indexes for Scoped Queries**:
   If queries frequently filter by `tenant_id` and `status` and order by `created_at`:
   ```php
   // In migration:
   $table->index(['tenant_id', 'status', 'created_at']);
   ```
   *Rule of thumb*: Place equality filters first (`tenant_id`, `status`), followed by range/order columns (`created_at`).
3. **Analyze with EXPLAIN**:
   Before deploying new Filament resource tables or reporting queries, run `EXPLAIN ANALYZE` to verify that queries execute via index scans rather than full sequential table scans.

---

## 3. Multi-Tenancy Architecture (Tenant Isolation)

Default approach: **Shared database, tenant-scoped records via `tenant_id` + Global Scopes**.

### The `BelongsToTenant` Enforcement Trait
Every tenant-owned model must implement this trait:

```php
namespace App\Domain\Shared\Concerns;

use App\Domain\Tenancy\Scopes\TenantScope;
use App\Domain\Tenancy\Services\TenantContext;
use Illuminate\Database\Eloquent\Model;

trait BelongsToTenant
{
    protected static function bootBelongsToTenant(): void
    {
        // 1. Automatically scope all SELECT, UPDATE, DELETE queries to the current tenant
        static::addGlobalScope(new TenantScope());

        // 2. Automatically inject tenant_id upon creation
        static::creating(function (Model $model) {
            if (! $model->tenant_id && app()->bound(TenantContext::class)) {
                $model->tenant_id = app(TenantContext::class)->getTenantId();
            }
        });
    }

    public function tenant()
    {
        return $this->belongsTo(config('tenancy.model', \App\Domain\Tenancy\Models\Tenant::class));
    }
}
```

### Strict Tenancy Security Rules
1. **Never Accept `tenant_id` From User Input**:
   `tenant_id` must **never** be mass-assignable or populated from request parameters. It is derived exclusively from the authenticated session or resolved domain context in `TenantContext`.
2. **Global Scope Bypass Strict Restriction**:
   `withoutGlobalScope(TenantScope::class)` is strictly forbidden in normal application code. It is permitted solely in authenticated Super-Admin maintenance tasks or centralized background jobs, with mandatory audit logging.
3. **Filament Multi-Tenancy Integration**:
   In Filament panels, configure native tenancy:
   ```php
   $panel
       ->tenant(Tenant::class, slugAttribute: 'slug')
       ->tenantRegistration(RegisterTenant::class)
       ->tenantProfile(EditTenantProfile::class);
   ```

---

## 4. Immutable Audit Logging

High-integrity audit records ensure total visibility over security events, financial adjustments, and permission changes.

### Audit Requirements
- **Sensitized Models**: Every change to sensitive data (Users, Roles, Permissions, Transactions, Settings) must generate an audit record.
- **Audit Payload**:
  - `actor_id`: Authenticated user ID (or `null` if system job).
  - `tenant_id`: Current tenant ID.
  - `event`: `created`, `updated`, `deleted`, `restored`.
  - `old_values`: JSON representation of mutated attributes before update.
  - `new_values`: JSON representation of mutated attributes after update.
  - `ip_address`: Client IP.
  - `user_agent`: Client browser / client signature.
  - `created_at`: Timestamp (UTC).
- **Append-Only Immutability**:
  Audit log rows must be strictly append-only. No application role (including super-admin) may have `UPDATE` or `DELETE` capabilities on the audit table. At the database level, revoke `UPDATE` and `DELETE` permissions for the application user on `audit_logs` where supported.

---

## 5. Migrations & Rollback Verification

- **Atomic Migrations**: Every migration must be wrapped in transactions where the database supports transactional DDL (e.g. PostgreSQL).
- **Reversibility**: Every migration must have a tested `down()` method. Untested or missing `down()` methods will block CI deployment.
- **Zero In-Place Migration Edits**: Never alter an existing migration file that has already executed in staging or production. Always write a new migration.
