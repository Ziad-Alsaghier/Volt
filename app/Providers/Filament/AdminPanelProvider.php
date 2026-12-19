<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\VoltLogin;
use App\Filament\Pages\VoltDashboard;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Filament\Actions\Action;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\FontProviders\GoogleFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(VoltLogin::class)
            ->profile()
            ->multiFactorAuthentication([
                AppAuthentication::make()->recoverable(),
            ], isRequired: app()->isProduction())
            ->brandName('VOLT GYM')
            ->favicon(asset('favicon.ico'))
            ->brandLogo(fn () => view('filament.brand-logo'))
            ->brandLogoHeight('2.75rem')
            ->maxContentWidth(Width::Full)
            ->sidebarCollapsibleOnDesktop()
            ->spa(hasPrefetching: true)
            ->darkMode(true)
            ->databaseNotifications()
            ->databaseNotificationsPolling('60s')
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->colors([
                'primary' => Color::hex('#E01B1B'),
                'info' => Color::hex('#00A6E0'),
                'success' => Color::hex('#22C55E'),
                'warning' => Color::hex('#F59E0B'),
                'danger' => Color::hex('#EF4444'),
                'gray' => Color::Zinc,
            ])
            ->font(
                family: fn (): string => app()->getLocale() === 'ar' ? 'Cairo' : 'Inter',
                provider: GoogleFontProvider::class,
            )
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn () => view('filament.obsidian-head'),
            )
            ->renderHook(
                PanelsRenderHook::BODY_START,
                fn () => view('filament.aurora-canvas'),
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn () => view('filament.floating-dock'),
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn () => view('components.volt.toast-center'),
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn () => view('components.volt-3d-modal'),
            )
            ->renderHook(
                PanelsRenderHook::SIDEBAR_FOOTER,
                fn () => view('filament.sidebar-footer'),
            )
            ->renderHook(
                PanelsRenderHook::TOPBAR_START,
                fn () => view('filament.topbar-telemetry'),
            )
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_AFTER,
                fn () => view('filament.topbar-actions'),
            )
            ->userMenuItems([
                'locale_ar' => Action::make('locale_ar')
                    ->label('العربية (RTL)')
                    ->icon('heroicon-o-language')
                    ->url(fn (): string => route('volt.locale', ['locale' => 'ar']))
                    ->visible(fn (): bool => app()->getLocale() !== 'ar'),
                'locale_en' => Action::make('locale_en')
                    ->label('English (LTR)')
                    ->icon('heroicon-o-language')
                    ->url(fn (): string => route('volt.locale', ['locale' => 'en']))
                    ->visible(fn (): bool => app()->getLocale() !== 'en'),
            ])
            ->navigationGroups([
                NavigationGroup::make()->label(fn (): string => __('navigation.groups.front_desk')),
                NavigationGroup::make()->label(fn (): string => __('navigation.groups.sales_crm')),
                NavigationGroup::make()->label(fn (): string => __('navigation.groups.members')),
                NavigationGroup::make()->label(fn (): string => __('navigation.groups.plans')),
                NavigationGroup::make()->label(fn (): string => __('navigation.groups.finance')),
                NavigationGroup::make()->label(fn (): string => __('navigation.groups.governance')),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                VoltDashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->middleware([
                SecurityHeaders::class,
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                SetLocale::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
