<?php

namespace Database\Seeders\Accessories;

use Illuminate\Database\Seeder;
use App\Models\Product;
use App\Models\Category;
use App\Models\StoreProductStock;

class SoftcaseSeeder extends Seeder
{
    public function run(): void
    {
        // Targetkan Khusus Store / Cabang ID 2
        $targetStoreId = 2;

        // 1. Ambil atau Buat Kategori Induk Aksesoris HP
        $parentCategory = Category::firstOrCreate(
            ['slug' => 'aksesoris-hp'],
            ['name' => 'Aksesoris HP']
        );

        // 2. Ambil atau Buat Sub-Kategori Casing & Softcase
        $category = Category::firstOrCreate(
            ['slug' => 'casing-softcase'],
            [
                'name'      => 'Casing & Softcase',
                'parent_id' => $parentCategory->id
            ]
        );

        // Map default harga per varian (sesuai Excel)
        $priceMap = [
            'choice'    => ['cost' => 5000,  'sell' => 15000],
            'carbon'    => ['cost' => 7000,  'sell' => 20000],
            'macaron'   => ['cost' => 8000,  'sell' => 25000],
            'silikon'   => ['cost' => 10000, 'sell' => 30000],
            'new-case'  => ['cost' => 12000, 'sell' => 40000],
            'lensa-pro' => ['cost' => 15000, 'sell' => 45000],
            'hologram'  => ['cost' => 18000, 'sell' => 50000],
        ];

        // Urutan varian di array data stok: [Choice, Carbon, Macaron, Silikon, New Case, Lensa Pro, Hologram]
        $typeKeys = ['choice', 'carbon', 'macaron', 'silikon', 'new-case', 'lensa-pro', 'hologram'];

        $stokData = [
            'vivo' => [
                'Vivo V20' => [0, 5, 0, 0, 0, 0, 0],
                'Vivo V15 Pro' => [2, 0, 0, 0, 0, 0, 0],
                'Vivo V11' => [3, 0, 0, 0, 0, 0, 0],
                'Vivo V23E' => [3, 0, 0, 0, 0, 0, 0],
                'Vivo Y65/Y69' => [1, 1, 0, 0, 0, 0, 0],
                'Vivo V7' => [2, 0, 0, 0, 0, 0, 0],
                'Vivo V5' => [1, 2, 0, 0, 0, 0, 0],
                'Vivo V21 5G' => [5, 0, 0, 0, 0, 0, 0],
                'Vivo V27E' => [0, 0, 0, 0, 2, 0, 0],
                'Vivo V21 4G' => [3, 0, 0, 0, 0, 0, 0],
                'Vivo V20 SE' => [1, 0, 0, 0, 0, 0, 0],
                'Vivo V17' => [1, 0, 0, 0, 0, 0, 0],
                'Vivo Y11/Y12' => [0, 0, 0, 0, 1, 0, 0],
                'Vivo Y15' => [3, 0, 0, 1, 0, 0, 0],
                'Vivo Y01' => [0, 0, 3, 0, 2, 0, 0],
                'Vivo Y21' => [0, 0, 0, 0, 3, 0, 0],
                'Vivo Y21S' => [0, 0, 0, 0, 3, 0, 0],
                'Vivo Y33S' => [0, 0, 0, 0, 3, 0, 0],
                'Vivo Y18' => [0, 0, 3, 0, 0, 0, 0],
                'Vivo Y28' => [0, 0, 1, 0, 0, 0, 0],
                'Vivo Y100' => [0, 0, 0, 0, 0, 2, 0],
                'Vivo Y27 5G' => [0, 0, 0, 0, 1, 0, 0],
                'Vivo Y27 4G' => [0, 0, 0, 0, 1, 0, 0],
                'Vivo Y36' => [0, 0, 0, 0, 1, 0, 0],
                'Vivo Y02' => [0, 0, 0, 0, 1, 0, 0],
                'Vivo Y02T' => [0, 0, 0, 0, 1, 0, 0],
                'Vivo Y16' => [0, 0, 1, 0, 0, 0, 0],
                'Vivo Y35' => [0, 0, 0, 0, 1, 0, 0],
                'Vivo Y22' => [0, 0, 0, 0, 1, 0, 0],
                'Vivo Y03' => [0, 0, 1, 0, 0, 0, 0],
                'Vivo Y17S' => [0, 0, 3, 0, 0, 0, 0],
                'Vivo Y19' => [2, 0, 0, 0, 0, 0, 0],
                'Vivo Y30/Y50' => [2, 0, 0, 0, 0, 0, 0],
                'Vivo Y91/Y93/Y95' => [0, 2, 0, 0, 0, 0, 0],
                'Vivo Y71' => [1, 2, 0, 0, 0, 0, 0],
                'Vivo Y53' => [1, 2, 0, 0, 0, 0, 0],
                'Vivo Y81' => [1, 1, 0, 0, 0, 0, 0],
                'Vivo Y83' => [1, 1, 0, 0, 0, 0, 0],
                'Vivo Y20' => [0, 0, 1, 0, 0, 0, 0],
                'Vivo Y51 2020' => [0, 0, 0, 0, 1, 0, 0],
                'Vivo Y53S' => [0, 0, 0, 0, 1, 0, 0],
            ],
            'oppo' => [
                'Oppo A59/F1S' => [2, 0, 2, 0, 1, 0, 0],
                'Oppo A91' => [1, 0, 0, 0, 3, 0, 0],
                'Oppo A94' => [0, 0, 1, 6, 1, 0, 0],
                'Oppo A95 5G' => [2, 0, 0, 0, 0, 0, 0],
                'Oppo A98' => [0, 0, 0, 4, 0, 0, 0],
                'Oppo A60' => [0, 0, 0, 0, 4, 2, 0],
                'Oppo A35 4G' => [0, 0, 0, 0, 2, 0, 0],
                'Reno 4' => [1, 0, 0, 0, 5, 0, 0],
                'Reno 4F' => [1, 0, 0, 0, 5, 0, 0],
                'Reno 5' => [2, 0, 0, 0, 4, 0, 0],
                'Reno 5F' => [2, 0, 0, 0, 4, 0, 0],
                'Reno 6' => [1, 0, 0, 0, 5, 0, 0],
                'Reno 7 4G' => [1, 0, 0, 0, 1, 0, 0],
                'Reno 7Z 5G' => [1, 0, 0, 0, 1, 0, 0],
                'Reno 8 4G' => [2, 0, 0, 0, 1, 0, 0],
                'Reno 8T 4G' => [1, 0, 0, 0, 1, 0, 0],
                'Reno 8Z 5G' => [1, 0, 0, 0, 1, 0, 0],
                'Reno 11F 5G' => [0, 0, 0, 0, 3, 0, 0],
                'Reno 12F 5G' => [0, 0, 0, 0, 2, 0, 0],
                'Oppo A3X' => [0, 0, 0, 0, 0, 0, 1],
                'Oppo A3S' => [0, 3, 0, 0, 0, 0, 0],
                'Oppo A31 2020' => [0, 0, 1, 0, 0, 0, 0],
                'Oppo A5 2020/A9 2020' => [0, 0, 1, 0, 0, 0, 0],
                'Oppo A5S/A7/A12/F9' => [0, 0, 1, 0, 0, 0, 0],
                'Oppo A15/A15S' => [0, 0, 1, 0, 0, 0, 0],
                'Oppo A16' => [0, 0, 1, 0, 0, 0, 0],
                'Oppo A16K/A16E' => [0, 0, 1, 0, 0, 0, 0],
                'Oppo A17' => [0, 0, 1, 0, 0, 0, 0],
                'Oppo A17K' => [0, 0, 1, 0, 0, 0, 0],
                'Oppo A18' => [0, 0, 1, 0, 0, 0, 0],
                'Oppo A38' => [0, 0, 1, 0, 0, 0, 0],
                'Oppo A52/A92' => [0, 0, 1, 0, 0, 0, 0],
                'Oppo A53/A33' => [0, 0, 1, 0, 0, 0, 0],
                'Oppo A54 4G' => [0, 0, 1, 0, 0, 0, 0],
                'Oppo A55 4G' => [0, 0, 1, 0, 0, 0, 0],
                'Oppo A57 2022' => [0, 0, 1, 0, 0, 0, 0],
                'Oppo A77S' => [0, 0, 1, 0, 0, 0, 0],
                'Oppo A58 4G' => [0, 0, 1, 0, 0, 0, 0],
                'Oppo A74 4G' => [0, 0, 1, 0, 0, 0, 0],
                'Oppo A95 4G' => [0, 0, 1, 0, 0, 0, 0],
                'Oppo A76/A96' => [0, 0, 1, 0, 0, 0, 0],
                'Oppo A78 4G' => [0, 0, 1, 0, 0, 0, 0],
                'Oppo A79 5G' => [0, 0, 1, 0, 0, 0, 0],
            ],
            'realme' => [
                'Realme C2/A1k' => [0, 0, 0, 0, 6, 0, 0],
                'Realme C3' => [0, 0, 2, 0, 0, 0, 0],
                'Realme 5' => [0, 0, 0, 0, 0, 0, 0],
                'Realme 3 Pro' => [0, 0, 0, 0, 3, 0, 0],
                'Realme 6/6 Pro' => [2, 4, 0, 0, 4, 0, 0],
                'Realme 7i/C17' => [5, 0, 0, 0, 0, 0, 0],
                'Realme 7 Pro' => [3, 0, 0, 0, 0, 0, 0],
                'Realme 8' => [3, 0, 0, 0, 0, 0, 0],
                'Realme 8i' => [3, 0, 0, 0, 0, 0, 0],
                'Realme 10 4G' => [0, 0, 0, 0, 1, 0, 0],
                'Realme 11 4G' => [0, 0, 0, 0, 1, 0, 0],
                'Realme 12 5G' => [0, 0, 0, 0, 1, 0, 0],
                'Realme C11 2020' => [0, 0, 1, 0, 0, 0, 0],
                'Realme C12/C15/C25' => [0, 0, 1, 0, 0, 0, 0],
                'Realme C20/C21' => [0, 0, 1, 0, 0, 0, 0],
                'Realme C21Y/C25Y' => [0, 0, 1, 0, 0, 0, 0],
                'Realme C30/C30s' => [0, 0, 1, 0, 0, 0, 0],
                'Realme C31' => [0, 0, 1, 0, 0, 0, 0],
                'Realme C33' => [0, 0, 1, 0, 0, 0, 0],
                'Realme C35' => [0, 0, 1, 0, 0, 0, 0],
                'Realme C51/C51s' => [0, 0, 1, 0, 0, 0, 0],
                'Realme C53/N53' => [0, 0, 1, 0, 0, 0, 0],
                'Realme C55' => [0, 0, 1, 0, 0, 0, 0],
                'Realme C63/C61' => [0, 0, 1, 0, 0, 0, 0],
                'Realme C65' => [0, 0, 1, 0, 0, 0, 0],
                'Realme C67 4G' => [0, 0, 1, 0, 0, 0, 0],
                'Realme Narzo 20/30A' => [0, 0, 1, 0, 0, 0, 0],
                'Realme Narzo 50A' => [0, 0, 1, 0, 0, 0, 0],
                'Realme Narzo 50A Prime' => [0, 0, 1, 0, 0, 0, 0],
                'Realme Narzo 50i' => [0, 0, 1, 0, 0, 0, 0],
                'Realme Narzo 50i Prime' => [0, 0, 1, 0, 0, 0, 0],
                'Realme 9 Pro 5G' => [0, 0, 1, 0, 0, 0, 0],
                'Realme 9i' => [0, 0, 1, 0, 0, 0, 0],
                'Realme 10 Pro 5G' => [0, 0, 1, 0, 0, 0, 0],
                'Realme 11 Pro 5G' => [0, 0, 1, 0, 0, 0, 0],
                'Realme 12 Pro+ 5G' => [0, 0, 1, 0, 0, 0, 0],
            ],
            'iphone' => [
                'iPhone 6+' => [4, 0, 0, 0, 0, 0, 0],
                'iPhone 7+/8+' => [2, 4, 0, 0, 0, 0, 0],
                'iPhone X/XS' => [10, 8, 1, 0, 0, 0, 0],
                'iPhone XS Max' => [2, 0, 0, 0, 0, 0, 1],
                'iPhone XR' => [2, 1, 0, 6, 3, 0, 7],
                'iPhone 11' => [1, 0, 0, 0, 0, 2, 4],
                'iPhone 11 Pro' => [0, 0, 0, 0, 0, 0, 3],
                'iPhone 11 Pro Max' => [0, 0, 0, 0, 0, 0, 3],
                'iPhone 12' => [1, 0, 0, 0, 0, 0, 5],
                'iPhone 12 Pro' => [1, 0, 0, 0, 0, 0, 5],
                'iPhone 12 Pro Max' => [0, 0, 0, 0, 0, 0, 4],
                'iPhone 13' => [0, 0, 0, 0, 0, 0, 6],
                'iPhone 13 Pro' => [0, 0, 0, 0, 0, 0, 5],
                'iPhone 13 Pro Max' => [0, 0, 0, 0, 0, 0, 5],
                'iPhone 14' => [0, 0, 0, 0, 0, 0, 4],
                'iPhone 14 Pro' => [0, 0, 0, 0, 0, 0, 4],
                'iPhone 14 Pro Max' => [0, 0, 0, 0, 0, 0, 4],
                'iPhone 15' => [0, 0, 0, 0, 0, 0, 4],
                'iPhone 15 Pro' => [0, 0, 0, 0, 0, 0, 4],
                'iPhone 15 Pro Max' => [0, 0, 0, 0, 0, 0, 4],
                'iPhone 16' => [0, 0, 0, 0, 0, 0, 3],
                'iPhone 16 Pro Max' => [0, 0, 0, 0, 0, 0, 3],
            ],
            'infinix' => [
                'Infinix 4' => [15, 0, 0, 0, 0, 0, 0],
                'Infinix Smart 5' => [0, 0, 0, 0, 7, 0, 0],
                'Infinix Smart 6' => [6, 0, 4, 0, 0, 0, 0],
                'Infinix Smart 7' => [0, 0, 4, 0, 0, 0, 0],
                'Infinix Smart 8' => [0, 0, 6, 3, 0, 0, 0],
                'Infinix Hot 9' => [0, 0, 11, 0, 0, 0, 0],
                'Infinix Smart 10' => [0, 0, 0, 0, 7, 0, 0],
                'Infinix Hot 10' => [4, 0, 2, 0, 5, 0, 0],
                'Infinix Hot 10 Play' => [0, 0, 5, 0, 5, 0, 0],
                'Infinix Hot 10S' => [0, 0, 3, 0, 0, 0, 0],
                'Infinix Hot 11' => [0, 0, 4, 0, 0, 0, 0],
                'Infinix Hot 11 Play' => [0, 0, 4, 0, 0, 0, 0],
                'Infinix Hot 11S' => [0, 0, 2, 0, 0, 0, 0],
                'Infinix Hot 12' => [0, 0, 2, 0, 0, 0, 0],
                'Infinix Hot 12 Play' => [0, 0, 2, 0, 0, 0, 0],
                'Infinix Hot 12i' => [0, 0, 2, 0, 0, 0, 0],
                'Infinix Hot 20' => [0, 0, 2, 0, 0, 0, 0],
                'Infinix Hot 20i' => [0, 0, 2, 0, 0, 0, 0],
                'Infinix Hot 20S' => [0, 0, 2, 0, 0, 0, 0],
                'Infinix Hot 30' => [0, 0, 2, 0, 0, 0, 0],
                'Infinix Hot 30i' => [0, 0, 2, 0, 0, 0, 0],
                'Infinix Hot 30 Play' => [0, 0, 2, 0, 0, 0, 0],
                'Infinix Hot 40' => [0, 0, 2, 0, 0, 0, 0],
                'Infinix Hot 40i' => [0, 0, 2, 0, 0, 0, 0],
                'Infinix Hot 40 Pro' => [0, 0, 2, 0, 0, 0, 0],
                'Infinix Hot 50 4G' => [0, 0, 2, 0, 0, 0, 0],
                'Infinix Hot 50i' => [0, 0, 2, 0, 0, 0, 0],
                'Infinix Note 10' => [0, 0, 1, 0, 0, 0, 0],
                'Infinix Note 11' => [0, 0, 1, 0, 0, 0, 0],
                'Infinix Note 12 2023' => [0, 0, 1, 0, 0, 0, 0],
                'Infinix Note 12i' => [0, 0, 1, 0, 0, 0, 0],
                'Infinix Note 30' => [0, 0, 1, 0, 0, 0, 0],
                'Infinix Note 30 Pro' => [0, 0, 1, 0, 0, 0, 0],
                'Infinix Note 40 4G' => [0, 0, 1, 0, 0, 0, 0],
                'Infinix Note 40 Pro 4G' => [0, 0, 1, 0, 0, 0, 0],
                'Infinix Zero 30 4G' => [0, 0, 1, 0, 0, 0, 0],
                'Infinix Smart 9' => [0, 0, 1, 0, 0, 0, 0],
                'Infinix Smart 4' => [0, 0, 1, 0, 0, 0, 0],
            ],
            'xiaomi' => [
                'Redmi 13C' => [0, 0, 2, 0, 0, 4, 3],
                'Redmi Note 13 Pro' => [0, 0, 0, 0, 6, 0, 0],
                'Redmi 14C' => [0, 0, 4, 3, 6, 1, 0],
                'Redmi Note 14 5G' => [0, 0, 3, 1, 0, 0, 0],
                'Redmi Note 14 Pro' => [0, 0, 0, 4, 0, 0, 0],
                'Redmi Note 14 Pro+' => [0, 0, 0, 0, 5, 0, 0],
                'Redmi 12' => [0, 0, 0, 0, 1, 0, 0],
                'Redmi 13T/15T' => [0, 0, 0, 0, 5, 0, 0],
                'Redmi Note 15 Pro' => [0, 0, 0, 0, 5, 0, 0],
                'Redmi 9' => [0, 0, 1, 0, 0, 0, 0],
                'Redmi 9A' => [0, 0, 1, 0, 0, 0, 0],
                'Redmi 9C' => [0, 0, 1, 0, 0, 0, 0],
                'Redmi 9T' => [0, 0, 1, 0, 0, 0, 0],
                'Redmi 10 2022' => [0, 0, 1, 0, 0, 0, 0],
                'Redmi 10A' => [0, 0, 1, 0, 0, 0, 0],
                'Redmi 10C' => [0, 0, 1, 0, 0, 0, 0],
                'Redmi 12C' => [0, 0, 1, 0, 0, 0, 0],
                'Redmi 13 4G' => [0, 0, 1, 0, 0, 0, 0],
                'Redmi A1/A2' => [0, 0, 1, 0, 0, 0, 0],
                'Redmi A3' => [0, 0, 1, 0, 0, 0, 0],
                'Redmi Note 8' => [0, 0, 1, 0, 0, 0, 0],
                'Redmi Note 8 Pro' => [0, 0, 1, 0, 0, 0, 0],
                'Redmi Note 9' => [0, 0, 1, 0, 0, 0, 0],
                'Redmi Note 9 Pro' => [0, 0, 1, 0, 0, 0, 0],
                'Redmi Note 10 4G/10S' => [0, 0, 1, 0, 0, 0, 0],
                'Redmi Note 10 Pro 4G' => [0, 0, 1, 0, 0, 0, 0],
                'Redmi Note 10 5G' => [0, 0, 1, 0, 0, 0, 0],
                'Redmi Note 11 4G' => [0, 0, 1, 0, 0, 0, 0],
                'Redmi Note 11 Pro 4G/5G' => [0, 0, 1, 0, 0, 0, 0],
                'Redmi Note 12 4G' => [0, 0, 1, 0, 0, 0, 0],
                'Redmi Note 12 Pro 4G' => [0, 0, 1, 0, 0, 0, 0],
                'Redmi Note 12 Pro 5G' => [0, 0, 1, 0, 0, 0, 0],
                'Redmi Note 13 4G' => [0, 0, 1, 0, 0, 0, 0],
                'Poco M3' => [0, 0, 1, 0, 0, 0, 0],
                'Poco M3 Pro 5G' => [0, 0, 1, 0, 0, 0, 0],
                'Poco M4 Pro 4G' => [0, 0, 1, 0, 0, 0, 0],
                'Poco M5' => [0, 0, 1, 0, 0, 0, 0],
                'Poco M5S' => [0, 0, 1, 0, 0, 0, 0],
                'Poco X3/X3 Pro' => [0, 0, 1, 0, 0, 0, 0],
                'Poco X5 5G' => [0, 0, 1, 0, 0, 0, 0],
                'Poco X5 Pro 5G' => [0, 0, 1, 0, 0, 0, 0],
                'Poco C65' => [0, 0, 1, 0, 0, 0, 0],
            ],
            'samsung' => [
                'Samsung A1 Core' => [1, 1, 0, 0, 0, 0, 0],
                'Samsung J3A' => [0, 3, 0, 0, 0, 0, 0],
                'Samsung J5 2018' => [2, 0, 0, 0, 0, 0, 0],
                'Samsung J5 Prime' => [11, 0, 0, 0, 0, 0, 0],
                'Samsung J5 Pro' => [3, 0, 0, 0, 0, 0, 0],
                'Samsung A05S' => [0, 0, 0, 0, 3, 0, 3],
                'Samsung A05' => [0, 0, 1, 0, 1, 2, 4],
                'Samsung A04S' => [0, 0, 0, 0, 0, 0, 0],
                'Samsung A04E' => [0, 0, 0, 0, 3, 0, 0],
                'Samsung A01' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung A01 Core' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung A02/M02' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung A02S/M02S' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung A03' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung A03 Core' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung A03S' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung A04' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung A06' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung A10/M10' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung A10S' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung A11/M11' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung A12' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung A13 4G' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung A14 4G/5G' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung A15 4G/5G' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung A16 4G/5G' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung A20/A30' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung A20S' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung A21S' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung A22 4G' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung A23 4G' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung A24 4G' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung A25 5G' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung A30S/A50/A50S' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung A31' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung A32 4G' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung A33 5G' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung A34 5G' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung A35 5G' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung A51 4G' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung A52 4G/5G' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung A53 5G' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung A54 5G' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung A55 5G' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung A70' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung A71 4G' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung A72 4G' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung A73 5G' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung M12' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung M22' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung M32' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung M14 5G' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung M34 5G' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung M54 5G' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung J2 Prime' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung J7 Prime' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung J4 2018' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung J6 2018' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung J4+/J6+' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung J8 2018' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung S20 FE' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung S21 FE' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung S23 FE' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung S22' => [0, 0, 1, 0, 0, 0, 0],
                'Samsung S23' => [0, 0, 1, 0, 0, 0, 0],
            ],
        ];

        $createdCount = 0;

        foreach ($stokData as $brandKey => $models) {
            foreach ($models as $modelName => $stocks) {
                $cleanModelName = trim($modelName);

                foreach ($typeKeys as $index => $typeKey) {
                    $stockQty = $stocks[$index] ?? 0;

                    $typeShort = strtoupper(str_replace('-', '', $typeKey));
                    $brandShort = strtoupper(substr($brandKey, 0, 3));
                    $cleanModelCode = strtoupper(str_replace([' ', '/', '-', '.'], '', $cleanModelName));

                    $productCode = "CS-{$brandShort}-{$cleanModelCode}-{$typeShort}";
                    $variantTag = strtoupper($typeKey);
                    $productName = "Casing {$cleanModelName} [{$variantTag}]";

                    // 1. Simpan ke Katalog Master Product
                    $product = Product::updateOrCreate(
                        ['code' => $productCode],
                        [
                            'category_id'   => $category->id,
                            'name'          => $productName,
                            'brand'         => $brandKey,
                            'cost_price'    => $priceMap[$typeKey]['cost'],
                            'selling_price' => $priceMap[$typeKey]['sell'],
                            'stock'         => 0,
                            'min_stock'     => 2,
                            'type'          => 'physical',
                            'is_active'     => true,
                        ]
                    );

                    // 2. Simpan Stok & Harga Spesifik Khusus Store ID 2
                    StoreProductStock::updateOrCreate(
                        [
                            'store_id'   => $targetStoreId,
                            'product_id' => $product->id,
                        ],
                        [
                            'cost_price'    => $priceMap[$typeKey]['cost'],
                            'selling_price' => $priceMap[$typeKey]['sell'],
                            'stock'         => $stockQty,
                            'min_stock'     => 2,
                        ]
                    );

                    $createdCount++;
                }
            }
        }

        if (isset($this->command)) {
            $this->command->info("Seeder Casing & Softcase Berhasil! Total {$createdCount} varian produk telah dimasukkan ke Store ID {$targetStoreId}.");
        }
    }
}