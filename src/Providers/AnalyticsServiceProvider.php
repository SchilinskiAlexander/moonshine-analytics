<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineAnalytics\Providers;

use Illuminate\Support\ServiceProvider;
use MoonShine\Contracts\Core\DependencyInjection\CoreContract;
use MoonShine\Laravel\DependencyInjection\MoonShineConfigurator;
use SchilinskiAlexander\MoonShineAnalytics\MoonShine\Pages\CustomersPage;
use SchilinskiAlexander\MoonShineAnalytics\MoonShine\Pages\DashboardPage;
use SchilinskiAlexander\MoonShineAnalytics\MoonShine\Pages\PaymentsPage;
use SchilinskiAlexander\MoonShineAnalytics\MoonShine\Pages\ProductsPage;
use SchilinskiAlexander\MoonShineAnalytics\MoonShine\Pages\SalesPage;
use SchilinskiAlexander\MoonShineAnalytics\MoonShine\Pages\TaxPage;

final class AnalyticsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/moonshine-analytics.php', 'moonshine-analytics');
    }

    /**
     * @param  CoreContract<MoonShineConfigurator>  $core
     */
    public function boot(CoreContract $core): void
    {
        $this->loadTranslationsFrom(__DIR__.'/../../lang', 'moonshine-analytics');
        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'moonshine-analytics');
        $this->loadRoutesFrom(__DIR__.'/../../routes/admin.php');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../../config/moonshine-analytics.php' => config_path('moonshine-analytics.php'),
            ], 'moonshine-analytics-config');

            $this->publishes([
                __DIR__.'/../../lang' => $this->app->langPath('vendor/moonshine-analytics'),
            ], 'moonshine-analytics-lang');

            $this->publishes([
                __DIR__.'/../../resources/views' => resource_path('views/vendor/moonshine-analytics'),
            ], 'moonshine-analytics-views');
        }

        $core->pages([
            DashboardPage::class,
            SalesPage::class,
            PaymentsPage::class,
            ProductsPage::class,
            CustomersPage::class,
            TaxPage::class,
        ]);
    }
}
