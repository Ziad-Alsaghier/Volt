<div class="min-h-dvh w-full grid grid-cols-1 lg:grid-cols-12 bg-[#07070A] text-white">
    {{-- Left/Start 7 Cols: Cinematic Volt Electric Stage --}}
    <div class="lg:col-span-7 flex w-full">
        <x-volt.electric-stage class="w-full min-h-[240px] sm:min-h-[340px] lg:min-h-dvh" />
    </div>

    {{-- Right/End 5 Cols: Frosted Obsidian Glass Login Cockpit --}}
    <div class="lg:col-span-5 relative flex flex-col justify-between p-4 sm:p-8 lg:p-12 bg-[#09090D] border-t lg:border-t-0 lg:border-s border-white/10">
        {{-- Top Controls: Language Switcher + Member Portal Link --}}
        <div class="flex flex-wrap items-center justify-between gap-2.5">
            <a
                href="{{ route('portal.login') }}"
                class="inline-flex min-h-10 items-center gap-1.5 rounded-full bg-white/5 hover:bg-white/10 border border-white/10 px-3.5 py-1.5 text-xs font-semibold text-zinc-300 hover:text-white transition-colors"
            >
                <span>{{ __('modules.portal.title') }}</span>
                <span aria-hidden="true">↗</span>
            </a>

            <a
                href="{{ route('volt.locale', ['locale' => app()->getLocale() === 'ar' ? 'en' : 'ar']) }}"
                class="inline-flex min-h-10 items-center gap-1.5 rounded-full bg-white/5 hover:bg-white/10 border border-white/15 hover:border-[#00A6E0] px-3.5 py-1.5 text-xs font-bold uppercase text-[#7BD0FF] transition-colors"
            >
                {{ app()->getLocale() === 'ar' ? 'English (LTR)' : 'العربية (RTL)' }}
            </a>
        </div>

        {{-- Centered Glass Login Form --}}
        <div class="my-auto py-5 sm:py-8 w-full max-w-md mx-auto">
            <div class="volt-glass volt-card volt-card-accent-red p-5 sm:p-8 space-y-5 sm:space-y-6 volt-slide-up">
                <div class="flex items-center gap-3.5">
                    <div class="h-12 w-12 shrink-0 overflow-hidden rounded-xl bg-[#121215] ring-1 ring-[#E01B1B]/60 shadow-[0_0_20px_-4px_rgba(224,27,27,0.65)]">
                        <picture>
                            <source srcset="{{ asset('images/brand/logo-mark-128.webp') }}" type="image/webp" />
                            <img src="{{ asset('images/brand/logo-mark-128.png') }}" alt="VOLT GYM" class="h-full w-full object-cover" />
                        </picture>
                    </div>
                    <div>
                        <h1 class="volt-display text-2xl sm:text-3xl font-extrabold tracking-wide text-white leading-none">
                            {{ app()->getLocale() === 'ar' ? 'دخول مركز القيادة' : 'COMMAND LOGIN' }}
                        </h1>
                        <p class="text-xs text-[#AE8883] mt-1">
                            {{ app()->getLocale() === 'ar' ? 'سجّل الدخول إلى لوحة إدارة VOLT GYM' : 'Sign in to VOLT GYM Management OS' }}
                        </p>
                    </div>
                </div>

                {{-- Native Filament 5 Login + 2FA Challenge Schema --}}
                {{ $this->content }}
            </div>
        </div>

        {{-- Bottom Security Badge --}}
        <div class="text-center text-[11px] font-mono text-zinc-500">
            {{ app()->getLocale() === 'ar' ? 'اتصال مشفّر بالكامل · سجل تدقيق آمن' : 'Encrypted Session · Immutable Audit Trail Active' }}
        </div>
    </div>
</div>
