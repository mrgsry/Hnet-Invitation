<?php

use App\Http\Controllers\Customer\BroadcastController;
use App\Http\Controllers\Customer\ChatController;
use App\Http\Controllers\Customer\DashboardController;
use App\Http\Controllers\Customer\GalleryController;
use App\Http\Controllers\Customer\GuestController;
use App\Http\Controllers\Customer\InvitationController;
use App\Http\Controllers\Customer\InvitationDataController;
use App\Http\Controllers\Customer\OrderBriefController;
use App\Http\Controllers\Customer\OrderController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Area Customer /app (Fase 5 — docs/07, docs/03 §3)
|--------------------------------------------------------------------------
|
| Harus terdaftar SEBELUM catch-all /{slug} (bootstrap/app.php).
| Binding {invitation} memakai slug (Invitation::getRouteKeyName),
| {order}/{guest}/{photo} id. Pemilik divalidasi di controller (404).
|
*/

Route::middleware(['auth', 'verified', 'role:customer'])
    ->prefix('app')
    ->name('customer.')
    ->group(function (): void {
        // Dashboard — kartu undangan + progres + aksi per status.
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        // ===== Order & pembayaran =====
        Route::get('pesan/{template:slug}', [OrderController::class, 'create'])->name('order.create');
        Route::post('pesan/{template:slug}', [OrderController::class, 'store'])->name('order.store');
        Route::get('order', [OrderController::class, 'index'])->name('order.index');
        Route::get('order/{order}', [OrderController::class, 'show'])->name('order.show');
        Route::post('order/{order}/bukti', [OrderController::class, 'uploadProof'])
            ->middleware('throttle:gallery-upload')
            ->name('order.proof');
        Route::patch('order/{order}/mode', [OrderController::class, 'updateMode'])->name('order.mode');

        // ===== Live chat per pesanan (docs/07 §2b) =====
        Route::get('order/{order}/chat/fetch', [ChatController::class, 'fetch'])->name('chat.fetch');
        Route::post('order/{order}/chat', [ChatController::class, 'store'])
            ->middleware('throttle:chat-send')
            ->name('chat.store');
        Route::post('order/{order}/chat/admin', [ChatController::class, 'handoff'])
            ->middleware('throttle:chat-send')
            ->name('chat.handoff');

        // ===== Brief (jalur dibantu tim) =====
        Route::get('order/{order}/brief', [OrderBriefController::class, 'show'])->name('order.brief.show');
        Route::post('order/{order}/brief', [OrderBriefController::class, 'store'])->name('order.brief.store');

        // ===== Undangan: ringkasan, editor, publish =====
        Route::get('undangan/{invitation}', [InvitationController::class, 'show'])->name('invitation.show');
        Route::get('undangan/{invitation}/edit', [InvitationDataController::class, 'edit'])->name('invitation.edit');
        Route::put('undangan/{invitation}/data', [InvitationDataController::class, 'update'])->name('invitation.update');
        Route::post('undangan/{invitation}/publish', [InvitationController::class, 'publish'])->name('invitation.publish');
        Route::post('undangan/{invitation}/unpublish', [InvitationController::class, 'unpublish'])->name('invitation.unpublish');
        Route::get('undangan/{invitation}/publish', [InvitationController::class, 'publishShow'])->name('invitation.publish.show');
        Route::get('undangan/{invitation}/pratinjau', [InvitationController::class, 'preview'])->name('invitation.preview');

        // ===== Galeri, latar, musik =====
        Route::get('undangan/{invitation}/galeri', [GalleryController::class, 'index'])->name('gallery.index');
        Route::post('undangan/{invitation}/galeri', [GalleryController::class, 'store'])
            ->middleware('throttle:gallery-upload')
            ->name('gallery.store');
        Route::post('undangan/{invitation}/galeri/urutkan', [GalleryController::class, 'reorder'])
            ->name('gallery.reorder');
        Route::post('undangan/{invitation}/galeri/latar', [GalleryController::class, 'setBackgrounds'])
            ->name('gallery.backgrounds');
        Route::post('undangan/{invitation}/musik', [GalleryController::class, 'storeAudio'])
            ->middleware('throttle:gallery-upload')
            ->name('audio.store');
        Route::delete('undangan/{invitation}/musik', [GalleryController::class, 'destroyAudio'])
            ->name('audio.destroy');
        Route::delete('undangan/{invitation}/galeri/{photo}', [GalleryController::class, 'destroy'])
            ->name('gallery.destroy');

        // ===== Tamu & broadcast =====
        Route::get('undangan/{invitation}/tamu', [GuestController::class, 'index'])->name('guest.index');
        Route::post('undangan/{invitation}/tamu', [GuestController::class, 'store'])->name('guest.store');
        Route::post('undangan/{invitation}/tamu/impor', [GuestController::class, 'import'])
            ->middleware('throttle:guest-import')
            ->name('guest.import');
        Route::get('undangan/{invitation}/tamu/ekspor', [GuestController::class, 'export'])
            ->name('guest.export');
        Route::post('undangan/{invitation}/tamu/tandai-terkirim', [GuestController::class, 'markSent'])
            ->name('guest.mark-sent');
        Route::delete('undangan/{invitation}/tamu/{guest}', [GuestController::class, 'destroy'])
            ->name('guest.destroy');
        Route::post('undangan/{invitation}/tamu/{guest}/token', [GuestController::class, 'regenerateToken'])
            ->name('guest.retoken');
        Route::get('undangan/{invitation}/broadcast', [BroadcastController::class, 'index'])
            ->name('broadcast.index');
        Route::post('undangan/{invitation}/broadcast/links', [BroadcastController::class, 'links'])
            ->middleware('throttle:broadcast-links')
            ->name('broadcast.links');
    });
