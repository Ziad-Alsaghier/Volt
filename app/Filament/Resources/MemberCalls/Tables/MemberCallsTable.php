<?php

declare(strict_types=1);

namespace App\Filament\Resources\MemberCalls\Tables;

use App\Enums\CallDirection;
use App\Enums\CallOutcome;
use App\Models\Member;
use App\Models\MemberCall;
use App\Models\User;
use App\Support\SafeHtml;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class MemberCallsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['member', 'staff', 'loggedBy']))
            ->defaultSort('called_at', 'desc')
            ->columns([
                TextColumn::make('called_at')
                    ->label(__('calls.fields.called_at'))
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
                TextColumn::make('member.member_code')
                    ->label(__('members.fields.member_code'))
                    ->fontFamily('mono')
                    ->searchable()
                    ->description(fn (MemberCall $record): string => (string) $record->member?->getTranslation('name', app()->getLocale())),
                TextColumn::make('direction')
                    ->label(__('calls.fields.direction'))
                    ->badge(),
                TextColumn::make('outcome')
                    ->label(__('calls.fields.outcome'))
                    ->badge(),
                TextColumn::make('subject')
                    ->label(__('calls.fields.subject'))
                    ->limit(32)
                    ->searchable()
                    ->weight('semibold')
                    ->description(fn (MemberCall $record): string => SafeHtml::plainExcerpt($record->notes, 60)),
                TextColumn::make('duration_seconds')
                    ->label(__('calls.fields.duration'))
                    ->formatStateUsing(fn (MemberCall $record): string => $record->durationLabel())
                    ->alignCenter(),
                TextColumn::make('staff.name')
                    ->label(__('calls.fields.staff'))
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('loggedBy.name')
                    ->label(__('calls.fields.logged_by'))
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('member_id')
                    ->label(__('calls.filters.member'))
                    ->options(fn (): array => Member::query()
                        ->orderBy('member_code')
                        ->limit(500)
                        ->get()
                        ->mapWithKeys(fn (Member $member): array => [
                            $member->id => $member->member_code.' — '.$member->getTranslation('name', app()->getLocale()),
                        ])->all())
                    ->searchable(),
                SelectFilter::make('staff_id')
                    ->label(__('calls.filters.staff'))
                    ->options(fn (): array => User::query()->excludeSupport()->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable(),
                SelectFilter::make('outcome')
                    ->label(__('calls.filters.outcome'))
                    ->options(CallOutcome::class),
                SelectFilter::make('direction')
                    ->label(__('calls.filters.direction'))
                    ->options(CallDirection::class),
                Filter::make('period')
                    ->label(__('calls.filters.period'))
                    ->schema([
                        DatePicker::make('from')->label(__('calls.filters.from')),
                        DatePicker::make('until')->label(__('calls.filters.until')),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when(filled($data['from'] ?? null), fn (Builder $q): Builder => $q->whereDate('called_at', '>=', $data['from']))
                        ->when(filled($data['until'] ?? null), fn (Builder $q): Builder => $q->whereDate('called_at', '<=', $data['until']))),
                Filter::make('with_followup')
                    ->label(__('calls.filters.logged_only_with_followup'))
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->whereHas('followups')),
                TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('preview_call')
                    ->label(__('calls.actions.view'))
                    ->icon('heroicon-o-eye')
                    ->button()
                    ->size('xs')
                    ->color('info')
                    ->modalHeading(fn (MemberCall $record): string => $record->subject)
                    ->modalContent(fn (MemberCall $record): HtmlString => new HtmlString(
                        '<div class="space-y-3 p-1 text-sm">'
                        .'<div class="flex flex-wrap gap-2 text-xs font-bold">'
                        .'<span class="rounded-full bg-zinc-500/15 px-2 py-0.5">'.$record->direction->getLabel().'</span>'
                        .'<span class="rounded-full bg-zinc-500/15 px-2 py-0.5">'.$record->outcome->getLabel().'</span>'
                        .'<span class="rounded-full bg-zinc-500/15 px-2 py-0.5">'.$record->durationLabel().'</span>'
                        .'<span class="rounded-full bg-zinc-500/15 px-2 py-0.5">'.e($record->called_at?->format('Y-m-d H:i')).'</span>'
                        .'</div>'
                        .'<div class="volt-rich-content rounded-xl border border-zinc-200 dark:border-white/10 bg-zinc-50 dark:bg-black/30 p-4">'
                        .($record->safeNotes() !== '' ? $record->safeNotes() : '<span class="text-zinc-500">—</span>')
                        .'</div>'
                        .'<div class="text-xs text-zinc-500">'.e(__('calls.fields.logged_by')).': '.e($record->loggedBy?->name ?? '—').'</div>'
                        .'</div>'
                    ))
                    ->modalSubmitAction(false),
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make(),
                ]),
            ])
            ->toolbarActions([]);
    }
}
