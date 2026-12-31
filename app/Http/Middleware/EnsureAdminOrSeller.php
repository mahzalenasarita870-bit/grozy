<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminOrSeller
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return redirect()->route('admin.login');
        }

        $user = Auth::user();
        if (! in_array($user->role, ['admin', 'seller'], true)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses ditolak: Akun pelanggan tidak diizinkan mengakses Panel Admin/Penjual.',
                ], 403);
            }

            return redirect()->route('web.account')->withErrors([
                'access' => 'Akses ditolak! Akun Pelanggan tidak memiliki hak akses ke halaman Admin atau Panel Penjual.',
            ]);
        }

        return $next($request);
    }
}
