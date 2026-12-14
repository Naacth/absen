<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_active) {
            abort(403, 'Akun tidak aktif atau belum terautentikasi.');
        }

        if (! in_array($user->role, $roles, true)) {
            abort(403, 'Anda tidak memiliki hak akses ke halaman ini.');
        }

        if ($user->isPj() && ! $user->canActAsPjNow()) {
            abort(403, 'Akun PJ Cadangan belum diaktifkan oleh Admin SPPG atau belum ditugaskan ke divisi.');
        }

        return $next($request);
    }
}
