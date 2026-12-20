@props(['activeOption' => 'none' , 'disableOption' => 'none' ,'ref' => '' , 'rtlRef' => null, 'title' => '' , 'rtlTitle' => null, 'shortcut' => '', 'rtlShortcut' => null , 'icon' => '' , 'rtlIcon' => null , 'class' => 'spaced' , 'iconClass' => 'icon' , ])
@php
    $isRtl = __('filament-lexical-editor::lexical-editor.direction') === 'rtl';
    $resolvedRef = $isRtl && $rtlRef !== null ? $rtlRef : $ref;
    $resolvedTitle = $isRtl && $rtlTitle !== null ? $rtlTitle : $title;
    $resolvedShortcut = $isRtl && $rtlShortcut !== null ? $rtlShortcut : $shortcut;
    $resolvedIcon = $isRtl && $rtlIcon !== null ? $rtlIcon : $icon;
    $tooltip = filled($resolvedShortcut) ? "{$resolvedTitle} ({$resolvedShortcut})" : $resolvedTitle;
@endphp
<button
    type="button"
    class="toolbar-item volt-editor__btn {{ $class }}"
    x-ref="{{ $resolvedRef }}"
    aria-label="{{ $resolvedTitle }}"
    x-tooltip="'{{ $tooltip }}'"
    @if ($activeOption !== 'none')
        :class="{ 'active': toolbarState.{{ $activeOption }} }"
        :aria-pressed="toolbarState.{{ $activeOption }} ? 'true' : 'false'"
    @endif
    @if ($disableOption !== 'none')
        x-bind:disabled="toolbarState.{{ $disableOption }}"
    @endif
>
    <i class="{{ $iconClass }} {{ $resolvedIcon }}" aria-hidden="true"></i>
</button>
