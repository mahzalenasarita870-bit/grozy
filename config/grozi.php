<?php

return [
    'firebase' => [
        'project_id' => env('FIREBASE_PROJECT_ID', 'grocery-app-4b943'),
        'api_key' => env('FIREBASE_API_KEY', 'AIzaSyBcx_NTJAqT7rylzUUXKreqRkVjvaJyges'),
        'auth_domain' => env('FIREBASE_AUTH_DOMAIN', 'grocery-app-4b943.firebaseapp.com'),
        'storage_bucket' => env('FIREBASE_STORAGE_BUCKET', 'grocery-app-4b943.firebasestorage.app'),
        'messaging_sender_id' => env('FIREBASE_MESSAGING_SENDER_ID', '534920097726'),
        'app_id' => env('FIREBASE_APP_ID', '1:534920097726:android:e649d7cd09f308225193ef'),
        'credentials_path' => env('FIREBASE_CREDENTIALS', storage_path('app/firebase/service-account.json')),
    ],

    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY', ''),
        'client_key' => env('MIDTRANS_CLIENT_KEY', ''),
        'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),
        'snap_url' => env('MIDTRANS_IS_PRODUCTION', false)
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions',
        'iris_creator_key' => env('MIDTRANS_IRIS_CREATOR_KEY', ''),
        'iris_approver_key' => env('MIDTRANS_IRIS_APPROVER_KEY', ''),
        'iris_base_url' => env('MIDTRANS_IS_PRODUCTION', false)
            ? 'https://app.midtrans.com/iris/api/v1'
            : 'https://app.sandbox.midtrans.com/iris/api/v1',
    ],

    'shipping' => [
        'api_key' => env('RAJAONGKIR_API_KEY', ''),
        'base_url' => env('RAJAONGKIR_BASE_URL', 'https://rajaongkir.komerce.id/api/v1'),
        'origin_city_id' => env('STORE_ORIGIN_CITY_ID', '501'),
    ],

    'google_maps' => [
        'api_key' => env('GOOGLE_MAPS_API_KEY', ''),
    ],
];
