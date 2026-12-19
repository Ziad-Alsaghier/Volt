<?php

declare(strict_types=1);

namespace App\Filament\Resources\Addons\Schemas;

use App\Enums\AddonCategory;
use App\Models\GymClass;
use App\Models\User;
use App\Support\VoltLexicalEditor;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class AddonForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('addons.sections.basics'))
                ->columns(2)
                ->schema([
                    Select::make('category')
                        ->label(__('addons.fields.category'))
                        ->options(AddonCategory::class)
                        ->default(AddonCategory::Classes->value)
                        ->live()
                        ->required(),
                    Toggle::make('is_active')
                        ->label(__('plans.fields.is_active'))
                        ->default(true),
                    TextInput::make('name.ar')
                        ->label(__('members.fields.name_ar'))
                        ->required()
                        ->maxLength(120),
                    TextInput::make('name.en')
                        ->label(__('members.fields.name_en'))
                        ->required()
                        ->maxLength(120),
                    Textarea::make('description.ar')
                        ->label(__('addons.fields.description_ar'))
                        ->rows(2),
                    Textarea::make('description.en')
                        ->label(__('addons.fields.description_en'))
                        ->rows(2),
                ]),

            Section::make(__('addons.sections.pricing_quotas'))
                ->columns(4)
                ->schema([
                    TextInput::make('price_egp')
                        ->label(__('addons.fields.price_egp'))
                        ->numeric()
                        ->minValue(0)
                        ->step('0.01')
                        ->suffix(fn (): string => config('volt.currency_symbol', 'ج.م'))
                        ->formatStateUsing(fn ($record): float => $record ? round($record->price_halalas / 100, 2) : 0.0)
                        ->dehydrated(false)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn ($state, callable $set) => $set('price_halalas', (int) round(((float) $state) * 100)))
                        ->required(),
                    TextInput::make('price_halalas')
                        ->label(__('plans.fields.price_halalas'))
                        ->numeric()
                        ->minValue(0)
                        ->default(0)
                        ->required(),
                    TextInput::make('sessions_count')
                        ->label(__('addons.fields.sessions_count'))
                        ->numeric()
                        ->minValue(1)
                        ->placeholder(__('addons.fields.unlimited_hint')),
                    TextInput::make('duration_days')
                        ->label(__('addons.fields.duration_days'))
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(730)
                        ->default(30)
                        ->required(),
                    TextInput::make('session_duration_minutes')
                        ->label(__('addons.fields.session_duration_minutes'))
                        ->numeric()
                        ->minValue(10)
                        ->maxValue(240)
                        ->default(60),
                    Select::make('default_trainer_id')
                        ->label(__('addons.fields.default_trainer'))
                        ->options(fn (): array => User::query()->excludeSupport()->where('is_active', true)->pluck('name', 'id')->all())
                        ->searchable()
                        ->preload(),
                    ColorPicker::make('color')
                        ->label(__('addons.fields.color'))
                        ->default('#E01B1B'),
                ]),

            Section::make(__('addons.sections.classes_details'))
                ->columns(2)
                ->visible(fn (Get $get): bool => self::currentCategory($get('category')) === AddonCategory::Classes)
                ->schema([
                    Select::make('metadata.class_level')
                        ->label(__('addons.details.class_level'))
                        ->options([
                            'beginner' => __('addons.levels.beginner'),
                            'intermediate' => __('addons.levels.intermediate'),
                            'advanced' => __('addons.levels.advanced'),
                            'all' => __('addons.levels.all'),
                        ])
                        ->default('all'),
                    Select::make('metadata.allowed_class_ids')
                        ->label(__('addons.details.allowed_classes'))
                        ->multiple()
                        ->options(fn (): array => GymClass::query()->where('is_active', true)->get()->mapWithKeys(
                            fn (GymClass $c): array => [$c->id => $c->getTranslation('name', app()->getLocale())]
                        )->all())
                        ->searchable(),
                ]),

            Section::make(__('addons.sections.coaching_details'))
                ->columns(2)
                ->visible(fn (Get $get): bool => self::currentCategory($get('category')) === AddonCategory::Coaching)
                ->schema([
                    Select::make('metadata.training_goal')
                        ->label(__('addons.details.training_goal'))
                        ->options([
                            'hypertrophy' => __('addons.goals.hypertrophy'),
                            'fat_loss' => __('addons.goals.fat_loss'),
                            'strength' => __('addons.goals.strength'),
                            'rehab' => __('addons.goals.rehab'),
                            'conditioning' => __('addons.goals.conditioning'),
                        ]),
                    TextInput::make('metadata.sessions_per_week')
                        ->label(__('addons.details.sessions_per_week'))
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(7)
                        ->default(3),
                    VoltLexicalEditor::make('metadata.workout_focus', compact: true)
                        ->label(__('addons.details.workout_focus')),
                ]),

            Section::make(__('addons.sections.nutrition_details'))
                ->columns(2)
                ->visible(fn (Get $get): bool => self::currentCategory($get('category')) === AddonCategory::Nutrition)
                ->schema([
                    Select::make('metadata.diet_type')
                        ->label(__('addons.details.diet_type'))
                        ->options([
                            'balanced' => __('addons.diets.balanced'),
                            'low_carb' => __('addons.diets.low_carb'),
                            'high_protein' => __('addons.diets.high_protein'),
                            'keto' => __('addons.diets.keto'),
                            'bulking' => __('addons.diets.bulking'),
                            'cutting' => __('addons.diets.cutting'),
                        ]),
                    Toggle::make('metadata.includes_inbody')
                        ->label(__('addons.details.includes_inbody'))
                        ->default(true),
                    TextInput::make('metadata.check_in_frequency_days')
                        ->label(__('addons.details.check_in_frequency_days'))
                        ->numeric()
                        ->minValue(3)
                        ->maxValue(30)
                        ->default(14),
                    VoltLexicalEditor::make('metadata.default_guidelines')
                        ->label(__('addons.details.default_guidelines')),
                ]),
        ]);
    }

    private static function currentCategory(mixed $value): ?AddonCategory
    {
        if ($value instanceof AddonCategory) {
            return $value;
        }

        return is_string($value) ? AddonCategory::tryFrom($value) : null;
    }
}
