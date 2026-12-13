<?php

declare(strict_types=1);

namespace App\Filament\Resources\CheckIns\Tables;

use App\Enums\CheckInStatus;
use App\Filament\Resources\Members\MemberResource;
use App\Models\CheckIn;
use App\Services\CheckInService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CheckInsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['member', 'branch'])->latest('checked_in_at'))
            ->columns([
                TextColumn::make('member.member_code')->label(__('members.fields.member_code'))->searchable()->fontFamily('mono'),
                TextColumn::make('member.name')
                    ->label(__('members.singular'))
                    ->formatStateUsing(fn (CheckIn $record): string => (string) $record->member?->getTranslation('name', app()->getLocale())),
                TextColumn::make('branch.code')->label(__('members.fields.branch'))->badge(),
                TextColumn::make('method')->label(__('checkin.fields.method'))->badge(),
                TextColumn::make('status')->label(__('members.fields.status'))->badge(),
                TextColumn::make('denial_reason')->label(__('checkin.fields.denial_reason'))->badge()->placeholder('—'),
                TextColumn::make('checked_in_at')->label(__('checkin.fields.checked_in_at'))->dateTime()->sortable(),
                TextColumn::make('checked_out_at')->label(__('checkin.fields.checked_out_at'))->dateTime()->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')->options(CheckInStatus::class),
            ])
            ->recordActions([
                Action::make('checkout')
                    ->label(__('checkin.actions.checkout'))
                    ->icon('heroicon-o-arrow-right-on-rectangle')
                    ->button()
                    ->size('xs')
                    ->color('warning')
                    ->visible(fn (CheckIn $record): bool => $record->checked_out_at === null && $record->status !== CheckInStatus::Denied)
                    ->action(function (CheckIn $record, CheckInService $service): void {
                        $service->checkOut($record);
                        Notification::make()->title(__('checkin.notifications.checked_out'))->success()->send();
                    }),
                Action::make('view_member')
                    ->label(__('members.singular'))
                    ->icon('heroicon-o-user')
                    ->button()
                    ->size('xs')
                    ->color('gray')
                    ->visible(fn (CheckIn $record): bool => $record->member_id !== null)
                    ->url(fn (CheckIn $record): string => MemberResource::getUrl('view', ['record' => $record->member_id])),
            ]);
    }
}
