<?php

declare(strict_types=1);

namespace App\Filament\Resources\Pipelines\Pages;

use App\Filament\Resources\Pipelines\PipelineResource;
use App\Models\Pipeline;
use App\Services\Crm\PipelineService;
use Filament\Resources\Pages\EditRecord;

class EditPipeline extends EditRecord
{
    protected static string $resource = PipelineResource::class;

    protected function afterSave(): void
    {
        /** @var Pipeline $record */
        $record = $this->getRecord();
        app(PipelineService::class)->recordVersion($record, auth()->user());
    }
}
