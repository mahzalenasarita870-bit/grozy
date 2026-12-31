<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Web\CatalogController;
use App\Http\Controllers\Web\HomeController;
use App\Http\Controllers\Web\WebAuthController;
use App\Http\Controllers\Web\WebCartController;
use Illuminate\Support\Facades\Route;

// =========================================================================
// 1. PUBLIC WEB STOREFRONT (Multi-page, Multi-controller, MySQL Database)
// =========================================================================
Route::name('web.')->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::get('/katalog', [CatalogController::class, 'index'])->name('catalog');
    Route::get('/produk/{product}', [CatalogController::class, 'show'])->name('product');
    Route::get('/toko', [CatalogController::class, 'stores'])->name('stores');
    Route::get('/toko/{slug}', [CatalogController::class, 'showStore'])->name('store.show');
    Route::get('/lacak-pesanan', [WebCartController::class, 'trackOrder'])->name('track');

    // Customer Auth (Real Firebase Auth + MySQL Session Sync)
    Route::get('/login', [WebAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [WebAuthController::class, 'login'])->name('login.post');
    Route::get('/register', [WebAuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [WebAuthController::class, 'register'])->name('register.post');
    Route::post('/auth/firebase-session', [WebAuthController::class, 'firebaseSession'])->name('firebase.session');
    Route::post('/auth/firebase-seller-session', [WebAuthController::class, 'firebaseSellerSession'])->name('firebase.seller.session');
    Route::post('/logout', [WebAuthController::class, 'logout'])->name('logout');

    // Protected Customer Routes
    Route::middleware('auth')->group(function () {
        Route::get('/keranjang', [WebCartController::class, 'index'])->name('cart.index');
        Route::post('/keranjang/tambah', [WebCartController::class, 'add'])->name('cart.add');
        Route::put('/keranjang/{cart}', [WebCartController::class, 'update'])->name('cart.update');
        Route::delete('/keranjang/{cart}', [WebCartController::class, 'destroy'])->name('cart.destroy');
        Route::get('/checkout', [WebCartController::class, 'checkout'])->name('checkout');
        Route::post('/checkout', [WebCartController::class, 'processCheckout'])->name('checkout.process');
        Route::get('/pembayaran/{order}', [WebCartController::class, 'paymentPage'])->name('payment');
        Route::get('/akun', [WebAuthController::class, 'account'])->name('account');
    });
});

// =========================================================================
// 2. MIDTRANS SANDBOX PAYMENT & PAYOUT (IRIS) GATEWAY PAGES
// =========================================================================
Route::get('/payment-simulator/{gatewayOrderId}', [AdminDashboardController::class, 'paymentSimulator'])
    ->name('payment.simulator');
Route::post('/payment-simulator/{gatewayOrderId}/pay', [AdminDashboardController::class, 'simulatePay'])
    ->name('payment.simulator.pay');
Route::get('/payment-finish', function (\Illuminate\Http\Request $request) {
    $orderCode = preg_replace('/[^A-Za-z0-9\-_]/', '', (string) $request->query('order_code', $request->query('order_id', '')));
    $txStatus = strtolower((string) $request->query('transaction_status', $request->query('status', 'finish')));
    $isPendingOrError = in_array($txStatus, ['pending', 'error', 'deny', 'cancel', 'expire'], true);
    $deepLink = 'grozi://payment-finish?order_code=' . urlencode($orderCode) . '&status=' . urlencode($txStatus);
    return view('web.pages.payment_finish', compact('orderCode', 'txStatus', 'isPendingOrError', 'deepLink'));
})->name('payment.finish');

Route::middleware(['auth', 'super_admin'])->group(function () {
    Route::get('/payout-simulator/{withdrawalCode}', [AdminDashboardController::class, 'payoutSimulator'])
        ->name('payout.simulator');
    Route::post('/payout-simulator/{withdrawalCode}/execute', [AdminDashboardController::class, 'executePayoutSimulator'])
        ->name('payout.simulator.execute');
});

// Alias praktis agar toko bisa akses lewat /toko-login juga
Route::redirect('/toko-login', '/admin/login')->name('toko.login');

// =========================================================================
// 3. PANEL TOKO PENJUAL (RBAC: Customer Diblokir! Setiap Toko Lihat Datanya Sendiri!)
// =========================================================================
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminDashboardController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminDashboardController::class, 'login'])->name('login.post');
    Route::post('/logout', [AdminDashboardController::class, 'logout'])->name('logout');

    // Area bersama: Super Admin (semua toko) & Seller (hanya toko miliknya!)
    Route::middleware(['auth', 'admin_or_seller'])->group(function () {
        Route::get('/', [AdminDashboardController::class, 'dashboard'])->name('dashboard');

        // Stores (scoped by owner for seller)
        Route::get('/stores', [AdminDashboardController::class, 'stores'])->name('stores');
        Route::put('/stores/{store}', [AdminDashboardController::class, 'updateStore'])->name('stores.update');

        // Products CRUD (scoped by owner's store for seller)
        Route::get('/products', [AdminDashboardController::class, 'products'])->name('products');
        Route::post('/products', [AdminDashboardController::class, 'storeProduct'])->name('products.store');
        Route::put('/products/{product}', [AdminDashboardController::class, 'updateProduct'])->name('products.update');
        Route::delete('/products/{product}', [AdminDashboardController::class, 'deleteProduct'])->name('products.delete');

        // Orders & Order Items: Admin melihat SEMUA pesanan (pelanggan & semua toko), Seller hanya tokonya sendiri!
        Route::get('/orders', [AdminDashboardController::class, 'orders'])->name('orders');
        Route::post('/orders/{order}/status', [AdminDashboardController::class, 'updateOrderStatus'])->name('orders.status');

        // Area KHUSUS PENJUAL PER TOKO (saldo & tarik dana milik toko sendiri)
        Route::middleware('seller_only')->group(function () {
            Route::get('/withdrawals', [AdminDashboardController::class, 'withdrawals'])->name('withdrawals');
            Route::put('/withdrawals/bank', [AdminDashboardController::class, 'updateStoreBank'])->name('withdrawals.bank');
            Route::post('/withdrawals/validate-bank', [AdminDashboardController::class, 'validateSellerBank'])->name('withdrawals.validate');
            Route::post('/withdrawals', [AdminDashboardController::class, 'requestWithdrawal'])->name('withdrawals.store');
        });

        // Area KHUSUS Super Admin (Seller & Customer diblokir 403!)
        Route::middleware('super_admin')->group(function () {
            Route::post('/stores', [AdminDashboardController::class, 'storeStore'])->name('stores.store');
            Route::delete('/stores/{store}', [AdminDashboardController::class, 'deleteStore'])->name('stores.delete');
            Route::delete('/orders/{order}', [AdminDashboardController::class, 'deleteOrder'])->name('orders.delete');

            // Verifikasi & Transfer Permintaan Penarikan Dana Toko
            Route::get('/payouts', [AdminDashboardController::class, 'payouts'])->name('payouts');
            Route::post('/payouts/{withdrawal}/status', [AdminDashboardController::class, 'updatePayoutStatus'])->name('payouts.status');

            // Users CRUD
            Route::get('/users', [AdminDashboardController::class, 'users'])->name('users');
            Route::post('/users', [AdminDashboardController::class, 'storeUser'])->name('users.store');
            Route::put('/users/{user}', [AdminDashboardController::class, 'updateUser'])->name('users.update');
            Route::delete('/users/{user}', [AdminDashboardController::class, 'deleteUser'])->name('users.delete');

            // Categories CRUD
            Route::get('/categories', [AdminDashboardController::class, 'categories'])->name('categories');
            Route::post('/categories', [AdminDashboardController::class, 'storeCategory'])->name('categories.store');
            Route::put('/categories/{category}', [AdminDashboardController::class, 'updateCategory'])->name('categories.update');
            Route::delete('/categories/{category}', [AdminDashboardController::class, 'deleteCategory'])->name('categories.delete');

            // Carts Management
            Route::get('/carts', [AdminDashboardController::class, 'carts'])->name('carts');
            Route::put('/carts/{cart}', [AdminDashboardController::class, 'updateCart'])->name('carts.update');
            Route::delete('/carts/{cart}', [AdminDashboardController::class, 'deleteCart'])->name('carts.delete');

            // Integrations
            Route::get('/payments', [AdminDashboardController::class, 'payments'])->name('payments');
            Route::get('/addresses', [AdminDashboardController::class, 'addresses'])->name('addresses');
            Route::get('/notifications', [AdminDashboardController::class, 'notifications'])->name('notifications');
            Route::post('/notifications/send', [AdminDashboardController::class, 'sendNotification'])->name('notifications.send');

            // Konversi & Sinkronisasi Database MySQL ↔ Firebase Firestore
            Route::get('/firebase-sync', [AdminDashboardController::class, 'firebaseSync'])->name('firebase.sync');
            Route::post('/firebase-sync/export', [AdminDashboardController::class, 'firebaseExport'])->name('firebase.export');
            Route::post('/firebase-sync/import', [AdminDashboardController::class, 'firebaseImport'])->name('firebase.import');
        });
    });
});
