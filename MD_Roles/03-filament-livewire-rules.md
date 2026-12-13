# 03 — Filament v3 & Livewire 3 Rules (Admin, Panels & Full-Stack UI)

Target stack: **Filament v3 (latest), Livewire 3, Alpine.js, Tailwind CSS v4, Blade**.

---

## 1. Multi-Panel Topology

All user interfaces are built either as dedicated Filament Panels or standalone Livewire 3 / Blade views. React, Vue, and Inertia are completely eliminated.

```
app/Providers/Filament/
  AdminPanelProvider.php       # /admin — Internal staff, super-admins, billing ops
  AppPanelProvider.php         # /app — Tenant/customer workspaces & client self-service
  PortalPanelProvider.php      # /portal — Vendors, contractors, or external auditors
```

### Panel Rules
- **Dedicated Authentication**: Each panel configures its own auth guard, login page, and password reset route.
- **Tenant Isolation**: Tenant-specific panels must configure tenancy natively using `->tenant(Tenant::class)` or `->tenantDomain('{tenant:slug}.example.com')`.
- **Panel Separation**: Never expose administrative resources in the customer/tenant panel. Each panel must have its own separate directory of Resources, Pages, and Widgets (`app/Filament/Admin` vs `app/Filament/App`).

---

## 2. Resource & Page Architecture

```
app/Filament/Admin/Resources/
  OrderResource.php
  OrderResource/
    Pages/
      ListOrders.php
      CreateOrder.php
      ViewOrder.php
      EditOrder.php
    RelationManagers/
      PaymentsRelationManager.php
      ShipmentsRelationManager.php
    Widgets/
      OrderStatsWidget.php
```

### Core Architecture Rules
1. **Schema Separation**: Keep resource classes clean. For large forms or infolists, extract field schemas and table column definitions into dedicated schema classes (`OrderForm::schema()`, `OrderTable::columns()`).
2. **Thin Resource Closures**: Never embed complex domain logic or external API calls directly in Action closures or Form `afterStateUpdated` hooks. Delegate directly to Domain Actions:
   ```php
   Action::make('approve')
       ->icon('heroicon-o-check-circle')
       ->requiresConfirmation()
       ->action(fn (Order $record, ApproveOrderAction $action) => $action->execute($record));
   ```
3. **Infolists for Read-Only Data**: Use Filament Infolists for `ViewRecord` pages instead of disabled Form fields. Infolists generate lighter, semantic HTML with zero risk of accidental state mutation.

---

## 3. Strict N+1 Query Elimination in Filament Tables

Filament tables handle high-volume data. N+1 queries in tables degrade server performance and create severe database bottlenecks.

### Mandatory Table Optimization Rules
1. **Explicit Relationship Eager Loading**:
   Always eager-load table relationships using `modifyQueryUsing`:
   ```php
   public static function table(Table $table): Table
   {
       return $table
           ->modifyQueryUsing(fn (Builder $query) => $query->with(['customer', 'tenant', 'latestPayment']))
           ->columns([
               TextColumn::make('customer.name')
                   ->searchable()
                   ->sortable(),
               TextColumn::make('total_amount')
                   ->money('USD'),
           ]);
   }
   ```
2. **Relationship Counts & Aggregates**:
   Never iterate collections to compute totals or counts. Use Filament's native counts:
   ```php
   // FORBIDDEN (Triggers N+1 queries per row):
   TextColumn::make('items_count')->state(fn ($record) => $record->items->count())

   // MANDATORY (Single subquery / eager count):
   TextColumn::make('items_count')
       ->counts('items')
       ->label('Total Items')
   ```
3. **Deferred Table Loading**:
   For tables exceeding 10,000 records or rendering complex relation aggregates, enable deferred loading:
   ```php
   $table->deferLoading();
   ```
4. **Hard Pagination Bounds**:
   Unbounded pagination (`all`) is forbidden. Cap table pagination strictly:
   ```php
   $table
       ->defaultPaginationPageOption(25)
       ->paginationPageOptions([10, 25, 50, 100]);
   ```

---

## 4. Livewire 3 Component Security & Architecture

When building custom public or customer-facing components outside or inside Filament:

### Public Property Tampering Defense
In Livewire, public properties are transmitted to the client. Malicious clients can alter unvalidated public properties.
- **`#[Locked]` Attribute**: Any property representing an ID, model key, or sensitive state must be locked:
  ```php
  use Livewire\Attributes\Locked;

  class EditProfile extends Component
  {
      #[Locked]
      public int $userId;

      #[Locked]
      public int $tenantId;

      public string $name = '';
  }
  ```
- **Re-Authorize on Every Action**: Never rely solely on authorization in `mount()`. Every Livewire action method that modifies state must re-check authorization:
  ```php
  public function deleteItem(int $itemId): void
  {
      $item = Item::findOrFail($itemId);
      $this->authorize('delete', $item);
      $item->delete();
  }
  ```
- **Livewire DDoS & Event Throttling**:
  Protect interactive action buttons and search inputs against spam and event flooding:
  ```php
  use Livewire\Attributes\Throttle;

  #[Throttle(10, 60)] // Max 10 executions per minute per user/IP
  public function sendInvite(): void
  {
      // ...
  }
  ```

---

## 5. Filament Form Security & State Integrity

- **Dehydration Protection**: If a field is disabled or only viewable by certain roles, prevent malicious payload spoofing:
  ```php
  TextInput::make('role')
      ->disabled(! auth()->user()->hasRole('super-admin'))
      ->dehydrated(fn () => auth()->user()->hasRole('super-admin'));
  ```
- **Strict File Upload Constraints**:
  Filament `FileUpload` fields must always declare strict MIME validation, max file size, and private storage:
  ```php
  FileUpload::make('document')
      ->disk('s3_private')
      ->directory('documents')
      ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
      ->maxSize(10240) // 10 MB
      ->visibility('private');
  ```
- **Sensitive Fields Redaction**: Password and token fields must never hydrate back into client forms:
  ```php
  TextInput::make('password')
      ->password()
      ->dehydrated(fn ($state) => filled($state))
      ->required(fn (string $context): bool => $context === 'create');
  ```

---

## 6. Alpine.js Client-Side State Rules

- **Use Alpine for Zero-Server UI Interactions**: Toggles, tabs, modals, copy-to-clipboard, and tooltips must use Alpine.js directly in Blade instead of triggering Livewire server round-trips.
- **No Heavy Client Business Logic**: Alpine handles presentation state only (e.g. `x-data="{ open: false }"`). It must never hold financial math, role checks, or domain validation.

---

## 7. Filament & Livewire Accessibility (a11y) Baseline

- **Screen-Reader Action Labels**: Every icon-only table or header action must include an explicit tooltip or label:
  ```php
  Action::make('delete')
      ->icon('heroicon-o-trash')
      ->label(__('actions.delete'))
      ->tooltip(__('actions.delete_record'))
      ->color('danger');
  ```
- **Semantic Focus Management**: Custom modals and slide-overs must trap keyboard focus upon opening and return focus to the trigger button upon closing.
- **Color Contrast**: Filament primary and semantic colors (danger, warning, success, info) must satisfy WCAG 2.1 AA minimum contrast ratios (4.5:1 against panel backgrounds).

