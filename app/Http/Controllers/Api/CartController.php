<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\FcmService;
use App\Services\FirestoreSyncService;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CartController extends Controller
{
    public function __construct(
        protected MidtransService $midtrans,
        protected FcmService $fcm,
        protected FirestoreSyncService $firestoreSync
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $items = Cart::with(['product.store', 'product.categoryRef'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        $selectedSubtotal = 0;
        $selectedWeightGram = 0;
        $selectedCount = 0;

        foreach ($items as $item) {
            if ($item->is_selected && $item->product) {
                $selectedSubtotal += (int) $item->product->price * (int) $item->qty;
                $selectedWeightGram += (int) $item->product->weight_gram * (int) $item->qty;
                $selectedCount += (int) $item->qty;
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'items' => $items,
                'summary' => [
                    'total_rows' => $items->count(),
                    'selected_qty' => $selectedCount,
                    'selected_subtotal' => $selectedSubtotal,
                    'selected_weight_gram' => $selectedWeightGram,
                ],
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_id' => 'nullable|exists:products,id',
            'product_name' => 'nullable|string|max:150',
            'unit_price' => 'nullable|integer|min:0',
            'price_label' => 'nullable|string|max:60',
            'image_url' => 'nullable|string|max:500',
            'qty' => 'nullable|integer|min:1',
            'set_qty' => 'nullable|boolean',
            'is_selected' => 'nullable|boolean',
        ]);

        $productId = $data['product_id'] ?? null;
        if (! $productId && ! empty($data['product_name'])) {
            $rawName = trim((string) $data['product_name']);
            $lower = strtolower($rawName);
            $product = Product::whereRaw('LOWER(name) = ?', [$lower])->first()
                ?? Product::where('name', 'like', "%{$rawName}%")->first();

            if (! $product) {
                $words = array_values(array_filter(explode(' ', preg_replace('/[^a-z0-9\s]/i', '', $rawName))));
                if (count($words) >= 2) {
                    $product = Product::where('name', 'like', '%' . $words[0] . ' ' . $words[1] . '%')->first();
                }
                if (! $product && ! empty($words[0]) && strlen($words[0]) >= 3) {
                    $product = Product::where('name', 'like', '%' . $words[0] . '%')->first();
                }
            }

            // Auto-buat produk di MySQL jika produk APK (misal: Anggur, Jeruk, Mangga, Bayam) belum ada di seeder!
            if (! $product) {
                $slug = match (true) {
                    str_contains($lower, 'racik') || str_contains($lower, 'bumbu') || str_contains($lower, 'santan') || str_contains($lower, 'masako') || str_contains($lower, 'royco') || str_contains($lower, 'saus') || str_contains($lower, 'saos') || str_contains($lower, 'sasa') || str_contains($lower, 'ladaku') || str_contains($lower, 'merica') || str_contains($lower, 'terasi') || str_contains($lower, 'olive') || str_contains($lower, 'ajinomoto') || str_contains($lower, 'kaldu') || str_contains($lower, 'baking') || str_contains($lower, 'bunga lawang') => 'toko-bahan-dapur',
                    str_contains($lower, 'aqua') || str_contains($lower, 'purelife') || str_contains($lower, 'pure life') || str_contains($lower, 'mineral') || str_contains($lower, 'cimory') || str_contains($lower, 'yogurt') || str_contains($lower, 'nescafe') || str_contains($lower, 'susu') || str_contains($lower, 'banana milk') || str_contains($lower, 'sprite') || str_contains($lower, 'sprit') || str_contains($lower, 'coca') || str_contains($lower, 'cola') || str_contains($lower, 'milo') || str_contains($lower, 'minisari') || str_contains($lower, 'yakult') || str_contains($lower, 'fruit tea') || str_contains($lower, 'oatside') => 'zona-minuman',
                    str_contains($lower, 'roti') || str_contains($lower, 'sprouted grain') || str_contains($lower, 'crackers') => 'artisan-bakehouse',
                    str_contains($lower, 'kerang') || str_contains($lower, 'salmon') || str_contains($lower, 'udang') || str_contains($lower, 'sushi') || str_contains($lower, 'cumi') || str_contains($lower, 'ikan') || str_contains($lower, 'gurita') || str_contains($lower, 'lobster') || str_contains($lower, 'frozen') => 'istana-frozen-food',
                    str_contains($lower, 'daging') || str_contains($lower, 'wagyu') || str_contains($lower, 'ayam') || str_contains($lower, 'kambing') || str_contains($lower, 'hati') || str_contains($lower, 'sate') => 'istana-daging-segar',
                    str_contains($lower, 'beras') || str_contains($lower, 'minyak') || str_contains($lower, 'indomie') || str_contains($lower, 'mie') || str_contains($lower, 'telur') || str_contains($lower, 'tepung') || str_contains($lower, 'kopi') || str_contains($lower, 'teh') || str_contains($lower, 'blue band') => 'lengkap-sembako',
                    str_contains($lower, 'bawang') || str_contains($lower, 'cabe') || str_contains($lower, 'cabai') || str_contains($lower, 'bayam') || str_contains($lower, 'sawi') || str_contains($lower, 'pakcoy') || str_contains($lower, 'wortel') || str_contains($lower, 'kentang') || str_contains($lower, 'buncis') || str_contains($lower, 'jagung') || str_contains($lower, 'selada') || str_contains($lower, 'terong') => 'toko-sayur',
                    default => 'fresh-fruit',
                };
                $store = \App\Models\Store::where('slug', $slug)->first() ?? \App\Models\Store::first();
                $unit = 'pcs';
                if (! empty($data['price_label']) && str_contains($data['price_label'], '/')) {
                    $unit = trim(explode('/', $data['price_label'])[1]) ?: 'pcs';
                }
                $product = Product::create([
                    'store_id' => $store?->id,
                    'sku' => 'APK-' . strtoupper(Str::random(6)),
                    'name' => $rawName,
                    'category' => $store?->name ?? 'Fresh Fruit',
                    'unit' => mb_substr($unit, 0, 30),
                    'price' => max(0, (int) ($data['unit_price'] ?? 0)),
                    'weight_gram' => 500,
                    'stock' => 100,
                    'sold_count' => 0,
                    'image_url' => ! empty($data['image_url'])
                        ? '/images/products/' . ltrim(basename((string) $data['image_url']), '/')
                        : null,
                    'is_active' => true,
                ]);
            }

            $productId = $product?->id;
        }

        if (! $productId) {
            return response()->json([
                'success' => false,
                'message' => 'Produk tidak ditemukan di database MySQL.',
            ], 422);
        }

        $userId = $request->user()->id;
        $qty = (int) ($data['qty'] ?? 1);
        $setQty = (bool) ($data['set_qty'] ?? false);

        $existing = Cart::where('user_id', $userId)
            ->where('product_id', $productId)
            ->first();

        if ($existing) {
            $existing->update([
                'qty' => $setQty ? $qty : ($existing->qty + $qty),
                'is_selected' => $data['is_selected'] ?? true,
            ]);
            $cart = $existing;
        } else {
            $cart = Cart::create([
                'user_id' => $userId,
                'product_id' => $productId,
                'qty' => $qty,
                'is_selected' => $data['is_selected'] ?? true,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Produk ditambahkan ke keranjang.',
            'data' => $cart->fresh(['product.store', 'product.categoryRef']),
        ], 201);
    }

    public function update(Request $request, Cart $cart): JsonResponse
    {
        if ($cart->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }

        $data = $request->validate([
            'qty' => 'sometimes|integer|min:1',
            'is_selected' => 'sometimes|boolean',
        ]);

        $cart->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Keranjang berhasil diperbarui.',
            'data' => $cart->fresh(['product.store', 'product.categoryRef']),
        ]);
    }

    public function destroy(Request $request, Cart $cart): JsonResponse
    {
        if ($cart->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }

        $cart->delete();

        return response()->json([
            'success' => true,
            'message' => 'Item dihapus dari keranjang.',
        ]);
    }

    public function clear(Request $request): JsonResponse
    {
        Cart::where('user_id', $request->user()->id)->delete();

        return response()->json([
            'success' => true,
            'message' => 'Keranjang berhasil dikosongkan.',
        ]);
    }

    public function checkout(Request $request): JsonResponse
    {
        $data = $request->validate([
            'customer_name' => 'nullable|string|max:150',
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
            'create_snap' => 'nullable|boolean',
        ]);

        $user = $request->user();
        $cartItems = Cart::with(['product.store'])
            ->where('user_id', $user->id)
            ->where('is_selected', true)
            ->get();

        if ($cartItems->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada item terpilih di keranjang.',
            ], 422);
        }

        $order = DB::transaction(function () use ($user, $cartItems, $data) {
            $subtotal = 0;
            foreach ($cartItems as $ci) {
                if ($ci->product) {
                    $subtotal += (int) $ci->product->price * (int) $ci->qty;
                }
            }

            $shippingCost = (int) ($data['shipping_cost'] ?? 5000);
            $firstProduct = $cartItems->first()->product;
            $paymentMethod = (string) ($data['payment_method'] ?? 'Midtrans Snap');
            $isCod = str_contains(strtolower($paymentMethod), 'cod');

            $order = Order::create([
                'order_code' => 'GZ-' . now()->format('md') . strtoupper(Str::random(4)),
                'user_id' => $user->id,
                'store_id' => $firstProduct?->store_id,
                'customer_name' => $data['customer_name'] ?? $user->name,
                'customer_email' => $user->email,
                'customer_phone' => $data['customer_phone'] ?? $user->phone,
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

            foreach ($cartItems as $ci) {
                $p = $ci->product;
                if (! $p) {
                    continue;
                }
                $order->items()->create([
                    'product_id' => $p->id,
                    'store_name' => $p->store?->name ?? 'Grozi Store',
                    'product_name' => $p->name,
                    'unit_price' => (int) $p->price,
                    'qty' => (int) $ci->qty,
                    'subtotal' => (int) $p->price * (int) $ci->qty,
                    'image_url' => $p->image_url,
                ]);
                if ($p->stock >= $ci->qty) {
                    $p->decrement('stock', $ci->qty);
                }
                $p->increment('sold_count', $ci->qty);
            }

            Cart::whereIn('id', $cartItems->pluck('id'))->delete();

            return $order->load(['items', 'store']);
        });

        $snapData = null;
        $isCodOrder = str_contains(strtolower((string) $order->payment_method), 'cod');
        if (! $isCodOrder && ($data['create_snap'] ?? true)) {
            $payment = $this->midtrans->createSnapTransaction($order);
            $snapData = [
                'gateway_order_id' => $payment->gateway_order_id,
                'snap_token' => $payment->snap_token,
                'redirect_url' => $payment->redirect_url,
                'gross_amount' => $payment->gross_amount,
            ];
        }

        $seller = $order->store?->owner ?? User::where('role', 'seller')->first();
        try {
            $this->firestoreSync->syncOrderToFirestore($order);
        } catch (\Throwable) {}

        $this->fcm->sendToUser(
            $seller,
            "Pesanan Baru #{$order->order_code}",
            "Pelanggan {$order->customer_name} checkout senilai Rp " . number_format($order->total_price, 0, ',', '.'),
            'order',
            ['order_id' => (string) $order->id, 'order_code' => $order->order_code],
            'seller'
        );

        return response()->json([
            'success' => true,
            'message' => 'Checkout berhasil dari keranjang!',
            'data' => [
                'order' => $order->fresh(['items', 'store', 'payment']),
                'payment' => $snapData,
            ],
        ], 201);
    }
}
