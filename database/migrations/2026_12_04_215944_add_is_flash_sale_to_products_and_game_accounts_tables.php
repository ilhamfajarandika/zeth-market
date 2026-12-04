<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Saklar flash sale: item tampil di deretan Flash Sale beranda. Harga tetap price/strike_price.
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('is_flash_sale')->default(false)->after('is_active');
        });

        Schema::table('game_accounts', function (Blueprint $table) {
            $table->boolean('is_flash_sale')->default(false)->after('strike_price');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('is_flash_sale');
        });

        Schema::table('game_accounts', function (Blueprint $table) {
            $table->dropColumn('is_flash_sale');
        });
    }
};
