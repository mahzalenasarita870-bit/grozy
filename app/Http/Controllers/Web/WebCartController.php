<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Services\FirestoreSyncService;
use App\Services\MidtransService;
use App\Services\ShippingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class WebCartController extends Controller
{
    public function __construct(
        protected ShippingService $shipping,
        protected MidtransService $midtrans,
        protected FirestoreSyncService $firestoreSync,
        protected \App\Services\FcmService $fcm
    ) {
    }

    public function index(): View
    {
        $items = Cart::with(['product.store', 'product.categoryRef'])
            ->where('user_id', Auth::id())
            ->latest()
            ->get();

        $subtotal = $items->sum(fn ($item) => $item->product ? $item->product->price * $item->qty : 0);
        $totalWeight = $items->sum(fn ($item) => $item->product ? $item->product->weight_gram * $item->qty : 0);

        return view('web.pages.cart', compact('items', 'subtotal', 'totalWeight'));
    }

    public function add(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'qty' => 'nullable|integer|min:1|max:99',
        ]);

        $userId = Auth::id();
        $qty = (int) ($data['qty'] ?? 1);

        $existing = Cart::where('user_id', $userId)
            ->where('product_id', $data['product_id'])
            ->first();

        if ($existing) {
            $existing->update([
                'qty' => $existing->qty + $qty,
                'is_selected' => true,
            ]);
        } else {
            Cart::create([
                'user_id' => $userId,
                'product_id' => $data['product_id'],
                'qty' => $qty,
                'is_selected' => true,
            ]);
        }

        $product = Product::find($data['product_id']);
        return back()->with('success', ($product?->name ?? 'Produk') . ' ditambahkan ke keranjang!');
    }

    public function update(Request $request, Cart $cart): RedirectResponse
    {
        abort_if($cart->user_id !== Auth::id(), 403);
        $data = $request->validate([
            'qty' => 'required|integer|min:1|max:99',
        ]);
        $cart->update(['qty' => $data['qty']]);
        return back()->with('success', 'Jumlah barang berhasil diperbarui.');
    }

    public function destroy(Cart $cart): RedirectResponse
    {
        abort_if($cart->user_id !== Auth::id(), 403);
        $cart->delete();
        return back()->with('success', 'Barang dihapus dari keranjang.');
    }

    public function checkout(): View|RedirectResponse
    {
        $items = Cart::with(['product.store'])
            ->where('user_id', Auth::id())
            ->where('is_selected', true)
            ->get();

        if ($items->isEmpty()) {
            return redirect()->route('web.cart.index')
                ->withErrors(['cart' => 'Keranjang masih kosong. Tambahkan produk terlebih dahulu.']);
        }

        $subtotal = $items->sum(fn ($item) => $item->product ? $item->product->price * $item->qty : 0);
        $totalWeight = max(500, $items->sum(fn ($item) => $item->product ? $item->product->weight_gram * $item->qty : 0));
        $cities = $this->shipping->getCities();
        $defaultShipping = 9000;
        $savedAddress = Auth::user()->addresses()
            ->orderByDesc('is_primary')
            ->latest()
            ->first();

        return view('web.pages.checkout', compact('items', 'subtotal', 'totalWeight', 'cities', 'defaultShipping', 'savedAddress'));
    }

    public function processCheckout(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_name' => 'required|string|max:150',
            'customer_phone' => 'required|string|max:30',
            'shipping_address' => 'required|string|max:500',
            'destination_city_id' => 'required|string|max:20',
            'courier_code' => 'required|in:instant,jne,jnt,sicepat,pos,tiki',
            'payment_method' => 'required|in:qris,bank,ewallet,cod',
            'shipping_latitude' => 'nullable|numeric',
            'shipping_longitude' => 'nullable|numeric',
            'notes' => 'nullable|string|max:300',
        ]);

        $user = Auth::user();
        $items = Cart::with(['product.store'])
            ->where('user_id', $user->id)
            ->where('is_selected', true)
            ->get();

        if ($items->isEmpty()) {
            return redirect()->route('web.cart.index')
                ->withErrors(['cart' => 'Tidak ada produk di keranjang untuk di-checkout.']);
        }

        $totalWeight = max(500, $items->sum(fn ($i) => $i->product ? $i->product->weight_gram * $i->qty : 0));
        $costResult = $this->shipping->calculateCost('501', $data['destination_city_id'], $totalWeight, $data['courier_code']);
        $chosenService = $costResult['services'][0] ?? ['service' => 'REG', 'cost' => 9000, 'etd' => '1-2 hari'];

        $isCod = $data['payment_method'] === 'cod';
        $paymentLabel = match ($data['payment_method']) {
            'cod' => 'COD (Bayar di Tempat)',
            'qris' => 'Midtrans Sandbox (QRIS)',
            'bank' => 'Midtrans Sandbox (Transfer Bank VA)',
            default => 'Midtrans Sandbox (E-Wallet)',
        };

        $order = DB::transaction(function () use ($user, $items, $data, $chosenService, $paymentLabel, $isCod) {
            $subtotal = $items->sum(fn ($i) => $i->product ? $i->product->price * $i->qty : 0);
            $shippingCost = (int) ($chosenService['cost'] ?? 9000);

            $order = Order::create([
                'order_code' => 'GZ-' . now()->format('md') . strtoupper(Str::random(4)),
                'user_id' => $user->id,
                'store_id' => $items->first()->product?->store_id,
                'customer_name' => $data['customer_name'],
                'customer_email' => $user->email,
                'customer_phone' => $data['customer_phone'],
                'shipping_address' => $data['shipping_address'],
                'shipping_latitude' => $data['shipping_latitude'] ?? null,
                'shipping_longitude' => $data['shipping_longitude'] ?? null,
                'courier_code' => $data['courier_code'],
                'courier_service' => $chosenService['service'] ?? 'REG',
                'courier_etd' => $chosenService['etd'] ?? '1-2 hari',
                'subtotal' => $subtotal,
                'shipping_cost' => $shippingCost,
                'total_price' => $subtotal + $shippingCost,
                'payment_method' => $paymentLabel,
                'payment_status' => 'pending',
                'status' => $isCod ? 'Diproses' : 'Menunggu Konfirmasi',
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($items as $ci) {
                $p = $ci->product;
                if (! $p) continue;
                $order->items()->create([
                    'product_id' => $p->id,
                    'store_name' => $p->store?->name ?? 'Grozi Store',
                    'product_name' => $p->name,
                    'unit_price' => $p->price,
                    'qty' => $ci->qty,
                    'subtotal' => $p->price * $ci->qty,
                ]);
                if ($p->stock >= $ci->qty) {
                    $p->decrement('stock', $ci->qty);
                }
                $p->increment('sold_count', $ci->qty);
            }

            Cart::whereIn('id', $items->pluck('id'))->delete();

            return $order->load(['items', 'store']);
        });

        // Simpan otomatis alamat pengiriman ke profil akun agar login berikutnya tidak perlu ketik ulang
        if (! empty($data['shipping_address'])) {
            $existingAddr = $user->addresses()->where('is_primary', true)->first();
            $addrPayload = [
                'label' => 'Rumah',
                'recipient_name' => $data['customer_name'],
                'phone' => $data['customer_phone'],
                'full_address' => $data['shipping_address'],
                'city_id' => $data['destination_city_id'],
                'latitude' => $data['shipping_latitude'] ?? null,
                'longitude' => $data['shipping_longitude'] ?? null,
                'is_primary' => true,
            ];
            if ($existingAddr) {
                $existingAddr->update($addrPayload);
            } else {
                $user->addresses()->create($addrPayload);
            }
        }

        if (! $isCod) {
            $this->midtrans->createSnapTransaction($order);
        }

        // Mirror otomatis ke Firebase Firestore agar langsung muncul live di APK Pelanggan & APK Penjual!
        try {
            $this->firestoreSync->syncOrderToFirestore($order);
        } catch (\Throwable) {}

        // Kirim notifikasi ke Penjual & Pelanggan (Firestore live + FCM)
        try {
            $seller = $order->store?->owner ?? \App\Models\User::where('role', 'seller')->first();
            $this->fcm->sendToUser(
                $seller,
                "Pesanan Baru #{$order->order_code}",
                "Pelanggan {$order->customer_name} memesan ({$order->payment_method}) senilai Rp " . number_format($order->total_price, 0, ',', '.'),
                'order',
                ['order_id' => (string) $order->id, 'order_code' => $order->order_code],
                'seller'
            );
            $this->fcm->sendToUser(
                $user,
                "Pesanan Dibuat #{$order->order_code}",
                $isCod
                    ? 'Pesanan COD Anda berhasil dibuat dan sedang diproses penjual.'
                    : 'Pesanan berhasil dibuat. Silakan selesaikan pembayaran Anda.',
                'order',
                ['order_id' => (string) $order->id, 'order_code' => $order->order_code],
                'customer'
            );
        } catch (\Throwable) {}

        return redirect()->route('web.payment', $order);
    }

    public function paymentPage(Order $order): View
    {
        abort_if($order->user_id !== Auth::id() && $order->customer_email !== Auth::user()->email, 403);
        $order->load(['items', 'store', 'payment']);
        $hasMidtransKey = trim((string) config('grozi.midtrans.server_key', '')) !== '';
        $clientKey = (string) config('grozi.midtrans.client_key', '');
        $snapJsUrl = config('grozi.midtrans.is_production')
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';

        return view('web.pages.payment', compact('order', 'hasMidtransKey', 'clientKey', 'snapJsUrl'));
    }

    public function trackOrder(Request $request): View
    {
        $order = null;
        $code = trim((string) $request->query('kode', ''));

        if ($code !== '') {
            $clean = ltrim($code, '#');
            $order = Order::with(['items', 'store', 'payment'])
                ->where('order_code', $clean)
                ->orWhere('tracking_number', $clean)
                ->first();
        }

        return view('web.pages.track-order', compact('order', 'code'));
    }
}
