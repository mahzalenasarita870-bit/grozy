<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\FirestoreSyncService;
use Illuminate\Http\JsonResponse;

class FirebaseSyncController extends Controller
{
    public function __construct(protected FirestoreSyncService $sync)
    {
    }

    public function status(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->sync->status(),
        ]);
    }

    public function syncToFirestore(): JsonResponse
    {
        $result = $this->sync->syncAllToFirestore();
        return response()->json([
            'success' => true,
            'message' => 'Data MySQL berhasil dikonversi & disinkronkan ke Firebase Firestore!',
            'data' => $result,
        ]);
    }

    public function importFromFirestore(): JsonResponse
    {
        $result = $this->sync->importFromFirestore();
        return response()->json([
            'success' => true,
            'message' => 'Data Firebase Firestore berhasil diimpor ke database MySQL!',
            'data' => $result,
        ]);
    }
}
