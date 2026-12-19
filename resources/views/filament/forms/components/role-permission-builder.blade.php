@php
    use App\Support\VoltPermissionRegistry;

    $statePath = $getStatePath();
    $isAr = app()->getLocale() === 'ar';
    $isReadOnly = $isReadOnly ?? false;
    $departments = VoltPermissionRegistry::departments();
    $rolesMap = VoltPermissionRegistry::rolesPermissionMap();
    $rolesMeta = VoltPermissionRegistry::allRolesMeta();
    $actor = auth()->user();
    $canGrantAll = $actor !== null && $actor->isOwnerOrSuperAdmin();
    $grantableKeys = $canGrantAll
        ? VoltPermissionRegistry::allPermissionNames()
        : array_values(array_filter(
            VoltPermissionRegistry::allPermissionNames(),
            static fn (string $k): bool => $actor?->can($k) === true
        ));

    $templateOptions = [];
    foreach ($rolesMap as $roleName => $perms) {
        $norm = strtolower(trim($roleName));
        if ($norm === 'super admin') {
            continue;
        }
        $meta = VoltPermissionRegistry::getRoleMeta($roleName);
        $templateOptions[] = [
            'name' => $roleName,
            'title' => $isAr ? $meta['title_ar'] : $meta['title_en'],
            'count' => count($perms),
        ];
    }

    $totalCatalogPermissions = count(VoltPermissionRegistry::allPermissionNames());
    $totalSections = collect($departments)->sum(fn (array $d): int => count($d['sections']));
@endphp

@include('filament.components.rbac-tooltip-host')

<div
    wire:ignore.self
    x-data="{
        state: $wire.entangle('{{ $statePath }}'),
        departments: @js($departments),
        rolesMap: @js($rolesMap),
        grantable: @js($grantableKeys),
        isAr: @js($isAr),
        isReadOnly: @js($isReadOnly),
        activeDept: @js($departments[0]['key'] ?? ''),
        expanded: {},
        search: '',
        filterMode: 'all',
        rawMode: false,
        selectedTemplate: '',

        init() {
            if (!Array.isArray(this.state)) {
                this.state = [];
            }
            const first = this.departments.find(d => d.key === this.activeDept);
            if (first) {
                first.sections.forEach(s => { this.expanded[s.key] = true; });
            }
        },

        canGrant(key) {
            return this.isReadOnly ? false : this.grantable.includes(key);
        },

        hasPerm(key) {
            return Array.isArray(this.state) && this.state.includes(key);
        },

        togglePerm(key) {
            if (this.isReadOnly || !this.canGrant(key)) return;
            if (!Array.isArray(this.state)) this.state = [];
            if (this.state.includes(key)) {
                this.state = this.state.filter(p => p !== key);
            } else {
                this.state = [...this.state, key];
            }
        },

        getSectionCount(section) {
            return section.actions.filter(a => this.hasPerm(a.key)).length;
        },

        getDeptActiveSections(dept) {
            return dept.sections.filter(s => this.getSectionCount(s) > 0).length;
        },

        getSectionTier(section) {
            const count = this.getSectionCount(section);
            if (count === 0) return 'none';
            if (count === section.actions.length) return 'full';
            const checked = section.actions.filter(a => this.hasPerm(a.key)).map(a => a.key).sort().join(',');
            const viewKeys = [...(section.presets.view || [])].sort().join(',');
            const opKeys = [...(section.presets.operate || [])].sort().join(',');
            if (viewKeys && checked === viewKeys) return 'view';
            if (opKeys && checked === opKeys) return 'operate';
            return 'custom';
        },

        setSectionTier(section, tier) {
            if (this.isReadOnly) return;
            const drop = new Set(section.all_permissions || []);
            let next = (Array.isArray(this.state) ? this.state : []).filter(p => !drop.has(p) || !this.canGrant(p));
            if (tier !== 'none') {
                const add = (section.presets && section.presets[tier]) ? section.presets[tier] : [];
                const set = new Set(next);
                add.forEach(p => { if (this.canGrant(p)) set.add(p); });
                next = Array.from(set);
            }
            this.state = next;
        },

        setDeptTier(dept, tier) {
            if (this.isReadOnly) return;
            dept.sections.forEach(s => this.setSectionTier(s, tier));
        },

        grantAllCatalog() {
            if (this.isReadOnly) return;
            const set = new Set(Array.isArray(this.state) ? this.state : []);
            this.grantable.forEach(p => set.add(p));
            this.state = Array.from(set);
        },

        grantAllViewOnly() {
            if (this.isReadOnly) return;
            this.departments.forEach(d => d.sections.forEach(s => this.setSectionTier(s, 'view')));
        },

        clearAllCatalog() {
            if (this.isReadOnly) return;
            this.state = (Array.isArray(this.state) ? this.state : []).filter(p => !this.canGrant(p));
        },

        applyTemplate() {
            if (this.isReadOnly || !this.selectedTemplate) return;
            const perms = this.rolesMap[this.selectedTemplate];
            if (!Array.isArray(perms)) return;
            this.state = perms.filter(p => this.canGrant(p));
        },

        selectDept(key) {
            this.activeDept = key;
            const d = this.departments.find(item => item.key === key);
            if (d) {
                d.sections.forEach(s => { if (this.expanded[s.key] === undefined) this.expanded[s.key] = true; });
            }
        },

        toggleExpand(key) {
            this.expanded[key] = !this.expanded[key];
        },

        get enabledCount() {
            return Array.isArray(this.state) ? this.state.length : 0;
        },

        get activeModulesCount() {
            let total = 0;
            this.departments.forEach(d => d.sections.forEach(s => {
                if (this.getSectionCount(s) > 0) total++;
            }));
            return total;
        },

        get highRiskCount() {
            let total = 0;
            this.departments.forEach(d => d.sections.forEach(s => s.actions.forEach(a => {
                if ((a.risk === 'critical' || a.risk === 'financial') && this.hasPerm(a.key)) total++;
            })));
            return total;
        },

        matchesAction(action) {
            if (this.filterMode === 'enabled' && !this.hasPerm(action.key)) return false;
            if (this.filterMode === 'disabled' && this.hasPerm(action.key)) return false;
            if (this.filterMode === 'risk' && action.risk !== 'critical' && action.risk !== 'financial') return false;
            const q = this.search.trim().toLowerCase();
            if (!q) return true;
            return (action.key || '').toLowerCase().includes(q)
                || (action.title_ar || '').toLowerCase().includes(q)
                || (action.title_en || '').toLowerCase().includes(q)
                || (action.desc_ar || '').toLowerCase().includes(q)
                || (action.desc_en || '').toLowerCase().includes(q);
        },

        visibleActions(section) {
            return section.actions.filter(a => this.matchesAction(a));
        },

        visibleSections(dept) {
            if (!this.search.trim() && this.filterMode === 'all') return dept.sections;
            return dept.sections.filter(s => this.visibleActions(s).length > 0);
        },

        get activeDepartmentObj() {
            return this.departments.find(d => d.key === this.activeDept) || this.departments[0];
        }
    }"
    class="volt-rb-root w-full space-y-4"
>
    {{-- 1. TOP COMMAND BAR --}}
    <div class="rounded-2xl border border-gray-200 bg-white/95 p-4 shadow-sm backdrop-blur-md dark:border-zinc-800 dark:bg-zinc-900/90">
        <div class="flex flex-wrap items-center justify-between gap-3">
            {{-- Live KPI Chips --}}
            <div class="flex flex-wrap items-center gap-2">
                <div class="inline-flex items-center gap-2 rounded-xl border border-red-500/25 bg-red-500/10 px-3 py-1.5 text-xs font-bold text-red-700 dark:text-red-300">
                    <x-filament::icon icon="heroicon-o-shield-check" class="h-4 w-4" />
                    <span>{{ $isAr ? 'الصلاحيات المفعّلة' : 'Enabled' }}:</span>
                    <span class="font-mono text-sm font-black text-gray-900 dark:text-white" x-text="enabledCount + ' / {{ $totalCatalogPermissions }}'"></span>
                </div>
                <div class="inline-flex items-center gap-2 rounded-xl border border-sky-500/25 bg-sky-500/10 px-3 py-1.5 text-xs font-bold text-sky-700 dark:text-sky-300">
                    <x-filament::icon icon="heroicon-o-squares-2x2" class="h-4 w-4" />
                    <span>{{ $isAr ? 'الأقسام النشطة' : 'Modules' }}:</span>
                    <span class="font-mono text-sm font-black text-gray-900 dark:text-white" x-text="activeModulesCount + ' / {{ $totalSections }}'"></span>
                </div>
                <div class="inline-flex items-center gap-2 rounded-xl border border-amber-500/30 bg-amber-500/10 px-3 py-1.5 text-xs font-bold text-amber-700 dark:text-amber-300">
                    <x-filament::icon icon="heroicon-o-exclamation-triangle" class="h-4 w-4" />
                    <span>{{ $isAr ? 'حرجة ومالية' : 'High Risk' }}:</span>
                    <span class="font-mono text-sm font-black" x-text="highRiskCount"></span>
                </div>
            </div>

            {{-- Quick Toolbar Actions --}}
            <div class="flex flex-wrap items-center gap-2">
                @if (! $isReadOnly)
                    <div class="flex items-center gap-1.5">
                        <select
                            x-model="selectedTemplate"
                            class="h-9 rounded-lg border border-gray-300 bg-white px-2.5 text-xs font-semibold text-gray-800 focus:border-red-500 focus:ring-red-500 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-200"
                        >
                            <option value="">{{ $isAr ? 'نسخ من قالب دور...' : 'Clone from template...' }}</option>
                            @foreach ($templateOptions as $tpl)
                                <option value="{{ $tpl['name'] }}">{{ $tpl['title'] }} ({{ $tpl['count'] }})</option>
                            @endforeach
                        </select>
                        <button
                            type="button"
                            @click="applyTemplate()"
                            :disabled="!selectedTemplate"
                            class="inline-flex h-9 items-center gap-1 rounded-lg border border-sky-500/35 bg-sky-500/15 px-3 text-xs font-bold text-sky-700 transition hover:bg-sky-500/25 disabled:opacity-40 dark:text-sky-300"
                        >
                            <x-filament::icon icon="heroicon-o-document-duplicate" class="h-3.5 w-3.5" />
                            <span>{{ $isAr ? 'تطبيق' : 'Apply' }}</span>
                        </button>
                    </div>

                    <button
                        type="button"
                        @click="grantAllViewOnly()"
                        class="inline-flex h-9 items-center gap-1 rounded-lg border border-sky-500/30 bg-white px-3 text-xs font-bold text-sky-700 transition hover:bg-sky-50 dark:border-sky-500/30 dark:bg-zinc-950 dark:text-sky-300 dark:hover:bg-sky-950/30"
                    >
                        {{ $isAr ? 'عرض فقط للكل' : 'View Only' }}
                    </button>
                    <button
                        type="button"
                        @click="grantAllCatalog()"
                        class="inline-flex h-9 items-center gap-1 rounded-lg border border-emerald-500/30 bg-emerald-500/12 px-3 text-xs font-bold text-emerald-700 transition hover:bg-emerald-500/20 dark:text-emerald-300"
                    >
                        {{ $isAr ? 'تفعيل المتاح' : 'Grant All' }}
                    </button>
                    <button
                        type="button"
                        @click="clearAllCatalog()"
                        class="inline-flex h-9 items-center gap-1 rounded-lg border border-red-500/30 bg-red-500/10 px-3 text-xs font-bold text-red-600 transition hover:bg-red-500/20 dark:text-red-400"
                    >
                        {{ $isAr ? 'مسح الكل' : 'Clear All' }}
                    </button>
                @endif

                <button
                    type="button"
                    @click="rawMode = !rawMode"
                    :class="rawMode ? 'border-red-500 bg-red-600 text-white' : 'border-gray-300 bg-white text-gray-700 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-300'"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border px-3 text-xs font-bold transition"
                >
                    <x-filament::icon icon="heroicon-o-code-bracket" class="h-3.5 w-3.5" />
                    <span>{{ $isAr ? 'مفاتيح تقنية' : 'Raw Keys' }}</span>
                </button>
            </div>
        </div>

        {{-- Search & Filter Pills --}}
        <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-gray-200/80 pt-3 dark:border-zinc-800">
            <div class="relative min-w-[220px] flex-1">
                <x-filament::icon icon="heroicon-o-magnifying-glass" class="pointer-events-none absolute start-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                <input
                    type="text"
                    x-model="search"
                    placeholder="{{ $isAr ? 'ابحث باسم الصلاحية أو الزر أو الوصف أو المفتاح...' : 'Search permission, button, description, or key...' }}"
                    class="h-9 w-full rounded-xl border border-gray-300 bg-gray-50 pe-3 ps-9 text-xs font-medium text-gray-900 placeholder:text-gray-400 focus:border-red-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-red-500/20 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white dark:focus:bg-zinc-900"
                />
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
                @foreach ([
                    ['key' => 'all', 'ar' => 'الكل', 'en' => 'All'],
                    ['key' => 'enabled', 'ar' => 'المفعّل', 'en' => 'Enabled'],
                    ['key' => 'disabled', 'ar' => 'غير المفعّل', 'en' => 'Disabled'],
                    ['key' => 'risk', 'ar' => 'حرجة ومالية', 'en' => 'Critical / Financial'],
                ] as $pill)
                    <button
                        type="button"
                        @click="filterMode = '{{ $pill['key'] }}'"
                        :class="filterMode === '{{ $pill['key'] }}'
                            ? 'border-red-500 bg-red-600 text-white shadow-sm'
                            : 'border-gray-200 bg-gray-100 text-gray-700 hover:bg-gray-200 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-700'"
                        class="rounded-full border px-3 py-1 text-[11px] font-bold transition"
                    >
                        {{ $isAr ? $pill['ar'] : $pill['en'] }}
                    </button>
                @endforeach
            </div>
        </div>
    </div>

    {{-- 2. MASTER-DETAIL SPLIT WORKSPACE --}}
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
        {{-- SIDEBAR: DEPARTMENTS NAV --}}
        <aside class="space-y-1.5 lg:col-span-3">
            <div class="rounded-2xl border border-gray-200 bg-white/95 p-2 shadow-sm dark:border-zinc-800 dark:bg-zinc-900/90 lg:sticky lg:top-20">
                <div class="px-3 pb-2 pt-1 text-[11px] font-extrabold uppercase tracking-wider text-gray-500 dark:text-zinc-400">
                    {{ $isAr ? 'أقسام النظام' : 'System Departments' }}
                </div>
                <div class="flex flex-col gap-1">
                    <template x-for="dept in departments" :key="dept.key">
                        <button
                            type="button"
                            @click="selectDept(dept.key)"
                            :class="activeDept === dept.key
                                ? 'border-red-500/45 bg-gradient-to-l from-red-600/18 to-red-600/5 text-red-700 dark:text-red-300'
                                : 'border-transparent text-gray-700 hover:bg-gray-100 dark:text-zinc-300 dark:hover:bg-zinc-800/70'"
                            class="flex w-full items-center justify-between gap-2 rounded-xl border px-3 py-2.5 text-start text-xs font-bold transition"
                        >
                            <div class="min-w-0 flex-1">
                                <div class="truncate" x-text="isAr ? dept.title_ar : dept.title_en"></div>
                                <div class="truncate text-[10px] font-medium text-gray-500 dark:text-zinc-400" x-text="dept.sections.length + (isAr ? ' وحدات' : ' modules')"></div>
                            </div>
                            <span
                                :class="getDeptActiveSections(dept) > 0
                                    ? 'bg-red-500/15 text-red-600 dark:text-red-300 border-red-500/30'
                                    : 'bg-gray-100 text-gray-500 dark:bg-zinc-800 dark:text-zinc-400 border-transparent'"
                                class="shrink-0 rounded-full border px-2 py-0.5 font-mono text-[10px] font-black"
                                x-text="getDeptActiveSections(dept) + '/' + dept.sections.length"
                            ></span>
                        </button>
                    </template>
                </div>
            </div>
        </aside>

        {{-- MAIN WORKSPACE: ACTIVE DEPARTMENT MODULE CARDS --}}
        <section class="min-w-0 space-y-4 lg:col-span-9">
            <template x-if="activeDepartmentObj">
                <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white/95 shadow-sm dark:border-zinc-800 dark:bg-zinc-900/90">
                    {{-- Department Header --}}
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 bg-gray-50/80 px-5 py-4 dark:border-zinc-800 dark:bg-zinc-950/70">
                        <div class="min-w-0">
                            <h3 class="text-base font-black text-gray-900 dark:text-white" x-text="isAr ? activeDepartmentObj.title_ar : activeDepartmentObj.title_en"></h3>
                            <p class="mt-0.5 text-xs text-gray-500 dark:text-zinc-400" x-text="isAr ? activeDepartmentObj.desc_ar : activeDepartmentObj.desc_en"></p>
                        </div>
                        @if (! $isReadOnly)
                            <div class="flex flex-wrap items-center gap-1.5">
                                <button
                                    type="button"
                                    @click="setDeptTier(activeDepartmentObj, 'view')"
                                    class="rounded-lg border border-sky-500/30 bg-sky-500/10 px-2.5 py-1.5 text-[11px] font-bold text-sky-700 transition hover:bg-sky-500/20 dark:text-sky-300"
                                >
                                    {{ $isAr ? 'عرض القسم' : 'View Dept' }}
                                </button>
                                <button
                                    type="button"
                                    @click="setDeptTier(activeDepartmentObj, 'full')"
                                    class="rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-2.5 py-1.5 text-[11px] font-bold text-emerald-700 transition hover:bg-emerald-500/20 dark:text-emerald-300"
                                >
                                    {{ $isAr ? 'كامل القسم' : 'Full Dept' }}
                                </button>
                                <button
                                    type="button"
                                    @click="setDeptTier(activeDepartmentObj, 'none')"
                                    class="rounded-lg border border-red-500/30 bg-red-500/10 px-2.5 py-1.5 text-[11px] font-bold text-red-600 transition hover:bg-red-500/20 dark:text-red-400"
                                >
                                    {{ $isAr ? 'مسح القسم' : 'Clear Dept' }}
                                </button>
                            </div>
                        @endif
                    </div>

                    {{-- Module Cards Stack --}}
                    <div class="space-y-3 p-4">
                        <template x-for="section in visibleSections(activeDepartmentObj)" :key="section.key">
                            <div
                                :class="getSectionCount(section) > 0
                                    ? 'border-red-500/35 dark:border-red-500/35'
                                    : 'border-gray-200 dark:border-zinc-800'"
                                class="overflow-hidden rounded-xl border bg-white transition-colors dark:bg-zinc-950/60"
                            >
                                {{-- Module Card Header --}}
                                <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="text-sm font-extrabold text-gray-900 dark:text-white" x-text="isAr ? section.title_ar : section.title_en"></span>
                                            <span
                                                :class="{
                                                    'bg-red-500/12 text-red-600 border-red-500/30 dark:text-red-300': section.risk === 'critical',
                                                    'bg-amber-500/12 text-amber-700 border-amber-500/30 dark:text-amber-300': section.risk === 'financial',
                                                    'bg-sky-500/12 text-sky-700 border-sky-500/30 dark:text-sky-300': section.risk === 'info',
                                                    'bg-gray-100 text-gray-600 border-gray-200 dark:bg-zinc-800 dark:text-zinc-400 dark:border-zinc-700': section.risk === 'standard',
                                                }"
                                                class="rounded-md border px-1.5 py-0.5 text-[10px] font-bold"
                                                x-text="section.risk === 'critical' ? (isAr ? 'حرج' : 'Critical') : (section.risk === 'financial' ? (isAr ? 'مالي' : 'Financial') : (section.risk === 'info' ? (isAr ? 'نطاق' : 'Scope') : (isAr ? 'تشغيلي' : 'Standard')))"
                                            ></span>
                                        </div>
                                        <p class="mt-0.5 text-[11px] text-gray-500 dark:text-zinc-400" x-text="isAr ? section.desc_ar : section.desc_en"></p>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2">
                                        {{-- Segmented Tier Control --}}
                                        @if (! $isReadOnly)
                                            <div class="inline-flex items-center gap-0.5 rounded-lg border border-gray-200 bg-gray-100 p-0.5 dark:border-zinc-800 dark:bg-zinc-900">
                                                <button type="button" @click="setSectionTier(section, 'none')"
                                                    :class="getSectionTier(section) === 'none' ? 'bg-white text-gray-800 shadow-sm dark:bg-zinc-700 dark:text-white' : 'text-gray-500 dark:text-zinc-400'"
                                                    class="rounded-md px-2 py-1 text-[10px] font-bold transition">
                                                    {{ $isAr ? 'بدون' : 'None' }}
                                                </button>
                                                <button type="button" @click="setSectionTier(section, 'view')"
                                                    :class="getSectionTier(section) === 'view' ? 'bg-sky-600 text-white shadow-sm' : 'text-gray-500 dark:text-zinc-400'"
                                                    class="rounded-md px-2 py-1 text-[10px] font-bold transition">
                                                    {{ $isAr ? 'عرض' : 'View' }}
                                                </button>
                                                <button type="button" @click="setSectionTier(section, 'operate')"
                                                    :class="getSectionTier(section) === 'operate' ? 'bg-red-600 text-white shadow-sm' : 'text-gray-500 dark:text-zinc-400'"
                                                    class="rounded-md px-2 py-1 text-[10px] font-bold transition">
                                                    {{ $isAr ? 'تشغيل' : 'Operate' }}
                                                </button>
                                                <button type="button" @click="setSectionTier(section, 'full')"
                                                    :class="getSectionTier(section) === 'full' ? 'bg-emerald-600 text-white shadow-sm' : 'text-gray-500 dark:text-zinc-400'"
                                                    class="rounded-md px-2 py-1 text-[10px] font-bold transition">
                                                    {{ $isAr ? 'كامل' : 'Full' }}
                                                </button>
                                                <span x-show="getSectionTier(section) === 'custom'"
                                                    class="rounded-md bg-amber-500 px-2 py-1 text-[10px] font-bold text-white">
                                                    {{ $isAr ? 'مخصص' : 'Custom' }}
                                                </span>
                                            </div>
                                        @endif

                                        <span
                                            :class="getSectionCount(section) > 0 ? 'bg-red-500/15 text-red-600 dark:text-red-300' : 'bg-gray-100 text-gray-500 dark:bg-zinc-800 dark:text-zinc-400'"
                                            class="rounded-md px-2 py-1 font-mono text-[11px] font-bold"
                                            x-text="getSectionCount(section) + '/' + section.actions.length"
                                        ></span>

                                        <button
                                            type="button"
                                            @click="toggleExpand(section.key)"
                                            class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 transition hover:text-gray-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-400 dark:hover:text-white"
                                        >
                                            <x-filament::icon icon="heroicon-o-chevron-down" class="h-4 w-4 transition-transform duration-200" ::class="expanded[section.key] ? 'rotate-180' : ''" />
                                        </button>
                                    </div>
                                </div>

                                {{-- 2-Column Permission Items Grid --}}
                                <div
                                    x-show="expanded[section.key]"
                                    x-collapse
                                    class="grid grid-cols-1 gap-2.5 border-t border-gray-200 bg-gray-50/70 p-3 dark:border-zinc-800 dark:bg-zinc-900/50 md:grid-cols-2"
                                >
                                    <template x-for="action in visibleActions(section)" :key="action.key">
                                        <div
                                            @click="togglePerm(action.key)"
                                            role="checkbox"
                                            :aria-checked="hasPerm(action.key) ? 'true' : 'false'"
                                            :class="{
                                                'border-red-500/50 bg-red-500/8 dark:bg-red-500/10': hasPerm(action.key),
                                                'border-gray-200 bg-white dark:border-zinc-800 dark:bg-zinc-950/70': !hasPerm(action.key),
                                                'cursor-pointer hover:border-red-500/40': !isReadOnly && canGrant(action.key),
                                                'opacity-65 cursor-not-allowed': isReadOnly || !canGrant(action.key),
                                            }"
                                            class="flex items-start gap-3 rounded-xl border p-3 transition-all duration-150 select-none"
                                        >
                                            {{-- Checkbox / Read-only indicator --}}
                                            <span
                                                :class="hasPerm(action.key)
                                                    ? 'border-red-600 bg-red-600 text-white shadow-sm shadow-red-600/30'
                                                    : 'border-gray-300 bg-white text-transparent dark:border-zinc-600 dark:bg-zinc-900'"
                                                class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-md border text-[11px] font-black transition"
                                            >
                                                ✓
                                            </span>

                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-start justify-between gap-2">
                                                    <span class="text-xs font-bold text-gray-900 dark:text-white" x-text="isAr ? action.title_ar : action.title_en"></span>
                                                    <span
                                                        x-show="action.risk !== 'standard'"
                                                        :class="{
                                                            'bg-red-500/15 text-red-600 dark:text-red-300': action.risk === 'critical',
                                                            'bg-amber-500/15 text-amber-700 dark:text-amber-300': action.risk === 'financial',
                                                            'bg-sky-500/15 text-sky-700 dark:text-sky-300': action.risk === 'info',
                                                        }"
                                                        class="shrink-0 rounded px-1.5 py-0.5 text-[9px] font-bold"
                                                        x-text="action.risk === 'critical' ? (isAr ? 'حرج' : 'Critical') : (action.risk === 'financial' ? (isAr ? 'مالي' : 'Finance') : (isAr ? 'نطاق' : 'Scope'))"
                                                    ></span>
                                                </div>
                                                <p class="mt-0.5 text-[11px] leading-relaxed text-gray-500 dark:text-zinc-400" x-text="isAr ? action.desc_ar : action.desc_en"></p>
                                                <p
                                                    x-show="action.risk_note_ar || action.risk_note_en"
                                                    :class="action.risk === 'critical' ? 'text-red-600 dark:text-red-400' : 'text-amber-600 dark:text-amber-400'"
                                                    class="mt-1 text-[10px] font-semibold"
                                                    x-text="'⚠ ' + (isAr ? action.risk_note_ar : action.risk_note_en)"
                                                ></p>
                                                <code
                                                    x-show="rawMode"
                                                    class="mt-1.5 inline-block rounded bg-gray-100 px-1.5 py-0.5 font-mono text-[10px] text-gray-600 dark:bg-zinc-800 dark:text-zinc-300"
                                                    x-text="action.key"
                                                ></code>
                                                <span
                                                    x-show="!isReadOnly && !canGrant(action.key)"
                                                    class="mt-1 block text-[10px] font-bold text-amber-600 dark:text-amber-400"
                                                >
                                                    🔒 {{ $isAr ? 'لا تملك هذه الصلاحية لمنحها' : 'You cannot grant a permission you lack' }}
                                                </span>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>

                        <div
                            x-show="visibleSections(activeDepartmentObj).length === 0"
                            class="rounded-xl border border-dashed border-gray-300 p-8 text-center text-xs text-gray-500 dark:border-zinc-700 dark:text-zinc-400"
                        >
                            {{ $isAr ? 'لا توجد صلاحيات مطابقة للبحث في هذا القسم.' : 'No permissions match your search in this department.' }}
                        </div>
                    </div>
                </div>
            </template>
        </section>
    </div>
</div>
