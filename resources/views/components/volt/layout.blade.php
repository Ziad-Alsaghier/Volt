@props([
    'title' => 'VOLT GYM — Executive Command',
    'active' => 'dashboard',
    'branch' => 'Riyadh Flagship - Al Olaya',
    'terminalId' => 'RYD-01',
])

@php
$tacticalNav = [
    ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'dashboard', 'href' => route('volt.dashboard')],
    ['key' => 'front-desk', 'label' => 'Front Desk Check-in', 'icon' => 'nfc', 'href' => '#front-desk'],
    ['key' => 'members', 'label' => 'Members Directory', 'icon' => 'group', 'href' => '#members'],
    ['key' => 'subscriptions', 'label' => 'Subscriptions', 'icon' => 'card_membership', 'href' => '#subscriptions'],
    ['key' => 'plans', 'label' => 'Plans & Features', 'icon' => 'military_tech', 'href' => '#plans'],
    ['key' => 'freeze-center', 'label' => 'Freeze Center', 'icon' => 'ac_unit', 'href' => '#freeze-center'],
    ['key' => 'attendance', 'label' => 'Attendance & Heatmap', 'icon' => 'grid_view', 'href' => '#attendance'],
    ['key' => 'pos', 'label' => 'POS & Payments', 'icon' => 'point_of_sale', 'href' => '#pos'],
];

$governanceNav = [
    ['key' => 'staff', 'label' => 'Staff & RBAC', 'icon' => 'badge', 'href' => '#staff'],
    ['key' => 'settings', 'label' => 'System Settings', 'icon' => 'tune', 'href' => '#settings'],
];
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" class="dark">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
    <title>{{ $title }}</title>

    {{-- Prevent flash of wrong theme/dir before Vite bundle runs --}}
    <script>
        (() => {
            const theme = localStorage.getItem('volt_theme') || 'dark';
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            document.documentElement.classList.toggle('dark', theme === 'dark' || (theme === 'system' && prefersDark));
            const dir = localStorage.getItem('volt_dir');
            if (dir === 'rtl' || dir === 'ltr') {
                document.documentElement.setAttribute('dir', dir);
                document.documentElement.setAttribute('lang', dir === 'rtl' ? 'ar' : 'en');
            }
        })();
    </script>

    {{-- Deduplicated Fonts: Barlow Condensed, Inter, Cairo (Arabic), Material Symbols --}}
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700;800&family=Cairo:wght@400;600;700;800&family=Inter:wght@400;500;600;700&family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,400..700,0..1,-50..200&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-surface text-on-surface antialiased overflow-x-hidden selection:bg-primary-container selection:text-on-primary-container">
    {{-- Mobile Off-Canvas Backdrop --}}
    <div
        id="volt-backdrop"
        class="fixed inset-0 z-40 hidden bg-black/70 backdrop-blur-xs lg:hidden"
        aria-hidden="true"
    ></div>

    {{-- Responsive Sidebar Navigation (Drawer on <lg, Persistent Rail on lg+) --}}
    <aside
        id="volt-sidebar"
        data-open="false"
        aria-label="Primary Navigation"
        class="fixed inset-y-0 start-0 z-50 flex w-72 flex-col justify-between bg-surface-lowest border-e border-primary-container/25 transition-transform duration-200 -translate-x-full rtl:translate-x-full data-[open=true]:translate-x-0 lg:translate-x-0 lg:rtl:translate-x-0"
    >
        <div class="flex flex-col overflow-y-auto">
            {{-- Brand Header --}}
            <div class="flex h-16 shrink-0 items-center justify-between px-5 border-b border-primary-container/20">
                <a href="{{ route('volt.dashboard') }}" class="flex items-center gap-2.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-container">
                    <div class="h-9 w-9 overflow-hidden rounded-xl bg-[#121215] ring-1 ring-zinc-300 dark:ring-[#E01B1B]/50 shadow-md">
                        <picture>
                            <source srcset="{{ asset('images/brand/logo-mark-128.webp') }}" type="image/webp" />
                            <img src="{{ asset('images/brand/logo-mark-128.png') }}" alt="VOLT GYM" class="h-full w-full object-cover" />
                        </picture>
                    </div>
                    <div class="flex flex-col">
                        <span class="font-display text-2xl font-extrabold uppercase tracking-wider text-on-surface leading-none">
                            VOLT<span class="text-primary-container">GYM</span>
                        </span>
                        <span class="font-display text-[11px] font-semibold uppercase tracking-widest text-outline">
                            High Performance OS
                        </span>
                    </div>
                </a>

                <button
                    id="volt-drawer-close"
                    type="button"
                    aria-label="Close Navigation"
                    class="flex h-11 w-11 items-center justify-center text-on-surface-variant hover:text-on-surface lg:hidden focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-container"
                >
                    <span class="material-symbols-outlined text-xl" aria-hidden="true">close</span>
                </button>
            </div>

            {{-- Tactical Ops Nav --}}
            <div class="px-4 pt-4 pb-1">
                <span class="px-2 font-display text-[11px] font-semibold uppercase tracking-widest text-outline">
                    Tactical Ops
                </span>
            </div>

            <nav class="flex flex-col gap-1 px-2" aria-label="Tactical Operations">
                @foreach ($tacticalNav as $item)
                    @php $isActive = $active === $item['key']; @endphp
                    <a
                        href="{{ $item['href'] }}"
                        @if ($isActive) aria-current="page" @endif
                        class="flex min-h-11 items-center gap-3 px-3 py-2 font-display text-sm uppercase tracking-wider transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-container {{ $isActive ? 'bg-surface-high text-on-surface border-s-2 border-primary-container font-bold' : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface font-semibold' }}"
                    >
                        <span class="material-symbols-outlined text-lg" aria-hidden="true">{{ $item['icon'] }}</span>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach

                <div class="mt-3 mb-1 px-2">
                    <span class="font-display text-[11px] font-semibold uppercase tracking-widest text-outline">
                        Governance
                    </span>
                </div>

                @foreach ($governanceNav as $item)
                    @php $isActive = $active === $item['key']; @endphp
                    <a
                        href="{{ $item['href'] }}"
                        @if ($isActive) aria-current="page" @endif
                        class="flex min-h-11 items-center gap-3 px-3 py-2 font-display text-sm uppercase tracking-wider transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-container {{ $isActive ? 'bg-surface-high text-on-surface border-s-2 border-primary-container font-bold' : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface font-semibold' }}"
                    >
                        <span class="material-symbols-outlined text-lg" aria-hidden="true">{{ $item['icon'] }}</span>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>
        </div>

        {{-- Terminal Footer Status --}}
        <div class="p-4 border-t border-primary-container/20 bg-surface-lowest">
            <div class="flex items-center justify-between bg-surface-low border border-volt-border px-3 py-2">
                <div class="flex flex-col">
                    <span class="font-display text-[11px] font-semibold uppercase tracking-wider text-outline">Terminal ID</span>
                    <span class="font-display text-lg font-bold uppercase tracking-wider text-on-surface">{{ $terminalId }}</span>
                </div>
                <span class="h-2.5 w-2.5 bg-primary-container volt-glow-red" aria-label="Terminal Online"></span>
            </div>
        </div>
    </aside>

    {{-- Main Workspace Column --}}
    <div class="flex min-h-screen flex-col lg:ps-72">
        {{-- Sticky Responsive Topbar --}}
        <header class="sticky top-0 z-30 h-16 bg-surface-lowest/95 backdrop-blur-md border-b border-primary-container/25">
            <div class="flex h-full w-full items-center justify-between gap-2 sm:gap-4 px-4 lg:px-6">
                {{-- Left/Start: Drawer Trigger + Branch + Sync --}}
                <div class="flex items-center gap-2 sm:gap-3 min-w-0">
                    <button
                        id="volt-drawer-open"
                        type="button"
                        aria-label="Open Navigation"
                        aria-controls="volt-sidebar"
                        aria-expanded="false"
                        class="flex h-11 w-11 shrink-0 items-center justify-center border border-volt-border bg-surface-low text-on-surface hover:border-primary-container lg:hidden focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-container"
                    >
                        <span class="material-symbols-outlined text-xl" aria-hidden="true">menu</span>
                    </button>

                    <div class="flex items-center gap-1.5 bg-surface-low border border-volt-border px-2.5 py-1.5 min-w-0">
                        <span class="material-symbols-outlined text-base text-primary-container shrink-0" aria-hidden="true">location_on</span>
                        <span class="truncate font-display text-xs sm:text-sm font-semibold uppercase tracking-wider text-on-surface">
                            {{ $branch }}
                        </span>
                    </div>

                    <div class="hidden xl:flex items-center gap-2 bg-surface-low border border-volt-border px-2.5 py-1.5">
                        <span class="h-2 w-2 rounded-full bg-secondary-container animate-pulse" aria-hidden="true"></span>
                        <span class="font-display text-[11px] font-semibold uppercase tracking-wider text-on-surface">
                            Online — All Syncs Current
                        </span>
                    </div>
                </div>

                {{-- Center: Command Search (Desktop/Tablet) --}}
                <div class="hidden md:flex flex-1 max-w-md">
                    <button
                        type="button"
                        class="group flex w-full items-center justify-between bg-surface-low border border-volt-border px-3 py-1.5 text-on-surface-variant hover:border-primary-container hover:text-on-surface transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-container"
                    >
                        <span class="flex items-center gap-2 text-xs">
                            <span class="material-symbols-outlined text-base text-outline group-hover:text-primary-container" aria-hidden="true">search</span>
                            <span>Search command, athlete, RFID...</span>
                        </span>
                        <kbd class="bg-surface-highest px-1.5 py-0.5 font-mono text-[11px] uppercase text-on-surface">Ctrl+K</kbd>
                    </button>
                </div>

                {{-- Right/End: Quick Action + RTL Toggle + Theme Switcher + Profile --}}
                <div class="flex items-center gap-2 shrink-0">
                    <x-volt.button variant="primary" size="sm" class="hidden sm:inline-flex">
                        <span class="material-symbols-outlined text-base" aria-hidden="true">add</span>
                        <span>Action</span>
                    </x-volt.button>

                    {{-- RTL / LTR Bilingual Preview Switcher --}}
                    <button
                        type="button"
                        data-dir-toggle
                        aria-label="Toggle Arabic RTL Layout"
                        aria-pressed="false"
                        class="flex h-9 items-center gap-1 border border-volt-border bg-surface-low px-2 font-display text-xs font-bold uppercase text-on-surface hover:border-secondary-container transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-container"
                    >
                        <span class="material-symbols-outlined text-sm text-secondary-container" aria-hidden="true">translate</span>
                        <span data-dir-label>EN</span>
                    </button>

                    {{-- Dark / Light / System Switcher --}}
                    <div class="flex items-center border border-volt-border bg-surface-low p-0.5" role="group" aria-label="Color Theme">
                        <button type="button" data-theme-btn="dark" aria-label="Dark Mode" aria-pressed="true" class="flex h-8 w-8 items-center justify-center transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-container">
                            <span class="material-symbols-outlined text-sm" aria-hidden="true">dark_mode</span>
                        </button>
                        <button type="button" data-theme-btn="light" aria-label="Light Mode" aria-pressed="false" class="flex h-8 w-8 items-center justify-center transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-container">
                            <span class="material-symbols-outlined text-sm" aria-hidden="true">light_mode</span>
                        </button>
                        <button type="button" data-theme-btn="system" aria-label="System Theme" aria-pressed="false" class="hidden sm:flex h-8 w-8 items-center justify-center transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-container">
                            <span class="material-symbols-outlined text-sm" aria-hidden="true">desktop_windows</span>
                        </button>
                    </div>

                    {{-- Operator Badge --}}
                    <div class="hidden sm:flex items-center gap-2 ps-1">
                        <div class="flex h-8 w-8 items-center justify-center bg-surface-high border border-primary-container font-display text-xs font-extrabold text-on-surface">
                            TM
                        </div>
                        <div class="hidden xl:flex flex-col leading-tight">
                            <span class="font-display text-xs font-bold uppercase text-on-surface">Tariq Mansour</span>
                            <span class="font-display text-[11px] uppercase text-outline">Ops Director</span>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        {{-- Page Content --}}
        <main class="relative flex-1 w-full bg-surface">
            {{-- Subtle Obsidian Ambient Glow --}}
            <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
                <div class="absolute -top-32 end-1/4 h-96 w-96 rounded-full bg-primary-container/10 blur-3xl"></div>
                <div class="absolute top-1/2 start-0 h-80 w-80 rounded-full bg-secondary-container/5 blur-3xl"></div>
            </div>

            <div class="relative mx-auto flex w-full flex-col gap-5 sm:gap-6 px-4 py-5 sm:px-6 lg:px-8 lg:py-6">
                {{ $slot }}
            </div>
        </main>
    </div>
</body>
</html>
