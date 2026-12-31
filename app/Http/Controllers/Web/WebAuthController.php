<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class WebAuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('web.account');
        }
        return view('web.auth.login');
    }

    public function login(Request $request): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string|min:6',
        ]);

        $credentials['email'] = strtolower($credentials['email']);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            $target = in_array(Auth::user()->role, ['admin', 'seller'], true)
                ? route('admin.dashboard')
                : route('web.home');

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Login berhasil!',
                    'redirect' => $target,
                ]);
            }

            return redirect()->intended($target)
                ->with('success', 'Selamat datang kembali, ' . Auth::user()->name . '!');
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => 'Akun belum terdaftar atau password salah. Silakan daftar terlebih dahulu!',
            ], 401);
        }

        return back()->withErrors([
            'email' => 'Akun belum terdaftar atau password salah. Silakan daftar terlebih dahulu!',
        ])->onlyInput('email');
    }

    public function showRegister(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('web.account');
        }
        return view('web.auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|min:2|max:150',
            'email' => 'required|email|unique:users,email',
            'phone' => 'required|regex:/^(\+62|62|0)[0-9]{8,13}$/',
            'password' => 'required|string|min:6|confirmed',
        ], [
            'phone.regex' => 'Format No. HP tidak valid (contoh: 081234567890).',
            'email.unique' => 'Email sudah terdaftar. Silakan langsung login.',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'phone' => $data['phone'],
            'password' => Hash::make($data['password']),
            'role' => 'customer',
            'auth_provider' => 'email',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('web.home')
            ->with('success', 'Akun berhasil dibuat! Selamat berbelanja di Grozi.');
    }

    public function firebaseSession(Request $request): \Illuminate\Http\JsonResponse
    {
        $data = $request->validate([
            'firebase_uid' => 'required|string|max:128',
            'email' => 'required|email',
            'name' => 'nullable|string|max:150',
            'phone' => 'nullable|string|max:30',
            'auth_provider' => 'nullable|in:email,google',
            'avatar_url' => 'nullable|string|max:500',
        ]);

        $email = strtolower($data['email']);
        $user = User::where('firebase_uid', $data['firebase_uid'])
            ->orWhere('email', $email)
            ->first();

        $fallbackName = ucfirst(explode('@', $email)[0] ?: 'Pelanggan Grozi');

        if ($user) {
            $user->update([
                'firebase_uid' => $data['firebase_uid'],
                'name' => $data['name'] ?: $user->name,
                'phone' => $data['phone'] ?: $user->phone,
                'auth_provider' => $data['auth_provider'] ?? $user->auth_provider,
                'avatar_url' => $data['avatar_url'] ?? $user->avatar_url,
            ]);
        } else {
            $user = User::create([
                'firebase_uid' => $data['firebase_uid'],
                'name' => $data['name'] ?: $fallbackName,
                'email' => $email,
                'phone' => $data['phone'] ?? null,
                'password' => Hash::make(\Illuminate\Support\Str::random(24)),
                'role' => 'customer',
                'auth_provider' => $data['auth_provider'] ?? 'email',
                'avatar_url' => $data['avatar_url'] ?? null,
            ]);
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return response()->json([
            'success' => true,
            'message' => 'Login Firebase berhasil & tersimpan di MySQL.',
            'redirect' => route('web.account'),
        ]);
    }

    public function firebaseSellerSession(Request $request): \Illuminate\Http\JsonResponse
    {
        $data = $request->validate([
            'firebase_uid' => 'required|string|max:128',
            'email' => 'required|email',
            'name' => 'nullable|string|max:150',
            'avatar_url' => 'nullable|string|max:500',
        ]);

        $email = strtolower($data['email']);
        $user = User::where('firebase_uid', $data['firebase_uid'])
            ->orWhere('email', $email)
            ->first();

        if (! $user) {
            // Daftarkan otomatis sebagai akun toko hanya jika memang belum ada — tetap aman tanpa hak super admin!
            $fallbackName = ucfirst(explode('@', $email)[0] ?: 'Penjual Grozi');
            $user = User::create([
                'firebase_uid' => $data['firebase_uid'],
                'name' => $data['name'] ?: $fallbackName,
                'email' => $email,
                'password' => Hash::make(\Illuminate\Support\Str::random(24)),
                'role' => 'seller',
                'auth_provider' => 'google',
                'avatar_url' => $data['avatar_url'] ?? null,
            ]);
            // Buat toko default milik akun Google ini agar langsung bisa kelola produk & penjualan
            $slugBase = \Illuminate\Support\Str::slug($user->name ?: 'toko-grozi');
            $slug = $slugBase . '-' . \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(4));
            \App\Models\Store::create([
                'owner_id' => $user->id,
                'name' => 'Toko ' . ($data['name'] ?: $fallbackName),
                'slug' => $slug,
                'category' => 'Grocery',
                'address' => 'Yogyakarta',
                'city' => 'Yogyakarta',
                'province' => 'DI Yogyakarta',
                'city_id' => '501',
                'latitude' => -7.79558,
                'longitude' => 110.36949,
                'rating' => 5.0,
                'is_active' => true,
            ]);
        } else {
            if (! in_array($user->role, ['seller', 'admin'], true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akun Google ini terdaftar sebagai Pelanggan, bukan akun Toko Penjual. Silakan login di halaman Pelanggan (/login).',
                ], 403);
            }
            $user->update([
                'firebase_uid' => $data['firebase_uid'],
                'name' => $data['name'] ?: $user->name,
                'auth_provider' => 'google',
                'avatar_url' => $data['avatar_url'] ?? $user->avatar_url,
            ]);
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return response()->json([
            'success' => true,
            'message' => 'Login Google Toko berhasil!',
            'redirect' => route('admin.dashboard'),
        ]);
    }

    public function account(): View
    {
        if (! cache()->has('grozi_fs_auto_imported')) {
            cache()->put('grozi_fs_auto_imported', true, now()->addSeconds(15));
            try {
                app(\App\Services\FirestoreSyncService::class)->importFromFirestore();
            } catch (\Throwable) {}
        }

        $user = Auth::user();
        $orders = Order::with(['items', 'store', 'payment'])
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhere('customer_email', $user->email);
            })
            ->latest()
            ->get();

        return view('web.pages.account', compact('user', 'orders'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('web.home')->with('success', 'Anda telah keluar dari akun.');
    }
}
