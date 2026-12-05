<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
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
        Gate::before(function ($user, $ability) {
            // has_full_access = cakupan WILAYAH (bukan hak akses menu), jadi tidak boleh bypass permission.
            if ($user->hasRole('Super User')) {
                return true;
            }
            return null;
        });
    }
}
