@props([
    'subtitle' => null,
    'badge' => 'VOLT OS // HIGH-VOLTAGE CORE',
])

<div {{ $attributes->merge(['class' => 'volt-electric-stage relative w-full h-full flex flex-col justify-between overflow-hidden bg-[#060609] p-5 sm:p-8 lg:p-12 text-white']) }}>
    {{-- 1. Atmospheric Full-Bleed logo.jpeg Backdrop --}}
    <div
        class="pointer-events-none absolute inset-0 bg-cover bg-center opacity-25 scale-110 volt-bg-breathe"
        style="background-image: url('{{ asset('images/logo.jpeg') }}');"
        aria-hidden="true"
    ></div>
    <div class="pointer-events-none absolute inset-0 bg-gradient-to-br from-[#060609]/92 via-[#0B0B10]/78 to-[#1A0506]/85" aria-hidden="true"></div>

    {{-- 2. Animated High-Voltage SVG Circuit Grid & Energy Pulses --}}
    <svg class="pointer-events-none absolute inset-0 h-full w-full opacity-55" viewBox="0 0 800 900" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
        <defs>
            <linearGradient id="voltRedBeam" x1="0%" y1="0%" x2="100%" y2="0%">
                <stop offset="0%" stop-color="#E01B1B" stop-opacity="0" />
                <stop offset="50%" stop-color="#FF3B30" stop-opacity="1" />
                <stop offset="100%" stop-color="#FFB4AA" stop-opacity="0" />
            </linearGradient>
            <linearGradient id="voltIceBeam" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#00A6E0" stop-opacity="0" />
                <stop offset="50%" stop-color="#7BD0FF" stop-opacity="0.95" />
                <stop offset="100%" stop-color="#00A6E0" stop-opacity="0" />
            </linearGradient>
        </defs>
        {{-- Static subtle PCB paths --}}
        <g stroke="rgba(255,255,255,0.06)" stroke-width="1" fill="none">
            <path d="M0 140 H210 L260 190 H520 L570 140 H800" />
            <path d="M0 720 H180 L230 670 H560 L610 720 H800" />
            <path d="M160 0 V260 L210 310 V590 L160 640 V900" />
            <path d="M640 0 V240 L590 290 V610 L640 660 V900" />
        </g>
        {{-- Animated high-voltage current pulses --}}
        <path class="volt-circuit-pulse" d="M0 140 H210 L260 190 H520 L570 140 H800" stroke="url(#voltRedBeam)" stroke-width="2" fill="none" />
        <path class="volt-circuit-pulse volt-circuit-delay" d="M0 720 H180 L230 670 H560 L610 720 H800" stroke="url(#voltIceBeam)" stroke-width="2" fill="none" />
        <path class="volt-circuit-pulse volt-circuit-vertical" d="M160 0 V260 L210 310 V590 L160 640 V900" stroke="url(#voltRedBeam)" stroke-width="1.75" fill="none" />
        <path class="volt-circuit-pulse volt-circuit-vertical volt-circuit-delay" d="M640 0 V240 L590 290 V610 L640 660 V900" stroke="url(#voltIceBeam)" stroke-width="1.75" fill="none" />
    </svg>

    {{-- Top Status Pill --}}
    <div class="relative z-10 flex items-center justify-between gap-3">
        <div class="inline-flex items-center gap-2 rounded-full bg-white/5 border border-white/10 backdrop-blur-md px-3.5 py-1.5 text-[11px] font-mono font-bold uppercase tracking-widest text-[#FFB4AA]">
            <span class="h-2 w-2 rounded-full bg-[#E01B1B] animate-ping"></span>
            <span>{{ $badge }}</span>
        </div>
        <span class="hidden sm:inline-flex items-center gap-1.5 rounded-full bg-[#00A6E0]/15 border border-[#00A6E0]/35 px-3 py-1 text-[10px] font-mono font-bold uppercase text-[#7BD0FF]">
            TLS 1.3 · 2FA READY
        </span>
    </div>

    {{-- Centerpiece: 3D VOLT GYM Crest + Rotating Energy Rings + Electric Lightning Arcs --}}
    <div class="relative z-10 my-6 sm:my-10 lg:my-0 flex flex-col items-center justify-center text-center">
        <div class="relative flex items-center justify-center">
            {{-- Outer Rotating Dashed High-Voltage Ring --}}
            <div class="volt-ring-outer pointer-events-none absolute h-40 w-40 sm:h-60 sm:w-60 lg:h-72 lg:w-72 rounded-full border border-dashed border-[#E01B1B]/45" aria-hidden="true"></div>
            {{-- Inner Counter-Rotating Ice-Cyan Telemetry Ring --}}
            <div class="volt-ring-inner pointer-events-none absolute h-32 w-32 sm:h-48 sm:w-48 lg:h-60 lg:w-60 rounded-full border border-[#00A6E0]/35" aria-hidden="true"></div>
            {{-- Pulsing Electric Plasma Halo --}}
            <div class="volt-plasma-halo pointer-events-none absolute h-28 w-28 sm:h-44 sm:w-44 lg:h-52 lg:w-52 rounded-full bg-[#E01B1B]/30 blur-3xl" aria-hidden="true"></div>

            {{-- Crackling SVG Lightning Arcs Around Logo --}}
            <svg class="volt-lightning-arcs pointer-events-none absolute h-44 w-44 sm:h-64 sm:w-64 lg:h-80 lg:w-80" viewBox="0 0 320 320" fill="none" aria-hidden="true">
                <path class="volt-arc-1" d="M48 92 L78 106 L66 124 L98 138" stroke="#FF3B30" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                <path class="volt-arc-2" d="M272 88 L244 108 L256 122 L222 142" stroke="#7BD0FF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                <path class="volt-arc-3" d="M54 228 L84 210 L74 196 L104 182" stroke="#7BD0FF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                <path class="volt-arc-1" d="M268 232 L236 212 L248 196 L218 180" stroke="#FF3B30" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
            </svg>

            {{-- Real 3D VOLT GYM Emblem Crest --}}
            <div class="volt-crest-float relative h-24 w-24 sm:h-36 sm:w-36 lg:h-48 lg:w-48 overflow-hidden rounded-2xl sm:rounded-3xl bg-[#121215] ring-2 ring-[#E01B1B]/70 shadow-[0_0_55px_-8px_rgba(224,27,27,0.8)]">
                <picture>
                    <source srcset="{{ asset('images/brand/logo-full-256.webp') }}" type="image/webp" />
                    <img src="{{ asset('images/brand/logo-full-256.png') }}" alt="VOLT GYM" class="h-full w-full object-cover" />
                </picture>
                {{-- Electric Scanline Sweep --}}
                <div class="volt-scanline pointer-events-none absolute inset-x-0 h-10 bg-gradient-to-b from-transparent via-[#FF3B30]/25 to-transparent" aria-hidden="true"></div>
            </div>
        </div>

        <div class="mt-5 sm:mt-8 max-w-md space-y-1.5 sm:space-y-2 px-2">
            <h2 class="volt-display text-2xl sm:text-3xl lg:text-4xl font-extrabold uppercase tracking-wider text-white">
                {{ app()->getLocale() === 'ar' ? 'قوّة الإدارة الرياضية الذكية' : 'POWER YOUR ATHLETIC EMPIRE' }}
            </h2>
            <p class="hidden sm:block text-xs sm:text-sm text-zinc-400 leading-relaxed">
                {{ $subtitle ?? (app()->getLocale() === 'ar'
                    ? 'منظومة تشغيل متكاملة للاستقبال السريع، الاشتراكات، الدعوات، التجميد الذكي، والتحليلات اللحظية.'
                    : 'Next-generation operations OS for split-second check-ins, subscriptions, guest invitations, smart freeze policies, and live telemetry.') }}
            </p>
        </div>
    </div>

    {{-- Bottom Live Telemetry Bar --}}
    <div class="relative z-10 hidden sm:flex flex-wrap items-center justify-between gap-3 border-t border-white/10 pt-4 text-[11px] font-mono text-zinc-400">
        <span class="inline-flex items-center gap-2 text-emerald-400 font-bold">
            <span class="h-2 w-2 rounded-full bg-emerald-400 animate-pulse"></span>
            SYSTEM NOMINAL · RYD-01
        </span>
        <span>VOLT GYM © {{ date('Y') }}</span>
    </div>
</div>
