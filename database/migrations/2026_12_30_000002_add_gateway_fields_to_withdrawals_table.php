<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('withdrawals', function (Blueprint $table) {
            if (! Schema::hasColumn('withdrawals', 'gateway')) {
                $table->string('gateway', 40)->default('iris_sandbox')->after('status');
            }
            if (! Schema::hasColumn('withdrawals', 'gateway_reference')) {
                $table->string('gateway_reference', 120)->nullable()->after('gateway');
            }
            if (! Schema::hasColumn('withdrawals', 'gateway_url')) {
                $table->string('gateway_url', 500)->nullable()->after('gateway_reference');
            }
            if (! Schema::hasColumn('withdrawals', 'gateway_status')) {
                $table->string('gateway_status', 40)->nullable()->after('gateway_url');
            }
            if (! Schema::hasColumn('withdrawals', 'gateway_response')) {
                $table->json('gateway_response')->nullable()->after('gateway_status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('withdrawals', function (Blueprint $table) {
            $cols = array_filter(
                ['gateway', 'gateway_reference', 'gateway_url', 'gateway_status', 'gateway_response'],
                fn ($c) => Schema::hasColumn('withdrawals', $c)
            );
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
