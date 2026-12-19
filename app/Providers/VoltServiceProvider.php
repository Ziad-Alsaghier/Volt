<?php

declare(strict_types=1);

namespace App\Providers;

use App\Listeners\VoltDomainEventSubscriber;
use App\Services\DashboardCacheInvalidator;
use App\Services\FreezePolicyResolver;
use App\Services\LocaleManager;
use App\Services\OccupancyService;
use App\Services\SettingsService;
use App\Services\VoltNotifier;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class VoltServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SettingsService::class);
        $this->app->singleton(FreezePolicyResolver::class);
        $this->app->singleton(OccupancyService::class);
        $this->app->singleton(LocaleManager::class);
        $this->app->singleton(DashboardCacheInvalidator::class);
        $this->app->singleton(VoltNotifier::class);
    }

    public function boot(): void
    {
        $this->app->make(SettingsService::class)->syncRuntimeConfig();
        Event::subscribe(VoltDomainEventSubscriber::class);
    }
}
