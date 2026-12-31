<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            if (! Schema::hasColumn('stores', 'bank_name')) {
                $table->string('bank_name', 60)->nullable()->after('phone');
            }
            if (! Schema::hasColumn('stores', 'bank_account_number')) {
                $table->string('bank_account_number', 60)->nullable()->after('bank_name');
            }
            if (! Schema::hasColumn('stores', 'bank_account_holder')) {
                $table->string('bank_account_holder', 120)->nullable()->after('bank_account_number');
            }
        });

        if (! Schema::hasTable('withdrawals')) {
            Schema::create('withdrawals', function (Blueprint $table) {
                $table->id();
                $table->string('withdrawal_code', 40)->unique();
                $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->unsignedBigInteger('amount');
                $table->string('bank_name', 60);
                $table->string('account_number', 60);
                $table->string('account_holder', 120);
                $table->string('status', 30)->default('pending'); // pending, approved, paid, rejected
                $table->string('seller_note', 255)->nullable();
                $table->string('admin_note', 255)->nullable();
                $table->string('transfer_reference', 120)->nullable();
                $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('processed_at')->nullable();
                $table->timestamps();

                $table->index(['store_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('withdrawals');

        Schema::table('stores', function (Blueprint $table) {
            $cols = array_filter(
                ['bank_name', 'bank_account_number', 'bank_account_holder'],
                fn ($col) => Schema::hasColumn('stores', $col)
            );
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
