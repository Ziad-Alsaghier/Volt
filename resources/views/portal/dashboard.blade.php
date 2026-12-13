<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" class="dark">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
    <title>VOLT GYM — {{ $member->getTranslation('name', app()->getLocale()) }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;800&family=Cairo:wght@400;600;700;800&family=Inter:wght@400;600;700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-surface text-on-surface pb-12">
    <header class="sticky top-0 z-30 bg-surface-lowest border-b border-primary-container/25 px-4 py-3 flex items-center justify-between">
        <div class="flex items-center gap-2.5">
            <div class="h-9 w-9 overflow-hidden rounded-lg bg-[#121215] ring-1 ring-zinc-300 dark:ring-[#E01B1B]/50 shadow">
                <picture>
                    <source srcset="{{ asset('images/brand/logo-mark-128.webp') }}" type="image/webp" />
                    <img src="{{ asset('images/brand/logo-mark-128.png') }}" alt="VOLT GYM" class="h-full w-full object-cover" />
                </picture>
            </div>
            <div class="font-display text-2xl font-extrabold uppercase tracking-wider">
                VOLT<span class="text-primary-container">GYM</span>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('volt.locale', ['locale' => app()->getLocale() === 'ar' ? 'en' : 'ar']) }}" class="min-h-10 px-3 inline-flex items-center text-xs font-bold border border-volt-border">
                {{ app()->getLocale() === 'ar' ? 'EN' : 'AR' }}
            </a>
            <form method="POST" action="{{ route('portal.logout') }}">
                @csrf
                <x-volt.button type="submit" variant="secondary" size="sm">{{ __('modules.portal.logout') }}</x-volt.button>
            </form>
        </div>
    </header>

    <main class="mx-auto max-w-lg p-4 space-y-5">
        @if (session('status'))
            <div class="border border-emerald-500 bg-emerald-500/15 p-3 text-sm text-emerald-400" role="status">
                {{ session('status') }}
            </div>
        @endif

        {{-- Member Identity & QR Pass --}}
        <x-volt.card accent="red" :chamfer="true" class="space-y-4">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h1 class="font-display text-2xl font-extrabold">{{ $member->getTranslation('name', app()->getLocale()) }}</h1>
                    <p class="font-mono text-xs text-outline">{{ $member->member_code }} · {{ $member->branch?->getTranslation('name', app()->getLocale()) }}</p>
                </div>
                <x-volt.badge :variant="$member->status->value === 'frozen' ? 'frozen' : 'active'" :pulse="true">
                    {{ $member->status->getLabel() }}
                </x-volt.badge>
            </div>

            @if ($member->latestSubscription)
                <div class="bg-surface-lowest border border-volt-border p-3 flex items-center justify-between">
                    <div>
                        <div class="text-xs text-outline">{{ __('plans.singular') }}</div>
                        <div class="font-bold">{{ $member->latestSubscription->plan?->getTranslation('name', app()->getLocale()) }}</div>
                    </div>
                    <div class="text-end">
                        <div class="font-display text-2xl font-extrabold text-primary-container">{{ $member->latestSubscription->daysRemaining() }}</div>
                        <div class="text-[11px] uppercase text-outline">{{ __('checkin.days_left') }}</div>
                    </div>
                </div>
            @endif
        </x-volt.card>

        {{-- Request Freeze --}}
        <x-volt.card accent="ice" class="space-y-3">
            <h2 class="font-display text-lg font-bold uppercase">{{ __('modules.portal.request_freeze') }}</h2>
            <form method="POST" action="{{ route('portal.freeze.store') }}" class="space-y-3">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <x-volt.input name="starts_at" type="date" :label="__('subscriptions.fields.starts_at')" required :error="$errors->first('starts_at')" />
                    <x-volt.input name="ends_at" type="date" :label="__('subscriptions.fields.ends_at')" required :error="$errors->first('ends_at')" />
                </div>
                <div>
                    <label for="freeze-reason" class="block font-display text-xs uppercase text-outline mb-1">{{ __('freeze.fields.reason') }}</label>
                    <select id="freeze-reason" name="reason" class="w-full min-h-10 bg-surface-lowest border border-volt-border px-3 text-sm">
                        <option value="travel">{{ __('freeze.reasons.travel') }}</option>
                        <option value="medical">{{ __('freeze.reasons.medical') }}</option>
                        <option value="injury">{{ __('freeze.reasons.injury') }}</option>
                    </select>
                </div>
                <x-volt.button type="submit" variant="freeze" size="lg" class="w-full">
                    {{ __('modules.portal.submit_freeze') }}
                </x-volt.button>
            </form>
        </x-volt.card>

        {{-- Recent Attendance --}}
        <x-volt.card class="space-y-3">
            <h2 class="font-display text-lg font-bold uppercase">{{ __('checkin.plural') }}</h2>
            <div class="divide-y divide-volt-border text-xs">
                @forelse ($member->checkIns as $visit)
                    <div class="py-2 flex items-center justify-between">
                        <span>{{ $visit->checked_in_at->format('Y-m-d H:i') }}</span>
                        <x-volt.badge :variant="$visit->status->value === 'denied' ? 'delinquent' : 'active'">
                            {{ $visit->status->getLabel() }}
                        </x-volt.badge>
                    </div>
                @empty
                    <p class="text-outline py-2">—</p>
                @endforelse
            </div>
        </x-volt.card>
    </main>
</body>
</html>
