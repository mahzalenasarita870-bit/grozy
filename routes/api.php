<?php

use App\Http\Controllers\Api\AddressController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\FirebaseSyncController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\SellerWalletController;
use App\Http\Controllers\Api\ShippingController;
use App\Http\Controllers\Api\StoreProductController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', function () {
        $dbDriver = DB::connection()->getDriverName();
        return response()->json([
            'status' => 'ok',
            'app' => 'Grozi Unified Backend (Laravel ' . app()->version() . ')',
            'firebase_project' => config('grozi.firebase.project_id'),
            'database' => $dbDriver,
            'timestamp' => now()->toIso8601String(),
        ]);
    });

    // 1. Auth & Firebase Sync (Email & Google)
    Route::prefix('auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);
        Route::post('/sync-firebase', [AuthController::class, 'syncFirebase']);

        Route::middleware('auth:sanctum')->group(function () {
            Route::get('/me', [AuthController::class, 'me']);
            Route::post('/fcm-token', [AuthController::class, 'updateFcmToken']);
            Route::post('/logout', [AuthController::class, 'logout']);
        });
    });

    // 2. Categories (CRUD)
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/categories/{category}', [CategoryController::class, 'show']);
    Route::post('/categories', [CategoryController::class, 'store']);
    Route::put('/categories/{category}', [CategoryController::class, 'update']);
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy']);

    // 3. Stores & Products
    Route::get('/stores', [StoreProductController::class, 'stores']);
    Route::get('/products', [StoreProductController::class, 'products']);
    Route::get('/products/{product}', [StoreProductController::class, 'showProduct']);
    Route::post('/products', [StoreProductController::class, 'storeProduct']);
    Route::put('/products/{product}', [StoreProductController::class, 'updateProduct']);
    Route::delete('/products/{product}', [StoreProductController::class, 'destroyProduct']);

    // 4. Carts & Checkout (Authenticated via Sanctum Bearer Token)
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/carts', [CartController::class, 'index']);
        Route::post('/carts', [CartController::class, 'store']);
        Route::put('/carts/{cart}', [CartController::class, 'update']);
        Route::delete('/carts/{cart}', [CartController::class, 'destroy']);
        Route::delete('/carts', [CartController::class, 'clear']);
        Route::post('/orders/checkout', [CartController::class, 'checkout']);

        // 5. Addresses with Google Maps coordinates
        Route::get('/addresses', [AddressController::class, 'index']);
        Route::post('/addresses', [AddressController::class, 'store']);
        Route::put('/addresses/{address}', [AddressController::class, 'update']);
        Route::delete('/addresses/{address}', [AddressController::class, 'destroy']);
    });

    // 6. Ekspedisi / Ongkir (RajaOngkir + Fallback Tariff)
    Route::prefix('shipping')->group(function () {
        Route::get('/cities', [ShippingController::class, 'cities']);
        Route::post('/cost', [ShippingController::class, 'cost']);
        Route::post('/track', [ShippingController::class, 'track']);
    });

    // 7. Orders & Real-Time GPS Tracking
    Route::get('/orders', [OrderController::class, 'index']);
    Route::get('/orders/{order}', [OrderController::class, 'show']);
    Route::post('/orders', [OrderController::class, 'store']);
    Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus']);
    Route::post('/orders/{order}/location', [OrderController::class, 'updateLocation']);
    Route::get('/orders/{order}/tracking', [OrderController::class, 'tracking']);

    // 7b. Konversi & Sinkronisasi MySQL ↔ Firebase Firestore
    Route::prefix('firebase')->group(function () {
        Route::get('/status', [FirebaseSyncController::class, 'status']);
        Route::post('/sync-to-firestore', [FirebaseSyncController::class, 'syncToFirestore']);
        Route::post('/import-from-firestore', [FirebaseSyncController::class, 'importFromFirestore']);
    });

    // 8. Payments (Midtrans Snap + Webhook)
    Route::prefix('payments')->group(function () {
        Route::post('/create-snap', [PaymentController::class, 'createSnap']);
        Route::post('/webhook', [PaymentController::class, 'webhook']);
        Route::get('/{order}/status', [PaymentController::class, 'status']);
    });

    // 9. Seller Wallet & Withdrawals (Saldo & Tarik Dana Per Toko + Iris Payout Gateway)
    Route::prefix('seller')->group(function () {
        Route::get('/wallet', [SellerWalletController::class, 'wallet']);
        Route::put('/bank-account', [SellerWalletController::class, 'updateBankAccount']);
        Route::post('/validate-bank', [SellerWalletController::class, 'validateBank']);
        Route::post('/withdrawals', [SellerWalletController::class, 'requestWithdrawal']);
        Route::get('/withdrawals/{withdrawalCode}/status', [SellerWalletController::class, 'payoutStatus']);
    });

    // 10. Push Notifications (FCM)
    Route::prefix('notifications')->group(function () {
        Route::get('/', [NotificationController::class, 'index']);
        Route::post('/send', [NotificationController::class, 'send']);
        Route::patch('/{notification}/read', [NotificationController::class, 'markRead']);
    });
});
