<?php

use App\Http\Controllers\Public\InvitationController;
use App\Http\Controllers\Public\InvitationMessageController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Catch-all undangan publik — SELALU paling akhir (docs/03 §1)
|--------------------------------------------------------------------------
|
| Di-load setelah routes web & admin agar slug undangan tidak menabrak
| route internal (`/admin`, `/app`, `/katalog`, dst.).
|
*/

Route::get('/{slug}/t/{token}', [InvitationController::class, 'guest'])
    ->where('slug', '[a-z0-9-]+')
    ->where('token', '[a-zA-Z0-9_-]+')
    ->name('invitation.guest');

// Buku tamu undangan publik: ucapan/doa + reservasi kehadiran (fitur tema
// `komentar`/`reservasi`) — throttle per IP di AppServiceProvider.
Route::post('/{slug}/ucapan', [InvitationMessageController::class, 'store'])
    ->where('slug', '[a-z0-9-]+')
    ->middleware('throttle:invitation-message')
    ->name('invitation.message.store');

Route::get('/{slug}', [InvitationController::class, 'show'])
    ->where('slug', '[a-z0-9-]+')
    ->name('invitation.show');
