<?php

declare(strict_types=1);

namespace App\Filament\Resources\Members\RelationManagers;

use App\Enums\AddonCategory;
use App\Enums\MemberAddonStatus;
use App\Enums\PaymentMethod;
use App\Models\Addon;
use App\Models\GymClass;
use App\Models\Member;
use App\Models\MemberAddon;
use App\Models\MemberAddonUsage;
use App\Models\Subscription;
use App\Models\User;
use App\Services\MemberAddonService;
use App\Services\PaymentService;
use App\Support\VoltLexicalEditor;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

class MemberAddonsRelationManager extends RelationManager
{
    protected static string $relationship = 'memberAddons';

    public static function getTitle($ownerRecord, string $pageClass): string
    {
        return __('addons.plural');
    }

    public function table(Table $table): Table
    {
        $currency = config('volt.currency_symbol', 'ج.م');

        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['addon', 'trainer', 'subscription', 'usages.performer', 'usages.gymClass', 'media'])->latest('id'))
            ->columns([
                TextColumn::make('code')
                    ->label(__('addons.fields.code'))
                    ->fontFamily('mono')
                    ->searchable(),
                TextColumn::make('addon.name')
                    ->label(__('addons.singular'))
                    ->formatStateUsing(fn (MemberAddon $record): string => (string) $record->addon?->getTranslation('name', app()->getLocale()))
                    ->weight('semibold'),
                TextColumn::make('category')
                    ->label(__('addons.fields.category'))
                    ->badge(),
                TextColumn::make('trainer.name')
                    ->label(__('addons.fields.trainer'))
                    ->placeholder('—'),
                TextColumn::make('sessions')
                    ->label(__('addons.fields.sessions_balance'))
                    ->state(fn (MemberAddon $record): string => $record->sessions_total !== null
                        ? "{$record->remainingSessions()} / {$record->sessions_total}"
                        : __('addons.fields.unlimited'))
                    ->badge()
                    ->color(function (MemberAddon $record): string {
                        $rem = $record->remainingSessions();
                        if ($rem === null) {
                            return 'info';
                        }

                        return $rem === 0 ? 'danger' : ($rem <= 2 ? 'warning' : 'success');
                    }),
                TextColumn::make('status')
                    ->label(__('members.fields.status'))
                    ->badge(),
                TextColumn::make('ends_at')
                    ->label(__('subscriptions.fields.ends_at'))
                    ->date()
                    ->sortable(),
                TextColumn::make('balance_halalas')
                    ->label(__('subscriptions.fields.balance'))
                    ->formatStateUsing(fn (int $state): string => number_format($state / 100, 2).' '.$currency),
            ])
            ->filters([
                SelectFilter::make('category')->label(__('addons.fields.category'))->options(AddonCategory::class),
                SelectFilter::make('status')->label(__('members.fields.status'))->options(MemberAddonStatus::class),
            ])
            ->headerActions([
                Action::make('assign_addon')
                    ->label(__('addons.actions.assign'))
                    ->icon('heroicon-o-plus-circle')
                    ->color('primary')
                    ->form(self::getAssignFormSchema(fn (): int => (int) $this->getOwnerRecord()->id))
                    ->action(function (array $data, MemberAddonService $service): void {
                        /** @var Member $member */
                        $member = $this->getOwnerRecord();
                        $addon = Addon::query()->findOrFail((int) $data['addon_id']);
                        $priceHalalas = (int) round(((float) ($data['price_egp'] ?? 0)) * 100);
                        $discountHalalas = (int) round(((float) ($data['discount_egp'] ?? 0)) * 100);
                        $paidHalalas = (int) round(((float) ($data['paid_egp'] ?? 0)) * 100);

                        try {
                            $service->assign($member, $addon, [
                                'subscription_id' => filled($data['subscription_id'] ?? null) ? (int) $data['subscription_id'] : null,
                                'trainer_id' => filled($data['trainer_id'] ?? null) ? (int) $data['trainer_id'] : null,
                                'starts_at' => $data['starts_at'] ?? now()->toDateString(),
                                'duration_days' => (int) ($data['duration_days'] ?? $addon->duration_days ?? 30),
                                'sessions_total' => filled($data['sessions_total'] ?? null) ? (int) $data['sessions_total'] : null,
                                'price_halalas' => $priceHalalas,
                                'discount_halalas' => $discountHalalas,
                                'paid_halalas' => $paidHalalas,
                                'payment_method' => PaymentMethod::tryFrom((string) ($data['payment_method'] ?? PaymentMethod::Mada->value)) ?? PaymentMethod::Mada,
                                'payment_reference' => $data['payment_reference'] ?? null,
                                'details' => (array) ($data['details'] ?? []),
                                'notes' => $data['notes'] ?? null,
                            ]);
                            Notification::make()->title(__('addons.messages.assigned'))->success()->send();
                        } catch (InvalidArgumentException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
            ])
            ->recordActions([
                Action::make('deduct_session')
                    ->label(__('addons.actions.deduct'))
                    ->icon('heroicon-o-minus-circle')
                    ->button()
                    ->size('xs')
                    ->color('primary')
                    ->modalHeading(fn (MemberAddon $record): string => __('addons.modals.deduct_title').' — '.$record->addon?->getTranslation('name', app()->getLocale()))
                    ->modalDescription(fn (MemberAddon $record): string => __('addons.modals.balance_before').': '.($record->remainingSessions() !== null ? $record->remainingSessions().' / '.$record->sessions_total : '∞'))
                    ->modalSubmitActionLabel(__('addons.modals.confirm_deduct'))
                    ->visible(fn (MemberAddon $record): bool => $record->isDeductible())
                    ->form(fn (MemberAddon $record): array => self::getDeductFormSchema($record))
                    ->action(function (MemberAddon $record, array $data, MemberAddonService $service): void {
                        $this->authorize('deduct', $record);

                        try {
                            $service->deduct($record, (int) ($data['quantity'] ?? 1), [
                                'gym_class_id' => $data['gym_class_id'] ?? null,
                                'notes' => $data['notes'] ?? null,
                                'metrics' => (array) ($data['metrics'] ?? []),
                            ]);
                            Notification::make()->title(__('addons.messages.deducted'))->success()->send();
                        } catch (InvalidArgumentException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('view_details')
                    ->label(__('addons.actions.history'))
                    ->icon('heroicon-o-clock')
                    ->button()
                    ->size('xs')
                    ->color('gray')
                    ->modalWidth('4xl')
                    ->modalHeading(fn (MemberAddon $record): string => (string) $record->addon?->getTranslation('name', app()->getLocale()).' ('.$record->code.')')
                    ->modalContent(fn (MemberAddon $record) => view('filament.resources.members.addon-details-modal', [
                        'addon' => $record->loadMissing(['addon', 'trainer', 'subscription.plan', 'media']),
                        'currency' => config('volt.currency_symbol', 'ج.م'),
                    ]))
                    ->modalSubmitAction(false),
                Action::make('renew_addon')
                    ->label(__('addons.actions.renew'))
                    ->icon('heroicon-o-arrow-path')
                    ->button()
                    ->size('xs')
                    ->color('success')
                    ->visible(fn (MemberAddon $record): bool => $record->status !== MemberAddonStatus::Cancelled)
                    ->form([
                        TextInput::make('discount_egp')
                            ->label(__('subscriptions.fields.discount_egp'))
                            ->numeric()
                            ->minValue(0)
                            ->default(0),
                        Select::make('payment_method')
                            ->label(__('payments.fields.method'))
                            ->options(PaymentMethod::class)
                            ->default(PaymentMethod::Mada->value)
                            ->required(),
                        TextInput::make('payment_reference')
                            ->label(__('payments.fields.reference'))
                            ->maxLength(120),
                    ])
                    ->action(function (MemberAddon $record, array $data, MemberAddonService $service): void {
                        try {
                            $service->renew($record, [
                                'discount_halalas' => (int) round(((float) ($data['discount_egp'] ?? 0)) * 100),
                                'payment_method' => PaymentMethod::from((string) $data['payment_method']),
                                'payment_reference' => $data['payment_reference'] ?? null,
                            ]);
                            Notification::make()->title(__('addons.messages.renewed'))->success()->send();
                        } catch (InvalidArgumentException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
                ActionGroup::make([
                    Action::make('upload_attachments')
                        ->label(__('addons.actions.upload_attachments'))
                        ->icon('heroicon-o-paper-clip')
                        ->form([
                            SpatieMediaLibraryFileUpload::make('attachments')
                                ->label(__('addons.fields.attachments'))
                                ->collection('attachments')
                                ->disk(config('filesystems.default', 'local'))
                                ->multiple()
                                ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])
                                ->maxSize(5120),
                        ])
                        ->action(fn () => Notification::make()->title(__('addons.messages.attachments_saved'))->success()->send()),
                    Action::make('collect_payment')
                        ->label(__('members.profile.actions.record_payment'))
                        ->icon('heroicon-o-banknotes')
                        ->color('success')
                        ->visible(fn (MemberAddon $record): bool => $record->balance_halalas > 0 && $record->status !== MemberAddonStatus::Cancelled)
                        ->form([
                            TextInput::make('amount_egp')
                                ->label(__('subscriptions.fields.paid_egp'))
                                ->numeric()
                                ->minValue(0.01)
                                ->step('0.01')
                                ->default(fn (MemberAddon $record): float => round($record->balance_halalas / 100, 2))
                                ->required(),
                            Select::make('method')
                                ->label(__('payments.fields.method'))
                                ->options(PaymentMethod::class)
                                ->default(PaymentMethod::Mada->value)
                                ->required(),
                            TextInput::make('reference')
                                ->label(__('payments.fields.reference'))
                                ->maxLength(120),
                        ])
                        ->action(function (MemberAddon $record, array $data, PaymentService $service): void {
                            try {
                                $service->recordForAddon(
                                    memberAddon: $record,
                                    amountHalalas: (int) round(((float) $data['amount_egp']) * 100),
                                    method: PaymentMethod::from((string) $data['method']),
                                    reference: $data['reference'] ?? null,
                                    receivedBy: auth()->user(),
                                );
                                Notification::make()->title(__('payments.messages.recorded'))->success()->send();
                            } catch (InvalidArgumentException $e) {
                                Notification::make()->title($e->getMessage())->danger()->send();
                            }
                        }),
                    Action::make('reverse_last_usage')
                        ->label(__('addons.actions.reverse_last'))
                        ->icon('heroicon-o-arrow-uturn-left')
                        ->color('warning')
                        ->visible(fn (MemberAddon $record): bool => $record->usages->whereNull('reversed_at')->isNotEmpty()
                            && auth()->user()?->can('reverse', $record) === true)
                        ->form([
                            Select::make('usage_id')
                                ->label(__('addons.fields.select_usage'))
                                ->options(fn (MemberAddon $record): array => $record->usages
                                    ->whereNull('reversed_at')
                                    ->mapWithKeys(fn (MemberAddonUsage $u): array => [
                                        $u->id => $u->used_at->format('Y-m-d H:i').' — '.$u->quantity.'x '.($u->notes ? '('.mb_substr($u->notes, 0, 30).')' : ''),
                                    ])->all())
                                ->required(),
                            TextInput::make('reason')
                                ->label(__('addons.fields.reversal_reason'))
                                ->required()
                                ->maxLength(255),
                        ])
                        ->action(function (MemberAddon $record, array $data, MemberAddonService $service): void {
                            $this->authorize('reverse', $record);

                            try {
                                $usage = MemberAddonUsage::query()
                                    ->where('member_addon_id', $record->id)
                                    ->findOrFail((int) $data['usage_id']);
                                $service->reverseUsage($usage, (string) $data['reason'], auth()->user());
                                Notification::make()->title(__('addons.messages.reversed'))->warning()->send();
                            } catch (InvalidArgumentException $e) {
                                Notification::make()->title($e->getMessage())->danger()->send();
                            }
                        }),
                    Action::make('cancel_addon')
                        ->label(__('addons.actions.cancel'))
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->visible(fn (MemberAddon $record): bool => $record->status !== MemberAddonStatus::Cancelled)
                        ->requiresConfirmation()
                        ->form([
                            TextInput::make('cancel_reason')
                                ->label(__('subscriptions.fields.cancel_reason'))
                                ->required()
                                ->maxLength(255),
                        ])
                        ->action(function (MemberAddon $record, array $data, MemberAddonService $service): void {
                            try {
                                $service->cancel($record, (string) $data['cancel_reason']);
                                Notification::make()->title(__('addons.messages.cancelled'))->warning()->send();
                            } catch (InvalidArgumentException $e) {
                                Notification::make()->title($e->getMessage())->danger()->send();
                            }
                        }),
                ]),
            ]);
    }

    /**
     * @return array<int, mixed>
     */
    public static function getAssignFormSchema(callable $memberIdResolver): array
    {
        $currency = config('volt.currency_symbol', 'ج.م');

        return [
            Select::make('addon_id')
                ->label(__('addons.singular'))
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
                ->live()
                ->afterStateUpdated(function ($state, Set $set): void {
                    if (! $state) {
                        return;
                    }
                    $addon = Addon::query()->find($state);
                    if (! $addon) {
                        return;
                    }
                    $priceEgp = round($addon->price_halalas / 100, 2);
                    $taxRate = (float) config('volt.vat_rate', 15.0);
                    $totalEgp = round($priceEgp * (1 + $taxRate / 100), 2);

                    $set('price_egp', $priceEgp);
                    $set('paid_egp', $totalEgp);
                    $set('sessions_total', $addon->sessions_count);
                    $set('duration_days', $addon->duration_days ?? 30);
                    $set('trainer_id', $addon->default_trainer_id);
                    $set('category_preview', $addon->category->value);
                })
                ->required(),

            Select::make('subscription_id')
                ->label(__('addons.fields.link_subscription'))
                ->options(fn (): array => Subscription::query()
                    ->with('plan')
                    ->where('member_id', $memberIdResolver())
                    ->latest('id')
                    ->get()
                    ->mapWithKeys(fn (Subscription $s): array => [
                        $s->id => ($s->plan?->getTranslation('name', app()->getLocale()) ?? '#'.$s->id).' ('.$s->status->getLabel().')',
                    ])->all())
                ->placeholder(__('addons.fields.standalone_hint')),

            Select::make('trainer_id')
                ->label(__('addons.fields.trainer'))
                ->options(fn (): array => User::query()->excludeSupport()->where('is_active', true)->pluck('name', 'id')->all())
                ->searchable(),

            DatePicker::make('starts_at')
                ->label(__('subscriptions.fields.starts_at'))
                ->default(now()->toDateString())
                ->required(),

            TextInput::make('duration_days')
                ->label(__('addons.fields.duration_days'))
                ->numeric()
                ->minValue(1)
                ->maxValue(730)
                ->default(30)
                ->required(),

            TextInput::make('sessions_total')
                ->label(__('addons.fields.sessions_count'))
                ->numeric()
                ->minValue(1)
                ->nullable(),

            Section::make(__('addons.sections.classes_details'))
                ->columns(2)
                ->visible(fn (Get $get): bool => self::resolveCategory($get('addon_id')) === AddonCategory::Classes)
                ->schema([
                    Select::make('details.class_level')
                        ->label(__('addons.details.class_level'))
                        ->options([
                            'beginner' => __('addons.levels.beginner'),
                            'intermediate' => __('addons.levels.intermediate'),
                            'advanced' => __('addons.levels.advanced'),
                            'all' => __('addons.levels.all'),
                        ]),
                    Select::make('details.preferred_class_id')
                        ->label(__('addons.details.preferred_class'))
                        ->options(fn (): array => GymClass::query()->where('is_active', true)->get()->mapWithKeys(
                            fn (GymClass $c): array => [$c->id => $c->getTranslation('name', app()->getLocale())]
                        )->all()),
                ]),

            Section::make(__('addons.sections.coaching_details'))
                ->columns(2)
                ->visible(fn (Get $get): bool => self::resolveCategory($get('addon_id')) === AddonCategory::Coaching)
                ->schema([
                    Select::make('details.training_goal')
                        ->label(__('addons.details.training_goal'))
                        ->options([
                            'hypertrophy' => __('addons.goals.hypertrophy'),
                            'fat_loss' => __('addons.goals.fat_loss'),
                            'strength' => __('addons.goals.strength'),
                            'rehab' => __('addons.goals.rehab'),
                            'conditioning' => __('addons.goals.conditioning'),
                        ]),
                    TextInput::make('details.session_minutes')
                        ->label(__('addons.fields.session_duration_minutes'))
                        ->numeric()
                        ->default(60),
                    VoltLexicalEditor::make('details.workout_plan', compact: true)
                        ->label(__('addons.details.workout_focus')),
                ]),

            Section::make(__('addons.sections.nutrition_details'))
                ->columns(3)
                ->visible(fn (Get $get): bool => self::resolveCategory($get('addon_id')) === AddonCategory::Nutrition)
                ->schema([
                    TextInput::make('details.current_weight_kg')->label(__('addons.details.current_weight'))->numeric()->step('0.1'),
                    TextInput::make('details.target_weight_kg')->label(__('addons.details.target_weight'))->numeric()->step('0.1'),
                    TextInput::make('details.height_cm')->label(__('addons.details.height_cm'))->numeric(),
                    TextInput::make('details.daily_calories')->label(__('addons.details.daily_calories'))->numeric(),
                    TextInput::make('details.body_fat_pct')->label(__('addons.details.body_fat_pct'))->numeric()->step('0.1'),
                    Select::make('details.diet_type')
                        ->label(__('addons.details.diet_type'))
                        ->options([
                            'balanced' => __('addons.diets.balanced'),
                            'low_carb' => __('addons.diets.low_carb'),
                            'high_protein' => __('addons.diets.high_protein'),
                            'keto' => __('addons.diets.keto'),
                            'bulking' => __('addons.diets.bulking'),
                            'cutting' => __('addons.diets.cutting'),
                        ]),
                    VoltLexicalEditor::make('details.diet_notes')
                        ->label(__('addons.details.default_guidelines')),
                ]),

            Section::make(__('addons.sections.pricing_quotas'))
                ->columns(3)
                ->schema([
                    TextInput::make('price_egp')->label(__('addons.fields.price_egp'))->numeric()->minValue(0)->step('0.01')->suffix($currency)->required(),
                    TextInput::make('discount_egp')->label(__('subscriptions.fields.discount_egp'))->numeric()->minValue(0)->step('0.01')->default(0)->suffix($currency),
                    TextInput::make('paid_egp')->label(__('subscriptions.fields.paid_egp'))->numeric()->minValue(0)->step('0.01')->default(0)->suffix($currency),
                    Select::make('payment_method')->label(__('payments.fields.method'))->options(PaymentMethod::class)->default(PaymentMethod::Mada->value),
                    TextInput::make('payment_reference')->label(__('payments.fields.reference'))->maxLength(120),
                    VoltLexicalEditor::make('notes', compact: true)
                        ->label(__('members.fields.notes')),
                ]),
        ];
    }

    /**
     * @return array<int, mixed>
     */
    public static function getDeductFormSchema(MemberAddon $record): array
    {
        $fields = [
            TextInput::make('quantity')
                ->label(__('addons.fields.deduct_quantity'))
                ->numeric()
                ->minValue(1)
                ->maxValue(fn (): int => $record->remainingSessions() ?? 10)
                ->default(1)
                ->required(),
        ];

        if ($record->category === AddonCategory::Classes) {
            $fields[] = Select::make('gym_class_id')
                ->label(__('addons.details.select_class'))
                ->options(fn (): array => GymClass::query()->where('is_active', true)->get()->mapWithKeys(
                    fn (GymClass $c): array => [$c->id => $c->getTranslation('name', app()->getLocale()).' ('.$c->starts_at.')']
                )->all())
                ->searchable();
        }

        if ($record->category === AddonCategory::Nutrition) {
            $fields[] = TextInput::make('metrics.current_weight_kg')->label(__('addons.details.current_weight'))->numeric()->step('0.1');
            $fields[] = TextInput::make('metrics.body_fat_pct')->label(__('addons.details.body_fat_pct'))->numeric()->step('0.1');
            $fields[] = TextInput::make('metrics.daily_calories')->label(__('addons.details.daily_calories'))->numeric();
        }

        $fields[] = VoltLexicalEditor::make('notes', compact: true)
            ->label($record->category === AddonCategory::Coaching ? __('addons.details.session_notes_coach') : __('members.fields.notes'));

        return $fields;
    }

    private static function resolveCategory(mixed $addonId): ?AddonCategory
    {
        if (! $addonId) {
            return null;
        }

        $category = Addon::query()->whereKey($addonId)->value('category');

        return $category instanceof AddonCategory
            ? $category
            : AddonCategory::tryFrom((string) $category);
    }
}
