<?php

declare(strict_types=1);

namespace App\Filament\Resources\Plans\Schemas;

use App\Enums\DurationUnit;
use App\Enums\Gender;
use App\Enums\PlanType;
use App\Enums\StartRule;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PlanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('plans.sections.basics'))
                ->columns(2)
                ->schema([
                    TextInput::make('name.ar')->label(__('members.fields.name_ar'))->required(),
                    TextInput::make('name.en')->label(__('members.fields.name_en'))->required(),
                    Select::make('type')->label(__('plans.fields.type'))->options(PlanType::class)->required(),
                    Select::make('gender_restriction')->label(__('plans.fields.gender'))->options(Gender::class)->default(Gender::All->value)->required(),
                    TextInput::make('duration_value')->label(__('plans.fields.duration_value'))->numeric()->default(1)->required(),
                    Select::make('duration_unit')->label(__('plans.fields.duration_unit'))->options(DurationUnit::class)->default(DurationUnit::Months->value)->required(),
                    TextInput::make('sessions_count')->label(__('plans.fields.sessions_count'))->numeric()->nullable(),
                    TextInput::make('invitations_count')->label(__('invitations.fields.plan_invitations'))->numeric()->default(0)->required(),
                    Select::make('start_rule')->label(__('plans.fields.start_rule'))->options(StartRule::class)->default(StartRule::OnPurchase->value)->required(),
                ]),
            Section::make(__('plans.feature_plural'))
                ->schema([
                    CheckboxList::make('features')
                        ->label(__('plans.feature_plural'))
                        ->relationship('features', 'id')
                        ->getOptionLabelFromRecordUsing(fn ($record): string => (string) $record->getTranslation('name', app()->getLocale()))
                        ->columns(3)
                        ->bulkToggleable(),
                    CheckboxList::make('branches')
                        ->label(__('navigation.resources.branches'))
                        ->relationship('branches', 'code')
                        ->columns(3),
                ]),
            Section::make(__('freeze.plural'))
                ->columns(3)
                ->schema([
                    Toggle::make('freeze_policy.allowed')
                        ->label(__('plans.fields.freeze_allowed'))
                        ->default(true)
                        ->columnSpanFull(),
                    TextInput::make('freeze_policy.max_total_days')
                        ->label(__('modules.settings.freeze_max_total_days'))
                        ->numeric()
                        ->default(30),
                    TextInput::make('freeze_policy.max_count')
                        ->label(__('plans.fields.freeze_max_count'))
                        ->numeric()
                        ->default(2),
                    TextInput::make('freeze_policy.min_days')
                        ->label(__('modules.settings.freeze_min_days'))
                        ->numeric()
                        ->default(7),
                    TextInput::make('freeze_policy.max_days_per_freeze')
                        ->label(__('modules.settings.freeze_max_single_days'))
                        ->numeric()
                        ->default(15),
                    TextInput::make('freeze_policy.fee_amount')
                        ->label(__('modules.settings.freeze_fee_halalas'))
                        ->numeric()
                        ->default(15000),
                ]),
            Section::make(__('plans.sections.pricing'))
                ->columns(3)
                ->schema([
                    TextInput::make('price_halalas')
                        ->label(__('plans.fields.price_halalas'))
                        ->numeric()
                        ->required()
                        ->helperText('100 = 1.00 EGP'),
                    TextInput::make('compare_at_price_halalas')
                        ->label(__('plans.fields.compare_at_price'))
                        ->numeric()
                        ->nullable()
                        ->helperText('WAS price (100 = 1.00 EGP)'),
                    Select::make('category')
                        ->label(__('plans.fields.category'))
                        ->options([
                            'ladies' => __('plans.categories.ladies'),
                            'mix' => __('plans.categories.mix'),
                        ])
                        ->default('mix')
                        ->required(),
                    Select::make('badge_label')
                        ->label(__('plans.fields.badge_label'))
                        ->options([
                            'PACKAGE' => 'PACKAGE',
                            'MOST POPULAR' => 'MOST POPULAR',
                            'BEST VALUE' => 'BEST VALUE',
                        ])
                        ->nullable(),
                    Toggle::make('is_featured')->label(__('plans.fields.is_featured'))->default(false),
                    TextInput::make('gift_text.ar')->label(__('plans.fields.gift_ar'))->nullable(),
                    TextInput::make('gift_text.en')->label(__('plans.fields.gift_en'))->nullable(),
                    TextInput::make('joining_fee_halalas')->label(__('plans.fields.joining_fee'))->numeric()->default(0),
                    TextInput::make('tax_rate')->label(__('plans.fields.tax_rate'))->numeric()->default(15.00),
                    TextInput::make('grace_days')->label(__('plans.fields.grace_days'))->numeric()->default(3),
                    ColorPicker::make('color')->label(__('plans.fields.color'))->default('#E01B1B'),
                    Toggle::make('is_active')->label(__('plans.fields.is_active'))->default(true),
                ]),
        ]);
    }
}
