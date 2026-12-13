<?php

declare(strict_types=1);

namespace App\Filament\Resources\AuditLogs\Tables;

use App\Models\AuditLog;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class AuditLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['user', 'branch'])->latest('created_at'))
            ->columns([
                TextColumn::make('created_at')->dateTime()->sortable(),
                TextColumn::make('user.name')->placeholder('System'),
                TextColumn::make('event')->badge(),
                TextColumn::make('auditable_type')->formatStateUsing(fn (string $state): string => class_basename($state)),
                TextColumn::make('auditable_id')->fontFamily('mono'),
                TextColumn::make('ip_address')->fontFamily('mono'),
            ])
            ->recordActions([
                Action::make('inspect_diff')
                    ->label(__('dashboard.actions.review'))
                    ->icon('heroicon-o-eye')
                    ->button()
                    ->size('xs')
                    ->color('info')
                    ->modalHeading(fn (AuditLog $record): string => sprintf('%s #%s (%s)', class_basename((string) $record->auditable_type), (string) $record->auditable_id, (string) $record->event))
                    ->modalSubmitAction(false)
                    ->modalContent(fn (AuditLog $record): HtmlString => new HtmlString(
                        '<div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs font-mono">'
                        .'<div class="rounded-xl bg-black/40 border border-white/10 p-3 overflow-auto max-h-72"><div class="text-amber-400 font-bold mb-1">OLD</div><pre>'.e(json_encode($record->old_values ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)).'</pre></div>'
                        .'<div class="rounded-xl bg-black/40 border border-white/10 p-3 overflow-auto max-h-72"><div class="text-emerald-400 font-bold mb-1">NEW</div><pre>'.e(json_encode($record->new_values ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)).'</pre></div>'
                        .'</div>'
                    )),
            ]);
    }
}
