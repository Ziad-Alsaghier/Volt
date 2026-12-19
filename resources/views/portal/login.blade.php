<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" class="dark">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
    <title>VOLT GYM — {{ __('modules.portal.title') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any" />
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/brand/apple-touch-icon.png') }}" />
    <link rel="manifest" href="{{ asset('site.webmanifest') }}" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;800&family=Cairo:wght@400;600;700;800&family=Inter:wght@400;600;700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-[#07070A] text-white antialiased">
    <x-volt.toast-center />
    <div class="min-h-dvh w-full grid grid-cols-1 lg:grid-cols-12">
        {{-- Left/Start 7 Cols: Cinematic Volt Electric Stage --}}
        <div class="lg:col-span-7 flex w-full">
            <x-volt.electric-stage
                class="w-full min-h-[240px] sm:min-h-[340px] lg:min-h-dvh"
                badge="VOLT MEMBER // ATHLETE PORTAL"
                :subtitle="app()->getLocale() === 'ar'
                    ? 'بوابة الأعضاء الذكية: تابع اشتراكك، كود الدخول QR، طلبات التجميد، وسجل زياراتك لحظياً.'
                    : 'Your personal athlete hub: track your plan, instant QR pass, freeze requests, and visit history.'"
            />
        </div>

        {{-- Right/End 5 Cols: Frosted Obsidian Glass Login Card --}}
        <div class="lg:col-span-5 flex flex-col justify-between p-4 sm:p-8 lg:p-12 bg-[#09090D] border-t lg:border-t-0 lg:border-s border-white/10">
            <div class="flex flex-wrap items-center justify-between gap-2.5">
                <a href="/admin/login" class="inline-flex min-h-10 items-center gap-1.5 rounded-full bg-white/5 hover:bg-white/10 border border-white/10 px-3.5 py-1.5 text-xs font-semibold text-zinc-300 hover:text-white transition-colors">
                    <span>{{ app()->getLocale() === 'ar' ? 'دخول الإدارة' : 'Staff Login' }}</span>
                    <span aria-hidden="true">↗</span>
                </a>
                <a href="{{ route('volt.locale', ['locale' => app()->getLocale() === 'ar' ? 'en' : 'ar']) }}" class="inline-flex min-h-10 items-center rounded-full bg-white/5 hover:bg-white/10 border border-white/15 hover:border-[#00A6E0] px-3.5 py-1.5 text-xs font-bold uppercase text-[#7BD0FF] transition-colors">
                    {{ app()->getLocale() === 'ar' ? 'English (LTR)' : 'العربية (RTL)' }}
                </a>
            </div>

            <main class="my-auto py-5 sm:py-8 w-full max-w-md mx-auto">
                <div class="rounded-2xl bg-[#18181F]/80 backdrop-blur-xl border border-white/10 p-5 sm:p-8 space-y-5 sm:space-y-6 shadow-2xl">
                    <div class="flex items-center gap-3.5">
                        <div class="h-12 w-12 shrink-0 overflow-hidden rounded-xl bg-[#121215] ring-1 ring-[#E01B1B]/60 shadow-[0_0_20px_-4px_rgba(224,27,27,0.65)]">
                            <picture>
                                <source srcset="{{ asset('images/brand/logo-mark-128.webp') }}" type="image/webp" />
                                <img src="{{ asset('images/brand/logo-mark-128.png') }}" alt="VOLT GYM" class="h-full w-full object-cover" />
                            </picture>
                        </div>
                        <div>
                            <h1 class="font-display text-2xl sm:text-3xl font-extrabold uppercase tracking-wider text-white leading-none">
                                {{ __('modules.portal.title') }}
                            </h1>
                            <p class="text-xs text-[#AE8883] mt-1">
                                {{ app()->getLocale() === 'ar' ? 'ادخل برقم العضوية ورقم الجوال المسجّل' : 'Sign in with your Member Code & Phone' }}
                            </p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('portal.login.submit') }}" class="space-y-4">
                        @csrf
                        <x-volt.input
                            name="member_code"
                            :label="__('members.fields.member_code')"
                            :value="old('member_code')"
                            placeholder="VG-2204"
                            required
                            :error="$errors->first('member_code')"
                        />
                        <x-volt.input
                            name="phone"
                            type="tel"
                            :label="__('members.fields.phone')"
                            placeholder="+966551002204"
                            required
                            :error="$errors->first('phone')"
                        />
                        <x-volt.button type="submit" variant="primary" size="lg" class="w-full rounded-xl">
                            {{ __('modules.portal.sign_in') }}
                        </x-volt.button>
                    </form>
                </div>
            </main>

            <div class="text-center text-[11px] font-mono text-zinc-500">
                VOLT GYM · HIGH PERFORMANCE ATHLETE ACCESS
            </div>
        </div>
    </div>
</body>
</html>
