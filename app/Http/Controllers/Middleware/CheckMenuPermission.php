<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckMenuPermission
{
    public function handle(Request $request, Closure $next, string $menuKey, string $action = 'view'): Response
    {
        $user = Auth::user();

        // Jika belum login, biarkan lewat agar halaman tetap dapat diakses saat mode guest/lokal
        if (! $user) {
            return $next($request);
        }

        if (method_exists($user, 'hasMenuAccess') && ! $user->hasMenuAccess($menuKey, $action)) {
            abort(403, 'Anda tidak memiliki hak akses untuk menu atau aksi ini.');
        }

        return $next($request);
    }
}