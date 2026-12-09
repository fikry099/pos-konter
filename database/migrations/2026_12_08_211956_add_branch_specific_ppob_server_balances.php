<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('ppob_server_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ppob_server_id')->constrained()->cascadeOnDelete();
            $table->decimal('balance', 15, 2)->default(0);
            $table->timestamps();
            $table->unique(['store_id', 'ppob_server_id']);
        });

        Schema::table('ppob_deposits', function (Blueprint $table) {
            $table->foreignId('store_id')->nullable()->after('ppob_server_id')->constrained()->nullOnDelete();
        });

        $timestamp = now();
        $balances = [];
        $storeIds = DB::table('stores')->pluck('id');
        $serverIds = DB::table('ppob_servers')->pluck('id');

        foreach ($storeIds as $storeId) {
            foreach ($serverIds as $serverId) {
                $balances[] = [
                    'store_id' => $storeId,
                    'ppob_server_id' => $serverId,
                    'balance' => 0,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ];
            }
        }

        if ($balances !== []) {
            DB::table('ppob_server_balances')->insert($balances);
        }

        Schema::table('ppob_servers', function (Blueprint $table) {
            $table->dropColumn('balance');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ppob_server_balances');

        Schema::table('ppob_deposits', function (Blueprint $table) {
            $table->dropForeign(['store_id']);
            $table->dropColumn('store_id');
        });

        Schema::table('ppob_servers', function (Blueprint $table) {
            $table->decimal('balance', 15, 2)->default(0);
        });
    }
};
