<?php

declare(strict_types=1);

namespace App\Filament\Resources\Subscriptions\Schemas;

use App\Enums\DurationUnit;
use App\Enums\PaymentMethod;
use App\Enums\SubscriptionStatus;
use App\Models\Addon;
use App\Models\Branch;
use App\Models\Member;
use App\Models\Plan;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class SubscriptionForm
{
    public static function configure(Schema $schema): Schema
    {
        $currency = config('volt.currency_symbol', 'ج.م');

        return $schema->components([
            Grid::make(['default' => 1, 'xl' => 12])
                ->columnSpanFull()
                ->schema([
                    // LEFT/START 8 COLS: Dynamic Reactive Form Sections
                    Group::make()
                        ->columnSpan(['default' => 1, 'xl' => 8])
                        ->schema([
                            Section::make(__('subscriptions.sections.member_plan'))
                                ->description(__('subscriptions.sections.member_plan_desc'))
                                ->columns(['default' => 1, 'md' => 2])
                                ->schema([
                                    Select::make('member_id')
                                        ->label(__('members.singular'))
                                        ->relationship('member', 'member_code')
                                        ->getOptionLabelFromRecordUsing(fn (Member $record): string => sprintf(
                                            '%s — %s',
                                            $record->getTranslation('name', app()->getLocale()),
                                            $record->member_code,
                                        ))
                                        ->searchable(['member_code', 'phone', 'name'])
                                        ->preload()
                                        ->live()
                                        ->afterStateUpdated(function ($state, Set $set): void {
                                            if (! $state) {
                                                return;
                                            }
                                            $member = Member::query()->find($state);
                                            if ($member?->branch_id) {
                                                $set('branch_id', $member->branch_id);
                                            }
                                        })
                                        ->required(),

                                    Select::make('plan_id')
                                        ->label(__('plans.singular'))
                                        ->relationship('plan', 'id')
                                        ->getOptionLabelFromRecordUsing(fn (Plan $record): string => sprintf(
                                            '%s — %s %s',
                                            $record->getTranslation('name', app()->getLocale()),
                                            number_format($record->price_halalas / 100, 0),
                                            $currency,
                                        ))
                                        ->searchable()
                                        ->preload()
                                        ->live()
                                        ->afterStateUpdated(function ($state, Get $get, Set $set, string $operation): void {
                                            self::applyPlanDefaults($state, $get, $set, $operation === 'create');
                                        })
                                        ->required(),

                                    Select::make('branch_id')
                                        ->label(__('members.fields.branch'))
                                        ->relationship('branch', 'id')
                                        ->getOptionLabelFromRecordUsing(fn (Branch $record): string => (string) $record->getTranslation('name', app()->getLocale()))
                                        ->default(fn () => auth()->user()?->branch_id ?? Branch::query()->value('id'))
                                        ->preload()
                                        ->searchable()
                                        ->required(),

                                    Select::make('status')
                                        ->label(__('members.fields.status'))
                                        ->options(SubscriptionStatus::class)
                                        ->default(SubscriptionStatus::Active->value)
                                        ->live()
                                        ->required(),
                                ]),

                            Section::make(__('subscriptions.sections.schedule_quotas'))
                                ->columns(['default' => 1, 'md' => 2])
                                ->schema([
                                    DatePicker::make('starts_at')
                                        ->label(__('subscriptions.fields.starts_at'))
                                        ->default(now()->toDateString())
                                        ->live()
                                        ->afterStateUpdated(function ($state, Get $get, Set $set): void {
                                            $planId = $get('plan_id');
                                            if ($state && $planId) {
                                                $plan = Plan::query()->find($planId);
                                                if ($plan) {
                                                    $set('ends_at', self::computeEndDate((string) $state, $plan));
                                                }
                                            }
                                        })
                                        ->required(),

                                    DatePicker::make('ends_at')
                                        ->label(__('subscriptions.fields.ends_at'))
                                        ->required(),

                                    TextInput::make('invitations_total')
                                        ->label(__('invitations.fields.plan_invitations'))
                                        ->numeric()
                                        ->minValue(0)
                                        ->default(0)
                                        ->live(),

                                    TextInput::make('sessions_total')
                                        ->label(__('plans.fields.sessions_count'))
                                        ->numeric()
                                        ->minValue(0)
                                        ->nullable(),

                                    Toggle::make('auto_renew')
                                        ->label(__('subscriptions.fields.auto_renew'))
                                        ->default(false)
                                        ->columnSpanFull(),
                                ]),

                            Section::make(__('addons.sections.bundle_addons'))
                                ->description(__('addons.sections.bundle_addons_desc'))
                                ->visible(fn (string $operation): bool => $operation === 'create')
                                ->schema([
                                    Select::make('addon_ids')
                                        ->label(__('addons.plural'))
                                        ->multiple()
                                        ->options(fn (): array => Addon::query()->where('is_active', true)->get()->mapWithKeys(
                                            fn (Addon $a): array => [
                                                $a->id => sprintf(
                                                    '[%s] %s — %s %s',
                                                    $a->category->getLabel(),
                                                    $a->getTranslation('name', app()->getLocale()),
                                                    number_format($a->price_halalas / 100, 0),
                                                    $currency,
                                                ),
                                            ]
                                        )->all())
                                        ->searchable()
                                        ->preload()
                                        ->dehydrated(true),
                                ]),

                            Section::make(__('subscriptions.sections.financial_checkout'))
                                ->description(__('subscriptions.sections.financial_checkout_desc'))
                                ->columns(['default' => 1, 'md' => 3])
                                ->schema([
                                    TextInput::make('price_egp')
                                        ->label(__('subscriptions.fields.price_egp'))
                                        ->numeric()
                                        ->step('0.01')
                                        ->minValue(0)
                                        ->suffix($currency)
                                        ->live(onBlur: true)
                                        ->afterStateUpdated(fn (Get $get, Set $set, string $operation) => self::recalculateFinancials($get, $set, $operation === 'create'))
                                        ->required(),

                                    TextInput::make('discount_egp')
                                        ->label(__('subscriptions.fields.discount_egp'))
                                        ->numeric()
                                        ->step('0.01')
                                        ->minValue(0)
                                        ->default(0)
                                        ->suffix($currency)
                                        ->live(onBlur: true)
                                        ->afterStateUpdated(fn (Get $get, Set $set, string $operation) => self::recalculateFinancials($get, $set, $operation === 'create')),

                                    TextInput::make('tax_rate_percent')
                                        ->label(__('plans.fields.tax_rate'))
                                        ->numeric()
                                        ->step('0.01')
                                        ->minValue(0)
                                        ->maxValue(100)
                                        ->default(15)
                                        ->suffix('%')
                                        ->live(onBlur: true)
                                        ->afterStateUpdated(fn (Get $get, Set $set, string $operation) => self::recalculateFinancials($get, $set, $operation === 'create')),

                                    TextInput::make('tax_egp')
                                        ->label(__('subscriptions.fields.tax_egp'))
                                        ->numeric()
                                        ->readOnly()
                                        ->suffix($currency)
                                        ->default(0),

                                    TextInput::make('total_egp')
                                        ->label(__('subscriptions.fields.total_egp'))
                                        ->numeric()
                                        ->readOnly()
                                        ->suffix($currency)
                                        ->default(0)
                                        ->required(),

                                    TextInput::make('paid_egp')
                                        ->label(__('subscriptions.fields.paid_egp'))
                                        ->numeric()
                                        ->step('0.01')
                                        ->minValue(0)
                                        ->default(0)
                                        ->suffix($currency)
                                        ->live(onBlur: true)
                                        ->afterStateUpdated(fn (Get $get, Set $set) => self::recalculateBalanceOnly($get, $set)),

                                    TextInput::make('balance_egp')
                                        ->label(__('subscriptions.fields.balance'))
                                        ->numeric()
                                        ->readOnly()
                                        ->suffix($currency)
                                        ->default(0),

                                    Select::make('payment_method')
                                        ->label(__('payments.fields.method'))
                                        ->options(PaymentMethod::class)
                                        ->default(PaymentMethod::Mada->value)
                                        ->visible(fn (string $operation): bool => $operation === 'create'),

                                    TextInput::make('payment_reference')
                                        ->label(__('payments.fields.reference'))
                                        ->maxLength(120)
                                        ->visible(fn (string $operation): bool => $operation === 'create'),
                                ]),
                        ]),

                    // RIGHT/END 4 COLS: Sticky Live Glass Package & Order Summary
                    Group::make()
                        ->columnSpan(['default' => 1, 'xl' => 4])
                        ->schema([
                            Placeholder::make('live_summary')
                                ->hiddenLabel()
                                ->content(function (Get $get) use ($currency) {
                                    $member = $get('member_id') ? Member::query()->find($get('member_id')) : null;
                                    $plan = $get('plan_id') ? Plan::query()->with('features')->find($get('plan_id')) : null;

                                    return view('filament.resources.subscriptions.live-summary', [
                                        'member' => $member,
                                        'plan' => $plan,
                                        'currency' => $currency,
                                        'startsAt' => $get('starts_at'),
                                        'endsAt' => $get('ends_at'),
                                        'priceEgp' => (float) ($get('price_egp') ?? 0),
                                        'discountEgp' => (float) ($get('discount_egp') ?? 0),
                                        'taxRate' => (float) ($get('tax_rate_percent') ?? 15),
                                        'taxEgp' => (float) ($get('tax_egp') ?? 0),
                                        'totalEgp' => (float) ($get('total_egp') ?? 0),
                                        'paidEgp' => (float) ($get('paid_egp') ?? 0),
                                        'balanceEgp' => (float) ($get('balance_egp') ?? 0),
                                        'invitationsTotal' => (int) ($get('invitations_total') ?? 0),
                                    ]);
                                }),
                        ]),
                ]),
        ]);
    }

    public static function applyPlanDefaults(mixed $planId, Get $get, Set $set, bool $autoFillPaid = true): void
    {
        if (! $planId) {
            return;
        }

        $plan = Plan::query()->find($planId);
        if (! $plan) {
            return;
        }

        $startsAt = (string) ($get('starts_at') ?: now()->toDateString());
        $priceEgp = round($plan->price_halalas / 100, 2);
        $taxRate = (float) $plan->tax_rate;

        $set('starts_at', $startsAt);
        $set('ends_at', self::computeEndDate($startsAt, $plan));
        $set('price_egp', $priceEgp);
        $set('tax_rate_percent', $taxRate);
        $set('invitations_total', (int) $plan->invitations_count);
        $set('sessions_total', $plan->sessions_count);

        self::recalculateFinancials($get, $set, $autoFillPaid);
    }

    public static function recalculateFinancials(Get $get, Set $set, bool $syncPaidToTotal = false): void
    {
        $price = max(0.0, (float) ($get('price_egp') ?? 0));
        $discount = max(0.0, (float) ($get('discount_egp') ?? 0));
        $taxRate = max(0.0, (float) ($get('tax_rate_percent') ?? 15));

        $taxable = max(0.0, $price - $discount);
        $tax = round($taxable * ($taxRate / 100), 2);
        $total = round($taxable + $tax, 2);

        $set('tax_egp', $tax);
        $set('total_egp', $total);

        if ($syncPaidToTotal) {
            $set('paid_egp', $total);
            $set('balance_egp', 0.0);
        } else {
            self::recalculateBalanceOnly($get, $set, $total);
        }
    }

    public static function recalculateBalanceOnly(Get $get, Set $set, ?float $overrideTotal = null): void
    {
        $total = $overrideTotal ?? max(0.0, (float) ($get('total_egp') ?? 0));
        $paid = max(0.0, (float) ($get('paid_egp') ?? 0));
        $set('balance_egp', round(max(0.0, $total - $paid), 2));
    }

    public static function computeEndDate(string $startsAt, Plan $plan): string
    {
        $start = CarbonImmutable::parse($startsAt);

        return match ($plan->duration_unit) {
            DurationUnit::Days => $start->addDays($plan->duration_value)->toDateString(),
            DurationUnit::Weeks => $start->addWeeks($plan->duration_value)->toDateString(),
            DurationUnit::Months => $start->addMonthsNoOverflow($plan->duration_value)->toDateString(),
            DurationUnit::Years => $start->addYearsNoOverflow($plan->duration_value)->toDateString(),
        };
    }
}
