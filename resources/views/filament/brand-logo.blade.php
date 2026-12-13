@if (request()->routeIs('filament.admin.auth.*'))
    <div class="flex flex-col items-center gap-3 py-1">
        <div class="h-24 w-24 overflow-hidden rounded-2xl bg-[#121215] ring-2 ring-zinc-300 dark:ring-[#E01B1B]/60 shadow-xl dark:shadow-[0_12px_32px_-6px_rgba(224,27,27,0.55)] transition-transform duration-300 hover:scale-105">
            <picture>
                <source srcset="{{ asset('images/brand/logo-full-256.webp') }}" type="image/webp" />
                <img src="{{ asset('images/brand/logo-full-256.png') }}" alt="VOLT GYM" class="h-full w-full object-cover" />
            </picture>
        </div>
    </div>
@else
    <div class="flex items-center gap-2 sm:gap-2.5 min-w-0">
        <div class="h-8 w-8 sm:h-10 sm:w-10 shrink-0 overflow-hidden rounded-lg sm:rounded-xl bg-[#121215] ring-1 ring-zinc-300 dark:ring-[#E01B1B]/50 shadow-md dark:shadow-[0_0_16px_-3px_rgba(224,27,27,0.55)] transition-transform duration-200 hover:scale-105">
            <picture>
                <source srcset="{{ asset('images/brand/logo-mark-128.webp') }}" type="image/webp" />
                <img src="{{ asset('images/brand/logo-mark-128.png') }}" alt="VOLT GYM" class="h-full w-full object-cover" />
            </picture>
        </div>
        <div class="flex flex-col leading-none min-w-0">
            <span class="volt-display text-lg sm:text-xl font-extrabold tracking-wider text-zinc-900 dark:text-white truncate">
                VOLT<span class="text-[#E01B1B]">GYM</span>
            </span>
            <span class="hidden sm:block text-[10px] font-semibold uppercase tracking-widest text-zinc-500 dark:text-[#AE8883] mt-0.5 truncate">
                High Performance OS
            </span>
        </div>
    </div>
@endif
