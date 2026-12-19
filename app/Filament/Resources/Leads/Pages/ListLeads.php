<?php

declare(strict_types=1);

namespace App\Filament\Resources\Leads\Pages;

use App\Filament\Pages\PipelineBoard;
use App\Filament\Resources\Leads\LeadResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListLeads extends ListRecords
{
    protected static string $resource = LeadResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('board')
                ->label(__('crm.pages.pipeline_board'))
                ->icon('heroicon-o-view-columns')
                ->color('info')
                ->url(fn (): string => PipelineBoard::getUrl()),
            CreateAction::make(),
        ];
    }
}
