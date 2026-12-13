# 06 — UI, Blade Components & Accessibility Rules (WCAG 2.1 AA)

Standards for building accessible, maintainable, high-performance user interfaces using **Tailwind CSS v4 (CSS-first), Blade Primitives, Alpine.js, and Filament v4 Theme Customization**.

---

## 1. CSS-First Design System (Tailwind CSS v4)

Tailwind v4 shifts configuration from JavaScript (`tailwind.config.js`) into pure CSS `@theme` directives.

### Theme Tokens (`resources/css/app.css`)
```css
@import "tailwindcss";

@theme {
  --color-primary-50: #eef2ff;
  --color-primary-500: #6366f1;
  --color-primary-600: #4f46e5;
  --color-primary-700: #4338ca;

  --font-sans: 'Inter', system-ui, -apple-system, sans-serif;
  --font-arabic: 'Cairo', system-ui, -apple-system, sans-serif;
  --font-mono: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;

  --radius-sm: 0.25rem;
  --radius-md: 0.5rem;
  --radius-lg: 0.75rem;
}

/* RTL & Arabic default typography (Cairo) — never use !important so monospace & icon fonts stay intact */
:is([dir="rtl"], html[lang="ar"], :lang(ar)) {
  font-family: var(--font-arabic);
}

:is([dir="rtl"], html[lang="ar"], :lang(ar)) :is(code, pre, kbd, samp) {
  font-family: var(--font-mono);
}
```

- **CSS-First Tokens**: Define design tokens (colors, spacing, shadows, border radii) once in `@theme`.
- **RTL Logical Properties**: Use logical Tailwind properties (`ms-*`, `me-*`, `ps-*`, `pe-*`, `start-*`, `end-*`, `text-start`, `text-end`) instead of physical left/right utilities (`ml-*`, `mr-*`, `pl-*`, `pr-*`) for seamless Arabic/RTL layouts.

---

## 2. Reusable Blade UI Primitives

All guest, marketing, and portal views outside Filament must use encapsulated, atomic Blade components (`resources/views/components/ui/`):

```text
resources/views/components/
  ui/
    button.blade.php
    input.blade.php
    modal.blade.php
    card.blade.php
    badge.blade.php
    dropdown.blade.php
```

### Blade Component Encapsulation Rules
1. **Attributes Merging & Safe Variant Fallbacks**: Always use `$attributes->merge()` and safe fallbacks (`??`) so invalid props never throw undefined-key errors:
   ```blade
   {{-- resources/views/components/ui/button.blade.php --}}
   @props([
       'variant' => 'primary',
       'size' => 'md',
       'type' => 'button',
   ])

   @php
   $baseClasses = 'inline-flex items-center justify-center font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:opacity-50 disabled:pointer-events-none rounded-md';

   $variants = [
       'primary' => 'bg-primary-600 text-white hover:bg-primary-700 focus-visible:ring-primary-500',
       'secondary' => 'bg-gray-100 text-gray-900 hover:bg-gray-200 focus-visible:ring-gray-400 dark:bg-gray-800 dark:text-gray-100',
       'danger' => 'bg-red-600 text-white hover:bg-red-700 focus-visible:ring-red-500',
   ];

   $sizes = [
       'sm' => 'h-8 px-3 text-xs',
       'md' => 'h-10 px-4 text-sm',
       'lg' => 'h-12 px-6 text-base',
   ];

   $variantClasses = $variants[$variant] ?? $variants['primary'];
   $sizeClasses = $sizes[$size] ?? $sizes['md'];
   @endphp

   <button
       type="{{ $type }}"
       {{ $attributes->merge(['class' => "{$baseClasses} {$variantClasses} {$sizeClasses}"]) }}
   >
       {{ $slot }}
   </button>
   ```
2. **Zero In-View Eloquent Queries**: Blade files must never call `Model::query()`, `Model::all()`, or trigger lazy relationships. Pass all data from Controllers or Livewire components.

---

## 3. WCAG 2.1 AA Accessibility Standards (a11y)

All Blade components, Livewire views, and Filament customizations must satisfy WCAG 2.1 Level AA.

### 1. Semantic HTML & ARIA Landmarks
- Use native HTML landmarks (`<main>`, `<nav>`, `<header>`, `<footer>`, `<aside>`, `<section>`, `<button>`) instead of generic `<div>` wrappers.
- Never use `<div onclick="...">`. Always use `<button type="button">` or `<a href="...">`.
- Declare ARIA state attributes on interactive toggles:
  ```html
  <button
      type="button"
      @click="open = !open"
      :aria-expanded="open.toString()"
      aria-controls="mobile-navigation-menu"
      aria-label="Toggle Navigation Menu"
  >
  ```

### 2. Keyboard Navigation, Focus Trapping & Accessible Pagination
- **Visible Focus Rings**: Never remove `outline-none` without immediately providing a high-contrast replacement (`focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-primary-500`).
- **Keyboard Tab Order**: Maintain logical DOM order. Positive `tabindex` values (`tabindex="1"`) are forbidden; use only `tabindex="0"` or `tabindex="-1"`.
- **Focus Trap in Modals**: Trap focus inside open modals/drawers using Alpine's `x-trap.inert` and return focus to the trigger element on close.
- **Accessible Infinite Scroll**: In Filament tables and long lists, use explicit **"Load More" button mode** (`InfiniteScrollMode::Button`) rather than auto-scroll so keyboard users can reach footers and screen readers keep stable focus.

### 3. Screen Reader Text & Non-Visual Context
- Icon-only buttons must provide **one** accessible name—either `aria-label` or `<span class="sr-only">`, not both redundantly—and mark decorative icons with `aria-hidden="true"`:
  ```blade
  <button type="button" aria-label="{{ __('actions.close_dialog') }}">
      <x-heroicon-o-x-mark class="w-5 h-5" aria-hidden="true" />
  </button>
  ```
- Informative images require descriptive `alt` text. Purely decorative images must use `alt=""` and `aria-hidden="true"`.

### 4. Color Contrast Ratios
- **Text vs. Background**: Minimum **4.5:1** for regular text, **3:1** for large text (18pt+ or 14pt bold).
- **UI Components & Focus States**: Minimum **3:1** against adjacent colors.
- **Never Color-Only**: Status badges and validation errors must pair color with text labels and/or icons.

---

## 4. Internationalization (i18n) & RTL Bilingual Support

1. **No Hardcoded Strings**: Every user-facing label, placeholder, button, and error string must use Laravel's translation helpers: `{{ __('common.save') }}` or `@lang('auth.failed')`.
2. **Dynamic Root Attributes**:
   ```blade
   <html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
   ```
3. **Arabic Typography**: Standardize on **Cairo** across both Filament panels (`GoogleFontProvider`) and Tailwind `@theme` (`--font-arabic`), without `!important`.
