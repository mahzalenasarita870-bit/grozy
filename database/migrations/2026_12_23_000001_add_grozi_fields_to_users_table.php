<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('firebase_uid', 128)->nullable()->unique()->after('id');
            $table->string('phone', 30)->nullable()->after('email');
            $table->string('role', 20)->default('customer')->after('password');
            $table->string('auth_provider', 20)->default('email')->after('role');
            $table->string('avatar_url', 500)->nullable()->after('auth_provider');
            $table->string('fcm_token', 500)->nullable()->after('avatar_url');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'firebase_uid',
                'phone',
                'role',
                'auth_provider',
                'avatar_url',
                'fcm_token',
            ]);
        });
    }
};
