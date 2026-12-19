<?php

declare(strict_types=1);

namespace App\Filament\Resources\Leads\Schemas;

use App\Enums\Gender;
use App\Enums\LeadTemperature;
use App\Enums\LeadType;
use App\Models\Branch;
use App\Models\LeadSource;
use App\Models\Pipeline;
use App\Models\PipelineStage;
use App\Models\Plan;
use App\Models\User;
use App\Support\VoltLexicalEditor;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class LeadForm
{
    public static function configure(Schema $schema): Schema
    {
        $currency = config('volt.currency_symbol', 'ج.م');

        return $schema->components([
            Section::make(__('crm.leads.sections.identity'))
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    TextInput::make('name.ar')->label(__('members.fields.name_ar'))->required()->maxLength(120),
                    TextInput::make('name.en')->label(__('members.fields.name_en'))->required()->maxLength(120),
                    TextInput::make('national_id')->label(__('members.fields.national_id'))->maxLength(32),
                    DatePicker::make('birth_date')->label(__('members.fields.birth_date')),
                    Select::make('type')->label(__('crm.fields.type'))->options(LeadType::class)->default(LeadType::Individual->value)->required(),
                    Select::make('gender')->label(__('members.fields.gender'))->options(Gender::class)->default(Gender::All->value)->required(),
                ]),

            Section::make(__('members.sections.contact'))
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    TextInput::make('phone_e164')->label(__('members.fields.phone'))->tel()->required()->maxLength(32),
                    TextInput::make('secondary_phone')->label(__('crm.fields.secondary_phone'))->tel()->maxLength(32),
                    TextInput::make('email')->label(__('members.fields.email'))->email()->maxLength(160),
                    TextInput::make('fitness_goal')->label(__('crm.fields.fitness_goal'))->maxLength(120),
                    TextInput::make('address')->label(__('members.fields.address'))->maxLength(255)->columnSpanFull(),
                    TextInput::make('emergency_contact_name')->label(__('members.fields.emergency_contact_name'))->maxLength(120),
                    TextInput::make('emergency_contact_phone')->label(__('members.fields.emergency_contact_phone'))->tel()->maxLength(32),
                    VoltLexicalEditor::make('health_notes', compact: true)->label(__('members.fields.health_notes')),
                ]),

            Section::make(__('crm.leads.sections.pipeline_sales'))
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    Select::make('branch_id')
                        ->label(__('members.fields.branch'))
                        ->options(fn (): array => Branch::query()->get()->mapWithKeys(fn (Branch $b): array => [$b->id => $b->getTranslation('name', app()->getLocale())])->all())
                        ->default(fn () => auth()->user()?->branch_id ?? Branch::query()->value('id'))
                        ->required(),
                    Select::make('pipeline_id')
                        ->label(__('crm.pipelines.singular'))
                        ->options(fn (): array => Pipeline::query()->where('is_active', true)->get()->mapWithKeys(fn (Pipeline $p): array => [$p->id => $p->getTranslation('name', app()->getLocale())])->all())
                        ->default(fn () => Pipeline::query()->where('is_default', true)->value('id') ?? Pipeline::query()->value('id'))
                        ->live()
                        ->afterStateUpdated(fn ($state, Set $set) => $set('stage_id', PipelineStage::query()->where('pipeline_id', $state)->orderBy('sort_order')->value('id')))
                        ->required(),
                    Select::make('stage_id')
                        ->label(__('crm.fields.stage'))
                        ->options(fn (Get $get): array => PipelineStage::query()
                            ->where('pipeline_id', $get('pipeline_id'))
                            ->orderBy('sort_order')
                            ->get()
                            ->mapWithKeys(fn (PipelineStage $s): array => [$s->id => $s->getTranslation('name', app()->getLocale())])
                            ->all())
                        ->required(),
                    Select::make('owner_id')
                        ->label(__('crm.fields.owner'))
                        ->options(fn (): array => User::query()->excludeSupport()->pluck('name', 'id')->all())
                        ->searchable()
                        ->default(fn () => auth()->id()),
                    Select::make('source_id')
                        ->label(__('crm.fields.source'))
                        ->options(fn (): array => LeadSource::query()->where('is_active', true)->get()->mapWithKeys(fn (LeadSource $s): array => [$s->id => $s->getTranslation('name', app()->getLocale())])->all()),
                    Select::make('interest_plan_id')
                        ->label(__('crm.fields.interest_plan'))
                        ->options(fn (): array => Plan::query()->where('is_active', true)->orderBy('sort_order')->get()->mapWithKeys(fn (Plan $p): array => [
                            $p->id => $p->getTranslation('name', app()->getLocale()).' — '.number_format($p->price_halalas / 100, 0).' '.$currency,
                        ])->all())
                        ->live()
                        ->afterStateUpdated(function ($state, Set $set): void {
                            if ($state && ($plan = Plan::query()->find($state))) {
                                $set('expected_value_halalas', $plan->price_halalas);
                            }
                        }),
                    TextInput::make('expected_value_halalas')->label(__('crm.fields.expected_value'))->numeric()->default(0),
                    Select::make('temperature')->label(__('crm.fields.temperature'))->options(LeadTemperature::class)->default(LeadTemperature::Warm->value),
                    DateTimePicker::make('next_follow_up_at')->label(__('crm.fields.next_follow_up')),
                    Toggle::make('marketing_consent')->label(__('crm.fields.marketing_consent'))->default(true),
                    VoltLexicalEditor::make('notes', compact: true)->label(__('members.fields.notes')),
                ]),
        ]);
    }
}
