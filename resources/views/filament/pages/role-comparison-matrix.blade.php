<x-filament-panels::page>
    @php
        $isAr = app()->getLocale() === 'ar';
        $departments = $this->departments;
        $rolesData = $this->rolesData;
        $totalPermissions = $this->totalPermissionsCount;
    @endphp

    <div
        x-data="{
            isAr: @js($isAr),
            departments: @js($departments),
            roles: @js($rolesData),
            selectedRoleIds: @js(array_column($rolesData, 'id')),
            activeDept: 'all',
            search: '',
            onlyDiff: false,

            toggleRole(id) {
                if (this.selectedRoleIds.includes(id)) {
                    if (this.selectedRoleIds.length > 1) {
                        this.selectedRoleIds = this.selectedRoleIds.filter(r => r !== id);
                    }
                } else {
                    this.selectedRoleIds = [...this.selectedRoleIds, id];
                }
            },

            get visibleRoles() {
                return this.roles.filter(r => this.selectedRoleIds.includes(r.id));
            },

            hasPerm(role, key) {
                return Array.isArray(role.permissions) && role.permissions.includes(key);
            },

            rowDiffers(key) {
                const vals = this.visibleRoles.map(r => this.hasPerm(r, key));
                return new Set(vals).size > 1;
            },

            filteredDepartments() {
                const q = this.search.trim().toLowerCase();
                return this.departments
                    .filter(d => this.activeDept === 'all' || d.key === this.activeDept)
                    .map(d => ({
                        ...d,
                        sections: d.sections.map(s => ({
                            ...s,
                            actions: s.actions.filter(a => {
                                if (this.onlyDiff && !this.rowDiffers(a.key)) return false;
                                if (!q) return true;
                                return (a.key || '').toLowerCase().includes(q)
                                    || (a.title_ar || '').toLowerCase().includes(q)
                                    || (a.title_en || '').toLowerCase().includes(q)
                                    || (s.title_ar || '').toLowerCase().includes(q)
                                    || (s.title_en || '').toLowerCase().includes(q);
                            })
                        })).filter(s => s.actions.length > 0)
                    })).filter(d => d.sections.length > 0);
            }
        }"
        class="space-y-4"
    >
        {{-- Command Toolbar --}}
        <div class="rounded-2xl border border-gray-200 bg-white/95 p-4 shadow-sm backdrop-blur-md dark:border-zinc-800 dark:bg-zinc-900/90 print:hidden">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <div class="inline-flex items-center gap-2 rounded-xl border border-red-500/25 bg-red-500/10 px-3 py-1.5 text-xs font-bold text-red-700 dark:text-red-300">
                        <span>{{ $isAr ? 'الأدوار' : 'Roles' }}:</span>
                        <span class="font-mono text-sm font-black" x-text="roles.length"></span>
                    </div>
                    <div class="inline-flex items-center gap-2 rounded-xl border border-sky-500/25 bg-sky-500/10 px-3 py-1.5 text-xs font-bold text-sky-700 dark:text-sky-300">
                        <span>{{ $isAr ? 'إجمالي الصلاحيات' : 'Permissions' }}:</span>
                        <span class="font-mono text-sm font-black">{{ $totalPermissions }}</span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        @click="onlyDiff = !onlyDiff"
                        :class="onlyDiff ? 'border-amber-500 bg-amber-500 text-white' : 'border-gray-300 bg-white text-gray-700 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-300'"
                        class="rounded-lg border px-3 py-1.5 text-xs font-bold transition"
                    >
                        {{ $isAr ? 'الاختلافات فقط' : 'Differences Only' }}
                    </button>
                    <button
                        type="button"
                        onclick="window.print()"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-red-500/30 bg-red-600 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-red-700"
                    >
                        <x-filament::icon icon="heroicon-o-printer" class="h-4 w-4" />
                        <span>{{ $isAr ? 'طباعة المصفوفة' : 'Print Matrix' }}</span>
                    </button>
                </div>
            </div>

            {{-- Role Filter Chips --}}
            <div class="mt-3 flex flex-wrap items-center gap-1.5 border-t border-gray-200/80 pt-3 dark:border-zinc-800">
                <span class="text-[11px] font-bold text-gray-500 dark:text-zinc-400">{{ $isAr ? 'الأدوار المعروضة:' : 'Visible Roles:' }}</span>
                <template x-for="r in roles" :key="r.id">
                    <button
                        type="button"
                        @click="toggleRole(r.id)"
                        :class="selectedRoleIds.includes(r.id)
                            ? 'border-red-500/45 bg-red-500/15 text-red-700 dark:text-red-300'
                            : 'border-gray-200 bg-gray-100 text-gray-500 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-400'"
                        class="rounded-full border px-3 py-1 text-[11px] font-bold transition"
                        x-text="r.title"
                    ></button>
                </template>
            </div>

            {{-- Search & Department Select --}}
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <input
                    type="text"
                    x-model="search"
                    placeholder="{{ $isAr ? 'بحث في الصلاحيات والأقسام...' : 'Search permissions & modules...' }}"
                    class="h-9 min-w-[220px] flex-1 rounded-xl border border-gray-300 bg-gray-50 px-3 text-xs text-gray-900 focus:border-red-500 focus:outline-none dark:border-zinc-700 dark:bg-zinc-950 dark:text-white"
                />
                <select
                    x-model="activeDept"
                    class="h-9 rounded-xl border border-gray-300 bg-white px-3 text-xs font-bold text-gray-800 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-200"
                >
                    <option value="all">{{ $isAr ? 'كل الأقسام' : 'All Departments' }}</option>
                    @foreach ($departments as $dept)
                        <option value="{{ $dept['key'] }}">{{ $isAr ? $dept['title_ar'] : $dept['title_en'] }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- Comparison Matrix Table --}}
        <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900/90">
            <table class="min-w-full border-collapse text-xs">
                <thead class="sticky top-0 z-10 bg-gray-100 dark:bg-zinc-950">
                    <tr class="border-b border-gray-200 dark:border-zinc-800">
                        <th class="sticky start-0 z-20 min-w-[260px] bg-gray-100 px-4 py-3 text-start font-extrabold text-gray-900 dark:bg-zinc-950 dark:text-white">
                            {{ $isAr ? 'الصلاحية / القسم' : 'Permission / Module' }}
                        </th>
                        <template x-for="r in visibleRoles" :key="r.id">
                            <th class="min-w-[130px] px-3 py-3 text-center">
                                <div class="font-extrabold text-gray-900 dark:text-white" x-text="r.title"></div>
                                <div class="mt-0.5 font-mono text-[10px] font-bold text-gray-500 dark:text-zinc-400" x-text="r.permissions.length + '/{{ $totalPermissions }}'"></div>
                                <template x-if="r.can_edit && r.edit_url">
                                    <a :href="r.edit_url" class="mt-1 inline-block text-[10px] font-bold text-sky-600 hover:underline dark:text-sky-400 print:hidden">
                                        {{ $isAr ? 'تعديل' : 'Edit' }}
                                    </a>
                                </template>
                            </th>
                        </template>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="dept in filteredDepartments()" :key="dept.key">
                        <tr class="border-y border-red-500/20 bg-red-500/8">
                            <td :colspan="visibleRoles.length + 1" class="px-4 py-2 text-xs font-black text-red-700 dark:text-red-300" x-text="isAr ? dept.title_ar : dept.title_en"></td>
                        </tr>
                        <template x-for="section in dept.sections" :key="section.key">
                            <tr class="border-b border-gray-200/60 bg-gray-50/70 dark:border-zinc-800 dark:bg-zinc-900">
                                <td :colspan="visibleRoles.length + 1" class="px-4 py-1.5 text-[11px] font-extrabold text-gray-700 dark:text-zinc-300" x-text="'↳ ' + (isAr ? section.title_ar : section.title_en)"></td>
                            </tr>
                            <template x-for="action in section.actions" :key="action.key">
                                <tr class="border-b border-gray-100 transition hover:bg-gray-50 dark:border-zinc-800/70 dark:hover:bg-zinc-800/40">
                                    <td class="sticky start-0 bg-white px-4 py-2 dark:bg-zinc-900">
                                        <div class="font-semibold text-gray-900 dark:text-white" x-text="isAr ? action.title_ar : action.title_en"></div>
                                        <div class="font-mono text-[10px] text-gray-400" x-text="action.key"></div>
                                    </td>
                                    <template x-for="r in visibleRoles" :key="r.id + '-' + action.key">
                                        <td class="px-3 py-2 text-center">
                                            <span
                                                x-show="hasPerm(r, action.key)"
                                                class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-emerald-500/15 text-xs font-black text-emerald-600 dark:text-emerald-400"
                                            >✓</span>
                                            <span
                                                x-show="!hasPerm(r, action.key)"
                                                class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-gray-100 text-xs font-bold text-gray-400 dark:bg-zinc-800 dark:text-zinc-600"
                                            >—</span>
                                        </td>
                                    </template>
                                </tr>
                            </template>
                        </template>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
</x-filament-panels::page>
