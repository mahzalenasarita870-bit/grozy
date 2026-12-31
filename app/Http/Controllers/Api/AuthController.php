<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'phone' => 'nullable|string|max:30',
            'role' => 'nullable|in:customer,seller',
            'fcm_token' => 'nullable|string|max:500',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'role' => $data['role'] ?? 'customer',
            'auth_provider' => 'email',
            'fcm_token' => $data['fcm_token'] ?? null,
        ]);

        $token = $user->createToken('grozi-app')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Registrasi berhasil',
            'data' => [
                'user' => $user,
                'token' => $token,
            ],
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
            'fcm_token' => 'nullable|string|max:500',
        ]);

        $user = User::where('email', strtolower($data['email']))->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Email atau password salah.',
            ], 401);
        }

        if (! empty($data['fcm_token'])) {
            $user->update(['fcm_token' => $data['fcm_token']]);
        }

        $token = $user->createToken('grozi-app')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil',
            'data' => [
                'user' => $user->fresh(),
                'token' => $token,
            ],
        ]);
    }

    public function syncFirebase(Request $request): JsonResponse
    {
        $data = $request->validate([
            'firebase_uid' => 'required|string|max:128',
            'email' => 'required|email',
            'name' => 'nullable|string|max:150',
            'phone' => 'nullable|string|max:30',
            'role' => 'nullable|in:customer,seller',
            'auth_provider' => 'nullable|in:email,google',
            'avatar_url' => 'nullable|string|max:500',
            'fcm_token' => 'nullable|string|max:500',
        ]);

        $email = strtolower($data['email']);
        $user = User::where('firebase_uid', $data['firebase_uid'])
            ->orWhere('email', $email)
            ->first();

        $fallbackName = ucfirst(explode('@', $email)[0] ?: 'Pengguna Grozi');

        if ($user) {
            $user->update([
                'firebase_uid' => $data['firebase_uid'],
                'name' => $data['name'] ?: $user->name,
                'phone' => $data['phone'] ?? $user->phone,
                'role' => $user->role === 'admin' ? 'admin' : ($data['role'] ?? $user->role),
                'auth_provider' => $data['auth_provider'] ?? $user->auth_provider,
                'avatar_url' => $data['avatar_url'] ?? $user->avatar_url,
                'fcm_token' => $data['fcm_token'] ?? $user->fcm_token,
            ]);
        } else {
            $user = User::create([
                'firebase_uid' => $data['firebase_uid'],
                'name' => $data['name'] ?: $fallbackName,
                'email' => $email,
                'phone' => $data['phone'] ?? null,
                'password' => Hash::make(Str::random(24)),
                'role' => $data['role'] ?? 'customer',
                'auth_provider' => $data['auth_provider'] ?? 'email',
                'avatar_url' => $data['avatar_url'] ?? null,
                'fcm_token' => $data['fcm_token'] ?? null,
            ]);
        }

        $token = $user->createToken('grozi-firebase')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Akun Firebase berhasil disinkronkan ke database.',
            'data' => [
                'user' => $user->fresh(),
                'token' => $token,
            ],
        ]);
    }

    public function updateFcmToken(Request $request): JsonResponse
    {
        $data = $request->validate([
            'fcm_token' => 'required|string|max:500',
        ]);

        $request->user()->update(['fcm_token' => $data['fcm_token']]);

        return response()->json([
            'success' => true,
            'message' => 'FCM token berhasil diperbarui.',
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $request->user()->load('addresses'),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil.',
        ]);
    }
}
