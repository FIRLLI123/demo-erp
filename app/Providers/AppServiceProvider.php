<?php

namespace App\Providers;

use App\Services\DeviceSessionGuard;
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
        date_default_timezone_set(config('app.timezone', 'Asia/Jakarta'));

        Gate::before(function ($user, $ability) {
            // has_full_access = cakupan WILAYAH (bukan hak akses menu), jadi tidak boleh bypass permission.
            // User dengan nama IT-DEV dan role Super User bypass seluruh permission.
            if (DeviceSessionGuard::isItDev($user) || $user->hasRole('Super User')) {
                return true;
            }
            return null;
        });
    }
}
