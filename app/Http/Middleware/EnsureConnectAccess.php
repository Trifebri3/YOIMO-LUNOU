<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureConnectAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->canAccessConnect()) {
            abort(403, 'Akses YOIN Connect belum diaktifkan untuk akun Anda. Hubungi Super Admin untuk mengaktifkan fitur ini.');
        }

        return $next($request);
    }
}
