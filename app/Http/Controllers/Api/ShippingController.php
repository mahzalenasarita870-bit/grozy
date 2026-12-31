<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ShippingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShippingController extends Controller
{
    public function __construct(protected ShippingService $shipping)
    {
    }

    public function cities(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->shipping->getCities(),
        ]);
    }

    public function cost(Request $request): JsonResponse
    {
        $data = $request->validate([
            'origin_city_id' => 'nullable|string|max:20',
            'destination_city_id' => 'required|string|max:20',
            'weight_gram' => 'nullable|integer|min:100',
            'courier' => 'required|string|in:jne,jnt,sicepat,pos,tiki,instant',
        ]);

        $origin = $data['origin_city_id'] ?? config('grozi.shipping.origin_city_id', '501');
        $result = $this->shipping->calculateCost(
            $origin,
            $data['destination_city_id'],
            (int) ($data['weight_gram'] ?? 1000),
            $data['courier']
        );

        return response()->json([
            'success' => true,
            'data' => $result,
        ]);
    }

    public function track(Request $request): JsonResponse
    {
        $data = $request->validate([
            'courier' => 'required|string|max:30',
            'tracking_number' => 'required|string|max:100',
        ]);

        return response()->json([
            'success' => true,
            'data' => $this->shipping->trackWaybill($data['courier'], $data['tracking_number']),
        ]);
    }
}
