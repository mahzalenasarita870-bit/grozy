<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Address;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AddressController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $request->user()->addresses()->latest()->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'label' => 'nullable|string|max:50',
            'recipient_name' => 'required|string|max:150',
            'phone' => 'required|string|max:30',
            'full_address' => 'required|string',
            'province' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'city_id' => 'nullable|string|max:20',
            'district' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:15',
            'detail_note' => 'nullable|string|max:255',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'is_primary' => 'nullable|boolean',
        ]);

        $data['user_id'] = $request->user()->id;
        $data['label'] = $data['label'] ?? 'Rumah';
        $data['city_id'] = $data['city_id'] ?? '501';

        if (! empty($data['is_primary'])) {
            Address::where('user_id', $request->user()->id)->update(['is_primary' => false]);
        }

        $address = Address::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Alamat berhasil disimpan.',
            'data' => $address,
        ], 201);
    }

    public function update(Request $request, Address $address): JsonResponse
    {
        if ($address->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }

        $data = $request->validate([
            'label' => 'sometimes|string|max:50',
            'recipient_name' => 'sometimes|string|max:150',
            'phone' => 'sometimes|string|max:30',
            'full_address' => 'sometimes|string',
            'province' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'city_id' => 'nullable|string|max:20',
            'district' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:15',
            'detail_note' => 'nullable|string|max:255',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'is_primary' => 'nullable|boolean',
        ]);

        if (! empty($data['is_primary'])) {
            Address::where('user_id', $request->user()->id)->update(['is_primary' => false]);
        }

        $address->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Alamat berhasil diperbarui.',
            'data' => $address->fresh(),
        ]);
    }

    public function destroy(Request $request, Address $address): JsonResponse
    {
        if ($address->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }

        $address->delete();

        return response()->json([
            'success' => true,
            'message' => 'Alamat berhasil dihapus.',
        ]);
    }
}
