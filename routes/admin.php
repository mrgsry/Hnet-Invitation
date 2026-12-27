<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ChatController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\InvitationController;
use App\Http\Controllers\Admin\InvitationDataController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TemplateController;
use App\Http\Controllers\Admin\WorkController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Area Admin (Fase 4) — docs/03 §4
|--------------------------------------------------------------------------
|
| Semua route memakai middleware `role:admin`; tumpukan auth+verified
| dideklarasikan pada grup. Prefix name `admin.` dipakai link di sidebar.
|
*/

Route::middleware(['auth', 'verified', 'role:admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Kategori (CRUD standar) — nama route sesuai docs/03: admin.categories.*
    Route::resource('kategori', CategoryController::class)
        ->parameters(['kategori' => 'category'])
        ->names('categories')
        ->except(['show']);

    // Template (CRUD + thumbnail + settings_schema) — admin.templates.*
    Route::post('template/schema-preview', [TemplateController::class, 'schemaPreview'])
        ->name('templates.schema-preview');
    Route::post('template/zip-install', [TemplateController::class, 'zipInstall'])
        ->name('templates.zip-install');
    Route::delete('template/tema/{folder}', [TemplateController::class, 'themeDestroy'])
        ->where('folder', '[a-z0-9-]+')
        ->name('templates.theme-destroy');
    Route::resource('template', TemplateController::class)
        ->parameters(['template' => 'template'])
        ->names('templates')
        ->except(['show']);

    // Undangan
    Route::get('undangan', [InvitationController::class, 'index'])->name('invitations.index');
    Route::get('undangan/{invitation}/edit', [InvitationDataController::class, 'edit'])->name('invitations.edit');
    Route::put('undangan/{invitation}/data', [InvitationDataController::class, 'update'])->name('invitations.update');
    Route::get('undangan/{invitation}/pratinjau', [InvitationDataController::class, 'preview'])->name('invitations.preview');
    Route::get('undangan/{invitation}', [InvitationController::class, 'show'])->name('invitations.show');
    Route::post('undangan/{invitation}/publish', [InvitationController::class, 'forcePublish'])->name('invitations.force-publish');
    Route::post('undangan/{invitation}/unpublish', [InvitationController::class, 'unpublish'])->name('invitations.unpublish');
    Route::post('undangan/{invitation}/kadaluarsa', [InvitationController::class, 'setExpiry'])->name('invitations.expiry');
    Route::delete('undangan/{invitation}', [InvitationController::class, 'destroy'])->name('invitations.destroy');

    // Order & verifikasi pembayaran
    Route::get('order', [OrderController::class, 'index'])->name('orders.index');
    Route::get('order/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('order/{order}/verifikasi', [OrderController::class, 'verify'])->name('orders.verify');
    Route::post('order/{order}/tolak', [OrderController::class, 'reject'])->name('orders.reject');

    // Antrean pengerjaan "dibantu admin"
    Route::get('pengerjaan', [WorkController::class, 'index'])->name('works.index');
    Route::get('pengerjaan/{order}', [WorkController::class, 'show'])->name('works.show');
    Route::post('pengerjaan/{order}/mulai', [WorkController::class, 'start'])->name('works.start');
    Route::post('pengerjaan/{order}/selesai', [WorkController::class, 'complete'])->name('works.complete');
    Route::put('pengerjaan/{order}/undangan', [WorkController::class, 'updateInvitation'])->name('works.update-invitation');

    // Customer
    Route::get('customer', [CustomerController::class, 'index'])->name('customers.index');
    Route::get('customer/{user}', [CustomerController::class, 'show'])->name('customers.show');
    Route::post('customer/{user}/toggle', [CustomerController::class, 'toggle'])->name('customers.toggle');

    // Chat pelanggan (live chat per pesanan)
    Route::get('chat', [ChatController::class, 'index'])->name('chat.index');
    Route::get('chat/{conversation}', [ChatController::class, 'show'])->name('chat.show');
    Route::get('chat/{conversation}/fetch', [ChatController::class, 'fetch'])->name('chat.fetch');
    Route::post('chat/{conversation}', [ChatController::class, 'store'])
        ->middleware('throttle:chat-send')
        ->name('chat.store');

    // Pengaturan
    Route::get('pengaturan', [SettingController::class, 'index'])->name('settings.index');
    Route::put('pengaturan', [SettingController::class, 'update'])->name('settings.update');
});
