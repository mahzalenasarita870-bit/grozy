<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Services\FcmService;
use App\Services\FirestoreSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    public function __construct(
        protected FcmService $fcm,
        protected FirestoreSyncService $firestoreSync
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $query = Order::with(['items', 'store', 'payment'])->latest();

        $authUser = $request->user('sanctum');
        if ($authUser && $authUser->role === 'customer') {
            $query->where(function ($q) use ($authUser) {
                $q->where('user_id', $authUser->id)
                    ->orWhere('customer_email', strtolower($authUser->email));
            });
        } elseif ($request->filled('customer_email')) {
            $query->where('customer_email', strtolower(trim((string) $request->string('customer_email'))));
        } elseif (! $authUser && ! $request->filled('store_id') && ! $request->filled('store_name')) {
            // Jangan bocorkan pesanan semua pelanggan ke request anonim tanpa filter
            return response()->json([
                'success' => true,
                'data' => [],
            ]);
        }

        if ($request->filled('store_id')) {
            $query->where('store_id', $request->integer('store_id'));
        }

        if ($request->filled('store_name')) {
            $storeName = $request->string('store_name');
            $query->whereHas('items', function ($q) use ($storeName) {
                $q->where('store_name', 'like', "%{$storeName}%");
            });
        }

        if ($request->filled('status') && $request->string('status') !== 'Semua') {
            $query->where('status', 'like', '%' . $request->string('status') . '%');
        }

        return response()->json([
            'success' => true,
            'data' => $query->get(),
        ]);
    }

    public function show(Order $order): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $order->load(['items', 'store', 'payment']),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'firebase_doc_id' => 'nullable|string|max:128',
            'store_id' => 'nullable|exists:stores,id',
            'customer_name' => 'required|string|max:150',
            'customer_email' => 'nullable|email',
            'customer_phone' => 'nullable|string|max:30',
            'shipping_address' => 'required|string',
            'shipping_latitude' => 'nullable|numeric|between:-90,90',
            'shipping_longitude' => 'nullable|numeric|between:-180,180',
            'courier_code' => 'nullable|string|max:30',
            'courier_service' => 'nullable|string|max:60',
            'courier_etd' => 'nullable|string|max:40',
            'shipping_cost' => 'nullable|integer|min:0',
            'payment_method' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|integer',
            'items.*.product_name' => 'required|string|max:150',
            'items.*.store_name' => 'nullable|string|max:150',
            'items.*.unit_price' => 'required|integer|min:0',
            'items.*.qty' => 'required|integer|min:1',
            'items.*.image_url' => 'nullable|string|max:500',
        ]);

        $order = DB::transaction(function () use ($request, $data) {
            $subtotal = 0;
            foreach ($data['items'] as $item) {
                $subtotal += ((int) $item['unit_price']) * ((int) $item['qty']);
            }

            $shippingCost = (int) ($data['shipping_cost'] ?? 5000);
            $user = $request->user('sanctum');
            if (! $user && ! empty($data['customer_email'])) {
                $user = User::where('email', strtolower($data['customer_email']))->first();
            }

            $storeId = $data['store_id'] ?? null;
            if (! $storeId && ! empty($data['items'][0]['store_name'])) {
                $store = Store::where('name', 'like', '%' . $data['items'][0]['store_name'] . '%')->first();
                $storeId = $store?->id;
            }

            // Fuzzy resolve produk & store_id pertama jika APK tidak mengirim store_id/store_name
            $resolvedItems = [];
            foreach ($data['items'] as $item) {
                $product = null;
                if (! empty($item['product_id'])) {
                    $product = Product::with('store')->find($item['product_id']);
                }
                if (! $product) {
                    $rawName = trim((string) $item['product_name']);
                    $product = Product::with('store')->whereRaw('LOWER(name) = ?', [strtolower($rawName)])->first()
                        ?? Product::with('store')->where('name', 'like', "%{$rawName}%")->first();
                    if (! $product) {
                        $words = array_values(array_filter(explode(' ', preg_replace('/[^a-z0-9\s]/i', '', $rawName))));
                        if (count($words) >= 2) {
                            $product = Product::with('store')->where('name', 'like', '%' . $words[0] . ' ' . $words[1] . '%')->first();
                        }
                        if (! $product && ! empty($words[0]) && strlen($words[0]) >= 3) {
                            $product = Product::with('store')->where('name', 'like', '%' . $words[0] . '%')->first();
                        }
                    }
                }
                if (! $storeId && $product?->store_id) {
                    $storeId = $product->store_id;
                }
                $resolvedItems[] = [$item, $product];
            }

            if (! $storeId) {
                $firstName = strtolower((string) ($data['items'][0]['product_name'] ?? ''));
                $slug = match (true) {
                    str_contains($firstName, 'racik') || str_contains($firstName, 'bumbu') || str_contains($firstName, 'santan') || str_contains($firstName, 'masako') || str_contains($firstName, 'royco') || str_contains($firstName, 'saus') || str_contains($firstName, 'saos') || str_contains($firstName, 'sasa') || str_contains($firstName, 'ladaku') || str_contains($firstName, 'terasi') || str_contains($firstName, 'kaldu') || str_contains($firstName, 'ajinomoto') || str_contains($firstName, 'olive') || str_contains($firstName, 'baking') => 'toko-bahan-dapur',
                    str_contains($firstName, 'aqua') || str_contains($firstName, 'purelife') || str_contains($firstName, 'pure life') || str_contains($firstName, 'cimory') || str_contains($firstName, 'nescafe') || str_contains($firstName, 'susu') || str_contains($firstName, 'sprite') || str_contains($firstName, 'sprit') || str_contains($firstName, 'coca') || str_contains($firstName, 'milo') || str_contains($firstName, 'minisari') || str_contains($firstName, 'yakult') || str_contains($firstName, 'fruit tea') => 'zona-minuman',
                    str_contains($firstName, 'roti') || str_contains($firstName, 'sprouted grain') || str_contains($firstName, 'crackers') => 'artisan-bakehouse',
                    str_contains($firstName, 'kerang') || str_contains($firstName, 'salmon') || str_contains($firstName, 'udang') || str_contains($firstName, 'sushi') || str_contains($firstName, 'cumi') || str_contains($firstName, 'ikan') || str_contains($firstName, 'gurita') || str_contains($firstName, 'lobster') => 'istana-frozen-food',
                    str_contains($firstName, 'daging') || str_contains($firstName, 'wagyu') || str_contains($firstName, 'ayam') || str_contains($firstName, 'sate') => 'istana-daging-segar',
                    str_contains($firstName, 'beras') || str_contains($firstName, 'minyak') || str_contains($firstName, 'indomie') || str_contains($firstName, 'mie') || str_contains($firstName, 'telur') || str_contains($firstName, 'tepung') || str_contains($firstName, 'kopi') || str_contains($firstName, 'teh') || str_contains($firstName, 'blue band') => 'lengkap-sembako',
                    str_contains($firstName, 'bawang') || str_contains($firstName, 'cabe') || str_contains($firstName, 'cabai') || str_contains($firstName, 'bayam') || str_contains($firstName, 'sawi') || str_contains($firstName, 'pakcoy') || str_contains($firstName, 'wortel') || str_contains($firstName, 'kentang') || str_contains($firstName, 'buncis') || str_contains($firstName, 'jagung') || str_contains($firstName, 'selada') || str_contains($firstName, 'terong') => 'toko-sayur',
                    default => 'fresh-fruit',
                };
                $storeId = Store::where('slug', $slug)->value('id') ?? Store::value('id');
            }

            $paymentMethod = (string) ($data['payment_method'] ?? 'Midtrans Snap');
            $isCod = str_contains(strtolower($paymentMethod), 'cod');

            $order = Order::create([
                'order_code' => 'GZ-' . now()->format('md') . strtoupper(Str::random(4)),
                'firebase_doc_id' => $data['firebase_doc_id'] ?? null,
                'user_id' => $user?->id,
                'store_id' => $storeId,
                'customer_name' => $data['customer_name'],
                'customer_email' => isset($data['customer_email']) ? strtolower($data['customer_email']) : $user?->email,
                'customer_phone' => $data['customer_phone'] ?? $user?->phone,
                'shipping_address' => $data['shipping_address'],
                'shipping_latitude' => $data['shipping_latitude'] ?? null,
                'shipping_longitude' => $data['shipping_longitude'] ?? null,
                'courier_code' => $data['courier_code'] ?? 'instant',
                'courier_service' => $data['courier_service'] ?? 'GROZI-INSTANT',
                'courier_etd' => $data['courier_etd'] ?? '30-60 menit',
                'subtotal' => $subtotal,
                'shipping_cost' => $shippingCost,
                'total_price' => $subtotal + $shippingCost,
                'payment_method' => $isCod ? 'COD (Bayar di Tempat)' : $paymentMethod,
                'payment_status' => 'pending',
                'status' => $isCod ? 'Diproses' : 'Menunggu Konfirmasi',
                'notes' => $data['notes'] ?? null,
            ]);

            $storeNameDefault = Store::whereKey($storeId)->value('name') ?? 'Fresh Fruit';
            foreach ($resolvedItems as [$item, $product]) {
                $order->items()->create([
                    'product_id' => $product?->id,
                    'store_name' => $item['store_name'] ?? $product?->store?->name ?? $storeNameDefault,
                    'product_name' => $item['product_name'],
                    'unit_price' => (int) $item['unit_price'],
                    'qty' => (int) $item['qty'],
                    'subtotal' => ((int) $item['unit_price']) * ((int) $item['qty']),
                    'image_url' => $item['image_url'] ?? $product?->image_url,
                ]);
            }

            return $order->load(['items', 'store', 'payment']);
        });

        // Auto-sync pesanan ke Firebase Firestore (jika belum punya doc id)
        try {
            $this->firestoreSync->syncOrderToFirestore($order);
        } catch (\Throwable) {}

        // Notify seller (FCM + DB)
        $seller = $order->store?->owner ?? User::where('role', 'seller')->first();
        $this->fcm->sendToUser(
            $seller,
            "Pesanan Baru #{$order->order_code}",
            "Pelanggan {$order->customer_name} memesan senilai Rp " . number_format($order->total_price, 0, ',', '.'),
            'order',
            ['order_id' => (string) $order->id, 'order_code' => $order->order_code],
            'seller'
        );

        return response()->json([
            'success' => true,
            'message' => 'Pesanan berhasil dibuat.',
            'data' => $order,
        ], 201);
    }

    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $data = $request->validate([
            'status' => 'required|string|in:Menunggu Konfirmasi,Diproses,Dikirim,Selesai,Ditolak',
            'tracking_number' => 'nullable|string|max:100',
        ]);

        $order->update([
            'status' => $data['status'],
            'tracking_number' => $data['tracking_number'] ?? $order->tracking_number,
        ]);

        try {
            $this->firestoreSync->syncOrderToFirestore($order->fresh(['items', 'store', 'user']));
        } catch (\Throwable) {}

        // Auto push FCM notification to customer
        $customer = $order->user ?? ($order->customer_email ? User::where('email', $order->customer_email)->first() : null);
        $extra = $order->tracking_number ? " (Resi: {$order->tracking_number})" : '';
        $this->fcm->sendToUser(
            $customer,
            "Status Pesanan #{$order->order_code}",
            "Pesanan Anda sekarang berstatus: {$order->status}{$extra}",
            'order_status',
            [
                'order_id' => (string) $order->id,
                'order_code' => $order->order_code,
                'status' => $order->status,
                'target_email' => strtolower((string) ($order->customer_email ?? '')),
            ],
            'customer'
        );

        return response()->json([
            'success' => true,
            'message' => 'Status pesanan diperbarui & notifikasi dikirim.',
            'data' => $order->fresh(['items', 'store', 'payment']),
        ]);
    }

    public function updateLocation(Request $request, Order $order): JsonResponse
    {
        $data = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

        $order->update([
            'courier_latitude' => (float) $data['latitude'],
            'courier_longitude' => (float) $data['longitude'],
            'courier_location_updated_at' => now(),
        ]);

        try {
            $this->firestoreSync->syncOrderToFirestore($order->fresh(['items', 'store', 'user']));
        } catch (\Throwable) {}

        return response()->json([
            'success' => true,
            'message' => 'Lokasi GPS live kurir berhasil diperbarui!',
            'data' => $this->buildTrackingPayload($order->fresh(['store'])),
        ]);
    }

    public function tracking(Order $order): JsonResponse
    {
        $order->loadMissing(['store', 'items']);
        return response()->json([
            'success' => true,
            'data' => $this->buildTrackingPayload($order),
        ]);
    }

    protected function buildTrackingPayload(Order $order): array
    {
        $storeLat = $order->store?->latitude;
        $storeLng = $order->store?->longitude;
        $destLat = $order->shipping_latitude;
        $destLng = $order->shipping_longitude;
        $curLat = $order->courier_latitude;
        $curLng = $order->courier_longitude;

        $activeLat = $curLat ?? $storeLat;
        $activeLng = $curLng ?? $storeLng;
        $distanceKm = $order->distanceKm($activeLat, $activeLng, $destLat, $destLng);
        $etaMinutes = $distanceKm !== null ? max(5, (int) ceil(($distanceKm / 25) * 60)) : null;

        $mapsRouteUrl = null;
        if ($activeLat !== null && $activeLng !== null && $destLat !== null && $destLng !== null) {
            $mapsRouteUrl = "https://www.google.com/maps/dir/?api=1&origin={$activeLat},{$activeLng}&destination={$destLat},{$destLng}&travelmode=driving";
        }

        return [
            'order_id' => $order->id,
            'order_code' => $order->order_code,
            'status' => $order->status,
            'payment_status' => $order->payment_status,
            'courier_code' => $order->courier_code,
            'courier_service' => $order->courier_service,
            'tracking_number' => $order->tracking_number,
            'store' => [
                'name' => $order->store?->name,
                'address' => $order->store?->address,
                'latitude' => $storeLat,
                'longitude' => $storeLng,
            ],
            'destination' => [
                'customer_name' => $order->customer_name,
                'address' => $order->shipping_address,
                'latitude' => $destLat,
                'longitude' => $destLng,
            ],
            'courier_live' => [
                'latitude' => $curLat,
                'longitude' => $curLng,
                'updated_at' => $order->courier_location_updated_at?->toIso8601String(),
                'updated_human' => $order->courier_location_updated_at?->diffForHumans(),
            ],
            'distance_km' => $distanceKm,
            'eta_minutes' => $etaMinutes,
            'google_maps_route_url' => $mapsRouteUrl,
            'google_maps_destination_url' => ($destLat !== null && $destLng !== null)
                ? "https://www.google.com/maps?q={$destLat},{$destLng}"
                : null,
        ];
    }
}
