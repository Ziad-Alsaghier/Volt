# 03 — Filament v4 & Livewire 3/4 Rules (Admin, Panels & Full-Stack UI)

Target stack: **Filament v4, Livewire 3/4, Alpine.js, Tailwind CSS v4, Blade, Spatie MediaLibrary, Filament Shield, `asignua/filament-infinite-scroll`**.

---

## 1. Multi-Panel Topology & Mandatory Panel Configuration

All user interfaces are built either as dedicated Filament Panels or standalone Livewire / Blade views. React, Vue, and Inertia are not used unless explicitly mandated by a separate product ADR.

```text
app/Providers/Filament/
  AdminPanelProvider.php       # /admin — Internal staff, super-admins, billing ops
  AppPanelProvider.php         # /app — Tenant/customer workspaces & client self-service
  PortalPanelProvider.php      # /portal — Vendors, contractors, or external auditors
```

### Mandatory Panel Provider Baseline
Every Filament v4 Panel Provider must configure:
- **Full Content Width**: `->maxContentWidth(Width::Full)` (`Filament\Support\Enums\Width`).
- **Filament Shield**: `FilamentShieldPlugin::make()`.
- **Locale-Aware Typography**: `Cairo` for Arabic (`ar`), `Inter` for LTR locales.
- **Dedicated Auth & Tenant Isolation**: Separate auth guards/login pages per panel, and native `->tenant(Tenant::class)` for multi-tenant panels.

```php
namespace App\Providers\Filament;

use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\FontProviders\GoogleFontProvider;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Enums\Width;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->maxContentWidth(Width::Full)
            ->font(
                family: fn (): string => app()->getLocale() === 'ar' ? 'Cairo' : 'Inter',
                provider: GoogleFontProvider::class,
            )
            ->plugins([
                FilamentShieldPlugin::make(),
            ]);
    }
}
```

---

## 2. Resource & Page Architecture

```text
app/Filament/Admin/Resources/
  Orders/
    OrderResource.php
    Schemas/
      OrderForm.php
      OrderInfolist.php
    Tables/
      OrdersTable.php
    Pages/
      ListOrders.php
      CreateOrder.php
      ViewOrder.php
      EditOrder.php
    RelationManagers/
      PaymentsRelationManager.php
```

### Core Architecture Rules
1. **Schema Separation**: Keep resource classes clean. Extract form, infolist, and table definitions into dedicated schema/table classes (`OrderForm`, `OrderInfolist`, `OrdersTable`).
2. **Thin Resource Closures**: Never embed complex domain logic or external API calls inside Action closures or Form `afterStateUpdated` hooks. Delegate immediately to Domain Actions:
   ```php
   Action::make('approve')
       ->icon('heroicon-o-check-circle')
       ->requiresConfirmation()
       ->action(fn (Order $record, ApproveOrderAction $action) => $action->execute($record));
   ```
3. **Infolists for Read-Only Data**: Use Filament Infolists for `ViewRecord` pages instead of disabled Form fields.

---

## 3. Strict N+1 Elimination & WCAG-Accessible Infinite Scroll

### Mandatory Table Rules
1. **Explicit Relationship Eager Loading**:
   Always eager-load table relationships (including `media` when displaying `SpatieMediaLibraryImageColumn`) using `modifyQueryUsing`:
   ```php
   use Asignua\FilamentInfiniteScroll\InfiniteScrollMode;
   use Filament\Tables\Table;
   use Illuminate\Database\Eloquent\Builder;

   public static function table(Table $table): Table
   {
       return $table
           ->modifyQueryUsing(fn (Builder $query) => $query->with(['customer', 'tenant', 'media']))
           ->columns([
               SpatieMediaLibraryImageColumn::make('avatar')->collection('avatar'),
               TextColumn::make('customer.name')->searchable()->sortable(),
               TextColumn::make('total_amount')->money('USD'),
           ])
           ->defaultPaginationPageOption(25)
           ->paginationPageOptions([10, 25, 50])
           ->infiniteScroll(mode: InfiniteScrollMode::Button);
   }
   ```
2. **Why `InfiniteScrollMode::Button` + Bounded Chunks**:
   - Auto-scroll (`InfiniteScrollMode::Scroll`) traps keyboard focus and prevents keyboard/screen-reader users from reaching page footers, violating WCAG 2.1 AA.
   - `InfiniteScrollMode::Button` ("Load More") preserves accessible navigation while bounding each database fetch to 25–50 rows (never unbounded `all`).
3. **Relationship Counts & Aggregates**:
   Never iterate collections to compute counts (`$record->items->count()`). Use `->counts('items')` or `withCount()`.
4. **Deferred Table Loading**:
   For tables exceeding 10,000 records or heavy aggregates, enable `$table->deferLoading()`.
5. **Support Account Concealment**:
   In `UserResource::getEloquentQuery()`, always apply `->excludeSupport()` so the concealed support Super Admin never appears in UI tables or selects.

---

## 4. Livewire 3/4 Component Security & Architecture

### Public Property Tampering Defense
Public properties are visible and mutable from the client unless locked.
- **`#[Locked]` Attribute**: Lock every ID, model key, or immutable state property:
  ```php
  use Livewire\Attributes\Locked;
  use Livewire\Component;

  class EditProfile extends Component
  {
      #[Locked]
      public int $userId;

      #[Locked]
      public int $tenantId;

      public string $name = '';
  }
  ```
- **Re-Authorize on Every Action**: Never rely solely on `mount()` authorization. Every mutating action must re-check `$this->authorize(...)`:
  ```php
  public function deleteItem(int $itemId): void
  {
      $item = Item::findOrFail($itemId);
      $this->authorize('delete', $item);
      $item->delete();
  }
  ```
- **Livewire Action Rate Limiting**:
  Livewire does **not** ship a built-in `#[Throttle]` attribute. Enforce rate limiting explicitly via Laravel's `RateLimiter` (or `DanHarrin\LivewireRateLimiting\WithRateLimiting`):
  ```php
  use Illuminate\Support\Facades\RateLimiter;
  use Illuminate\Validation\ValidationException;

  public function sendInvite(): void
  {
      $key = 'send-invite:' . (auth()->id() ?? request()->ip());

      if (RateLimiter::tooManyAttempts($key, maxAttempts: 10)) {
          $seconds = RateLimiter::availableIn($key);
          throw ValidationException::withMessages([
              'email' => __('auth.throttle', ['seconds' => $seconds]),
          ]);
      }

      RateLimiter::hit($key, decaySeconds: 60);
      // Dispatch invite action...
  }
  ```

---

## 5. Filament Form Security & Hardened Media Uploads

- **Dehydration Protection**: Disabled or role-restricted fields must also guard dehydration so clients cannot spoof payloads:
  ```php
  Select::make('role')
      ->disabled(fn (): bool => ! auth()->user()?->hasRole('Super Admin'))
      ->dehydrated(fn (): bool => (bool) auth()->user()?->hasRole('Super Admin'));
  ```
- **Hardened Spatie MediaLibrary Uploads (Mandatory)**:
  Never store raw file paths in ad-hoc columns. Always use `SpatieMediaLibraryFileUpload` with private disk, explicit MIME allow-list, and size cap:
  ```php
  use Filament\Forms\Components\SpatieMediaLibraryFileUpload;

  SpatieMediaLibraryFileUpload::make('document')
      ->collection('documents')
      ->disk('s3_private')
      ->visibility('private')
      ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])
      ->maxSize(10240); // 10 MB
  ```
- **Sensitive Fields Redaction**: Passwords and secrets must never hydrate back into client forms:
  ```php
  TextInput::make('password')
      ->password()
      ->revealable()
      ->dehydrated(fn (?string $state): bool => filled($state))
      ->required(fn (string $operation): bool => $operation === 'create');
  ```

---

## 6. Alpine.js Client-Side State Rules

- **Use Alpine for Zero-Server UI Interactions**: Toggles, tabs, modals, copy-to-clipboard, and tooltips must use Alpine.js directly in Blade instead of Livewire server round-trips.
- **No Client Business Logic**: Alpine handles presentation state only (`x-data="{ open: false }"`). Never place financial calculations, authorization checks, or domain validation in Alpine.

---

## 7. Filament & Livewire Accessibility (a11y) Baseline

- **Screen-Reader Action Labels**: Every icon-only table or header action must declare an accessible label and tooltip:
  ```php
  Action::make('delete')
      ->icon('heroicon-o-trash')
      ->label(__('actions.delete'))
      ->tooltip(__('actions.delete_record'))
      ->color('danger');
  ```
- **Semantic Focus Management**: Custom modals and slide-overs must trap keyboard focus (`x-trap.inert`) and return focus to the trigger on close.
- **Color Contrast**: Filament primary and semantic colors must satisfy WCAG 2.1 AA minimum contrast ratios (4.5:1 for normal text, 3:1 for UI components/large text).
