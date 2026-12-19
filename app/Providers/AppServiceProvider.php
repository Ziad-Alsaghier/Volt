<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Addon;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\CashRegister;
use App\Models\CheckIn;
use App\Models\Expense;
use App\Models\Feature;
use App\Models\Freeze;
use App\Models\GuestInvitation;
use App\Models\GymClass;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\Member;
use App\Models\MemberAddon;
use App\Models\MemberNote;
use App\Models\NotificationTemplate;
use App\Models\Offer;
use App\Models\Payment;
use App\Models\Pipeline;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Policies\AddonPolicy;
use App\Policies\AuditLogPolicy;
use App\Policies\BranchPolicy;
use App\Policies\CashRegisterPolicy;
use App\Policies\CheckInPolicy;
use App\Policies\ExpensePolicy;
use App\Policies\FeaturePolicy;
use App\Policies\FreezePolicy;
use App\Policies\GuestInvitationPolicy;
use App\Policies\GymClassPolicy;
use App\Policies\InvoicePolicy;
use App\Policies\LeadPolicy;
use App\Policies\MemberAddonPolicy;
use App\Policies\MemberNotePolicy;
use App\Policies\MemberPolicy;
use App\Policies\NotificationTemplatePolicy;
use App\Policies\OfferPolicy;
use App\Policies\PaymentPolicy;
use App\Policies\PipelinePolicy;
use App\Policies\PlanPolicy;
use App\Policies\RolePolicy;
use App\Policies\SubscriptionPolicy;
use App\Policies\UserPolicy;
use Asignua\FilamentInfiniteScroll\InfiniteScrollMode;
use Filament\Notifications\Livewire\Notifications;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\VerticalAlignment;
use Filament\Tables\Table;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        // Prevent redundant CSS <link rel="preload"> warnings during Filament SPA navigation
        Vite::usePreloadTagAttributes(false);

        // Position all Filament Toast Notifications at Top Center
        Notifications::alignment(Alignment::Center);
        Notifications::verticalAlignment(VerticalAlignment::Start);

        // Global Accessible Infinite Loading ("Load More") + Explicit Action Column Header on ALL Filament Tables
        Table::configureUsing(function (Table $table): void {
            $table
                ->infiniteScroll(
                    perPage: 25,
                    mode: InfiniteScrollMode::Button,
                    maxRecords: 500,
                )
                ->recordActionsColumnLabel(fn (): string => __('dashboard.tables.action'));
        });

        $policies = [
            User::class => UserPolicy::class,
            Member::class => MemberPolicy::class,
            MemberAddon::class => MemberAddonPolicy::class,
            MemberNote::class => MemberNotePolicy::class,
            Subscription::class => SubscriptionPolicy::class,
            Freeze::class => FreezePolicy::class,
            Payment::class => PaymentPolicy::class,
            CheckIn::class => CheckInPolicy::class,
            Plan::class => PlanPolicy::class,
            Feature::class => FeaturePolicy::class,
            Branch::class => BranchPolicy::class,
            AuditLog::class => AuditLogPolicy::class,
            Addon::class => AddonPolicy::class,
            Expense::class => ExpensePolicy::class,
            CashRegister::class => CashRegisterPolicy::class,
            Invoice::class => InvoicePolicy::class,
            NotificationTemplate::class => NotificationTemplatePolicy::class,
            GymClass::class => GymClassPolicy::class,
            GuestInvitation::class => GuestInvitationPolicy::class,
            Lead::class => LeadPolicy::class,
            Pipeline::class => PipelinePolicy::class,
            Offer::class => OfferPolicy::class,
            Role::class => RolePolicy::class,
        ];

        foreach ($policies as $model => $policy) {
            Gate::policy($model, $policy);
        }

        // Super Admin / Owner bypass via Spatie role (except AuditLog immutability & UserPolicy concealment/self-delete guards)
        Gate::before(function (User $user, string $ability, array $arguments = []): ?bool {
            $firstArg = $arguments[0] ?? null;
            if (($firstArg === AuditLog::class || $firstArg instanceof AuditLog)
                && in_array($ability, ['create', 'update', 'delete', 'forceDelete', 'restore', 'deleteAny', 'forceDeleteAny'], true)) {
                return false;
            }

            if ($firstArg === User::class || $firstArg instanceof User || $firstArg === Role::class || $firstArg instanceof Role) {
                return null;
            }

            if ($user->hasRole('Super Admin') || $user->hasRole('Owner')) {
                return true;
            }

            return null;
        });

        Password::defaults(function () {
            $rule = Password::min(12)->letters()->mixedCase()->numbers()->symbols();

            return $this->app->isProduction() ? $rule->uncompromised(3) : $rule;
        });

        RateLimiter::for('checkin-kiosk', fn (Request $request) => Limit::perMinute(60)
            ->by((string) ($request->user()?->id ?? $request->ip())));

        RateLimiter::for('member-portal-login', fn (Request $request) => Limit::perMinute(5)
            ->by(strtolower((string) $request->input('member_code')).'|'.$request->ip()));
    }
}
