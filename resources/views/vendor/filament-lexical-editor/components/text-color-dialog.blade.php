@props(['ref' => '', 'title' => '', 'icon' => ''])
<div class="volt-editor__color">
    <button
        type="button"
        x-ref="{{ $ref }}"
        class="toolbar-item volt-editor__btn volt-editor__color-btn"
        aria-label="{{ $title }}"
        x-tooltip="'{{ $title }}'"
    >
        <i class="icon {{ $icon }}" aria-hidden="true"></i>
        <span class="volt-editor__swatch">
            <input
                type="text"
                x-ref="{{ $ref }}_input"
                data-coloris
                class="volt-editor__swatch-input"
                tabindex="-1"
                aria-label="{{ $title }}"
            />
        </span>
    </button>
</div>
