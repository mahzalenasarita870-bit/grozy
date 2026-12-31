<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\User;
use Illuminate\Support\Facades\Http;

class FcmService
{
    public function sendToUser(
        ?User $user,
        string $title,
        string $body,
        string $type = 'order',
        array $data = [],
        string $targetRole = 'customer'
    ): AppNotification {
        $notification = AppNotification::create([
            'user_id' => $user?->id,
            'target_role' => $targetRole,
            'title' => $title,
            'body' => $body,
            'type' => $type,
            'data_json' => $data,
            'fcm_sent' => false,
            'is_read' => false,
        ]);

        $result = ['sent' => false, 'message' => 'Menunggu token FCM perangkat.'];
        if ($user && ! empty($user->fcm_token)) {
            $result = $this->pushToken($user->fcm_token, $title, $body, array_merge($data, [
                'type' => $type,
                'notification_id' => (string) $notification->id,
            ]));
        }

        // Kirim juga ke Firebase Firestore collection `notifications` agar notifikasi SELALU MASUK real-time
        // di APK Pelanggan & APK Penjual (bahkan tanpa file service-account.json!)
        $firestoreOk = $this->mirrorToFirestore($notification, $user, $title, $body, $type, $data, $targetRole);

        $statusParts = [];
        if ($result['sent']) {
            $statusParts[] = 'FCM Push OK: ' . $result['message'];
        } else {
            $statusParts[] = $result['message'];
        }
        if ($firestoreOk) {
            $statusParts[] = 'Terkirim real-time ke Firestore (APK Live).';
        }

        $notification->update([
            'fcm_sent' => $result['sent'] || $firestoreOk,
            'fcm_response' => implode(' | ', $statusParts),
        ]);

        return $notification;
    }

    protected function mirrorToFirestore(
        AppNotification $notification,
        ?User $user,
        string $title,
        string $body,
        string $type,
        array $data,
        string $targetRole
    ): bool {
        try {
            $projectId = (string) config('grozi.firebase.project_id', 'grocery-app-4b943');
            $docId = 'notif_' . $notification->id;
            $url = "https://firestore.googleapis.com/v1/projects/{$projectId}/databases/(default)/documents/notifications/{$docId}";

            $resolvedEmail = strtolower(trim((string) ($user?->email ?? $data['target_email'] ?? '')));
            $resolvedUid = trim((string) ($user?->firebase_uid ?? $data['target_uid'] ?? ''));
            $isBroadcastType = in_array(strtolower($type), ['promo', 'update', 'announcement'], true);
            $isBroadcast = $resolvedEmail === '' && $resolvedUid === '' && ($isBroadcastType || $targetRole === 'all');

            // Jangan pernah kirim notifikasi personal (order/payment/withdrawal) tanpa pemilik ke Firestore agar tidak bocor ke akun lain!
            if (! $isBroadcast && $resolvedEmail === '' && $resolvedUid === '') {
                return false;
            }

            $fields = [
                'mysqlNotifId' => ['integerValue' => (string) $notification->id],
                'title' => ['stringValue' => $title],
                'body' => ['stringValue' => $body],
                'type' => ['stringValue' => $type],
                'targetRole' => ['stringValue' => $targetRole],
                'isBroadcast' => ['booleanValue' => $isBroadcast],
                'userEmail' => ['stringValue' => $resolvedEmail],
                'userId' => ['stringValue' => $resolvedUid],
                'orderId' => ['stringValue' => (string) ($data['order_id'] ?? '')],
                'orderCode' => ['stringValue' => (string) ($data['order_code'] ?? '')],
                'isRead' => ['booleanValue' => false],
                'createdAt' => ['timestampValue' => now()->utc()->format('Y-m-d\TH:i:s\Z')],
            ];

            $res = Http::timeout(8)->patch($url, ['fields' => $fields]);
            return $res->successful();
        } catch (\Throwable) {
            return false;
        }
    }

    public function pushToken(string $fcmToken, string $title, string $body, array $data = []): array
    {
        $projectId = config('grozi.firebase.project_id', 'grocery-app-4b943');
        $credPath = config('grozi.firebase.credentials_path');

        if (! $credPath || ! file_exists($credPath)) {
            return [
                'sent' => false,
                'message' => "Menunggu file service account Firebase di {$credPath} untuk kirim push FCM HTTP v1.",
            ];
        }

        try {
            $accessToken = $this->getGoogleAccessToken($credPath);
            if (! $accessToken) {
                return ['sent' => false, 'message' => 'Gagal mendapatkan OAuth2 access token Firebase.'];
            }

            $stringData = [];
            foreach ($data as $key => $value) {
                $stringData[(string) $key] = is_scalar($value) ? (string) $value : json_encode($value);
            }

            $endpoint = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";
            $response = Http::withToken($accessToken)
                ->timeout(10)
                ->post($endpoint, [
                    'message' => [
                        'token' => $fcmToken,
                        'notification' => [
                            'title' => $title,
                            'body' => $body,
                        ],
                        'android' => [
                            'priority' => 'high',
                            'notification' => [
                                'channel_id' => 'grozi_notifications',
                                'sound' => 'default',
                            ],
                        ],
                        'data' => $stringData,
                    ],
                ]);

            return [
                'sent' => $response->successful(),
                'message' => $response->successful()
                    ? 'FCM HTTP v1 terkirim: ' . ($response->json('name') ?? 'OK')
                    : 'FCM error ' . $response->status() . ': ' . $response->body(),
            ];
        } catch (\Throwable $e) {
            return [
                'sent' => false,
                'message' => 'FCM exception: ' . $e->getMessage(),
            ];
        }
    }

    protected function getGoogleAccessToken(string $credPath): ?string
    {
        $serviceAccount = json_decode((string) file_get_contents($credPath), true);
        if (! is_array($serviceAccount) || empty($serviceAccount['client_email']) || empty($serviceAccount['private_key'])) {
            return null;
        }

        $now = time();
        $header = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = $this->base64UrlEncode(json_encode([
            'iss' => $serviceAccount['client_email'],
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud' => $serviceAccount['token_uri'] ?? 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600,
        ]));

        $signatureInput = "{$header}.{$claims}";
        $signature = '';
        openssl_sign($signatureInput, $signature, $serviceAccount['private_key'], OPENSSL_ALGO_SHA256);
        $jwt = $signatureInput . '.' . $this->base64UrlEncode($signature);

        $response = Http::asForm()
            ->timeout(10)
            ->post($serviceAccount['token_uri'] ?? 'https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

        return $response->successful() ? $response->json('access_token') : null;
    }

    protected function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
