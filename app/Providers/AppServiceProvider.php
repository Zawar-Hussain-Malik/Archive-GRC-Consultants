<?php

namespace App\Providers;

use App\Models\Framework;
use App\Models\Service;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer([
            'layouts.site',
            'site.*',
            'layouts.admin',
            'layouts.portal',
            'admin.login',
            'portal.login',
        ], function ($view): void {
            $view->with('siteContent', SiteSetting::resolvedContent());
            $catalogAvailable = Schema::hasTable('frameworks')
                && Schema::hasTable('services')
                && Schema::hasTable('framework_service');

            $view->with('siteFrameworks', $catalogAvailable
                ? Framework::published()
                    ->with(['services' => fn ($query) => $query->published()->orderBy('services.order')])
                    ->orderBy('order')
                    ->get()
                : collect()
            );
            $view->with('siteServices', $catalogAvailable
                ? Service::published()
                    ->with(['frameworks' => fn ($query) => $query->published()->orderBy('frameworks.order')])
                    ->orderBy('order')
                    ->get()
                : collect()
            );
        });
    }
}
