<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('ppob_deposits')
            ->whereNull('store_id')
            ->whereIn('user_id', DB::table('users')->whereNotNull('store_id')->select('id'))
            ->update([
                'store_id' => DB::raw('(SELECT store_id FROM users WHERE users.id = ppob_deposits.user_id)'),
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Keep the attribution: new deposits may have been created after this backfill.
    }
};
