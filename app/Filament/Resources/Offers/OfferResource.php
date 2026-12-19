<?php

declare(strict_types=1);

namespace App\Filament\Resources\Offers;

use App\Enums\NavGroup;
use App\Enums\OfferStatus;
use App\Events\OfferApproved;
use App\Filament\Resources\Leads\LeadResource;
use App\Filament\Resources\Offers\Pages\CreateOffer;
use App\Filament\Resources\Offers\Pages\EditOffer;
use App\Filament\Resources\Offers\Pages\ListOffers;
use App\Models\Branch;
use App\Models\Lead;
use App\Models\Offer;
use App\Models\Plan;
use App\Support\VoltDataScope;
use App\Support\VoltLexicalEditor;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use UnitEnum;

class OfferResource extends Resource
{
    protected static ?string $model = Offer::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCurrencyDollar;

    protected static ?int $navigationSort = 4;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return NavGroup::SalesCrm->getLabel();
    }

    public static function getModelLabel(): string
    {
        return __('crm.offers.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('crm.offers.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('crm.offers.singular'))
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    Select::make('lead_id')
                        ->label(__('crm.leads.singular'))
                        ->options(fn (): array => Lead::query()->get()->mapWithKeys(fn (Lead $l): array => [$l->id => $l->getTranslation('name', app()->getLocale()).' ('.$l->code.')'])->all())
                        ->searchable()
                        ->required(),
                    Select::make('branch_id')
                        ->label(__('members.fields.branch'))
                        ->options(fn (): array => Branch::query()->get()->mapWithKeys(fn (Branch $b): array => [$b->id => $b->getTranslation('name', app()->getLocale())])->all())
                        ->default(fn () => auth()->user()?->branch_id ?? Branch::query()->value('id'))
                        ->required(),
                    Select::make('plan_id')
                        ->label(__('plans.singular'))
                        ->options(fn (): array => Plan::query()->where('is_active', true)->get()->mapWithKeys(fn (Plan $p): array => [$p->id => $p->getTranslation('name', app()->getLocale())])->all())
                        ->required(),
                    TextInput::make('price_halalas')->label(__('plans.fields.price_halalas'))->numeric()->required(),
                    TextInput::make('discount_halalas')->label(__('subscriptions.fields.discount_egp'))->numeric()->default(0),
                    TextInput::make('total_halalas')->label(__('subscriptions.fields.total'))->numeric()->required(),
                    DatePicker::make('valid_until')->label(__('crm.fields.valid_until'))->default(now()->addDays(7)->toDateString()),
                    Select::make('status')->label(__('members.fields.status'))->options(OfferStatus::class)->default(OfferStatus::Draft->value)->required(),
                    VoltLexicalEditor::make('notes', compact: true)->label(__('members.fields.notes')),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['lead', 'plan'])->latest())
            ->columns([
                TextColumn::make('number')->searchable()->fontFamily('mono')->badge()->color('info'),
                TextColumn::make('lead.name')
                    ->label(__('crm.leads.singular'))
                    ->formatStateUsing(fn (Offer $record): string => (string) $record->lead?->getTranslation('name', app()->getLocale())),
                TextColumn::make('plan.name')
                    ->label(__('plans.singular'))
                    ->formatStateUsing(fn (Offer $record): string => (string) $record->plan?->getTranslation('name', app()->getLocale())),
                TextColumn::make('total_halalas')
                    ->label(__('subscriptions.fields.total'))
                    ->formatStateUsing(fn (int $state): string => number_format($state / 100, 2).' '.config('volt.currency_symbol', 'ج.م'))
                    ->sortable(),
                TextColumn::make('status')->label(__('members.fields.status'))->badge(),
                TextColumn::make('valid_until')->label(__('crm.fields.valid_until'))->date(),
            ])
            ->filters([
                SelectFilter::make('status')->options(OfferStatus::class),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label(__('crm.actions.approve_offer'))
                    ->icon('heroicon-o-check-circle')
                    ->button()
                    ->size('xs')
                    ->color('success')
                    ->authorize(fn (Offer $record): bool => auth()->user()?->can('approve', $record) === true)
                    ->visible(fn (Offer $record): bool => $record->status === OfferStatus::PendingApproval)
                    ->action(function (Offer $record): void {
                        $approved = DB::transaction(function () use ($record): bool {
                            $locked = Offer::query()->whereKey($record->id)->lockForUpdate()->firstOrFail();
                            if ($locked->status !== OfferStatus::PendingApproval) {
                                return false;
                            }
                            $locked->update([
                                'status' => OfferStatus::Approved,
                                'approved_by' => auth()->id(),
                                'approved_at' => now(),
                            ]);
                            event(new OfferApproved($locked));

                            return true;
                        }, attempts: 3);

                        if ($approved) {
                            Notification::make()->title(__('crm.messages.offer_approved'))->success()->send();
                        }
                    }),
                ActionGroup::make([
                    Action::make('view_lead')
                        ->label(__('crm.leads.singular'))
                        ->icon('heroicon-o-user')
                        ->url(fn (Offer $record): string => LeadResource::getUrl('view', ['record' => $record->lead_id])),
                    EditAction::make(),
                    DeleteAction::make(),
                ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return VoltDataScope::apply(parent::getEloquentQuery(), 'offers', ['created_by']);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOffers::route('/'),
            'create' => CreateOffer::route('/create'),
            'edit' => EditOffer::route('/{record}/edit'),
        ];
    }
}
