<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSellerOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return redirect()->route('admin.login');
        }

        $role = Auth::user()->role;

        if ($role === 'admin') {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data penjualan & saldo hanya dapat diakses oleh masing-masing akun toko (Penjual), bukan Super Admin.',
                ], 403);
            }

            return redirect()->route('admin.dashboard')->withErrors([
                'access' => 'Penjualan, pesanan, dan penarikan saldo hanya dapat dilihat oleh masing-masing toko (akun Penjual), bukan oleh Super Admin. Super Admin mengelola verifikasi transfer di menu Permintaan Penarikan Dana.',
            ]);
        }

        if ($role !== 'seller') {
            return redirect()->route('web.account')->withErrors([
                'access' => 'Akses ditolak! Halaman ini khusus untuk akun Penjual toko.',
            ]);
        }

        return $next($request);
    }
}
