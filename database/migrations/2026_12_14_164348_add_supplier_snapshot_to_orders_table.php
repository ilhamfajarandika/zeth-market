<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Snapshot supplier dan SKU yang dipakai order, supaya kirim ulang dan cek status selalu
     * kembali ke supplier aslinya walau produk dipindah atau SKU-nya diganti admin.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('supplier')->nullable();
            $table->string('supplier_sku')->nullable();
        });

        DB::table('orders')->update([
            'supplier' => DB::raw('(select supplier from products where products.id = orders.product_id)'),
            'supplier_sku' => DB::raw('(select supplier_sku from products where products.id = orders.product_id)'),
        ]);
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['supplier', 'supplier_sku']);
        });
    }
};
