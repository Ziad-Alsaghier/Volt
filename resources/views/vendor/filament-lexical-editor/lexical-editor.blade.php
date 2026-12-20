@php
    use Filament\Support\Facades\FilamentAsset;
    use Malzariey\FilamentLexicalEditor\Enums\ToolbarItem;

    $statePath = $getStatePath();

    /**
     * Toolbar groups, in the order they read: history, block type, inline marks, lists,
     * alignment, insert, typeface, colour, utilities. Items are bucketed from the field's
     * enabled toolbars and rendered group by group, so the visual order never depends on
     * the preset order and is identical in RTL and LTR (flex follows the writing mode).
     *
     * data-tier drives the container queries in theme.css: higher tiers move into the
     * overflow menu as the editor gets narrower, so the row never wraps or overlaps.
     */
    $groupOrder = ['history', 'block', 'marks', 'lists', 'align', 'insert', 'font', 'color', 'util'];

    $groupTier = [
        'history' => 2,
        'marks' => 1,
        'lists' => 1,
        'block' => 2,
        'align' => 3,
        'insert' => 4,
        'font' => 5,
        'color' => 5,
        'util' => 5,
    ];

    $groupLabel = [
        'history' => __('notes.editor.groups.history'),
        'block' => __('notes.editor.groups.block'),
        'marks' => __('notes.editor.groups.marks'),
        'lists' => __('notes.editor.groups.lists'),
        'align' => __('notes.editor.groups.align'),
        'insert' => __('notes.editor.groups.insert'),
        'font' => __('notes.editor.groups.font'),
        'color' => __('notes.editor.groups.color'),
        'util' => __('notes.editor.groups.util'),
    ];

    $itemGroup = [
        'UNDO' => 'history', 'REDO' => 'history',
        'NORMAL' => 'block', 'H1' => 'block', 'H2' => 'block', 'H3' => 'block',
        'H4' => 'block', 'H5' => 'block', 'H6' => 'block',
        'BOLD' => 'marks', 'ITALIC' => 'marks', 'UNDERLINE' => 'marks', 'STRIKETHROUGH' => 'marks',
        'ICODE' => 'marks', 'SUBSCRIPT' => 'marks', 'SUPERSCRIPT' => 'marks',
        'LOWERCASE' => 'marks', 'UPPERCASE' => 'marks', 'CAPITALIZE' => 'marks',
        'BULLET' => 'lists', 'NUMBERED' => 'lists', 'QUOTE' => 'lists', 'CODE' => 'lists',
        'INDENT' => 'lists', 'OUTDENT' => 'lists',
        'LEFT' => 'align', 'CENTER' => 'align', 'RIGHT' => 'align', 'JUSTIFY' => 'align',
        'START' => 'align', 'END' => 'align',
        'LINK' => 'insert', 'HR' => 'insert', 'IMAGE' => 'insert',
        'FONT_FAMILY' => 'font', 'FONT_SIZE' => 'font',
        'TEXT_COLOR' => 'color', 'BACKGROUND_COLOR' => 'color',
        'CLEAR' => 'util',
    ];

    $buckets = [];

    foreach ($getEnabledToolbars() as $toolbarItem) {
        $item = $toolbarItem instanceof ToolbarItem ? $toolbarItem : ToolbarItem::from($toolbarItem);

        if ($item === ToolbarItem::DIVIDER) {
            continue;
        }

        $buckets[$itemGroup[$item->name] ?? 'insert'][] = $item;
    }

    $editorId = 'volt-editor-'.str_replace(['.', '[', ']'], '-', $statePath);
    $toolbarId = $editorId.'-toolbar';
    $renderedGroups = 0;
@endphp

<x-dynamic-component
    :component="$getFieldWrapperView()"
    :field="$field"
>
    <div
        @class([
            'lexical-editor volt-editor rounded-md relative text-gray-950 bg-white shadow-sm ring-1 dark:bg-white/5 dark:text-white',
            'ring-gray-950/10 dark:ring-white/20' => ! $errors->has($statePath),
            'ring-danger-600 dark:ring-danger-600' => $errors->has($statePath),
        ])
    >
        <div
            x-load="visible"
            x-load-src="{{ FilamentAsset::getAlpineComponentSrc('lexical-component', 'malzariey/filament-lexical-editor') }}"
            x-data="lexicalComponent({
                    state: $wire.{{ $applyStateBindingModifiers("\$entangle('{$statePath}')") }},
                    enabledToolbars: @js($getEnabledToolbars())
            })"
            wire:ignore
            class="editor-shell w-full"
        >
            <div class="volt-editor__toolbar-shell">
                {{-- CSS-only disclosure: the checkbox toggles the overflow groups without
                     depending on Alpine, so it keeps working inside the x-load component. --}}
                <input
                    type="checkbox"
                    id="{{ $editorId }}-more"
                    class="volt-editor__more-toggle"
                    aria-label="{{ __('notes.editor.more_tools') }}"
                    aria-controls="{{ $toolbarId }}"
                />
                <div
                    id="{{ $toolbarId }}"
                    class="toolbar volt-editor__toolbar"
                    role="toolbar"
                    aria-orientation="horizontal"
                    aria-label="{{ __('notes.editor.toolbar') }}"
                >
                    <div class="volt-editor__groups">
                    @foreach ($groupOrder as $groupKey)
                        @php
                            $items = $buckets[$groupKey] ?? [];
                        @endphp

                        @continue($items === [])

                        @if ($renderedGroups > 0)
                            <span class="volt-editor__sep" data-tier="{{ $groupTier[$groupKey] }}" aria-hidden="true"></span>
                        @endif

                        <div
                            class="volt-editor__group"
                            data-group="{{ $groupKey }}"
                            data-tier="{{ $groupTier[$groupKey] }}"
                            role="group"
                            aria-label="{{ $groupLabel[$groupKey] }}"
                        >
                            @foreach ($items as $item)
                                <x-filament-lexical-editor::toolbar :toolbar="$item"/>
                            @endforeach
                        </div>

                        @php
                            $renderedGroups++;
                        @endphp
                    @endforeach
                    </div>

                    <label
                        for="{{ $editorId }}-more"
                        class="toolbar-item volt-editor__btn volt-editor__more"
                        title="{{ __('notes.editor.more_tools') }}"
                    >
                        <svg class="volt-editor__more-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <circle cx="4" cy="10" r="1.6"/>
                            <circle cx="10" cy="10" r="1.6"/>
                            <circle cx="16" cy="10" r="1.6"/>
                        </svg>
                        <span class="volt-editor__visually-hidden">{{ __('notes.editor.more_tools') }}</span>
                    </label>
                </div>
            </div>

            <div class="editor-container tree-view">
                <div class="editor-scroller">
                    <div x-ref="editor"
                         @link-clicked="showLinkEditorDialog( $event.detail.target,$event.detail.url, false)"
                         @link-created="showLinkEditorDialog( $event.detail.target, $event.detail.url,)"
                         @close-link-editor-dialog="closeLinkEditorDialog()"
                         class="editor"
                         contenteditable="true" role="textbox" spellcheck="true" aria-multiline="true"
                         @if ($label = $getLabel()) aria-label="{{ $label }}" @endif
                         aria-placeholder="{{ __('notes.editor.placeholder') }}"
                         data-lexical-editor="true">
                    </div>
                </div>
            </div>

            <x-filament-lexical-editor::dialogs/>
        </div>
    </div>
</x-dynamic-component>
