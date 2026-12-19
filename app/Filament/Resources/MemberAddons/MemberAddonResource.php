<?php

declare(strict_types=1);

namespace App\Filament\Resources\MemberAddons;

use App\Enums\AddonCategory;
use App\Enums\MemberAddonStatus;
use App\Enums\PaymentMethod;
use App\Filament\Resources\MemberAddons\Pages\ListMemberAddons;
use App\Filament\Resources\Members\MemberResource;
use App\Filament\Resources\Members\RelationManagers\MemberAddonsRelationManager;
use App\Models\MemberAddon;
use App\Services\MemberAddonService;
use App\Services\PaymentService;
use App\Support\VoltDataScope;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;
use UnitEnum;

class MemberAddonResource extends Resource
{
    protected static ?string $model = MemberAddon::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.groups.members');
    }

    public static function getModelLabel(): string
    {
        return __('addons.member_addon_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('addons.member_addon_plural');
    }

    public static function getEloquentQuery(): Builder
    {
        return VoltDataScope::apply(parent::getEloquentQuery(), 'member_addons', ['trainer_id', 'created_by']);
    }

    public static function table(Table $table): Table
    {
        $currency = config('volt.currency_symbol', 'ج.م');

        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['member', 'addon', 'trainer', 'usages.performer', 'usages.gymClass', 'media'])->latest('id'))
            ->columns([
                TextColumn::make('code')->label(__('addons.fields.code'))->fontFamily('mono')->searchable(),
                TextColumn::make('member.name')
                    ->label(__('members.singular'))
                    ->formatStateUsing(fn (MemberAddon $record): string => (string) $record->member?->getTranslation('name', app()->getLocale()))
                    ->url(fn (MemberAddon $record): string => MemberResource::getUrl('view', ['record' => $record->member_id]))
                    ->weight('semibold'),
                TextColumn::make('addon.name')
                    ->label(__('addons.singular'))
                    ->formatStateUsing(fn (MemberAddon $record): string => (string) $record->addon?->getTranslation('name', app()->getLocale())),
                TextColumn::make('category')->label(__('addons.fields.category'))->badge(),
                TextColumn::make('trainer.name')->label(__('addons.fields.trainer'))->placeholder('—'),
                TextColumn::make('sessions')
                    ->label(__('addons.fields.sessions_balance'))
                    ->state(fn (MemberAddon $record): string => $record->sessions_total !== null
                        ? "{$record->remainingSessions()} / {$record->sessions_total}"
                        : __('addons.fields.unlimited'))
                    ->badge()
                    ->color(fn (MemberAddon $record): string => match (true) {
                        $record->remainingSessions() === null => 'info',
                        $record->remainingSessions() === 0 => 'danger',
                        $record->remainingSessions() <= 2 => 'warning',
                        default => 'success',
                    }),
                TextColumn::make('status')->label(__('members.fields.status'))->badge(),
                TextColumn::make('ends_at')->label(__('subscriptions.fields.ends_at'))->date()->sortable(),
                TextColumn::make('balance_halalas')
                    ->label(__('subscriptions.fields.balance'))
                    ->formatStateUsing(fn (int $state): string => number_format($state / 100, 2).' '.$currency),
            ])
            ->filters([
                SelectFilter::make('category')->label(__('addons.fields.category'))->options(AddonCategory::class),
                SelectFilter::make('status')->label(__('members.fields.status'))->options(MemberAddonStatus::class),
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
                    ->form(fn (MemberAddon $record): array => MemberAddonsRelationManager::getDeductFormSchema($record))
                    ->action(function (MemberAddon $record, array $data, MemberAddonService $service): void {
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
                ActionGroup::make([
                    Action::make('collect_payment')
                        ->label(__('members.profile.actions.record_payment'))
                        ->icon('heroicon-o-banknotes')
                        ->visible(fn (MemberAddon $record): bool => $record->balance_halalas > 0 && $record->status !== MemberAddonStatus::Cancelled)
                        ->form([
                            TextInput::make('amount_egp')->label(__('subscriptions.fields.paid_egp'))->numeric()->minValue(0.01)->step('0.01')->default(fn (MemberAddon $record): float => round($record->balance_halalas / 100, 2))->required(),
                            Select::make('method')->label(__('payments.fields.method'))->options(PaymentMethod::class)->default(PaymentMethod::Mada->value)->required(),
                        ])
                        ->action(function (MemberAddon $record, array $data, PaymentService $service): void {
                            try {
                                $service->recordForAddon($record, (int) round(((float) $data['amount_egp']) * 100), PaymentMethod::from((string) $data['method']), null, auth()->user());
                                Notification::make()->title(__('payments.messages.recorded'))->success()->send();
                            } catch (InvalidArgumentException $e) {
                                Notification::make()->title($e->getMessage())->danger()->send();
                            }
                        }),
                    Action::make('renew_addon')
                        ->label(__('addons.actions.renew'))
                        ->icon('heroicon-o-arrow-path')
                        ->visible(fn (MemberAddon $record): bool => $record->status !== MemberAddonStatus::Cancelled)
                        ->action(function (MemberAddon $record, MemberAddonService $service): void {
                            try {
                                $service->renew($record);
                                Notification::make()->title(__('addons.messages.renewed'))->success()->send();
                            } catch (InvalidArgumentException $e) {
                                Notification::make()->title($e->getMessage())->danger()->send();
                            }
                        }),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMemberAddons::route('/'),
        ];
    }
}
