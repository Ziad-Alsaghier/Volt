@if (auth()->check())
    @php
        $dockItems = [
            [
                'label' => app()->getLocale() === 'ar' ? 'الرئيسية' : 'Command',
                'href' => \App\Filament\Pages\VoltDashboard::getUrl(),
                'active' => request()->routeIs('filament.admin.pages.volt-dashboard'),
                'accent' => 'default',
                'icon' => 'M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z',
            ],
            [
                'label' => app()->getLocale() === 'ar' ? 'الاستقبال' : 'Check-In',
                'href' => \App\Filament\Pages\FrontDesk::getUrl(),
                'active' => request()->routeIs('filament.admin.pages.front-desk'),
                'accent' => 'red',
                'icon' => 'M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z',
            ],
            [
                'label' => __('members.plural'),
                'href' => \App\Filament\Resources\Members\MemberResource::getUrl(),
                'active' => request()->routeIs('filament.admin.resources.members.*'),
                'accent' => 'default',
                'icon' => 'M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z',
            ],
            [
                'label' => __('freeze.plural'),
                'href' => \App\Filament\Resources\Freezes\FreezeResource::getUrl(),
                'active' => request()->routeIs('filament.admin.resources.freezes.*'),
                'accent' => 'ice',
                'icon' => 'M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z',
            ],
            [
                'label' => __('invitations.plural'),
                'href' => \App\Filament\Resources\GuestInvitations\GuestInvitationResource::getUrl(),
                'active' => request()->routeIs('filament.admin.resources.guest-invitations.*'),
                'accent' => 'ice',
                'icon' => 'M16.5 6v.75m0 3v.75m0 3v.75m0 3V18m-9-5.25h5.25M7.5 15h3M3.375 5.25c-.621 0-1.125.504-1.125 1.125v3.026a2.999 2.999 0 010 5.198v3.026c0 .621.504 1.125 1.125 1.125h17.25c.621 0 1.125-.504 1.125-1.125v-3.026a2.999 2.999 0 010-5.198V6.375c0-.621-.504-1.125-1.125-1.125H3.375z',
            ],
            [
                'label' => __('modules.reports.title'),
                'href' => \App\Filament\Pages\VoltReports::getUrl(),
                'active' => request()->routeIs('filament.admin.pages.volt-reports'),
                'accent' => 'default',
                'icon' => 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z',
            ],
        ];
    @endphp

    <nav aria-label="Quick Command Dock" class="volt-floating-dock">
        @foreach ($dockItems as $item)
            <a
                href="{{ $item['href'] }}"
                class="volt-dock-item {{ $item['active'] ? 'is-active' : '' }} {{ $item['accent'] === 'red' ? 'is-red' : ($item['accent'] === 'ice' ? 'is-ice' : '') }}"
                title="{{ $item['label'] }}"
            >
                <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                </svg>
                <span class="hidden md:inline text-xs font-bold">{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>
@endif
