<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Customer\DashboardController as CustomerDashboardController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Katalog publik (Fase 3) — didefinisikan SEBELUM auth & catch-all agar
// tidak tertangkap rute /{slug}. Nama rute mengikuti docs/03 §1.
use App\Http\Controllers\Public\CatalogController;
use App\Http\Controllers\Public\InvitationController;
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
    Route::get('/admin', [AdminDashboardController::class, 'index'])
        ->middleware('role:admin')
        ->name('admin.dashboard');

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
| Rute setelah auth: `/{slug}` adalah catch-all, sehingga hanya menangkap
| path yang tidak dipakai route internal (admin, app, auth, preview).
| Slug dibatasi karakter aman agar tak menggerus segmen rute lain.
|
*/

Route::get('/preview/{template:slug}', [TemplateController::class, 'preview'])
    ->name('public.template.preview');

Route::get('/{slug}/t/{token}', [InvitationController::class, 'guest'])
    ->where('slug', '[a-z0-9-]+')
    ->where('token', '[a-zA-Z0-9_-]+')
    ->name('invitation.guest');

Route::get('/{slug}', [InvitationController::class, 'show'])
    ->where('slug', '[a-z0-9-]+')
    ->name('invitation.show');
