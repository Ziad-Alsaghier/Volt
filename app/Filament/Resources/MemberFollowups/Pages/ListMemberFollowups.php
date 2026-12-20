<?php

declare(strict_types=1);

namespace App\Filament\Resources\MemberFollowups\Pages;

use App\Filament\Resources\MemberFollowups\MemberFollowupResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

/**
 * The due-follow-ups worklist: overdue first, then today, then what is coming,
 * so the desk works a queue instead of hunting through member profiles.
 */
class ListMemberFollowups extends ListRecords
{
    protected static string $resource = MemberFollowupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label(__('followups.actions.create')),
        ];
    }

    public function getTabs(): array
    {
        $base = MemberFollowupResource::scopedQuery();

        return [
            'overdue' => Tab::make(__('followups.tabs.overdue'))
                ->icon('heroicon-o-exclamation-triangle')
                ->badge((clone $base)->overdue()->count())
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->overdue()),
            'today' => Tab::make(__('followups.tabs.today'))
                ->icon('heroicon-o-bolt')
                ->badge((clone $base)->dueToday()->count())
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->dueToday()),
            'upcoming' => Tab::make(__('followups.tabs.upcoming'))
                ->icon('heroicon-o-calendar')
                ->badge((clone $base)->upcoming()->count())
                ->badgeColor('info')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->upcoming()),
            'closed' => Tab::make(__('followups.tabs.closed'))
                ->icon('heroicon-o-check-badge')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereIn('state', ['done', 'cancelled'])),
            'all' => Tab::make(__('followups.tabs.all'))
                ->icon('heroicon-o-list-bullet'),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'overdue';
    }
}
