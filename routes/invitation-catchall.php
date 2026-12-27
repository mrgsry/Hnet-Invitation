<?php

use App\Http\Controllers\Public\InvitationController;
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

Route::get('/{slug}', [InvitationController::class, 'show'])
    ->where('slug', '[a-z0-9-]+')
    ->name('invitation.show');
