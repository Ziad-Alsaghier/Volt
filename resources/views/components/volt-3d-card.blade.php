@if (! config('zetech.character_3d.enabled'))
    @php return; @endphp
@endif
@props([
    'payload',
    'height' => '340px',
])

@php
    $accent = $payload['accentHex'] ?? '#E01B1B';
    $glow = $payload['glowHex'] ?? $accent;
    $m = $payload['measurements'] ?? [];
    $isFemale = ($payload['gender'] ?? 'male') === 'female';
    $baseH = $isFemale ? 165 : 178;
    $baseW = $isFemale ? 62 : 78;
@endphp

<div
    wire:ignore
    x-data="{
        payload: @js($payload),
        warpCtrl: null,
        tiltX: 0,
        tiltY: 0,
        init() {
            const mount = () => {
                if (!window.VoltCharacter3D?.mountPngWarp || !this.$refs.warpCanvas) {
                    setTimeout(mount, 120);
                    return;
                }
                this.warpCtrl = window.VoltCharacter3D.mountPngWarp(this.$refs.warpCanvas, this.payload);
            };
            this.$nextTick(mount);
        },
        destroy() {
            if (this.warpCtrl) {
                this.warpCtrl.dispose();
                this.warpCtrl = null;
            }
        },
        onMove(e) {
            const r = e.currentTarget.getBoundingClientRect();
            const px = (e.clientX - r.left) / r.width - 0.5;
            const py = (e.clientY - r.top) / r.height - 0.5;
            this.tiltY = px * 12;
            this.tiltX = -py * 6;
        },
        resetTilt() {
            this.tiltX = 0;
            this.tiltY = 0;
        },
        expand() {
            this.$dispatch('open-volt-3d', { payload: this.payload });
        },
    }"
    @mousemove="onMove($event)"
    @mouseleave="resetTilt()"
    @click="expand()"
    class="group relative w-full overflow-hidden rounded-2xl border border-white/10 bg-gradient-to-b from-[#14141A] via-[#0B0B10] to-[#07070A] shadow-lg cursor-pointer select-none"
    style="height: {{ $height }}; perspective: 1000px; box-shadow: 0 14px 40px rgba(0,0,0,0.5), 0 0 36px {{ $glow }}22;"
>
    {{-- Status Ambient Halo --}}
    <div
        class="pointer-events-none absolute inset-0"
        style="background: radial-gradient(circle at 50% 42%, {{ $accent }}2E 0%, transparent 64%);"
    ></div>

    {{-- Separate Dynamic Glowing Podium (stays flat & crisp, never stretched!) --}}
    <div class="pointer-events-none absolute bottom-5 left-1/2 -translate-x-1/2 z-10 flex flex-col items-center">
        <div
            class="h-10 w-44 rounded-[100%] border-2 bg-[#0D0D12]/90"
            style="border-color: {{ $accent }}; box-shadow: 0 0 28px {{ $accent }}75, inset 0 0 16px {{ $accent }}40;"
        ></div>
        <div
            class="-mt-2 h-2.5 w-52 rounded-[100%] blur-md opacity-70"
            style="background: {{ $accent }};"
        ></div>
    </div>

    {{-- Live WebGL Vertex-Warped Transparent PNG Human Cutout --}}
    <div
        x-ref="warpCanvas"
        class="relative z-20 h-full w-full pb-6 transition-transform duration-200 ease-out"
        :style="`transform: rotateX(${tiltX}deg) rotateY(${tiltY}deg);`"
    ></div>

    {{-- Top Status & Measurements Badges --}}
    <div class="pointer-events-none absolute inset-x-3 top-3 z-30 flex items-center justify-between gap-2">
        <span
            class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[10px] font-extrabold uppercase tracking-wider text-white backdrop-blur"
            style="border-color: {{ $accent }}88; background: {{ $accent }}33;"
        >
            <span class="h-1.5 w-1.5 rounded-full animate-pulse" style="background: {{ $accent }};"></span>
            {{ $payload['statusLabel'] ?? 'ACTIVE' }}
        </span>

        <span class="rounded-full border border-white/15 bg-black/65 px-2.5 py-0.5 text-[10px] font-mono font-bold text-white/90 backdrop-blur">
            {{ $m['height_cm'] ?? $baseH }}cm · {{ $m['weight_kg'] ?? $baseW }}kg
        </span>
    </div>

    {{-- Bottom BMI & Expand Trigger --}}
    <div class="absolute inset-x-3 bottom-3 z-30 flex items-center justify-between gap-2">
        <span class="rounded-xl border border-white/10 bg-black/75 px-2.5 py-1 text-[10px] font-bold text-white/85 backdrop-blur">
            BMI <strong class="font-mono text-white">{{ $m['bmi'] ?? '—' }}</strong> · {{ $m['bmiLabel'] ?? '' }}
        </span>

        <span class="inline-flex items-center gap-1.5 rounded-xl border border-red-500/45 bg-red-600/85 px-3 py-1.5 text-[11px] font-extrabold text-white shadow-lg backdrop-blur transition group-hover:scale-105 group-hover:bg-red-600">
            <x-filament::icon icon="heroicon-o-cube-transparent" class="h-3.5 w-3.5" />
            <span>{{ __('character3d.expand') }}</span>
        </span>
    </div>
</div>
