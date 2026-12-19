<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ViewField;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;
use Spatie\Permission\Models\Role;

class RoleForm
{
    public static function configure(Schema $schema, bool $readOnly = false): Schema
    {
        $isAr = app()->getLocale() === 'ar';

        return $schema
            ->columns(1)
            ->components([
                Section::make($isAr ? '1. تعريف الدور الوظيفي' : '1. Role Identification')
                    ->description($isAr
                        ? 'أدخل اسم المسمى الوظيفي ثم اضبط صلاحيات كل قسم وكل زر ونطاق بيانات بالأسفل.'
                        : 'Define the role title, then configure every department, button, report, export, and data scope below.')
                    ->icon('heroicon-o-shield-check')
                    ->schema([
                        TextInput::make('name')
                            ->label($isAr ? 'اسم الدور الوظيفي' : 'Role Name')
                            ->placeholder($isAr ? 'مثال: مشرف استقبال مسائي، أخصائي تغذية، محاسب فرع' : 'e.g. Evening Supervisor, Nutrition Specialist')
                            ->required()
                            ->maxLength(125)
                            ->disabled($readOnly)
                            ->unique(
                                table: Role::class,
                                column: 'name',
                                ignoreRecord: true,
                                modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('guard_name', 'web'),
                            ),
                    ]),

                Section::make($isAr ? '2. مصفوفة الصلاحيات الشاملة (Master-Detail)' : '2. Comprehensive Permission Builder (Master-Detail)')
                    ->description($isAr
                        ? 'اختر قسماً من القائمة الجانبية، أو انسخ من قالب دور جاهز، أو استخدم أزرار المستوى السريع (بدون / عرض / تشغيل / كامل).'
                        : 'Pick a department on the side, clone from a role template, or apply quick tiers (None / View / Operate / Full).')
                    ->icon('heroicon-o-squares-2x2')
                    ->schema([
                        ViewField::make('permission_keys')
                            ->hiddenLabel()
                            ->default([])
                            ->dehydrated(true)
                            ->view('filament.forms.components.role-permission-builder')
                            ->viewData([
                                'isReadOnly' => $readOnly,
                            ]),
                    ]),
            ]);
    }
}
