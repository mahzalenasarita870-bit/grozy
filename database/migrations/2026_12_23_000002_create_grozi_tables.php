<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 150);
            $table->string('slug', 160)->unique();
            $table->string('category', 100)->default('Grocery');
            $table->text('description')->nullable();
            $table->string('address', 255)->nullable();
            $table->string('city', 100)->default('Yogyakarta');
            $table->string('province', 100)->default('DI Yogyakarta');
            $table->string('city_id', 20)->default('501');
            $table->decimal('latitude', 10, 7)->nullable()->default(-7.7955800);
            $table->decimal('longitude', 10, 7)->nullable()->default(110.3694900);
            $table->string('phone', 30)->nullable();
            $table->decimal('rating', 3, 2)->default(4.80);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->string('sku', 50)->unique();
            $table->string('name', 150);
            $table->string('category', 100);
            $table->string('unit', 40)->default('pcs');
            $table->unsignedInteger('price')->default(0);
            $table->unsignedInteger('weight_gram')->default(500);
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedInteger('sold_count')->default(0);
            $table->text('description')->nullable();
            $table->string('image_url', 500)->nullable();
            $table->decimal('rating', 3, 2)->default(4.90);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('label', 50)->default('Rumah');
            $table->string('recipient_name', 150);
            $table->string('phone', 30);
            $table->text('full_address');
            $table->string('province', 100)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('city_id', 20)->default('501');
            $table->string('district', 100)->nullable();
            $table->string('postal_code', 15)->nullable();
            $table->string('detail_note', 255)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_primary')->default(true);
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code', 40)->unique();
            $table->string('firebase_doc_id', 128)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('store_id')->nullable()->constrained('stores')->nullOnDelete();
            $table->string('customer_name', 150);
            $table->string('customer_email', 191)->nullable();
            $table->string('customer_phone', 30)->nullable();
            $table->text('shipping_address');
            $table->decimal('shipping_latitude', 10, 7)->nullable();
            $table->decimal('shipping_longitude', 10, 7)->nullable();
            $table->string('courier_code', 30)->default('jne');
            $table->string('courier_service', 60)->default('REG');
            $table->string('courier_etd', 40)->default('1-2 hari');
            $table->string('tracking_number', 100)->nullable();
            $table->unsignedInteger('subtotal')->default(0);
            $table->unsignedInteger('shipping_cost')->default(5000);
            $table->unsignedInteger('total_price')->default(0);
            $table->string('payment_method', 100)->default('Midtrans Snap');
            $table->string('payment_status', 30)->default('pending');
            $table->string('status', 40)->default('Menunggu Konfirmasi');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('store_name', 150)->nullable();
            $table->string('product_name', 150);
            $table->unsignedInteger('unit_price')->default(0);
            $table->unsignedInteger('qty')->default(1);
            $table->unsignedInteger('subtotal')->default(0);
            $table->string('image_url', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('gateway', 50)->default('midtrans');
            $table->string('gateway_order_id', 100)->unique();
            $table->string('transaction_id', 120)->nullable();
            $table->string('payment_type', 60)->nullable();
            $table->unsignedInteger('gross_amount')->default(0);
            $table->string('snap_token', 255)->nullable();
            $table->string('redirect_url', 500)->nullable();
            $table->string('transaction_status', 40)->default('pending');
            $table->json('raw_response')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('target_role', 20)->default('customer');
            $table->string('title', 180);
            $table->text('body');
            $table->string('type', 50)->default('order');
            $table->json('data_json')->nullable();
            $table->boolean('fcm_sent')->default(false);
            $table->text('fcm_response')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('addresses');
        Schema::dropIfExists('products');
        Schema::dropIfExists('stores');
    }
};
