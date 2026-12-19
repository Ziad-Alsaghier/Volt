<?php

declare(strict_types=1);

namespace App\Filament\Resources\Pipelines\Pages;

use App\Filament\Resources\Pipelines\PipelineResource;
use App\Models\Pipeline;
use App\Services\Crm\PipelineService;
use Filament\Resources\Pages\CreateRecord;

class CreatePipeline extends CreateRecord
{
    protected static string $resource = PipelineResource::class;

    protected function afterCreate(): void
    {
        /** @var Pipeline $record */
        $record = $this->getRecord();
        app(PipelineService::class)->recordVersion($record, auth()->user());
    }
}
