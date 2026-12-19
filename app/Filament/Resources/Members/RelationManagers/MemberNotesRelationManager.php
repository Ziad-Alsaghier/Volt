<?php

declare(strict_types=1);

namespace App\Filament\Resources\Members\RelationManagers;

use App\Enums\MemberNoteType;
use App\Models\Member;
use App\Models\MemberAddon;
use App\Models\MemberNote;
use App\Support\SafeHtml;
use App\Support\VoltLexicalEditor;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class MemberNotesRelationManager extends RelationManager
{
    protected static string $relationship = 'richNotes';

    public static function getTitle($ownerRecord, string $pageClass): string
    {
        return __('notes.plural');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('type')
                ->label(__('notes.fields.type'))
                ->options(MemberNoteType::class)
                ->default(MemberNoteType::NutritionGuidelines->value)
                ->required(),
            Select::make('member_addon_id')
                ->label(__('notes.fields.linked_addon'))
                ->options(fn (): array => MemberAddon::query()
                    ->with('addon')
                    ->where('member_id', $this->getOwnerRecord()->id)
                    ->latest('id')
                    ->get()
                    ->mapWithKeys(fn (MemberAddon $ma): array => [
                        $ma->id => $ma->code.' — '.$ma->addon?->getTranslation('name', app()->getLocale()),
                    ])->all())
                ->placeholder(__('notes.fields.no_addon')),
            TextInput::make('title')
                ->label(__('notes.fields.title'))
                ->required()
                ->maxLength(160)
                ->columnSpanFull(),
            Toggle::make('is_pinned')
                ->label(__('notes.fields.is_pinned'))
                ->default(false),
            VoltLexicalEditor::make('content')
                ->label(__('notes.fields.content'))
                ->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['author', 'memberAddon.addon'])->latest('is_pinned')->latest('id'))
            ->columns([
                IconColumn::make('is_pinned')
                    ->label(__('notes.fields.is_pinned'))
                    ->boolean()
                    ->trueIcon('heroicon-s-bookmark')
                    ->falseIcon('heroicon-o-bookmark')
                    ->trueColor('warning')
                    ->falseColor('gray'),
                TextColumn::make('type')
                    ->label(__('notes.fields.type'))
                    ->badge(),
                TextColumn::make('title')
                    ->label(__('notes.fields.title'))
                    ->weight('semibold')
                    ->searchable()
                    ->description(fn (MemberNote $record): string => SafeHtml::plainExcerpt($record->content, 90)),
                TextColumn::make('memberAddon.code')
                    ->label(__('notes.fields.linked_addon'))
                    ->fontFamily('mono')
                    ->placeholder('—'),
                TextColumn::make('author.name')
                    ->label(__('notes.fields.author'))
                    ->placeholder('—'),
                TextColumn::make('created_at')
                    ->label(__('members.profile.joined'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label(__('notes.fields.type'))
                    ->options(MemberNoteType::class),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label(__('notes.actions.create'))
                    ->modalWidth('4xl')
                    ->mutateFormDataUsing(function (array $data): array {
                        /** @var Member $member */
                        $member = $this->getOwnerRecord();
                        $data['branch_id'] = $member->branch_id;
                        $data['author_id'] = auth()->id();

                        return $data;
                    }),
            ])
            ->recordActions([
                Action::make('view_note')
                    ->label(__('notes.actions.preview'))
                    ->icon('heroicon-o-eye')
                    ->button()
                    ->size('xs')
                    ->color('info')
                    ->modalWidth('3xl')
                    ->modalHeading(fn (MemberNote $record): string => $record->title.' — '.$record->type->getLabel())
                    ->modalContent(fn (MemberNote $record): HtmlString => new HtmlString(
                        '<div class="volt-rich-content p-4 rounded-xl border border-zinc-200 dark:border-white/10 bg-zinc-50 dark:bg-black/30">'
                        .$record->safeContent()
                        .'</div>'
                    ))
                    ->modalSubmitAction(false),
                Action::make('toggle_pin')
                    ->label(fn (MemberNote $record): string => $record->is_pinned ? __('notes.actions.unpin') : __('notes.actions.pin'))
                    ->icon('heroicon-o-bookmark')
                    ->button()
                    ->size('xs')
                    ->color(fn (MemberNote $record): string => $record->is_pinned ? 'warning' : 'gray')
                    ->action(fn (MemberNote $record) => $record->update(['is_pinned' => ! $record->is_pinned])),
                ActionGroup::make([
                    EditAction::make()->modalWidth('4xl'),
                    DeleteAction::make(),
                ]),
            ]);
    }
}
