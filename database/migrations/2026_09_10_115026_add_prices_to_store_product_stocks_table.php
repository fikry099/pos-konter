<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambahkan kolom harga ke tabel store_product_stocks
        Schema::table('store_product_stocks', function (Blueprint $table) {
            $table->decimal('cost_price', 15, 2)->nullable()->after('min_stock');
            $table->decimal('selling_price', 15, 2)->nullable()->after('cost_price');
        });

        // 2. Salin data harga lama dari tabel 'products' ke 'store_product_stocks' agar data tidak kosong
        DB::table('store_product_stocks')->update([
            'cost_price' => DB::raw('(SELECT cost_price FROM products WHERE products.id = store_product_stocks.product_id)'),
            'selling_price' => DB::raw('(SELECT selling_price FROM products WHERE products.id = store_product_stocks.product_id)'),
        ]);
    }

    public function down(): void
    {
        Schema::table('store_product_stocks', function (Blueprint $table) {
            $table->dropColumn(['cost_price', 'selling_price']);
        });
    }
};
