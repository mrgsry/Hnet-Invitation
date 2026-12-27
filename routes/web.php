<?php

use App\Http\Controllers\Customer\DashboardController as CustomerDashboardController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Katalog publik (Fase 3) — didefinisikan SEBELUM auth & catch-all agar
// tidak tertangkap rute /{slug}. Nama rute mengikuti docs/03 §1.
use App\Http\Controllers\Public\CatalogController;
use App\Http\Controllers\Public\LandingController;
use App\Http\Controllers\Public\TemplateController;

Route::get('/', LandingController::class)->name('public.landing');

Route::get('/katalog', [CatalogController::class, 'index'])->name('public.catalog');

Route::get('/template/{template:slug}', [TemplateController::class, 'show'])
    ->name('public.template.show');

Route::get('/preview/{template:slug}', [TemplateController::class, 'preview'])
    ->name('public.template.preview');

// Fallback ramah untuk undangan draft/expired (docs/03 §1) — halaman 404
// tetap dipakai langsung agar keberadaan undangan tidak bocor (docs/02 §11).
Route::get('/undangan-tidak-tersedia', fn () => response()->view('errors.404', [], 404))
    ->name('public.invitation.unavailable');

// Area terproteksi: peran ditentukan middleware role:...
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/app', [CustomerDashboardController::class, 'index'])
        ->middleware('role:customer')
        ->name('customer.dashboard');
});

// Jembatan tautan lama Breeze (/dashboard) → area sesuai peran.
Route::get('/dashboard', function () {
    $user = auth()->user();

    return redirect($user->isAdmin() ? route('admin.dashboard') : route('customer.dashboard'));
})->middleware('auth')->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

/*
|--------------------------------------------------------------------------
| Undangan Publik (Template Engine — Fase 2)
|--------------------------------------------------------------------------
|
| Rute catch-all DIPINDAH ke routes/invitation-catchall.php yang di-load
| setelah routes admin — agar `/admin` dll. tidak tertangkap `/{slug}`.
|
*/
