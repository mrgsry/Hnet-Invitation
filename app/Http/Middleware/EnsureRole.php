<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * Pastikan pengguna terautentikasi memiliki salah satu peran yang diizinkan.
     *
     * Pemakaian: ->middleware('role:admin') atau ->middleware('role:admin,customer')
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null) {
            abort(403, 'Akses ditolak: belum masuk.');
        }

        if ($roles !== [] && ! in_array($user->role, $roles, true)) {
            abort(403, 'Akses ditolak: peran tidak sesuai.');
        }

        return $next($request);
    }
}
