<?php

namespace App\Providers;

use App\Models\Order;
use Illuminate\Support\Facades\Blade;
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
        Blade::component('layouts.admin', 'admin-layout');
        Blade::component('layouts.customer', 'customer-layout');
        Blade::component('layouts.public', 'public-layout');

        // Badge jumlah order menunggu verifikasi di sidebar admin (docs/04 §8).
        View::composer('layouts.admin', function ($view): void {
            $view->with(
                'pendingVerificationCount',
                Order::query()->where('status', 'waiting_verification')->count()
            );
        });
    }
}
