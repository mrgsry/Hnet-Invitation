<?php

namespace App\Providers;

use App\Models\Order;
use App\Services\ChatService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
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

        // Badge jumlah order menunggu verifikasi di sidebar admin (docs/04 §8)
        // + badge chat pelanggan fase live yang belum dibaca.
        View::composer('layouts.admin', function ($view): void {
            $view->with(
                'pendingVerificationCount',
                Order::query()->where('status', 'waiting_verification')->count()
            );
            $view->with('chatUnreadCount', ChatService::unreadForAdmin());
        });

        // Rate limiting area customer (docs/03 §6).
        RateLimiter::for('broadcast-links', fn (Request $request): Limit => Limit::perMinute(30)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('gallery-upload', fn (Request $request): Limit => Limit::perMinute(20)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('guest-import', fn (Request $request): Limit => Limit::perMinute(10)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('chat-send', fn (Request $request): Limit => Limit::perMinute(20)->by($request->user()?->id ?: $request->ip()));
        // Buku tamu undangan publik (tamu tanpa akun) — batasi spam per IP.
        RateLimiter::for('invitation-message', fn (Request $request): Limit => Limit::perMinute(6)->by($request->ip()));
    }
}
