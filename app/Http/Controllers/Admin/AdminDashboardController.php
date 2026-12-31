<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\AppNotification;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Models\Withdrawal;
use App\Services\FcmService;
use App\Services\FirestoreSyncService;
use App\Services\IrisPayoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function __construct(
        protected FcmService $fcm,
        protected IrisPayoutService $iris,
        protected FirestoreSyncService $firestoreSync
    ) {
    }

    protected function isSuperAdmin(): bool
    {
        return Auth::check() && Auth::user()->role === 'admin';
    }

    protected function managedStoreIds(): Collection
    {
        if ($this->isSuperAdmin()) {
            return Store::pluck('id');
        }
        return Store::where('owner_id', Auth::id())->pluck('id');
    }

    protected function authorizeStore(int $storeId): void
    {
        if (! $this->isSuperAdmin() && ! $this->managedStoreIds()->contains($storeId)) {
            abort(403, 'Akses ditolak: Anda hanya dapat mengelola toko milik Anda sendiri.');
        }
    }

    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return in_array(Auth::user()->role, ['admin', 'seller'], true)
                ? redirect()->route('admin.dashboard')
                : redirect()->route('web.account')->withErrors(['access' => 'Akun pelanggan tidak dapat mengakses Panel Admin.']);
        }
        return view('admin.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $user = Auth::user();
            if (! in_array($user->role, ['admin', 'seller'], true)) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return back()->withErrors([
                    'email' => 'Akses ditolak! Akun Pelanggan tidak boleh masuk ke Panel Toko Penjual. Silakan login di halaman pelanggan (/login).',
                ])->onlyInput('email');
            }

            $request->session()->regenerate();
            return redirect()->intended(route('admin.dashboard'));
        }

        return back()->withErrors([
            'email' => 'Email atau password tidak sesuai. Contoh akun toko: freshfruit@grozi.app / password',
        ])->onlyInput('email');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('admin.login');
    }

    protected function primarySellerStore(): Store
    {
        $store = Store::where('owner_id', Auth::id())->first();
        if (! $store) {
            abort(403, 'Akun penjual ini belum terhubung ke toko mana pun. Hubungi Super Admin.');
        }
        return $store;
    }

    public function dashboard(): View
    {
        $isAdmin = $this->isSuperAdmin();

        if ($isAdmin) {
            $orderQuery = Order::query();
            $stats = [
                'users' => User::count(),
                'customers' => User::where('role', 'customer')->count(),
                'sellers' => User::where('role', 'seller')->count(),
                'stores' => Store::count(),
                'products' => Product::count(),
                'categories' => Category::count(),
                'orders' => (clone $orderQuery)->count(),
                'revenue' => (int) (clone $orderQuery)->where('payment_status', 'paid')->sum('total_price'),
                'pending_orders' => (clone $orderQuery)->whereIn('status', ['Menunggu Konfirmasi', 'Diproses'])->count(),
                'pending_payouts_count' => Withdrawal::whereIn('status', ['pending', 'approved'])->count(),
                'pending_payouts_amount' => (int) Withdrawal::whereIn('status', ['pending', 'approved'])->sum('amount'),
                'paid_payouts_amount' => (int) Withdrawal::where('status', 'paid')->sum('amount'),
                'notifications' => AppNotification::count(),
                'db_driver' => strtoupper(DB::connection()->getDriverName()),
            ];

            $topStores = Store::with(['owner'])->withCount('products')->orderByDesc('products_count')->limit(8)->get();
            $recentPayouts = Withdrawal::with('store')->latest()->limit(6)->get();
            $recentOrders = Order::with(['store', 'items'])->latest()->limit(8)->get();
            $statusBreakdown = Order::select('status', DB::raw('count(*) as total'))
                ->groupBy('status')
                ->pluck('total', 'status');
            $wallet = null;
            $activeStore = null;

            return view('admin.dashboard', compact(
                'stats',
                'recentOrders',
                'statusBreakdown',
                'topStores',
                'recentPayouts',
                'wallet',
                'activeStore'
            ));
        }

        // Dashboard KHUSUS PENJUAL PER TOKO (hanya melihat penjualan & saldo tokonya sendiri!)
        $storeIds = $this->managedStoreIds();
        $activeStore = Store::whereIn('id', $storeIds)->first();
        $orderQuery = Order::whereIn('store_id', $storeIds);
        $productQuery = Product::whereIn('store_id', $storeIds);
        $storeQuery = Store::whereIn('id', $storeIds);

        $wallet = [
            'total_sales' => 0,
            'completed_sales' => 0,
            'in_progress_sales' => 0,
            'total_shipping' => 0,
            'pending_payment_sales' => 0,
            'withdrawn_paid' => 0,
            'withdrawn_reserved' => 0,
            'available_balance' => 0,
        ];
        if ($activeStore) {
            foreach (Store::whereIn('id', $storeIds)->get() as $st) {
                $w = $st->walletSummary();
                foreach ($w as $k => $v) {
                    $wallet[$k] += $v;
                }
            }
        }

        $stats = [
            'users' => 0,
            'stores' => (clone $storeQuery)->count(),
            'products' => (clone $productQuery)->count(),
            'orders' => (clone $orderQuery)->count(),
            'revenue' => $wallet['total_sales'],
            'available_balance' => $wallet['available_balance'],
            'withdrawn_total' => $wallet['withdrawn_paid'] + $wallet['withdrawn_reserved'],
            'pending_orders' => (clone $orderQuery)->where('status', 'Menunggu Konfirmasi')->count(),
            'notifications' => AppNotification::where('user_id', Auth::id())->count(),
            'db_driver' => strtoupper(DB::connection()->getDriverName()),
        ];

        $recentOrders = (clone $orderQuery)->with(['store', 'items'])->latest()->limit(6)->get();
        $statusBreakdown = (clone $orderQuery)->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $topStores = (clone $storeQuery)->withCount('products')->orderByDesc('products_count')->limit(8)->get();
        $recentPayouts = Withdrawal::with('store')->whereIn('store_id', $storeIds)->latest()->limit(5)->get();

        return view('admin.dashboard', compact(
            'stats',
            'recentOrders',
            'statusBreakdown',
            'topStores',
            'recentPayouts',
            'wallet',
            'activeStore'
        ));
    }

    public function users(): View
    {
        $users = User::withCount(['orders', 'addresses', 'carts'])->latest()->get();
        return view('admin.users', compact('users'));
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|max:30',
            'password' => 'required|string|min:6',
            'role' => 'required|in:customer,seller,admin',
            'auth_provider' => 'nullable|in:email,google',
        ]);

        User::create([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            'auth_provider' => $data['auth_provider'] ?? 'email',
        ]);

        return back()->with('success', 'Pengguna baru berhasil ditambahkan!');
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'phone' => 'nullable|string|max:30',
            'role' => 'required|in:customer,seller,admin',
        ]);

        $user->update($data);
        return back()->with('success', 'Data pengguna berhasil diperbarui!');
    }

    public function deleteUser(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return back()->withErrors(['user' => 'Tidak bisa menghapus akun admin yang sedang login.']);
        }
        $user->delete();
        return back()->with('success', 'Pengguna berhasil dihapus.');
    }

    public function categories(): View
    {
        $categories = Category::withCount('products')->latest()->get();
        return view('admin.categories', compact('categories'));
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'description' => 'nullable|string',
            'icon' => 'nullable|string|max:80',
        ]);

        $slug = Str::slug($data['name']);
        if (Category::where('slug', $slug)->exists()) {
            $slug .= '-' . Str::lower(Str::random(3));
        }

        Category::create([
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'icon' => $data['icon'] ?: 'fas fa-tags',
            'is_active' => true,
        ]);

        return back()->with('success', 'Kategori baru berhasil ditambahkan!');
    }

    public function updateCategory(Request $request, Category $category): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'description' => 'nullable|string',
            'icon' => 'nullable|string|max:80',
            'is_active' => 'nullable|boolean',
        ]);

        $category->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'icon' => $data['icon'] ?: $category->icon,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Kategori berhasil diperbarui!');
    }

    public function deleteCategory(Category $category): RedirectResponse
    {
        $category->delete();
        return back()->with('success', 'Kategori berhasil dihapus.');
    }

    public function stores(): View
    {
        $query = Store::with(['owner'])->withCount(['products', 'orders'])->latest();
        if (! $this->isSuperAdmin()) {
            $query->where('owner_id', Auth::id());
        }
        $stores = $query->get();
        $sellers = User::whereIn('role', ['seller', 'admin'])->get();
        return view('admin.stores', compact('stores', 'sellers'));
    }

    public function storeStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'category' => 'required|string|max:100',
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:30',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'owner_id' => 'nullable|exists:users,id',
        ]);

        $data['slug'] = Str::slug($data['name']) . '-' . Str::lower(Str::random(3));
        $data['city'] = $data['city'] ?? 'Yogyakarta';

        Store::create($data);
        return back()->with('success', 'Toko baru berhasil ditambahkan ke database!');
    }

    public function updateStore(Request $request, Store $store): RedirectResponse
    {
        $this->authorizeStore($store->id);

        $data = $request->validate([
            'name' => 'required|string|max:150',
            'category' => 'required|string|max:100',
            'address' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:30',
            'bank_name' => 'nullable|string|max:60',
            'bank_account_number' => 'nullable|string|max:60',
            'bank_account_holder' => 'nullable|string|max:120',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
        ]);
        $store->update($data);
        return back()->with('success', 'Toko berhasil diperbarui!');
    }

    public function deleteStore(Store $store): RedirectResponse
    {
        $store->delete();
        return back()->with('success', 'Toko berhasil dihapus.');
    }

    public function products(): View
    {
        $storeIds = $this->managedStoreIds();
        $productQuery = Product::with(['store', 'categoryRef'])->latest();
        $storeQuery = Store::orderBy('name');

        if (! $this->isSuperAdmin()) {
            $productQuery->whereIn('store_id', $storeIds);
            $storeQuery->whereIn('id', $storeIds);
        }

        $products = $productQuery->get();
        $stores = $storeQuery->get();
        $categories = Category::orderBy('name')->get();
        return view('admin.products', compact('products', 'stores', 'categories'));
    }

    public function storeProduct(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'store_id' => 'required|exists:stores,id',
            'category_id' => 'nullable|exists:categories,id',
            'name' => 'required|string|max:150',
            'sku' => 'nullable|string|max:50|unique:products,sku',
            'category' => 'nullable|string|max:100',
            'unit' => 'required|string|max:40',
            'price' => 'required|integer|min:0',
            'weight_gram' => 'nullable|integer|min:50',
            'stock' => 'required|integer|min:0',
            'description' => 'nullable|string',
        ]);

        $this->authorizeStore((int) $data['store_id']);

        if (! empty($data['category_id'])) {
            $cat = Category::find($data['category_id']);
            $data['category'] = $cat?->name ?? ($data['category'] ?? 'Umum');
        } else {
            $data['category'] = $data['category'] ?: 'Umum';
        }

        $data['sku'] = $data['sku'] ?: ('PRD-' . strtoupper(Str::random(5)));
        $data['weight_gram'] = $data['weight_gram'] ?: 500;

        Product::create($data);
        return back()->with('success', 'Produk berhasil disimpan ke database!');
    }

    public function updateProduct(Request $request, Product $product): RedirectResponse
    {
        $this->authorizeStore($product->store_id);

        $data = $request->validate([
            'category_id' => 'nullable|exists:categories,id',
            'name' => 'required|string|max:150',
            'price' => 'required|integer|min:0',
            'stock' => 'required|integer|min:0',
            'unit' => 'required|string|max:40',
        ]);

        if (! empty($data['category_id'])) {
            $cat = Category::find($data['category_id']);
            $data['category'] = $cat?->name ?? $product->category;
        }

        $product->update($data);
        return back()->with('success', 'Produk berhasil diperbarui!');
    }

    public function deleteProduct(Product $product): RedirectResponse
    {
        $this->authorizeStore($product->store_id);
        $product->delete();
        return back()->with('success', 'Produk berhasil dihapus.');
    }

    public function carts(): View
    {
        // Auto-tarik keranjang dari Firestore agar item dari HP langsung muncul di Web Admin
        if (! cache()->has('grozi_fs_carts_imported')) {
            cache()->put('grozi_fs_carts_imported', true, now()->addSeconds(8));
            try {
                $this->firestoreSync->importCartsFromFirestore();
            } catch (\Throwable) {}
        }

        $carts = Cart::with(['user', 'product.store'])->latest()->get();
        return view('admin.carts', compact('carts'));
    }

    public function updateCart(Request $request, Cart $cart): RedirectResponse
    {
        $data = $request->validate(['qty' => 'required|integer|min:1']);
        $cart->update($data);
        return back()->with('success', 'Qty keranjang diperbarui.');
    }

    public function deleteCart(Cart $cart): RedirectResponse
    {
        $cart->delete();
        return back()->with('success', 'Item keranjang dihapus.');
    }

    public function orders(Request $request): View
    {
        // Auto-tarik pesanan baru dari Firebase Firestore jika ada (maks 1x per 15 detik agar tetap cepat)
        if (! cache()->has('grozi_fs_auto_imported')) {
            cache()->put('grozi_fs_auto_imported', true, now()->addSeconds(15));
            try {
                $this->firestoreSync->importFromFirestore();
            } catch (\Throwable) {}
        }

        $isAdmin = $this->isSuperAdmin();
        $filter = trim((string) $request->query('filter', 'Semua'));

        if ($isAdmin) {
            $baseQuery = Order::with(['items', 'store', 'payment'])->latest();
            $store = null;
            $wallet = null;
        } else {
            $storeIds = $this->managedStoreIds();
            $store = $this->primarySellerStore();
            $baseQuery = Order::with(['items', 'store', 'payment'])
                ->whereIn('store_id', $storeIds)
                ->latest();
            $wallet = $store->walletSummary();
        }

        $allOrders = $baseQuery->get();
        $tabCounts = [
            'Semua' => $allOrders->count(),
            'Belum Bayar' => $allOrders->filter(fn ($o) => $o->payment_status === 'pending' && $o->status !== 'Ditolak')->count(),
            'Diproses' => $allOrders->filter(fn ($o) => in_array($o->status, ['Menunggu Konfirmasi', 'Diproses'], true))->count(),
            'Dikirim' => $allOrders->where('status', 'Dikirim')->count(),
            'Selesai' => $allOrders->where('status', 'Selesai')->count(),
            'Ditolak' => $allOrders->where('status', 'Ditolak')->count(),
        ];

        $orders = match ($filter) {
            'Belum Bayar' => $allOrders->filter(fn ($o) => $o->payment_status === 'pending' && $o->status !== 'Ditolak')->values(),
            'Diproses' => $allOrders->filter(fn ($o) => in_array($o->status, ['Menunggu Konfirmasi', 'Diproses'], true))->values(),
            'Dikirim' => $allOrders->where('status', 'Dikirim')->values(),
            'Selesai' => $allOrders->where('status', 'Selesai')->values(),
            'Ditolak' => $allOrders->where('status', 'Ditolak')->values(),
            default => $allOrders,
        };

        return view('admin.orders', compact('orders', 'store', 'wallet', 'filter', 'tabCounts', 'isAdmin'));
    }

    public function withdrawals(): View
    {
        $store = $this->primarySellerStore();
        $wallet = $store->walletSummary();
        $withdrawals = $store->withdrawals()->with('processor')->latest()->get();
        $isLiveIris = $this->iris->hasLiveKeys();

        return view('admin.withdrawals', compact('store', 'wallet', 'withdrawals', 'isLiveIris'));
    }

    public function validateSellerBank(Request $request): \Illuminate\Http\JsonResponse
    {
        $data = $request->validate([
            'bank_name' => 'required|string|max:60',
            'account_number' => 'required|string|max:60',
            'account_holder' => 'nullable|string|max:120',
        ]);

        return response()->json(
            $this->iris->validateBankAccount($data['bank_name'], $data['account_number'], (string) ($data['account_holder'] ?? ''))
        );
    }

    public function updateStoreBank(Request $request): RedirectResponse
    {
        $store = $this->primarySellerStore();

        $data = $request->validate([
            'bank_name' => 'required|string|max:60',
            'bank_account_number' => 'required|string|max:60',
            'bank_account_holder' => 'required|string|max:120',
        ]);

        $store->update($data);

        return back()->with('success', 'Rekening bank / e-wallet toko berhasil disimpan!');
    }

    public function requestWithdrawal(Request $request): RedirectResponse
    {
        $store = $this->primarySellerStore();

        $data = $request->validate([
            'amount' => 'required|integer|min:10000',
            'bank_name' => 'nullable|string|max:60',
            'account_number' => 'nullable|string|max:60',
            'account_holder' => 'nullable|string|max:120',
            'seller_note' => 'nullable|string|max:255',
        ], [
            'amount.min' => 'Minimal penarikan dana adalah Rp 10.000.',
        ]);

        $bankName = trim((string) ($data['bank_name'] ?: $store->bank_name));
        $accountNumber = trim((string) ($data['account_number'] ?: $store->bank_account_number));
        $accountHolder = trim((string) ($data['account_holder'] ?: $store->bank_account_holder));

        if ($bankName === '' || $accountNumber === '' || $accountHolder === '') {
            return back()->withErrors([
                'bank' => 'Lengkapi dan simpan rekening tujuan (Bank/E-Wallet, No. Rekening, Atas Nama) terlebih dahulu.',
            ]);
        }

        try {
            $withdrawal = DB::transaction(function () use ($store, $data, $bankName, $accountNumber, $accountHolder) {
                $lockedStore = Store::whereKey($store->id)->lockForUpdate()->firstOrFail();
                $wallet = $lockedStore->walletSummary();

                if ($data['amount'] > $wallet['available_balance']) {
                    throw new \RuntimeException(
                        'Saldo siap tarik tidak mencukupi. Saldo tersedia: Rp ' . number_format($wallet['available_balance'], 0, ',', '.')
                    );
                }

                // Auto-simpan rekening terbaru ke profil toko agar tidak perlu ketik ulang
                $lockedStore->update([
                    'bank_name' => $bankName,
                    'bank_account_number' => $accountNumber,
                    'bank_account_holder' => $accountHolder,
                ]);

                return Withdrawal::create([
                    'withdrawal_code' => 'WD-' . now()->format('md') . strtoupper(Str::random(4)),
                    'store_id' => $lockedStore->id,
                    'user_id' => Auth::id(),
                    'amount' => (int) $data['amount'],
                    'bank_name' => $bankName,
                    'account_number' => $accountNumber,
                    'account_holder' => $accountHolder,
                    'status' => 'pending',
                    'seller_note' => $data['seller_note'] ?? null,
                ]);
            });
        } catch (\RuntimeException $e) {
            return back()->withErrors(['amount' => $e->getMessage()])->withInput();
        }

        $withdrawal = $this->iris->createPayout($withdrawal);

        try {
            $this->firestoreSync->syncWithdrawalToFirestore($withdrawal);
        } catch (\Throwable) {}

        $admins = User::where('role', 'admin')->get();
        foreach ($admins as $admin) {
            $this->fcm->sendToUser(
                $admin,
                "Permintaan Tarik Dana #{$withdrawal->withdrawal_code}",
                "{$store->name} mengajukan penarikan Rp " . number_format($withdrawal->amount, 0, ',', '.') . " ke {$bankName} ({$accountNumber}).",
                'withdrawal',
                ['withdrawal_id' => (string) $withdrawal->id, 'store_id' => (string) $store->id],
                'admin'
            );
        }

        return redirect()->route('admin.withdrawals')->with(
            'success',
            "Pengajuan tarik dana #{$withdrawal->withdrawal_code} sebesar Rp " . number_format($withdrawal->amount, 0, ',', '.') . ' berhasil dikirim! Menunggu konfirmasi & transfer dari Admin.'
        );
    }

    public function payoutSimulator(string $withdrawalCode): View
    {
        $withdrawal = Withdrawal::with(['store.owner', 'user'])
            ->where('withdrawal_code', $withdrawalCode)
            ->firstOrFail();

        if ($this->iris->hasLiveKeys() && $withdrawal->gateway === 'iris_sandbox') {
            $withdrawal = $this->iris->syncStatus($withdrawal);
        }

        $isLiveIris = $this->iris->hasLiveKeys();

        return view('admin.payout_simulator', compact('withdrawal', 'isLiveIris'));
    }

    public function executePayoutSimulator(Request $request, string $withdrawalCode): RedirectResponse
    {
        $withdrawal = Withdrawal::with(['store.owner', 'user'])
            ->where('withdrawal_code', $withdrawalCode)
            ->firstOrFail();

        $action = (string) $request->input('action', 'sync');

        if ($action === 'sync') {
            $withdrawal = $this->iris->syncStatus($withdrawal);
            return back()->with('success', 'Status live dari Midtrans Iris Sandbox berhasil diperbarui: ' . $withdrawal->status_label);
        }

        if ($this->iris->hasLiveKeys() && $withdrawal->gateway === 'iris_sandbox') {
            return back()->withErrors(['gateway' => 'Mode Midtrans Iris Sandbox aktif — status hanya diperbarui dari API Midtrans Iris asli.']);
        }

        if ($action === 'complete') {
            $ref = $withdrawal->gateway_reference ?: ('IRIS-SIM-' . strtoupper(Str::random(10)));
            $withdrawal->update([
                'status' => 'paid',
                'gateway_status' => 'completed',
                'transfer_reference' => $ref,
                'admin_note' => 'Ditransfer via Payout Gateway Sandbox',
                'processed_at' => now(),
            ]);
            $msg = "Transfer #{$withdrawal->withdrawal_code} BERHASIL (Ref: {$ref}). Saldo toko telah diperbarui!";
            $notifBody = "Dana Rp " . number_format($withdrawal->amount, 0, ',', '.') . " telah DITRANSFER ke {$withdrawal->bank_name} ({$withdrawal->account_number}). Ref: {$ref}";
        } else {
            $withdrawal->update([
                'status' => 'rejected',
                'gateway_status' => 'failed',
                'admin_note' => 'Simulasi transfer gagal — saldo dikembalikan ke toko.',
                'processed_at' => now(),
            ]);
            $msg = "Transfer #{$withdrawal->withdrawal_code} digagalkan. Saldo toko otomatis dikembalikan!";
            $notifBody = "Penarikan Rp " . number_format($withdrawal->amount, 0, ',', '.') . " gagal diproses — saldo otomatis dikembalikan.";
        }

        try {
            $this->firestoreSync->syncWithdrawalToFirestore($withdrawal->fresh('store'));
        } catch (\Throwable) {}

        $seller = $withdrawal->user ?? $withdrawal->store?->owner;
        if ($seller) {
            $this->fcm->sendToUser(
                $seller,
                "Update Tarik Dana #{$withdrawal->withdrawal_code}",
                $notifBody,
                'withdrawal',
                ['withdrawal_id' => (string) $withdrawal->id, 'status' => $withdrawal->status],
                'seller'
            );
        }

        return back()->with('success', $msg);
    }

    public function payouts(): View
    {
        $withdrawals = Withdrawal::with(['store.owner', 'user', 'processor'])->latest()->get();
        $summary = [
            'pending_count' => $withdrawals->whereIn('status', ['pending', 'approved'])->count(),
            'pending_amount' => (int) $withdrawals->whereIn('status', ['pending', 'approved'])->sum('amount'),
            'paid_count' => $withdrawals->where('status', 'paid')->count(),
            'paid_amount' => (int) $withdrawals->where('status', 'paid')->sum('amount'),
            'rejected_count' => $withdrawals->where('status', 'rejected')->count(),
        ];

        return view('admin.payouts', compact('withdrawals', 'summary'));
    }

    public function updatePayoutStatus(Request $request, Withdrawal $withdrawal): RedirectResponse
    {
        $data = $request->validate([
            'status' => 'required|in:pending,approved,paid,rejected',
            'transfer_reference' => 'nullable|string|max:120',
            'admin_note' => 'nullable|string|max:255',
        ]);

        $withdrawal->update([
            'status' => $data['status'],
            'transfer_reference' => $data['transfer_reference'] ?: $withdrawal->transfer_reference,
            'admin_note' => $data['admin_note'] ?? $withdrawal->admin_note,
            'processed_by' => Auth::id(),
            'processed_at' => in_array($data['status'], ['paid', 'rejected'], true) ? now() : $withdrawal->processed_at,
        ]);

        try {
            $this->firestoreSync->syncWithdrawalToFirestore($withdrawal->fresh('store'));
        } catch (\Throwable) {}

        $seller = $withdrawal->user ?? $withdrawal->store?->owner;
        if ($seller) {
            $statusMsg = match ($data['status']) {
                'paid' => 'telah DITRANSFER' . ($withdrawal->transfer_reference ? " (Ref: {$withdrawal->transfer_reference})" : ''),
                'approved' => 'telah DISETUJUI dan sedang antre transfer',
                'rejected' => 'DITOLAK — saldo otomatis dikembalikan ke toko Anda',
                default => 'sedang menunggu verifikasi',
            };
            $this->fcm->sendToUser(
                $seller,
                "Update Tarik Dana #{$withdrawal->withdrawal_code}",
                "Penarikan Rp " . number_format($withdrawal->amount, 0, ',', '.') . " {$statusMsg}.",
                'withdrawal',
                ['withdrawal_id' => (string) $withdrawal->id, 'status' => $data['status']],
                'seller'
            );
        }

        return back()->with('success', "Status penarikan #{$withdrawal->withdrawal_code} diperbarui menjadi {$withdrawal->status_label}.");
    }

    public function deleteOrder(Order $order): RedirectResponse
    {
        $order->delete();
        return back()->with('success', 'Pesanan berhasil dihapus.');
    }

    public function updateOrderStatus(Request $request, Order $order): RedirectResponse
    {
        if (! $this->isSuperAdmin() && $order->store_id) {
            $this->authorizeStore($order->store_id);
        }

        $data = $request->validate([
            'status' => 'required|string|in:Menunggu Konfirmasi,Diproses,Dikirim,Selesai,Ditolak',
            'tracking_number' => 'nullable|string|max:100',
        ]);

        $order->update([
            'status' => $data['status'],
            'tracking_number' => $data['tracking_number'] ?: $order->tracking_number,
        ]);

        try {
            $this->firestoreSync->syncOrderToFirestore($order->fresh(['items', 'store', 'user']));
        } catch (\Throwable) {}

        $customer = $order->user ?? ($order->customer_email ? User::where('email', $order->customer_email)->first() : null);
        $this->fcm->sendToUser(
            $customer,
            "Update Pesanan #{$order->order_code}",
            "Status pesanan Anda diperbarui menjadi: {$order->status}" . ($order->tracking_number ? " • Resi: {$order->tracking_number}" : ''),
            'order_status',
            ['order_id' => (string) $order->id, 'status' => $order->status],
            'customer'
        );

        return back()->with('success', "Status #{$order->order_code} diubah ke {$order->status} & notifikasi push dicatat/dikirim.");
    }

    public function payments(): View
    {
        $payments = Payment::with('order')->latest()->get();
        return view('admin.payments', compact('payments'));
    }

    public function addresses(): View
    {
        $addresses = Address::with('user')->latest()->get();
        $stores = Store::all();
        $activeOrders = Order::with('store')
            ->where(function ($q) {
                $q->whereNotNull('shipping_latitude')
                    ->orWhereNotNull('courier_latitude');
            })
            ->latest()
            ->limit(25)
            ->get();
        $googleMapsApiKey = (string) config('grozi.google_maps.api_key', '');
        return view('admin.addresses', compact('addresses', 'stores', 'activeOrders', 'googleMapsApiKey'));
    }

    public function firebaseSync(): View
    {
        $status = $this->firestoreSync->status();
        return view('admin.firebase_sync', compact('status'));
    }

    public function firebaseExport(): RedirectResponse
    {
        $res = $this->firestoreSync->syncAllToFirestore();
        $msg = "Konversi MySQL → Firebase Firestore selesai! Toko: {$res['stores']}, Kategori: {$res['categories']}, Produk: {$res['products']}, User: {$res['users']}, Order: {$res['orders']}, Payout: {$res['payouts']}.";
        if (! empty($res['errors'])) {
            $msg .= ' (Catatan: ' . count($res['errors']) . ' error: ' . $res['errors'][0] . ')';
        }
        return back()->with('success', $msg);
    }

    public function firebaseImport(): RedirectResponse
    {
        $res = $this->firestoreSync->importFromFirestore();
        $msg = "Konversi Firebase Firestore → MySQL selesai! User baru: {$res['users_imported']} (update: {$res['users_updated']}), Order baru: {$res['orders_imported']} (sudah ada: {$res['orders_skipped']}).";
        if (! empty($res['errors'])) {
            $msg .= ' (Catatan: ' . count($res['errors']) . ' error: ' . $res['errors'][0] . ')';
        }
        return back()->with('success', $msg);
    }

    public function notifications(): View
    {
        $notifications = AppNotification::with('user')->latest()->limit(50)->get();
        $users = User::orderBy('name')->get();
        return view('admin.notifications', compact('notifications', 'users'));
    }

    public function sendNotification(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => 'nullable|exists:users,id',
            'target_role' => 'required|in:customer,seller,admin,all',
            'title' => 'required|string|max:180',
            'body' => 'required|string',
            'type' => 'nullable|string|max:50',
        ]);

        $user = ! empty($data['user_id']) ? User::find($data['user_id']) : null;
        $notif = $this->fcm->sendToUser(
            $user,
            $data['title'],
            $data['body'],
            $data['type'] ?? 'promo',
            ['source' => 'admin_dashboard'],
            $data['target_role']
        );

        return back()->with(
            'success',
            $notif->fcm_sent
                ? 'Push notification FCM berhasil terkirim!'
                : 'Notifikasi tersimpan di database. ' . $notif->fcm_response
        );
    }

    public function paymentSimulator(string $gatewayOrderId): View
    {
        $payment = Payment::with('order.items')->where('gateway_order_id', $gatewayOrderId)->firstOrFail();
        return view('admin.payment_simulator', compact('payment'));
    }

    public function simulatePay(string $gatewayOrderId): RedirectResponse
    {
        $payment = Payment::with('order.user')->where('gateway_order_id', $gatewayOrderId)->firstOrFail();
        $payment->update([
            'transaction_id' => 'SIM-' . strtoupper(Str::random(10)),
            'payment_type' => 'qris_simulator',
            'transaction_status' => 'settlement',
            'paid_at' => now(),
        ]);

        if ($payment->order) {
            $payment->order->update([
                'payment_status' => 'paid',
                'status' => 'Diproses',
            ]);
            try {
                $this->firestoreSync->syncOrderToFirestore($payment->order->fresh(['items', 'store', 'user']));
            } catch (\Throwable) {}
            $this->fcm->sendToUser(
                $payment->order->user,
                "Pembayaran Lunas #{$payment->order->order_code}",
                'Pembayaran via Simulator Midtrans berhasil diverifikasi!',
                'payment',
                [
                    'order_id' => (string) $payment->order->id,
                    'order_code' => $payment->order->order_code,
                    'target_email' => strtolower((string) ($payment->order->customer_email ?? '')),
                ],
                'customer'
            );
            $seller = $payment->order->store?->owner ?? User::where('role', 'seller')->first();
            $this->fcm->sendToUser(
                $seller,
                "Pesanan Dibayar #{$payment->order->order_code}",
                "Pembayaran dari {$payment->order->customer_name} sudah lunas! Silakan proses pesanan.",
                'payment',
                ['order_id' => (string) $payment->order->id, 'order_code' => $payment->order->order_code],
                'seller'
            );
            return redirect()->route('payment.finish', [
                'order_code' => $payment->order->order_code,
                'status' => 'settlement',
            ]);
        }

        return back()->with('success', 'Pembayaran berhasil disimulasikan (SETTLEMENT / PAID)!');
    }
}
