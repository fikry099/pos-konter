<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->index('category_id');
            $table->index('type');
            $table->index('is_active');
            $table->index('code');
            $table->index('name');
        });

        Schema::table('store_product_stocks', function (Blueprint $table) {
            $table->index('store_id');
            $table->index('product_id');
            $table->index(['store_id', 'stock', 'min_stock']);
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['category_id']);
            $table->dropIndex(['type']);
            $table->dropIndex(['is_active']);
            $table->dropIndex(['code']);
            $table->dropIndex(['name']);
        });

        Schema::table('store_product_stocks', function (Blueprint $table) {
            $table->dropIndex(['store_id']);
            $table->dropIndex(['product_id']);
            $table->dropIndex(['store_id', 'stock', 'min_stock']);
        });
    }
};