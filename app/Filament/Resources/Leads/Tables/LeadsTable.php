<?php

declare(strict_types=1);

namespace App\Filament\Resources\Leads\Tables;

use App\Enums\LeadActivityType;
use App\Enums\LeadTemperature;
use App\Models\Lead;
use App\Models\User;
use App\Services\Crm\LeadService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LeadsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['pipeline', 'stage', 'owner', 'source', 'interestPlan'])->latest('updated_at'))
            ->columns([
                TextColumn::make('code')->label(__('crm.fields.code'))->searchable()->fontFamily('mono')->badge()->color('gray'),
                TextColumn::make('name')
                    ->label(__('members.fields.name'))
                    ->formatStateUsing(fn (Lead $record): string => (string) $record->getTranslation('name', app()->getLocale()))
                    ->searchable(),
                TextColumn::make('phone_e164')
                    ->label(__('members.fields.phone'))
                    ->searchable()
                    ->fontFamily('mono'),
                TextColumn::make('stage.name')
                    ->label(__('crm.fields.stage'))
                    ->formatStateUsing(fn (Lead $record): string => (string) $record->stage?->getTranslation('name', app()->getLocale()))
                    ->badge()
                    ->color(fn (Lead $record): string => $record->stage?->type?->getColor() ?? 'info'),
                TextColumn::make('temperature')->label(__('crm.fields.temperature'))->badge(),
                TextColumn::make('score')->label(__('crm.fields.score'))->numeric()->sortable(),
                TextColumn::make('expected_value_halalas')
                    ->label(__('crm.fields.expected_value'))
                    ->formatStateUsing(fn (int $state): string => number_format($state / 100, 0).' '.config('volt.currency_symbol', 'ج.م'))
                    ->sortable(),
                TextColumn::make('owner.name')->label(__('crm.fields.owner'))->placeholder('Pool'),
            ])
            ->filters([
                SelectFilter::make('temperature')->label(__('crm.fields.temperature'))->options(LeadTemperature::class),
                SelectFilter::make('owner_id')
                    ->label(__('crm.fields.owner'))
                    ->options(fn (): array => User::query()->excludeSupport()->pluck('name', 'id')->all()),
            ])
            ->recordActions([
                ViewAction::make()->button()->size('xs')->color('info'),
                Action::make('log_call')
                    ->label(__('crm.actions.log_call'))
                    ->icon('heroicon-o-phone')
                    ->button()
                    ->size('xs')
                    ->color('primary')
                    ->form([
                        Select::make('outcome')
                            ->label(__('crm.fields.outcome'))
                            ->options([
                                'reached' => __('crm.outcomes.reached'),
                                'no_answer' => __('crm.outcomes.no_answer'),
                                'interested' => __('crm.outcomes.interested'),
                                'callback' => __('crm.outcomes.callback'),
                            ])
                            ->required(),
                        Textarea::make('summary')->label(__('crm.fields.summary'))->required()->rows(2),
                    ])
                    ->action(function (Lead $record, array $data, LeadService $service): void {
                        $service->logActivity(
                            lead: $record,
                            type: LeadActivityType::Call,
                            summary: (string) $data['summary'],
                            actor: auth()->user(),
                            direction: 'out',
                            channelLabel: 'Phone',
                            outcome: (string) $data['outcome'],
                            scoreDelta: $data['outcome'] === 'interested' ? 15 : 5,
                        );
                        Notification::make()->title(__('crm.messages.activity_logged'))->success()->send();
                    }),
                ActionGroup::make([
                    Action::make('reassign')
                        ->label(__('crm.actions.reassign'))
                        ->icon('heroicon-o-arrows-right-left')
                        ->form([
                            Select::make('owner_id')
                                ->label(__('crm.fields.owner'))
                                ->options(fn (): array => User::query()->excludeSupport()->pluck('name', 'id')->all())
                                ->required(),
                            TextInput::make('reason')->label(__('crm.fields.reason'))->maxLength(255),
                        ])
                        ->action(function (Lead $record, array $data, LeadService $service): void {
                            $newOwner = User::query()->find((int) $data['owner_id']);
                            $service->reassignOwner($record, $newOwner, auth()->user(), $data['reason'] ?? null);
                            Notification::make()->title(__('crm.messages.reassigned'))->success()->send();
                        }),
                    EditAction::make(),
                    DeleteAction::make(),
                ]),
            ]);
    }
}
