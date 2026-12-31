<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\User;
use App\Services\FcmService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct(protected FcmService $fcm)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $broadcastTypes = ['promo', 'update', 'announcement'];
        $query = AppNotification::with('user')->latest();
        $authUser = $request->user('sanctum');

        if ($authUser) {
            $role = $authUser->role ?: 'customer';
            $query->where(function ($q) use ($authUser, $role, $broadcastTypes) {
                $q->where('user_id', $authUser->id)
                  ->orWhere(function ($b) use ($role, $broadcastTypes) {
                      $b->whereNull('user_id')
                        ->whereIn('target_role', [$role, 'all'])
                        ->whereIn('type', $broadcastTypes);
                  });
            });
        } elseif ($request->filled('email')) {
            $email = strtolower(trim((string) $request->string('email')));
            $role = strtolower(trim((string) $request->input('role', 'customer')));
            $user = User::where('email', $email)->first();

            if ($user) {
                $userRole = $user->role ?: $role;
                $query->where(function ($q) use ($user, $userRole, $broadcastTypes) {
                    $q->where('user_id', $user->id)
                      ->orWhere(function ($b) use ($userRole, $broadcastTypes) {
                          $b->whereNull('user_id')
                            ->whereIn('target_role', [$userRole, 'all'])
                            ->whereIn('type', $broadcastTypes);
                      });
                });
            } else {
                // Akun belum ada di MySQL -> HANYA tampilkan broadcast promo/update, JANGAN bocorkan notif user lain!
                $query->whereNull('user_id')
                      ->whereIn('target_role', [$role, 'all'])
                      ->whereIn('type', $broadcastTypes);
            }
        } elseif ($request->filled('role')) {
            // Tanpa email / token -> HANYA tampilkan broadcast promo/update untuk role tersebut
            $role = strtolower(trim((string) $request->string('role')));
            $query->whereNull('user_id')
                  ->whereIn('target_role', [$role, 'all'])
                  ->whereIn('type', $broadcastTypes);
        } else {
            return response()->json([
                'success' => true,
                'data' => [],
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => $query->limit(50)->get(),
        ]);
    }

    public function send(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => 'nullable|email',
            'user_id' => 'nullable|exists:users,id',
            'target_role' => 'nullable|in:customer,seller,admin,all',
            'title' => 'required|string|max:180',
            'body' => 'required|string',
            'type' => 'nullable|string|max:50',
        ]);

        $user = null;
        if (! empty($data['user_id'])) {
            $user = User::find($data['user_id']);
        } elseif (! empty($data['email'])) {
            $user = User::where('email', strtolower($data['email']))->first();
        }

        $notification = $this->fcm->sendToUser(
            $user,
            $data['title'],
            $data['body'],
            $data['type'] ?? 'promo',
            ['source' => 'api'],
            $data['target_role'] ?? ($user?->role ?? 'all')
        );

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi diproses.',
            'data' => $notification,
        ], 201);
    }

    public function markRead(AppNotification $notification): JsonResponse
    {
        $notification->update(['is_read' => true]);

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi ditandai sudah dibaca.',
        ]);
    }
}
