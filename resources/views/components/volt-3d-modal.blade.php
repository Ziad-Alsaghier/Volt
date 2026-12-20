<div
    x-data="{
        open: false,
        payload: null,
        ctrl: null,
        warpCtrl: null,
        viewMode: 'glb',
        glbLoading: false,
        pose: 'idle',
        cameraPreset: 'full',
        autoRotate: true,
        saving: false,
        saveMsg: '',
        saveOk: true,
        m: {
            height_cm: 175,
            weight_kg: 75,
            body_fat_pct: 16,
            muscle_mass_kg: 34,
            chest_cm: 100,
            waist_cm: 80,
            hips_cm: 96,
            neck_cm: 38,
            shoulder_cm: 46,
            thigh_cm: 57,
            calf_cm: 38,
        },

        show(event) {
            const data = event.detail?.payload ?? event.detail;
            if (!data) return;
            this.payload = data;
            this.m = { ...(data.measurements || this.m) };
            this.pose = 'idle';
            this.cameraPreset = 'full';
            this.autoRotate = true;
            this.saveMsg = '';
            // The 3D figure is generated in the browser from the measurements.
            this.viewMode = 'glb';
            this.open = true;
            this.$nextTick(() => this.mountActiveMode());
        },

        switchMode(mode) {
            this.viewMode = mode;
            this.$nextTick(() => this.mountActiveMode());
        },

        mountActiveMode() {
            this.destroyAllViewers();
            if (!this.open || !this.payload) return;

            if (this.viewMode === 'glb') {
                this.mountGlbViewer();
            } else {
                this.mountPngWarpViewer();
            }
        },

        mountGlbViewer() {
            const el = this.$refs.modalCanvas;
            if (!el || !window.VoltCharacter3D?.mount) {
                this.viewMode = 'studio';
                this.$nextTick(() => this.mountPngWarpViewer());
                return;
            }
            this.glbLoading = true;
            const livePayload = { ...this.payload, measurements: { ...this.m } };
            this.ctrl = window.VoltCharacter3D.mount(el, livePayload, {
                interactive: true,
                autoRotate: this.autoRotate,
                pose: this.pose,
                ariaLabel: '{{ __('character3d.title') }}',
                onLoaded: () => { this.glbLoading = false; },
                onFallback: () => {
                    this.glbLoading = false;
                    this.viewMode = 'studio';
                    this.$nextTick(() => this.mountPngWarpViewer());
                },
            });
        },

        mountPngWarpViewer() {
            const el = this.$refs.warpCanvas;
            if (!el || !window.VoltCharacter3D?.mountPngWarp) return;
            const livePayload = { ...this.payload, measurements: { ...this.m } };
            this.warpCtrl = window.VoltCharacter3D.mountPngWarp(el, livePayload);
        },

        destroyAllViewers() {
            if (this.ctrl) {
                this.ctrl.dispose();
                this.ctrl = null;
            }
            if (this.warpCtrl) {
                this.warpCtrl.dispose();
                this.warpCtrl = null;
            }
            this.glbLoading = false;
        },

        onMeasureChange() {
            const next = { ...this.m };
            this.ctrl?.updateMeasurements(next);
            this.warpCtrl?.updateMeasurements(next);
        },

        get liveBmi() {
            const h = Math.max(1.2, Number(this.m.height_cm || 170) / 100);
            const w = Number(this.m.weight_kg || 70);
            return (w / (h * h)).toFixed(1);
        },

        get liveBmiLabel() {
            const b = Number(this.liveBmi);
            const isAr = document.documentElement.lang === 'ar';
            if (b < 18.5) return isAr ? 'نحيف' : 'Underweight';
            if (b < 25) return isAr ? 'مثالي' : 'Fit / Normal';
            if (b < 30) return isAr ? 'وزن زائد' : 'Overweight';
            return isAr ? 'سمنة' : 'High Mass';
        },

        setPose(next) {
            this.pose = next;
            this.ctrl?.setPose(next);
        },

        setCamera(preset) {
            this.cameraPreset = preset;
            this.autoRotate = false;
            this.ctrl?.setCameraPreset(preset);
        },

        toggleRotate() {
            this.autoRotate = !this.autoRotate;
            this.ctrl?.setAutoRotate(this.autoRotate);
        },

        snapshot() {
            if (this.viewMode === 'glb' && this.ctrl) {
                this.ctrl.takeSnapshot();
            } else if (this.warpCtrl) {
                this.warpCtrl.takeSnapshot();
            }
        },

        async saveMeasurements() {
            if (!this.payload?.canEdit || !this.payload?.saveUrl || this.saving) return;
            this.saving = true;
            this.saveMsg = '';
            const csrf = document.querySelector('meta[name=csrf-token]')?.content || '';
            try {
                const res = await fetch(this.payload.saveUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({
                        entity_type: this.payload.entityType,
                        entity_id: this.payload.entityId,
                        ...this.m,
                    }),
                });
                const json = await res.json();
                if (!res.ok) throw new Error(json.message || 'Error');
                this.saveOk = true;
                this.saveMsg = json.message || '{{ __('character3d.measurements.saved') }}';
                if (json.payload) {
                    this.payload = json.payload;
                    this.m = { ...json.payload.measurements };
                }
            } catch (e) {
                this.saveOk = false;
                this.saveMsg = '{{ __('character3d.measurements.save_error') }}';
            } finally {
                this.saving = false;
            }
        },

        close() {
            this.open = false;
            this.destroyAllViewers();
        },
    }"
    x-on:open-volt-3d.window="show($event)"
    x-on:keydown.escape.window="if (open) close()"
    x-show="open"
    x-cloak
    style="display: none;"
    class="fixed inset-0 z-[9999] flex items-center justify-center p-2 sm:p-5"
    role="dialog"
    aria-modal="true"
    aria-label="{{ __('character3d.title') }}"
>
    {{-- Backdrop --}}
    <div
        x-show="open"
        x-transition.opacity.duration.200ms
        @click="close()"
        class="fixed inset-0 bg-black/82 backdrop-blur-md"
    ></div>

    {{-- Modal Shell --}}
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-250"
        x-transition:enter-start="opacity-0 scale-95 translate-y-2"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        class="relative z-10 flex max-h-[94vh] w-full max-w-6xl flex-col overflow-hidden rounded-3xl border border-white/15 bg-[#0C0C10] shadow-2xl lg:grid lg:grid-cols-12"
        :style="payload ? `box-shadow: 0 30px 95px rgba(0,0,0,0.8), 0 0 65px ${payload.glowHex}24;` : ''"
    >
        {{-- Close Button --}}
        <button
            type="button"
            @click="close()"
            aria-label="{{ __('character3d.close') }}"
            class="absolute end-4 top-4 z-30 inline-flex h-10 w-10 items-center justify-center rounded-full border border-white/15 bg-black/65 text-white/85 backdrop-blur transition hover:border-red-500 hover:bg-red-600 hover:text-white"
        >
            <x-filament::icon icon="heroicon-o-x-mark" class="h-5 w-5" />
        </button>

        {{-- Stage (REAL Human 3D GLB 360° DEFAULT + Transparent PNG Body-Warp View) --}}
        <div class="relative flex min-h-[420px] flex-col justify-between overflow-hidden bg-gradient-to-b from-[#131319] via-[#09090D] to-[#060608] lg:col-span-7 lg:min-h-[640px]">
            {{-- Status Ambient Halo --}}
            <div
                class="pointer-events-none absolute inset-0"
                :style="payload ? `background: radial-gradient(ellipse at 50% 45%, ${payload.accentHex}2A 0%, transparent 65%);` : ''"
            ></div>

            {{-- Top Bar: Identity & Mode Switcher --}}
            <div class="relative z-30 flex flex-wrap items-center justify-between gap-2 p-4 pe-16">
                <div class="flex items-center gap-2.5">
                    <img src="{{ asset('images/logo.jpeg') }}" alt="VOLT GYM" class="h-9 w-9 rounded-lg border border-white/15 object-cover shadow" />
                    <div>
                        <div class="text-[10px] font-extrabold uppercase tracking-[0.2em] text-white/55">{{ __('character3d.title') }}</div>
                        <div class="text-sm font-black text-white" x-text="payload?.name"></div>
                    </div>
                </div>

                {{-- 3D GLB vs Transparent PNG Body-Warp Switch --}}
                <div class="inline-flex items-center gap-1 rounded-xl border border-white/15 bg-black/65 p-1 backdrop-blur">
                    <button
                        type="button"
                        @click="switchMode('glb')"
                        :class="viewMode === 'glb' ? 'bg-[#00A6E0] text-white shadow' : 'text-white/70 hover:text-white'"
                        class="rounded-lg px-3 py-1.5 text-[11px] font-bold transition"
                    >
                        {{ __('character3d.modes.glb') }}
                    </button>
                    <button
                        type="button"
                        @click="switchMode('studio')"
                        :class="viewMode === 'studio' ? 'bg-[#E01B1B] text-white shadow' : 'text-white/70 hover:text-white'"
                        class="rounded-lg px-3 py-1.5 text-[11px] font-bold transition"
                    >
                        {{ __('character3d.modes.studio') }} (PNG)
                    </button>
                </div>
            </div>

            {{-- REAL HUMAN GLB 3D 360° VIEWPORT (Default!) --}}
            <div x-show="viewMode === 'glb'" class="relative z-20 flex-1">
                <div x-ref="modalCanvas" class="h-full min-h-[420px] w-full cursor-grab active:cursor-grabbing lg:min-h-[520px]"></div>
                <div x-show="glbLoading" class="pointer-events-none absolute inset-0 flex items-center justify-center bg-black/55 backdrop-blur-sm">
                    <div class="rounded-2xl border border-white/15 bg-black/85 px-5 py-3 text-xs font-bold text-white">
                        {{ __('character3d.loading') }}
                    </div>
                </div>
            </div>

            {{-- TRANSPARENT PNG BODY-ZONE VERTEX WARP (Standing over separate dynamic podium!) --}}
            <div x-show="viewMode === 'studio'" class="relative z-20 flex-1 overflow-hidden">
                {{-- Separate Dynamic Glowing Podium --}}
                <div class="pointer-events-none absolute bottom-6 left-1/2 -translate-x-1/2 z-10 flex flex-col items-center">
                    <div
                        class="h-14 w-64 rounded-[100%] border-2 bg-[#0E0E13]/90"
                        :style="payload ? `border-color: ${payload.accentHex}; box-shadow: 0 0 38px ${payload.accentHex}85, inset 0 0 22px ${payload.accentHex}45;` : ''"
                    ></div>
                    <div
                        class="-mt-3 h-3 w-72 rounded-[100%] blur-lg opacity-75"
                        :style="payload ? `background: ${payload.accentHex};` : ''"
                    ></div>
                </div>

                <div x-ref="warpCanvas" class="relative z-20 h-full min-h-[420px] w-full pb-8 lg:min-h-[520px]"></div>
            </div>

            {{-- Bottom Action Bar --}}
            <div class="relative z-30 flex flex-wrap items-center justify-between gap-2 border-t border-white/10 bg-black/60 px-4 py-3 backdrop-blur">
                <span class="rounded-full border border-white/10 bg-white/5 px-3 py-1 text-[11px] font-mono font-bold text-white/90">
                    BMI <span x-text="liveBmi"></span> · <span x-text="liveBmiLabel"></span>
                </span>

                <div class="flex flex-wrap items-center gap-1.5">
                    <template x-if="viewMode === 'glb'">
                        <div class="flex items-center gap-1.5">
                            @foreach (['front', 'back', 'full'] as $c)
                                <button
                                    type="button"
                                    @click="setCamera('{{ $c }}')"
                                    :class="cameraPreset === '{{ $c }}' ? 'border-sky-400 bg-sky-600 text-white' : 'border-white/15 bg-black/50 text-white/75'"
                                    class="rounded-lg border px-2.5 py-1.5 text-[10px] font-bold transition"
                                >{{ __("character3d.cameras.{$c}") }}</button>
                            @endforeach
                            <button
                                type="button"
                                @click="toggleRotate()"
                                :class="autoRotate ? 'border-red-500 bg-red-600/35 text-white' : 'border-white/15 bg-black/50 text-white/75'"
                                class="rounded-lg border px-2.5 py-1.5 text-[10px] font-bold transition"
                            >360°</button>
                        </div>
                    </template>
                    <button
                        type="button"
                        @click="snapshot()"
                        class="inline-flex items-center gap-1 rounded-lg border border-white/15 bg-white/10 px-3 py-1.5 text-[10px] font-bold text-white transition hover:bg-sky-600"
                    >
                        <x-filament::icon icon="heroicon-o-camera" class="h-3.5 w-3.5" />
                        <span>{{ __('character3d.snapshot') }}</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- Right Panel: Live Height/Weight/Fat/Muscle Morph Sliders + Save --}}
        <div class="flex max-h-[60vh] flex-col justify-between gap-4 overflow-y-auto border-t border-white/10 bg-[#121217] p-5 text-white lg:col-span-5 lg:max-h-[94vh] lg:border-s lg:border-t-0">
            <div class="space-y-4">
                {{-- Badges --}}
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-md border border-white/10 bg-white/5 px-2 py-0.5 font-mono text-[11px] font-bold text-white/85" x-text="payload?.code"></span>
                    <span class="rounded-md border border-sky-500/35 bg-sky-500/15 px-2 py-0.5 text-[11px] font-bold text-sky-300" x-text="payload?.gender === 'female' ? '{{ __('character3d.gender.female') }}' : '{{ __('character3d.gender.male') }}'"></span>
                    <span
                        class="rounded-md border px-2 py-0.5 text-[11px] font-bold text-white"
                        :style="payload ? `border-color: ${payload.accentHex}88; background: ${payload.accentHex}30;` : ''"
                        x-text="payload?.statusLabel"
                    ></span>
                </div>

                {{-- Pose Selector (GLB Mode) --}}
                <div x-show="viewMode === 'glb'">
                    <div class="mb-1.5 text-[11px] font-extrabold uppercase tracking-wider text-white/55">{{ __('character3d.poses.title') }}</div>
                    <div class="grid grid-cols-3 gap-1.5">
                        @foreach (['idle', 'wave', 'flex'] as $p)
                            <button
                                type="button"
                                @click="setPose('{{ $p }}')"
                                :class="pose === '{{ $p }}' ? 'border-red-500 bg-red-600 text-white' : 'border-white/10 bg-white/5 text-white/75 hover:bg-white/10'"
                                class="rounded-xl border px-2 py-2 text-[11px] font-bold transition"
                            >{{ __("character3d.poses.{$p}") }}</button>
                        @endforeach
                    </div>
                </div>

                {{-- Live Body Measurements Sliders --}}
                <div class="space-y-3 rounded-2xl border border-white/10 bg-black/35 p-4">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-extrabold text-white">{{ __('character3d.measurements.live_title') }}</span>
                        <span class="rounded-md bg-red-600/20 px-2 py-0.5 font-mono text-[11px] font-black text-red-300" x-text="'BMI ' + liveBmi"></span>
                    </div>

                    @foreach ([
                        ['key' => 'height_cm', 'min' => 130, 'max' => 220, 'step' => 0.5, 'unit' => 'cm'],
                        ['key' => 'weight_kg', 'min' => 35, 'max' => 190, 'step' => 0.5, 'unit' => 'kg'],
                        ['key' => 'body_fat_pct', 'min' => 4, 'max' => 55, 'step' => 0.5, 'unit' => '%'],
                        ['key' => 'muscle_mass_kg', 'min' => 15, 'max' => 95, 'step' => 0.5, 'unit' => 'kg'],
                        ['key' => 'chest_cm', 'min' => 65, 'max' => 155, 'step' => 0.5, 'unit' => 'cm'],
                        ['key' => 'waist_cm', 'min' => 50, 'max' => 155, 'step' => 0.5, 'unit' => 'cm'],
                        ['key' => 'hips_cm', 'min' => 65, 'max' => 165, 'step' => 0.5, 'unit' => 'cm'],
                        ['key' => 'neck_cm', 'min' => 26, 'max' => 55, 'step' => 0.5, 'unit' => 'cm'],
                        ['key' => 'shoulder_cm', 'min' => 30, 'max' => 60, 'step' => 0.5, 'unit' => 'cm'],
                        ['key' => 'thigh_cm', 'min' => 38, 'max' => 92, 'step' => 0.5, 'unit' => 'cm'],
                        ['key' => 'calf_cm', 'min' => 24, 'max' => 58, 'step' => 0.5, 'unit' => 'cm'],
                    ] as $sl)
                        <div>
                            <div class="mb-1 flex items-center justify-between text-[11px]">
                                <label class="font-bold text-white/75">{{ __("character3d.measurements.{$sl['key']}") }}</label>
                                <span class="font-mono font-black text-white" x-text="m.{{ $sl['key'] }} + ' {{ $sl['unit'] }}'"></span>
                            </div>
                            <input
                                type="range"
                                min="{{ $sl['min'] }}"
                                max="{{ $sl['max'] }}"
                                step="{{ $sl['step'] }}"
                                x-model.number="m.{{ $sl['key'] }}"
                                @input="onMeasureChange()"
                                :disabled="!payload?.canEdit"
                                class="h-1.5 w-full cursor-pointer appearance-none rounded-lg bg-white/15 accent-[#E01B1B] disabled:cursor-not-allowed disabled:opacity-60"
                            />
                        </div>
                    @endforeach

                    <div x-show="saveMsg" :class="saveOk ? 'border-emerald-500/40 bg-emerald-500/15 text-emerald-300' : 'border-red-500/40 bg-red-500/15 text-red-300'" class="rounded-xl border px-3 py-2 text-[11px] font-bold" x-text="saveMsg"></div>

                    <button
                        type="button"
                        x-show="payload?.canEdit"
                        @click="saveMeasurements()"
                        :disabled="saving"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#E01B1B] px-4 py-2.5 text-xs font-extrabold text-white shadow-lg shadow-red-600/25 transition hover:bg-[#FF3B30] disabled:opacity-60"
                    >
                        <x-filament::icon icon="heroicon-o-check-circle" class="h-4 w-4" />
                        <span x-text="saving ? '{{ __('character3d.measurements.saving') }}' : '{{ __('character3d.measurements.save') }}'"></span>
                    </button>
                </div>
            </div>

            <div class="flex items-center justify-between border-t border-white/10 pt-3 text-[11px] text-white/50">
                <span x-text="payload?.branchName"></span>
                <button
                    type="button"
                    @click="close()"
                    class="rounded-xl border border-white/15 bg-white/5 px-4 py-2 text-xs font-bold text-white transition hover:bg-white/15"
                >{{ __('character3d.close') }}</button>
            </div>
        </div>
    </div>
</div>
