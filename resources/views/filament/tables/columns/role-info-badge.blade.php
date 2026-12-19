@php
    use App\Support\VoltPermissionRegistry;

    $record = $getRecord();
    $isAr = app()->getLocale() === 'ar';
    $meta = VoltPermissionRegistry::getRoleMeta((string) $record->name);
    $title = $isAr ? $meta['title_ar'] : $meta['title_en'];
    $desc = $isAr ? $meta['description_ar'] : $meta['description_en'];
    $scope = $isAr ? $meta['scope_ar'] : $meta['scope_en'];
    $recommended = $isAr ? $meta['recommended_for_ar'] : $meta['recommended_for_en'];
    $fullDesc = $desc . ' — ' . ($isAr ? 'الأنسب لـ: ' : 'Best for: ') . $recommended;
    $isProtected = in_array(strtolower((string) $record->name), array_map('strtolower', VoltPermissionRegistry::IMMUTABLE_ROLES), true);
    $isSystem = in_array(strtolower((string) $record->name), array_map('strtolower', VoltPermissionRegistry::SYSTEM_ROLES), true);
    $risk = $meta['risk_level'] ?? 'standard';
@endphp

@include('filament.components.rbac-tooltip-host')

<div class="flex items-center gap-2 py-1">
    <div class="flex flex-col">
        <div class="flex items-center gap-2">
            <span class="font-bold text-gray-900 dark:text-white">{{ $title }}</span>
            <button
                type="button"
                class="inline-flex h-5 w-5 items-center justify-center rounded-full border text-[10px] font-bold transition hover:scale-105 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500
                    {{ $risk === 'critical'
                        ? 'border-red-500/40 bg-red-500/15 text-red-600 dark:text-red-400'
                        : ($risk === 'financial'
                            ? 'border-amber-500/40 bg-amber-500/15 text-amber-600 dark:text-amber-400'
                            : 'border-sky-500/40 bg-sky-500/15 text-sky-600 dark:text-sky-400') }}"
                aria-label="{{ $title }}"
                data-tip-title="{{ $title }}"
                data-tip-desc="{{ $fullDesc }}"
                data-tip-risk="{{ $risk }}"
                data-tip-badge="{{ $scope }}"
                onmouseenter="window.voltShowRbacTip(this)"
                onmouseleave="window.voltHideRbacTip()"
                onfocus="window.voltShowRbacTip(this)"
                onblur="window.voltHideRbacTip()"
                onclick="event.stopPropagation(); window.voltShowRbacTip(this);"
            >
                i
            </button>
            @if ($isProtected)
                <span class="inline-flex items-center gap-1 rounded-md border border-red-500/35 bg-red-500/12 px-2 py-0.5 text-[10px] font-extrabold text-red-600 dark:text-red-300">
                    <x-filament::icon icon="heroicon-o-lock-closed" class="h-3 w-3" />
                    {{ $isAr ? 'محمي' : 'Protected' }}
                </span>
            @elseif ($isSystem)
                <span class="inline-flex items-center gap-1 rounded-md border border-sky-500/30 bg-sky-500/12 px-2 py-0.5 text-[10px] font-bold text-sky-700 dark:text-sky-300">
                    {{ $isAr ? 'أساسي' : 'System' }}
                </span>
            @else
                <span class="inline-flex items-center gap-1 rounded-md border border-emerald-500/30 bg-emerald-500/12 px-2 py-0.5 text-[10px] font-bold text-emerald-700 dark:text-emerald-300">
                    {{ $isAr ? 'مخصص' : 'Custom' }}
                </span>
            @endif
        </div>
        <span class="text-xs text-gray-500 dark:text-gray-400">{{ $scope }}</span>
    </div>
</div>
