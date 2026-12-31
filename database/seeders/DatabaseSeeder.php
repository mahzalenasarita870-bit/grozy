<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\AppNotification;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@grozi.app'],
            [
                'name' => 'Admin Grozi',
                'phone' => '081200000001',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'auth_provider' => 'email',
            ]
        );

        $customer = User::updateOrCreate(
            ['email' => 'ronald07@gmail.com'],
            [
                'name' => 'Ronald Pelanggan',
                'phone' => '081234567890',
                'password' => Hash::make('password'),
                'role' => 'customer',
                'auth_provider' => 'email',
            ]
        );

        $sellerAccounts = [
            'fresh-fruit' => ['email' => 'freshfruit@grozi.app', 'name' => 'Seller Fresh Fruit', 'phone' => '081234567891'],
            'istana-daging-segar' => ['email' => 'daging@grozi.app', 'name' => 'Seller Istana Daging', 'phone' => '081234567893'],
            'istana-frozen-food' => ['email' => 'frozenfood@grozi.app', 'name' => 'Seller Frozen Food', 'phone' => '081234567892'],
            'zona-minuman' => ['email' => 'minuman@grozi.app', 'name' => 'Seller Zona Minuman', 'phone' => '081234567894'],
            'artisan-bakehouse' => ['email' => 'roti@grozi.app', 'name' => 'Seller Artisan Bakehouse', 'phone' => '081234567895'],
            'lengkap-sembako' => ['email' => 'sembako@grozi.app', 'name' => 'Seller Lengkap Sembako', 'phone' => '081234567896'],
            'toko-bahan-dapur' => ['email' => 'dapur@grozi.app', 'name' => 'Seller Bahan Dapur', 'phone' => '081234567897'],
            'toko-sayur' => ['email' => 'sayur@grozi.app', 'name' => 'Seller Toko Sayur', 'phone' => '081234567898'],
        ];

        $sellers = [];
        foreach ($sellerAccounts as $slug => $acc) {
            $sellers[$slug] = User::updateOrCreate(
                ['email' => $acc['email']],
                [
                    'name' => $acc['name'],
                    'phone' => $acc['phone'],
                    'password' => Hash::make('password'),
                    'role' => 'seller',
                    'auth_provider' => 'email',
                ]
            );
        }
        $sellerFrozen = $sellers['istana-frozen-food'];

        $storesData = [
            ['owner_id' => $sellers['fresh-fruit']->id, 'name' => 'Fresh Fruit', 'slug' => 'fresh-fruit', 'category' => 'Buah Segar', 'address' => 'Jl. Kaliurang Km 5, Yogyakarta', 'latitude' => -7.7638500, 'longitude' => 110.3821200, 'phone' => '081234567891', 'rating' => 4.90],
            ['owner_id' => $sellers['istana-daging-segar']->id, 'name' => 'Istana Daging Segar', 'slug' => 'istana-daging-segar', 'category' => 'Daging & Ayam', 'address' => 'Jl. Magelang Km 4, Yogyakarta', 'latitude' => -7.7712400, 'longitude' => 110.3624300, 'phone' => '081234567893', 'rating' => 4.90],
            ['owner_id' => $sellers['istana-frozen-food']->id, 'name' => 'Istana Frozen Food', 'slug' => 'istana-frozen-food', 'category' => 'Seafood & Frozen', 'address' => 'Jl. Gejayan No 22, Yogyakarta', 'latitude' => -7.7785100, 'longitude' => 110.3895600, 'phone' => '081234567892', 'rating' => 4.85],
            ['owner_id' => $sellers['zona-minuman']->id, 'name' => 'Zona Minuman', 'slug' => 'zona-minuman', 'category' => 'Minuman', 'address' => 'Jl. Malioboro No 45, Yogyakarta', 'latitude' => -7.7926300, 'longitude' => 110.3658100, 'phone' => '081234567894', 'rating' => 4.80],
            ['owner_id' => $sellers['artisan-bakehouse']->id, 'name' => 'Artisan Bakehouse', 'slug' => 'artisan-bakehouse', 'category' => 'Roti & Bakery', 'address' => 'Jl. Prawirotaman No 12, Yogyakarta', 'latitude' => -7.8190500, 'longitude' => 110.3712400, 'phone' => '081234567895', 'rating' => 4.92],
            ['owner_id' => $sellers['lengkap-sembako']->id, 'name' => 'Lengkap Sembako', 'slug' => 'lengkap-sembako', 'category' => 'Sembako', 'address' => 'Jl. Bantul No 88, Yogyakarta', 'latitude' => -7.8165200, 'longitude' => 110.3549800, 'phone' => '081234567896', 'rating' => 4.88],
            ['owner_id' => $sellers['toko-bahan-dapur']->id, 'name' => 'Toko Bahan Dapur', 'slug' => 'toko-bahan-dapur', 'category' => 'Bahan Dapur', 'address' => 'Jl. Parangtritis No 30, Yogyakarta', 'latitude' => -7.8231100, 'longitude' => 110.3679000, 'phone' => '081234567897', 'rating' => 4.85],
            ['owner_id' => $sellers['toko-sayur']->id, 'name' => 'Toko Sayur', 'slug' => 'toko-sayur', 'category' => 'Sayuran Segar', 'address' => 'Jl. Solo Km 6, Yogyakarta', 'latitude' => -7.7834200, 'longitude' => 110.4091200, 'phone' => '081234567898', 'rating' => 4.90],
        ];

        $stores = [];
        foreach ($storesData as $row) {
            $stores[$row['slug']] = Store::updateOrCreate(['slug' => $row['slug']], $row);
        }

        $productsData = [
            ['fresh-fruit', 'FR-001', 'Semangka', 'Fresh Fruit', 'kg', 10000, 1500, 100, 42, 'Semangka merah tanpa biji segar dan manis.'],
            ['fresh-fruit', 'FR-002', 'Alpukat', 'Fresh Fruit', 'kg', 25000, 1000, 200, 58, 'Alpukat mentega pulen siap konsumsi.'],
            ['fresh-fruit', 'FR-003', 'Buah Naga', 'Fresh Fruit', 'kg', 45000, 1000, 100, 31, 'Buah naga merah organik pilihan.'],
            ['fresh-fruit', 'FR-004', 'Melon', 'Fresh Fruit', 'kg', 18000, 1500, 120, 25, 'Melon manis berair segar.'],
            ['fresh-fruit', 'FR-005', 'Stroberi', 'Fresh Fruit', 'pack', 28000, 400, 60, 19, 'Stroberi segar manis asam pilihan.'],
            ['istana-daging-segar', 'DG-001', 'Daging Sapi', 'Istana Daging Segar', 'kg', 135000, 1000, 85, 29, 'Daging sapi segar potong harian.'],
            ['istana-daging-segar', 'DG-002', 'Daging Wagyu', 'Istana Daging Segar', 'kg', 285000, 1000, 40, 12, 'Wagyu marbling tinggi kualitas restoran.'],
            ['istana-daging-segar', 'DG-003', 'Ayam Utuh', 'Istana Daging Segar', 'ekor', 42000, 1200, 110, 64, 'Ayam potong segar higienis.'],
            ['istana-frozen-food', 'FZ-001', 'Ikan Salmon', 'Istana Frozen Food', 'pack', 195000, 500, 50, 33, 'Fillet salmon segar beku kualitas sashimi.'],
            ['istana-frozen-food', 'FZ-002', 'Udang Segar', 'Istana Frozen Food', 'kg', 95000, 1000, 75, 44, 'Udang kupas segar manis.'],
            ['istana-frozen-food', 'FZ-003', 'Kerang Campur', 'Istana Frozen Food', 'pack', 45000, 500, 80, 27, 'Seafood kerang campur bersih siap masak.'],
            ['zona-minuman', 'MN-001', 'Aquaviva', 'Zona Minuman', 'botol', 4500, 600, 300, 120, 'Air mineral pegunungan segar.'],
            ['zona-minuman', 'MN-002', 'Cimory', 'Zona Minuman', 'botol', 9500, 300, 180, 91, 'Yogurt drink segar berbagai rasa.'],
            ['zona-minuman', 'MN-003', 'Nescafe', 'Zona Minuman', 'kaleng', 8000, 250, 210, 77, 'Kopi siap minum dingin nikmat.'],
            ['artisan-bakehouse', 'RT-001', 'Roti Keju', 'Artisan Bakehouse', 'pcs', 14000, 250, 75, 40, 'Roti lembut isi keju lumer.'],
            ['artisan-bakehouse', 'RT-002', 'Roti Kupas', 'Artisan Bakehouse', 'pack', 16000, 400, 90, 55, 'Roti tawar kupas lembut untuk sarapan.'],
            ['lengkap-sembako', 'SB-001', 'Beras Setra Ramos', 'Lengkap Sembako', '5kg', 74000, 5000, 140, 88, 'Beras pulen putih berkualitas.'],
            ['lengkap-sembako', 'SB-002', 'Minyak Goreng', 'Lengkap Sembako', 'liter', 18000, 1000, 200, 105, 'Minyak goreng jernih dua kali penyaringan.'],
            ['lengkap-sembako', 'SB-003', 'Indomie Goreng', 'Lengkap Sembako', 'dus', 115000, 3500, 110, 66, 'Mie instan goreng favorit keluarga.'],
            ['toko-bahan-dapur', 'DP-001', 'Bumbu Racik', 'Toko Bahan Dapur', 'pcs', 2500, 50, 350, 140, 'Bumbu instan praktis siap pakai.'],
            ['toko-bahan-dapur', 'DP-002', 'Santan Kara', 'Toko Bahan Dapur', 'pcs', 4000, 65, 220, 95, 'Santan kelapa kental higienis.'],
            ['toko-sayur', 'SY-001', 'Bawang Merah', 'Toko Sayur', 'kg', 36000, 1000, 110, 51, 'Bawang merah kering harum pilihan.'],
            ['toko-sayur', 'SY-002', 'Cabe Merah', 'Toko Sayur', 'kg', 45000, 1000, 85, 48, 'Cabai merah segar pedas alami.'],
        ];

        $categoriesData = [
            ['name' => 'Fresh Fruit', 'slug' => 'fresh-fruit', 'description' => 'Buah segar pilihan panen harian.', 'icon' => 'fas fa-apple-alt'],
            ['name' => 'Istana Daging Segar', 'slug' => 'istana-daging-segar', 'description' => 'Daging sapi, kambing, dan ayam segar higienis.', 'icon' => 'fas fa-drumstick-bite'],
            ['name' => 'Istana Frozen Food', 'slug' => 'istana-frozen-food', 'description' => 'Seafood dan makanan beku berkualitas.', 'icon' => 'fas fa-snowflake'],
            ['name' => 'Zona Minuman', 'slug' => 'zona-minuman', 'description' => 'Air mineral, susu, yogurt, dan minuman siap saji.', 'icon' => 'fas fa-mug-hot'],
            ['name' => 'Artisan Bakehouse', 'slug' => 'artisan-bakehouse', 'description' => 'Roti lembut dan bakery panggang segar.', 'icon' => 'fas fa-bread-slice'],
            ['name' => 'Lengkap Sembako', 'slug' => 'lengkap-sembako', 'description' => 'Beras, minyak goreng, mie, dan kebutuhan pokok.', 'icon' => 'fas fa-shopping-bag'],
            ['name' => 'Toko Bahan Dapur', 'slug' => 'toko-bahan-dapur', 'description' => 'Bumbu, rempah, santan, dan pelengkap masak.', 'icon' => 'fas fa-mortar-pestle'],
            ['name' => 'Toko Sayur', 'slug' => 'toko-sayur', 'description' => 'Sayuran segar dan cabai langsung dari petani.', 'icon' => 'fas fa-carrot'],
        ];

        $categories = [];
        foreach ($categoriesData as $catRow) {
            $categories[$catRow['slug']] = Category::updateOrCreate(['slug' => $catRow['slug']], $catRow);
        }

        $productModels = [];
        foreach ($productsData as [$slug, $sku, $name, $cat, $unit, $price, $weight, $stock, $sold, $desc]) {
            $productModels[$sku] = Product::updateOrCreate(
                ['sku' => $sku],
                [
                    'store_id' => $stores[$slug]->id,
                    'category_id' => $categories[$slug]->id ?? null,
                    'name' => $name,
                    'category' => $cat,
                    'unit' => $unit,
                    'price' => $price,
                    'weight_gram' => $weight,
                    'stock' => $stock,
                    'sold_count' => $sold,
                    'description' => $desc,
                    'rating' => 4.9,
                    'is_active' => true,
                ]
            );
        }

        // Seed sample cart items for demo customer
        Cart::updateOrCreate(
            ['user_id' => $customer->id, 'product_id' => $productModels['FR-001']->id],
            ['qty' => 2, 'is_selected' => true]
        );
        Cart::updateOrCreate(
            ['user_id' => $customer->id, 'product_id' => $productModels['SB-002']->id],
            ['qty' => 1, 'is_selected' => true]
        );

        Address::updateOrCreate(
            ['user_id' => $customer->id, 'label' => 'Rumah'],
            [
                'recipient_name' => 'Ronald',
                'phone' => '081234567890',
                'full_address' => 'Jl. Melati No 17, Depok, Sleman',
                'province' => 'DI Yogyakarta',
                'city' => 'Yogyakarta',
                'city_id' => '501',
                'district' => 'Depok',
                'postal_code' => '55281',
                'detail_note' => 'Sebelah masjid, pagar hitam',
                'latitude' => -7.7689500,
                'longitude' => 110.3881200,
                'is_primary' => true,
            ]
        );

        $order1 = Order::updateOrCreate(
            ['order_code' => 'GZ-1046'],
            [
                'user_id' => $customer->id,
                'store_id' => $stores['fresh-fruit']->id,
                'customer_name' => 'Ronald Pelanggan',
                'customer_email' => $customer->email,
                'customer_phone' => '081234567890',
                'shipping_address' => 'Jl. Melati No 17, Depok, Sleman, Yogyakarta',
                'shipping_latitude' => -7.7689500,
                'shipping_longitude' => 110.3881200,
                'courier_code' => 'jne',
                'courier_service' => 'REG',
                'courier_etd' => '1-2 hari',
                'tracking_number' => 'JNE001046ID',
                'subtotal' => 70000,
                'shipping_cost' => 9000,
                'total_price' => 79000,
                'payment_method' => 'Midtrans Snap (QRIS)',
                'payment_status' => 'paid',
                'status' => 'Dikirim',
            ]
        );

        OrderItem::updateOrCreate(
            ['order_id' => $order1->id, 'product_name' => 'Buah Naga'],
            [
                'product_id' => $productModels['FR-003']->id,
                'store_name' => 'Fresh Fruit',
                'unit_price' => 45000,
                'qty' => 1,
                'subtotal' => 45000,
            ]
        );
        OrderItem::updateOrCreate(
            ['order_id' => $order1->id, 'product_name' => 'Alpukat'],
            [
                'product_id' => $productModels['FR-002']->id,
                'store_name' => 'Fresh Fruit',
                'unit_price' => 25000,
                'qty' => 1,
                'subtotal' => 25000,
            ]
        );

        Payment::updateOrCreate(
            ['gateway_order_id' => 'GZ-1046-INIT'],
            [
                'order_id' => $order1->id,
                'gateway' => 'midtrans',
                'transaction_id' => 'tx-midtrans-1046',
                'payment_type' => 'qris',
                'gross_amount' => 79000,
                'transaction_status' => 'settlement',
                'paid_at' => now()->subHours(3),
            ]
        );

        $order2 = Order::updateOrCreate(
            ['order_code' => 'GZ-1048'],
            [
                'user_id' => $customer->id,
                'store_id' => $stores['istana-frozen-food']->id,
                'customer_name' => 'Ronald Pelanggan',
                'customer_email' => $customer->email,
                'customer_phone' => '081234567890',
                'shipping_address' => 'Jl. Kenanga No 10, Yogyakarta',
                'shipping_latitude' => -7.7825100,
                'shipping_longitude' => 110.3715600,
                'courier_code' => 'instant',
                'courier_service' => 'GROZI-INSTANT',
                'courier_etd' => '30-60 menit',
                'subtotal' => 195000,
                'shipping_cost' => 5000,
                'total_price' => 200000,
                'payment_method' => 'Midtrans Snap',
                'payment_status' => 'pending',
                'status' => 'Menunggu Konfirmasi',
            ]
        );

        OrderItem::updateOrCreate(
            ['order_id' => $order2->id, 'product_name' => 'Ikan Salmon'],
            [
                'product_id' => $productModels['FZ-001']->id,
                'store_name' => 'Istana Frozen Food',
                'unit_price' => 195000,
                'qty' => 1,
                'subtotal' => 195000,
            ]
        );

        if (AppNotification::count() === 0) {
            AppNotification::create([
                'user_id' => $customer->id,
                'target_role' => 'customer',
                'title' => 'Pesanan #GZ-1046 Sedang Dikirim!',
                'body' => 'Kurir JNE sedang mengantar pesanan Anda dengan resi JNE001046ID.',
                'type' => 'order',
                'fcm_sent' => false,
                'fcm_response' => 'Seed notification',
            ]);
            AppNotification::create([
                'user_id' => $sellerFrozen->id,
                'target_role' => 'seller',
                'title' => 'Pesanan Baru #GZ-1048',
                'body' => 'Segera konfirmasi pesanan Ikan Salmon dari Ronald Pelanggan.',
                'type' => 'order',
                'fcm_sent' => false,
                'fcm_response' => 'Seed notification',
            ]);
        }

        // Ensure admin referenced so no unused warning
        unset($admin);
    }
}
