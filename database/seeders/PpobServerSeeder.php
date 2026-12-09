<?php

namespace Database\Seeders;

use App\Models\PpobServer;
use App\Models\PpobServerBalance;
use App\Models\Store;
use Illuminate\Database\Seeder;

class PpobServerSeeder extends Seeder
{
    public function run(): void
    {
        $servers = [
            'Propana',
            'Mitra Shopee',
            'SeaBank',
            'Digipos',
            'Rita',
            'Dompul',
            'Simpel',
        ];

        $storeIds = Store::query()->pluck('id');

        foreach ($servers as $serverName) {
            $server = PpobServer::firstOrCreate(
                ['name' => $serverName],
                ['is_active' => true]
            );

            foreach ($storeIds as $storeId) {
                PpobServerBalance::firstOrCreate(
                    [
                        'store_id' => $storeId,
                        'ppob_server_id' => $server->id,
                    ],
                    ['balance' => 0],
                );
            }
        }
    }
}
