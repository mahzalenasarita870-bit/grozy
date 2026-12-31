<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class FirestoreSyncService
{
    protected string $projectId;
    protected string $baseUrl;

    public function __construct()
    {
        $this->projectId = (string) config('grozi.firebase.project_id', 'grocery-app-4b943');
        $this->baseUrl = "https://firestore.googleapis.com/v1/projects/{$this->projectId}/databases/(default)/documents";
    }

    public function getProjectId(): string
    {
        return $this->projectId;
    }

    public function status(): array
    {
        $collections = ['users', 'stores', 'categories', 'products', 'orders', 'payouts'];
        $firestoreCounts = [];
        $reachable = true;
        $error = null;

        foreach ($collections as $col) {
            try {
                $res = Http::timeout(8)->get("{$this->baseUrl}/{$col}", ['pageSize' => 100]);
                if ($res->successful()) {
                    $docs = $res->json('documents');
                    $firestoreCounts[$col] = is_array($docs) ? count($docs) : 0;
                } else {
                    $firestoreCounts[$col] = null;
                    $reachable = false;
                    $error = $res->json('error.message') ?? ('HTTP ' . $res->status());
                }
            } catch (\Throwable $e) {
                $firestoreCounts[$col] = null;
                $reachable = false;
                $error = $e->getMessage();
            }
        }

        return [
            'project_id' => $this->projectId,
            'reachable' => $reachable,
            'error' => $error,
            'mysql' => [
                'users' => User::count(),
                'stores' => Store::count(),
                'categories' => Category::count(),
                'products' => Product::count(),
                'orders' => Order::count(),
                'payouts' => Withdrawal::count(),
            ],
            'firestore' => $firestoreCounts,
        ];
    }

    /**
     * Ekspor / Konversi seluruh data MySQL ke Firebase Firestore via REST API resmi.
     */
    public function syncAllToFirestore(): array
    {
        $summary = [
            'stores' => 0,
            'categories' => 0,
            'products' => 0,
            'users' => 0,
            'orders' => 0,
            'payouts' => 0,
            'errors' => [],
        ];

        // 1. Stores
        foreach (Store::with('owner')->get() as $store) {
            $ok = $this->upsertDoc('stores', $store->slug, [
                'id' => $store->id,
                'name' => $store->name,
                'storeName' => $store->name,
                'slug' => $store->slug,
                'category' => $store->category,
                'address' => $store->address ?? '',
                'city' => $store->city ?? 'Yogyakarta',
                'province' => $store->province ?? 'DI Yogyakarta',
                'phone' => $store->phone ?? '',
                'ownerEmail' => $store->owner?->email ?? '',
                'latitude' => (float) ($store->latitude ?? -7.79558),
                'longitude' => (float) ($store->longitude ?? 110.36949),
                'rating' => (float) ($store->rating ?? 4.8),
                'isActive' => (bool) $store->is_active,
                'source' => 'mysql',
            ], $summary['errors']);
            if ($ok) {
                $summary['stores']++;
            }
        }

        // 2. Categories
        foreach (Category::all() as $cat) {
            $ok = $this->upsertDoc('categories', $cat->slug, [
                'id' => $cat->id,
                'name' => $cat->name,
                'slug' => $cat->slug,
                'description' => $cat->description ?? '',
                'icon' => $cat->icon ?? 'fas fa-tags',
                'isActive' => (bool) $cat->is_active,
                'source' => 'mysql',
            ], $summary['errors']);
            if ($ok) {
                $summary['categories']++;
            }
        }

        // 3. Products
        foreach (Product::with('store')->get() as $product) {
            $ok = $this->upsertDoc('products', strtolower($product->sku), [
                'id' => $product->id,
                'sku' => $product->sku,
                'name' => $product->name,
                'category' => $product->category,
                'storeId' => $product->store_id,
                'storeName' => $product->store?->name ?? 'Grozi Store',
                'unit' => $product->unit,
                'price' => (int) $product->price,
                'weightGram' => (int) $product->weight_gram,
                'stock' => (int) $product->stock,
                'soldCount' => (int) $product->sold_count,
                'description' => $product->description ?? '',
                'image' => $product->image_url ?? '',
                'rating' => (float) ($product->rating ?? 4.9),
                'isActive' => (bool) $product->is_active,
                'source' => 'mysql',
            ], $summary['errors']);
            if ($ok) {
                $summary['products']++;
            }
        }

        // 4. Users (gunakan firebase_uid jika ada)
        foreach (User::all() as $user) {
            $docId = $user->firebase_uid ?: ('mysql_' . $user->id);
            $ok = $this->upsertDoc('users', $docId, [
                'mysqlId' => $user->id,
                'uid' => $docId,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone ?? '',
                'role' => $user->role,
                'authProvider' => $user->auth_provider ?? 'email',
                'fcmToken' => $user->fcm_token ?? '',
                'source' => 'mysql',
            ], $summary['errors']);
            if ($ok) {
                $summary['users']++;
            }
        }

        // 5. Orders
        foreach (Order::with(['items', 'store', 'user'])->get() as $order) {
            if ($this->syncOrderToFirestore($order, $summary['errors'])) {
                $summary['orders']++;
            }
        }

        // 6. Payouts / Withdrawals
        foreach (Withdrawal::with('store')->get() as $wd) {
            if ($this->syncWithdrawalToFirestore($wd, $summary['errors'])) {
                $summary['payouts']++;
            }
        }

        return $summary;
    }

    /**
     * Mirror 1 pesanan MySQL secara real-time ke Firebase Firestore (lengkap dengan timestampValue createdAt!)
     * agar langsung tampil otomatis di APK Pelanggan & APK Penjual.
     */
    public function syncOrderToFirestore(Order $order, array &$errors = []): bool
    {
        $order->loadMissing(['items', 'store', 'user']);
        $docId = $order->firebase_doc_id ?: $order->order_code;
        $email = strtolower(trim((string) ($order->customer_email ?: $order->user?->email ?: '')));
        $firebaseUid = (string) ($order->user?->firebase_uid ?: '');

        $itemsArr = $order->items->map(fn ($it) => [
            'name' => $it->product_name,
            'storeName' => $it->store_name ?? $order->store?->name ?? 'Grozi Store',
            'price' => (int) $it->unit_price,
            'qty' => (int) $it->qty,
            'subtotal' => (int) $it->subtotal,
            'image' => $it->image_url ?? '',
        ])->values()->all();

        $payload = [
            'mysqlId' => $order->id,
            'orderCode' => $order->order_code,
            'orderId' => $order->order_code,
            'storeId' => $order->store_id ?? 0,
            'storeName' => $order->store?->name ?? '',
            'customerName' => $order->customer_name,
            'recipientName' => $order->customer_name,
            'email' => $email,
            'customerEmail' => $email,
            'phone' => $order->customer_phone ?? '',
            'address' => $order->shipping_address,
            'shippingLatitude' => (float) ($order->shipping_latitude ?? 0),
            'shippingLongitude' => (float) ($order->shipping_longitude ?? 0),
            'courierCode' => $order->courier_code ?? 'jne',
            'courierService' => $order->courier_service ?? 'REG',
            'trackingNumber' => $order->tracking_number ?? '',
            'subtotal' => (int) $order->subtotal,
            'shippingCost' => (int) $order->shipping_cost,
            'totalPrice' => (int) $order->total_price,
            'paymentMethod' => $order->payment_method ?? 'Midtrans Snap',
            'paymentStatus' => $order->payment_status ?? 'pending',
            'status' => $order->status,
            'items' => $itemsArr,
            'source' => 'mysql',
        ];

        if ($firebaseUid !== '') {
            $payload['userId'] = $firebaseUid;
        }
        if ($order->shipping_latitude !== null && $order->shipping_longitude !== null) {
            $payload['latitude'] = (float) $order->shipping_latitude;
            $payload['longitude'] = (float) $order->shipping_longitude;
        }
        if ($order->courier_latitude !== null && $order->courier_longitude !== null) {
            $payload['courierLatitude'] = (float) $order->courier_latitude;
            $payload['courierLongitude'] = (float) $order->courier_longitude;
        }

        // Firestore REST API timestampValue wajib ISO-8601 UTC agar terbaca di .orderBy('createdAt') APK Penjual!
        $fields = $this->encodeFields($payload);
        $fields['createdAt'] = [
            'timestampValue' => ($order->created_at ?? now())->utc()->format('Y-m-d\TH:i:s.u\Z'),
        ];
        $fields['updatedAt'] = [
            'timestampValue' => ($order->updated_at ?? now())->utc()->format('Y-m-d\TH:i:s.u\Z'),
        ];

        try {
            $safeId = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $docId);
            $url = "{$this->baseUrl}/orders/" . urlencode($safeId);
            $res = Http::timeout(10)->patch($url, ['fields' => $fields]);
            if (! $res->successful()) {
                $errors[] = "PATCH orders/{$safeId} gagal: HTTP {$res->status()}";
                return false;
            }
            if (! $order->firebase_doc_id) {
                $order->updateQuietly(['firebase_doc_id' => $safeId]);
            }
            return true;
        } catch (\Throwable $e) {
            $errors[] = "PATCH orders/{$docId} error: " . $e->getMessage();
            return false;
        }
    }

    /**
     * Mirror 1 penarikan dana (withdrawal) ke Firestore 'payouts' agar langsung muncul di Emulator Penjual & Web.
     */
    public function syncWithdrawalToFirestore(Withdrawal $wd, array &$errors = []): bool
    {
        $wd->loadMissing('store');
        $storeName = (string) ($wd->store?->name ?? '');
        $storeSlugKey = preg_replace('/[^a-z0-9]/', '_', strtolower(trim($storeName)));

        $payload = [
            'withdrawalCode' => $wd->withdrawal_code,
            'storeId' => $storeSlugKey !== '' ? $storeSlugKey : (string) $wd->store_id,
            'mysqlStoreId' => (int) $wd->store_id,
            'storeName' => $storeName,
            'amount' => (int) $wd->amount,
            'bankName' => $wd->bank_name,
            'accountNumber' => $wd->account_number,
            'accountHolder' => $wd->account_holder,
            'status' => $wd->status_label,
            'rawStatus' => $wd->status,
            'gateway' => $wd->gateway ?? 'iris_sandbox',
            'gatewayReference' => $wd->gateway_reference ?? '',
            'transferReference' => $wd->transfer_reference ?? '',
            'source' => 'mysql',
        ];

        $fields = $this->encodeFields($payload);
        $fields['createdAt'] = [
            'timestampValue' => ($wd->created_at ?? now())->utc()->format('Y-m-d\TH:i:s.u\Z'),
        ];
        $fields['updatedAt'] = [
            'timestampValue' => ($wd->updated_at ?? now())->utc()->format('Y-m-d\TH:i:s.u\Z'),
        ];

        try {
            $safeId = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $wd->withdrawal_code);
            $url = "{$this->baseUrl}/payouts/" . urlencode($safeId);
            $res = Http::timeout(10)->patch($url, ['fields' => $fields]);
            if (! $res->successful()) {
                $errors[] = "PATCH payouts/{$safeId} gagal: HTTP {$res->status()}";
                return false;
            }
            return true;
        } catch (\Throwable $e) {
            $errors[] = "PATCH payouts/{$wd->withdrawal_code} error: " . $e->getMessage();
            return false;
        }
    }

    /**
     * Impor / Konversi data asli dari Firebase Firestore (`users`, `orders`) ke MySQL (`grozi_db`).
     */
    public function importFromFirestore(): array
    {
        $summary = [
            'users_imported' => 0,
            'users_updated' => 0,
            'orders_imported' => 0,
            'orders_skipped' => 0,
            'errors' => [],
        ];

        // 1. Import Users from Firestore
        $userDocs = $this->fetchCollection('users', $summary['errors']);
        foreach ($userDocs as $doc) {
            $docId = basename($doc['name'] ?? '');
            $f = $this->decodeFields($doc['fields'] ?? []);
            $email = strtolower(trim((string) ($f['email'] ?? '')));
            if ($email === '' || ! str_contains($email, '@')) {
                continue;
            }

            $existing = User::where('firebase_uid', $docId)->orWhere('email', $email)->first();
            if ($existing) {
                $existing->update([
                    'firebase_uid' => $f['uid'] ?? $docId,
                    'name' => ($f['name'] ?? '') !== '' ? $f['name'] : $existing->name,
                    'fcm_token' => ($f['fcmToken'] ?? '') !== '' ? $f['fcmToken'] : $existing->fcm_token,
                    'phone' => ($f['phone'] ?? '') !== '' ? $f['phone'] : $existing->phone,
                ]);
                $summary['users_updated']++;
            } else {
                $role = in_array($f['role'] ?? 'customer', ['customer', 'seller'], true) ? $f['role'] : 'customer';
                User::create([
                    'firebase_uid' => $f['uid'] ?? $docId,
                    'name' => ($f['name'] ?? '') !== '' ? $f['name'] : ucfirst(explode('@', $email)[0]),
                    'email' => $email,
                    'phone' => $f['phone'] ?? null,
                    'password' => Hash::make(Str::random(24)),
                    'role' => $role,
                    'auth_provider' => ($f['authProvider'] ?? 'email') === 'google' ? 'google' : 'email',
                    'fcm_token' => $f['fcmToken'] ?? null,
                ]);
                $summary['users_imported']++;
            }
        }

        // 2. Import Orders from Firestore
        $orderDocs = $this->fetchCollection('orders', $summary['errors']);
        $defaultStore = Store::first();
        foreach ($orderDocs as $doc) {
            $docId = basename($doc['name'] ?? '');
            if ($docId === '') {
                continue;
            }
            $f = $this->decodeFields($doc['fields'] ?? []);

            $orderCode = trim((string) ($f['orderCode'] ?? $f['orderId'] ?? ''));
            if ($orderCode === '') {
                $orderCode = 'FS-' . strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $docId), 0, 8));
            }
            $orderCode = ltrim($orderCode, '#');

            $exists = Order::where('firebase_doc_id', $docId)
                ->orWhere('order_code', $orderCode)
                ->exists();
            if ($exists) {
                $summary['orders_skipped']++;
                continue;
            }

            $rawItems = is_array($f['items'] ?? null) ? $f['items'] : [];
            $store = $this->guessStoreFromItems($rawItems, (string) ($f['storeName'] ?? '')) ?? $defaultStore;

            $subtotal = (int) ($f['subtotal'] ?? 0);
            $shippingCost = (int) ($f['shippingCost'] ?? 5000);
            $totalPrice = (int) ($f['totalPrice'] ?? ($subtotal + $shippingCost));

            $rawStatus = (string) ($f['status'] ?? 'Menunggu Konfirmasi');
            $status = match (strtolower(trim($rawStatus))) {
                'menunggu', 'menunggu konfirmasi' => 'Menunggu Konfirmasi',
                'diproses', 'siap dikirim' => 'Diproses',
                'dikirim' => 'Dikirim',
                'selesai' => 'Selesai',
                'ditolak', 'batal', 'dibatalkan' => 'Ditolak',
                default => 'Menunggu Konfirmasi',
            };

            $payStatus = strtolower((string) ($f['paymentStatus'] ?? ''));
            if (! in_array($payStatus, ['paid', 'pending', 'failed', 'expired'], true)) {
                $payStatus = $status === 'Selesai' ? 'paid' : 'pending';
            }

            $email = strtolower(trim((string) ($f['customerEmail'] ?? $f['email'] ?? '')));
            $user = $email !== '' ? User::where('email', $email)->first() : null;

            $order = Order::create([
                'order_code' => $orderCode,
                'firebase_doc_id' => $docId,
                'user_id' => $user?->id,
                'store_id' => $store?->id,
                'customer_name' => trim((string) ($f['customerName'] ?? 'Pelanggan Grozi')) ?: 'Pelanggan Grozi',
                'customer_email' => $email !== '' ? $email : null,
                'customer_phone' => trim((string) ($f['phone'] ?? '')) ?: null,
                'shipping_address' => trim((string) ($f['address'] ?? $f['shippingAddress'] ?? '-')) ?: '-',
                'shipping_latitude' => isset($f['shippingLatitude']) && $f['shippingLatitude'] != 0 ? (float) $f['shippingLatitude'] : null,
                'shipping_longitude' => isset($f['shippingLongitude']) && $f['shippingLongitude'] != 0 ? (float) $f['shippingLongitude'] : null,
                'courier_code' => (string) ($f['courierCode'] ?? 'instant'),
                'courier_service' => (string) ($f['courierService'] ?? 'GROZI-INSTANT'),
                'courier_etd' => '1-2 hari',
                'subtotal' => $subtotal,
                'shipping_cost' => $shippingCost,
                'total_price' => $totalPrice,
                'payment_method' => (string) ($f['paymentMethod'] ?? 'Firestore Order'),
                'payment_status' => $payStatus,
                'status' => $status,
            ]);

            foreach ($rawItems as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $pName = (string) ($item['name'] ?? $item['product_name'] ?? 'Produk');
                $qty = max(1, (int) ($item['qty'] ?? 1));
                $price = (int) ($item['price'] ?? $item['unit_price'] ?? 0);
                $order->items()->create([
                    'store_name' => (string) ($item['storeName'] ?? $store?->name ?? 'Grozi Store'),
                    'product_name' => $pName,
                    'unit_price' => $price,
                    'qty' => $qty,
                    'subtotal' => (int) ($item['subtotal'] ?? ($price * $qty)),
                    'image_url' => (string) ($item['image'] ?? ''),
                ]);
            }

            $summary['orders_imported']++;
        }

        return $summary;
    }

    /**
     * Impor keranjang pelanggan dari Firestore collection `carts` ke MySQL `carts`
     * sehingga barang yang dimasukkan di HP langsung terlihat di Web Admin meskipun tanpa USB/adb reverse.
     */
    public function importCartsFromFirestore(): array
    {
        $summary = [
            'carts_synced' => 0,
            'items_imported' => 0,
            'errors' => [],
        ];

        $docs = $this->fetchCollection('carts', $summary['errors']);
        foreach ($docs as $doc) {
            $docId = basename((string) ($doc['name'] ?? ''));
            $f = $this->decodeFields($doc['fields'] ?? []);
            $email = strtolower(trim((string) ($f['email'] ?? $f['customerEmail'] ?? '')));
            $uid = trim((string) ($f['userId'] ?? $docId));
            $name = trim((string) ($f['name'] ?? $f['customerName'] ?? ''));
            $rawItems = is_array($f['items'] ?? null) ? $f['items'] : [];

            $user = null;
            if ($uid !== '') {
                $user = User::where('firebase_uid', $uid)->first();
            }
            if (! $user && $email !== '') {
                $user = User::where('email', $email)->first();
            }
            if (! $user && $email !== '') {
                $user = User::create([
                    'name' => $name !== '' ? $name : explode('@', $email)[0],
                    'email' => $email,
                    'password' => Hash::make(Str::random(24)),
                    'role' => 'customer',
                    'firebase_uid' => $uid !== '' ? $uid : null,
                    'auth_provider' => 'email',
                ]);
            }
            if (! $user) {
                continue;
            }

            $activeProductIds = [];
            foreach ($rawItems as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $pName = trim((string) ($item['name'] ?? $item['product_name'] ?? ''));
                if ($pName === '') {
                    continue;
                }
                $qty = max(1, (int) ($item['qty'] ?? $item['quantity'] ?? 1));
                $price = max(0, (int) ($item['price'] ?? $item['unitPrice'] ?? $item['unit_price'] ?? 0));
                $isSelected = array_key_exists('isSelected', $item) ? (bool) $item['isSelected'] : true;
                $priceLabel = (string) ($item['priceLabel'] ?? '');
                $image = (string) ($item['image'] ?? '');

                $product = Product::whereRaw('LOWER(name) = ?', [strtolower($pName)])->first()
                    ?? Product::where('name', 'like', "%{$pName}%")->first();

                if (! $product) {
                    $store = $this->guessStoreFromItems([['name' => $pName]], '') ?? Store::first();
                    $unit = 'pcs';
                    if ($priceLabel !== '' && str_contains($priceLabel, '/')) {
                        $unit = trim(explode('/', $priceLabel)[1]) ?: 'pcs';
                    }
                    $product = Product::create([
                        'store_id' => $store?->id,
                        'sku' => 'APK-' . strtoupper(Str::random(6)),
                        'name' => $pName,
                        'category' => $store?->name ?? 'Fresh Fruit',
                        'unit' => mb_substr($unit, 0, 30),
                        'price' => $price,
                        'weight_gram' => 500,
                        'stock' => 100,
                        'sold_count' => 0,
                        'image_url' => $image !== '' ? '/images/products/' . ltrim(basename($image), '/') : null,
                        'is_active' => true,
                    ]);
                }

                $activeProductIds[] = $product->id;
                \App\Models\Cart::updateOrCreate(
                    ['user_id' => $user->id, 'product_id' => $product->id],
                    ['qty' => $qty, 'is_selected' => $isSelected]
                );
                $summary['items_imported']++;
            }

            if (empty($activeProductIds)) {
                \App\Models\Cart::where('user_id', $user->id)->delete();
            } else {
                \App\Models\Cart::where('user_id', $user->id)
                    ->whereNotIn('product_id', $activeProductIds)
                    ->delete();
            }

            $summary['carts_synced']++;
        }

        return $summary;
    }

    protected function guessStoreFromItems(array $items, string $storeNameHint): ?Store
    {
        if (trim($storeNameHint) !== '') {
            $match = Store::where('name', 'like', '%' . trim($storeNameHint) . '%')->first();
            if ($match) {
                return $match;
            }
        }
        $first = strtolower((string) ($items[0]['name'] ?? $items[0]['product_name'] ?? ''));
        $slug = match (true) {
            str_contains($first, 'racik') || str_contains($first, 'bumbu') || str_contains($first, 'santan') || str_contains($first, 'masako') || str_contains($first, 'royco') || str_contains($first, 'saus') || str_contains($first, 'saos') || str_contains($first, 'sasa') || str_contains($first, 'ladaku') || str_contains($first, 'terasi') || str_contains($first, 'kaldu') || str_contains($first, 'ajinomoto') || str_contains($first, 'olive') || str_contains($first, 'baking') => 'toko-bahan-dapur',
            str_contains($first, 'aqua') || str_contains($first, 'purelife') || str_contains($first, 'pure life') || str_contains($first, 'cimory') || str_contains($first, 'nescafe') || str_contains($first, 'susu') || str_contains($first, 'sprite') || str_contains($first, 'sprit') || str_contains($first, 'coca') || str_contains($first, 'milo') || str_contains($first, 'minisari') || str_contains($first, 'yakult') || str_contains($first, 'fruit tea') => 'zona-minuman',
            str_contains($first, 'roti') || str_contains($first, 'sprouted grain') || str_contains($first, 'crackers') => 'artisan-bakehouse',
            str_contains($first, 'kerang') || str_contains($first, 'salmon') || str_contains($first, 'udang') || str_contains($first, 'sushi') || str_contains($first, 'cumi') || str_contains($first, 'ikan') || str_contains($first, 'gurita') || str_contains($first, 'lobster') => 'istana-frozen-food',
            str_contains($first, 'daging') || str_contains($first, 'wagyu') || str_contains($first, 'ayam') || str_contains($first, 'sate') => 'istana-daging-segar',
            str_contains($first, 'beras') || str_contains($first, 'minyak') || str_contains($first, 'indomie') || str_contains($first, 'mie') || str_contains($first, 'telur') || str_contains($first, 'tepung') || str_contains($first, 'kopi') || str_contains($first, 'teh') || str_contains($first, 'blue band') => 'lengkap-sembako',
            str_contains($first, 'bawang') || str_contains($first, 'cabe') || str_contains($first, 'cabai') || str_contains($first, 'bayam') || str_contains($first, 'sawi') || str_contains($first, 'pakcoy') || str_contains($first, 'wortel') || str_contains($first, 'kentang') || str_contains($first, 'buncis') || str_contains($first, 'jagung') || str_contains($first, 'selada') || str_contains($first, 'terong') => 'toko-sayur',
            default => 'fresh-fruit',
        };
        return Store::where('slug', $slug)->first();
    }

    protected function fetchCollection(string $collection, array &$errors): array
    {
        try {
            $res = Http::timeout(15)->get("{$this->baseUrl}/{$collection}", ['pageSize' => 100]);
            if (! $res->successful()) {
                $errors[] = "Gagal baca Firestore/{$collection}: HTTP {$res->status()}";
                return [];
            }
            $docs = $res->json('documents');
            return is_array($docs) ? $docs : [];
        } catch (\Throwable $e) {
            $errors[] = "Firestore/{$collection} exception: " . $e->getMessage();
            return [];
        }
    }

    protected function upsertDoc(string $collection, string $docId, array $data, array &$errors): bool
    {
        try {
            $safeId = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $docId);
            $url = "{$this->baseUrl}/{$collection}/" . urlencode($safeId);
            $res = Http::timeout(10)->patch($url, [
                'fields' => $this->encodeFields($data),
            ]);
            if (! $res->successful()) {
                $errors[] = "PATCH {$collection}/{$safeId} gagal: HTTP {$res->status()}";
                return false;
            }
            return true;
        } catch (\Throwable $e) {
            $errors[] = "PATCH {$collection}/{$docId} error: " . $e->getMessage();
            return false;
        }
    }

    protected function encodeFields(array $data): array
    {
        $fields = [];
        foreach ($data as $k => $v) {
            $fields[(string) $k] = $this->encodeValue($v);
        }
        return $fields;
    }

    protected function encodeValue(mixed $v): array
    {
        if (is_bool($v)) {
            return ['booleanValue' => $v];
        }
        if (is_int($v)) {
            return ['integerValue' => (string) $v];
        }
        if (is_float($v)) {
            return ['doubleValue' => $v];
        }
        if (is_null($v)) {
            return ['nullValue' => null];
        }
        if (is_array($v)) {
            if (array_is_list($v)) {
                return ['arrayValue' => ['values' => array_map(fn ($x) => $this->encodeValue($x), $v)]];
            }
            return ['mapValue' => ['fields' => $this->encodeFields($v)]];
        }
        return ['stringValue' => (string) $v];
    }

    protected function decodeFields(array $fields): array
    {
        $out = [];
        foreach ($fields as $k => $typed) {
            $out[$k] = $this->decodeValue($typed);
        }
        return $out;
    }

    protected function decodeValue(array $typed): mixed
    {
        if (array_key_exists('stringValue', $typed)) return $typed['stringValue'];
        if (array_key_exists('integerValue', $typed)) return (int) $typed['integerValue'];
        if (array_key_exists('doubleValue', $typed)) return (float) $typed['doubleValue'];
        if (array_key_exists('booleanValue', $typed)) return (bool) $typed['booleanValue'];
        if (array_key_exists('timestampValue', $typed)) return $typed['timestampValue'];
        if (array_key_exists('nullValue', $typed)) return null;
        if (isset($typed['arrayValue']['values']) && is_array($typed['arrayValue']['values'])) {
            return array_map(fn ($x) => $this->decodeValue($x), $typed['arrayValue']['values']);
        }
        if (isset($typed['mapValue']['fields']) && is_array($typed['mapValue']['fields'])) {
            return $this->decodeFields($typed['mapValue']['fields']);
        }
        return null;
    }
}
