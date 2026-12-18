<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Outlet-level overrides. Every column is optional: when empty, the outlet
     * falls back to the global settings logo and the default Pathao account.
     */
    public function up(): void
    {
        Schema::table('outlets', function (Blueprint $table) {
            $table->string('invoice_logo')->nullable()->after('details');

            $table->boolean('use_own_pathao')->default(0)->after('is_active_courier_gateway');
            $table->unsignedBigInteger('pathao_store_id')->nullable()->after('use_own_pathao');
            $table->string('pathao_client_id')->nullable()->after('pathao_store_id');
            // Encrypted by the model, so these need room beyond a plain string.
            $table->text('pathao_client_secret')->nullable()->after('pathao_client_id');
            $table->string('pathao_username')->nullable()->after('pathao_client_secret');
            $table->text('pathao_password')->nullable()->after('pathao_username');
        });
    }

    public function down(): void
    {
        Schema::table('outlets', function (Blueprint $table) {
            $table->dropColumn([
                'invoice_logo',
                'use_own_pathao',
                'pathao_store_id',
                'pathao_client_id',
                'pathao_client_secret',
                'pathao_username',
                'pathao_password',
            ]);
        });
    }
};
