<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'courier_latitude')) {
                $table->decimal('courier_latitude', 10, 7)->nullable()->after('shipping_longitude');
            }
            if (! Schema::hasColumn('orders', 'courier_longitude')) {
                $table->decimal('courier_longitude', 10, 7)->nullable()->after('courier_latitude');
            }
            if (! Schema::hasColumn('orders', 'courier_location_updated_at')) {
                $table->timestamp('courier_location_updated_at')->nullable()->after('courier_longitude');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $cols = array_filter(
                ['courier_latitude', 'courier_longitude', 'courier_location_updated_at'],
                fn ($c) => Schema::hasColumn('orders', $c)
            );
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
