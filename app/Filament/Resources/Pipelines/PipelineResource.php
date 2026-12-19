<?php

declare(strict_types=1);

namespace App\Filament\Resources\Pipelines;

use App\Enums\LeadType;
use App\Enums\NavGroup;
use App\Enums\StageType;
use App\Filament\Pages\PipelineBoard;
use App\Filament\Resources\Pipelines\Pages\CreatePipeline;
use App\Filament\Resources\Pipelines\Pages\EditPipeline;
use App\Filament\Resources\Pipelines\Pages\ListPipelines;
use App\Models\Pipeline;
use App\Services\Crm\PipelineService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use InvalidArgumentException;
use UnitEnum;

class PipelineResource extends Resource
{
    protected static ?string $model = Pipeline::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFunnel;

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return NavGroup::SalesCrm->getLabel();
    }

    public static function getModelLabel(): string
    {
        return __('crm.pipelines.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('crm.pipelines.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('crm.pipelines.sections.basics'))
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    TextInput::make('name.ar')->label(__('members.fields.name_ar'))->required(),
                    TextInput::make('name.en')->label(__('members.fields.name_en'))->required(),
                    Select::make('type')->label(__('crm.fields.type'))->options(LeadType::class)->default(LeadType::Individual->value)->required(),
                    ColorPicker::make('color')->label(__('plans.fields.color'))->default('#E01B1B'),
                    Toggle::make('is_default')->label(__('crm.fields.is_default'))->default(false),
                    Toggle::make('is_active')->label(__('plans.fields.is_active'))->default(true),
                ]),

            Section::make(__('crm.pipelines.sections.stages'))
                ->description(__('crm.pipelines.sections.stages_desc'))
                ->schema([
                    Repeater::make('stages')
                        ->relationship()
                        ->orderColumn('sort_order')
                        ->reorderable()
                        ->columns(['default' => 1, 'md' => 4])
                        ->schema([
                            TextInput::make('name.ar')->label(__('members.fields.name_ar'))->required(),
                            TextInput::make('name.en')->label(__('members.fields.name_en'))->required(),
                            Select::make('type')->label(__('crm.fields.stage_type'))->options(StageType::class)->default(StageType::Open->value)->required(),
                            TextInput::make('probability')->label(__('crm.fields.probability'))->numeric()->minValue(0)->maxValue(100)->default(20)->suffix('%'),
                            ColorPicker::make('color')->label(__('plans.fields.color'))->default('#00A6E0'),
                            TextInput::make('rotting_days')->label(__('crm.fields.rotting_days'))->numeric()->minValue(1)->nullable(),
                            TextInput::make('wip_limit')->label(__('crm.fields.wip_limit'))->numeric()->minValue(1)->nullable(),
                            Select::make('wip_mode')->label(__('crm.fields.wip_mode'))->options(['soft' => 'Soft', 'hard' => 'Hard'])->default('soft'),
                            Toggle::make('gates.require_offer')->label(__('crm.gates.require_offer')),
                            Toggle::make('gates.require_email')->label(__('crm.gates.require_email')),
                            Toggle::make('gates.require_plan')->label(__('crm.gates.require_plan')),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('members.fields.name'))
                    ->formatStateUsing(fn (Pipeline $record): string => (string) $record->getTranslation('name', app()->getLocale())),
                TextColumn::make('type')->label(__('crm.fields.type'))->badge(),
                TextColumn::make('stages_count')->label(__('crm.pipelines.stages_count'))->counts('stages')->badge()->color('info'),
                TextColumn::make('leads_count')->label(__('crm.leads.plural'))->counts('leads')->badge()->color('primary'),
                TextColumn::make('version')->label('v')->prefix('v')->fontFamily('mono'),
                IconColumn::make('is_default')->label(__('crm.fields.is_default'))->boolean(),
                IconColumn::make('is_active')->label(__('plans.fields.is_active'))->boolean(),
            ])
            ->recordActions([
                Action::make('open_board')
                    ->label(__('crm.pages.pipeline_board'))
                    ->icon('heroicon-o-view-columns')
                    ->button()
                    ->size('xs')
                    ->color('info')
                    ->url(fn (): string => PipelineBoard::getUrl()),
                ActionGroup::make([
                    Action::make('set_default')
                        ->label(__('crm.actions.set_default'))
                        ->icon('heroicon-o-star')
                        ->visible(fn (Pipeline $record): bool => ! $record->is_default)
                        ->action(function (Pipeline $record, PipelineService $service): void {
                            $service->setDefault($record, auth()->user());
                            Notification::make()->title(__('crm.messages.default_pipeline_updated'))->success()->send();
                        }),
                    Action::make('clone')
                        ->label(__('crm.actions.clone'))
                        ->icon('heroicon-o-document-duplicate')
                        ->action(function (Pipeline $record, PipelineService $service): void {
                            $service->clonePipeline($record, auth()->user());
                            Notification::make()->title(__('crm.messages.pipeline_cloned'))->success()->send();
                        }),
                    EditAction::make(),
                    Action::make('safe_delete')
                        ->label(__('crm.actions.delete'))
                        ->icon('heroicon-o-trash')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(function (Pipeline $record, PipelineService $service): void {
                            try {
                                $service->deletePipeline($record);
                                Notification::make()->title(__('crm.messages.pipeline_deleted'))->success()->send();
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
            'index' => ListPipelines::route('/'),
            'create' => CreatePipeline::route('/create'),
            'edit' => EditPipeline::route('/{record}/edit'),
        ];
    }
}
