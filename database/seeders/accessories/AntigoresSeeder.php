<?php

namespace Database\Seeders\Accessories;

use Illuminate\Database\Seeder;
use App\Models\Product;
use App\Models\Category;
use App\Models\StoreProductStock;

class AntigoresSeeder extends Seeder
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

        // 2. Ambil atau Buat Sub-Kategori Antigores & Tempered Glass
        $category = Category::firstOrCreate(
            ['slug' => 'antigores'],
            [
                'name'      => 'Antigores & Tempered Glass',
                'parent_id' => $parentCategory->id
            ]
        );

        // Map nama varian ke slug / key yang dipakai di sistem
        $typeMap = [
            'clear'         => 'Clear',
            'clear-full'    => 'Clear Full',
            'blue-ray'      => 'Blue Ray',
            'blue-ray-full' => 'Blue Ray Full',
            'matte'         => 'Matte',
            'anti-spy'      => 'Anti Spy',
        ];

        // Map default harga dummy per varian
        $priceMap = [
            'clear'         => ['cost' => 5000,  'sell' => 15000],
            'clear-full'    => ['cost' => 7000,  'sell' => 30000],
            'blue-ray'      => ['cost' => 8000,  'sell' => 25000],
            'blue-ray-full' => ['cost' => 10000, 'sell' => 40000],
            'matte'         => ['cost' => 9000,  'sell' => 40000],
            'anti-spy'      => ['cost' => 12000, 'sell' => 45000],
        ];

        // RAW DATA YANG SUDAH DIRAPIKAN
        $stokData = [
            'iphone' => [
                'iPhone 11 / XR'     => [1, 0, 0, 2, 0, 0],
                'iPhone 6 / 7 / 8'   => [0, 4, 0, 15, 7, 0],
                'iPhone 7+ / 8+'     => [0, 1, 0, 13, 2, 0],
                'iPhone 5'           => [4, 10, 0, 0, 3, 0],
                'iPhone X / XS'      => [1, 6, 0, 12, 4, 9],
                'iPhone XS Max'      => [7, 14, 0, 6, 2, 0],
                'iPhone 6+'          => [2, 5, 0, 13, 5, 0],
                'iPhone 12'          => [5, 0, 2, 9, 5, 0],
                'iPhone 12 Pro'      => [3, 0, 6, 4, 2, 1],
                'iPhone 12 Pro Max'  => [8, 3, 4, 0, 3, 0],
                'iPhone 11 Pro'      => [12, 3, 0, 6, 0, 12],
                'iPhone 11 Pro Max'  => [2, 0, 4, 1, 2, 0],
                'iPhone 13'          => [3, 0, 0, 0, 0, 0],
                'iPhone 13 Pro'      => [3, 2, 0, 2, 0, 0],
                'iPhone 13 Pro Max'  => [4, 3, 0, 0, 1, 0],
                'iPhone 14'          => [2, 0, 3, 2, 2, 0],
                'iPhone 14 Pro'      => [3, 0, 0, 2, 0, 0],
                'iPhone 15'          => [2, 0, 0, 2, 0, 0],
                'iPhone 15 Pro'      => [5, 3, 0, 0, 0, 0],
                'iPhone 15 Pro Max'  => [5, 4, 0, 0, 0, 0],
                'iPhone 16'          => [3, 5, 0, 0, 0, 0],
            ],
            'realme' => [
                'Realme C2 / A1k'        => [0, 0, 0, 7, 6, 4],
                'Realme C3'              => [5, 4, 0, 8, 0, 0],
                'Realme 3 Pro'           => [3, 11, 7, 3, 3, 0],
                'Realme 5i'              => [0, 0, 0, 4, 0, 3],
                'Realme 5 Pro'           => [4, 0, 0, 6, 3, 0],
                'Realme 6'               => [2, 0, 2, 0, 2, 0],
                'Realme 7'               => [1, 3, 0, 0, 0, 0],
                'Realme 7i / C17'        => [15, 1, 0, 14, 0, 0],
                'Realme Narzo 8'         => [3, 0, 0, 0, 0, 0],
                'Realme 10 Pro'          => [6, 0, 0, 2, 2, 3],
                'Realme C11 Pro'         => [5, 1, 0, 4, 0, 0],
                'Realme C11 / C12 / C15' => [0, 0, 0, 10, 2, 3],
                'Realme C20'             => [4, 6, 0, 5, 3, 3],
                'Realme C20A'            => [4, 0, 0, 0, 0, 0],
                'Realme C21 / C24 / C25' => [4, 7, 0, 10, 0, 0],
                'Realme C30A'            => [0, 0, 0, 5, 0, 0],
                'Realme C31'             => [2, 1, 0, 2, 5, 3],
                'Realme C33'             => [2, 1, 0, 4, 4, 2],
                'Realme C35'             => [4, 3, 5, 2, 11, 4],
                'Realme C51'             => [0, 0, 0, 3, 0, 0],
                'Realme C53'             => [2, 0, 0, 1, 0, 0],
                'Realme C55'             => [0, 1, 0, 3, 0, 1],
                'Realme XT'              => [0, 1, 0, 0, 0, 0],
                'Realme X / K3'          => [20, 6, 0, 0, 0, 0],
            ],
            'oppo' => [
                'OPPO A16'                => [3, 5, 0, 4, 3, 3],
                'OPPO A53 / A33'          => [2, 1, 0, 6, 0, 5],
                'OPPO A32'                => [8, 9, 0, 4, 0, 0],
                'OPPO Reno 6'             => [5, 0, 0, 1, 0, 1],
                'OPPO A5 / A9'            => [15, 9, 0, 10, 9, 10],
                'OPPO A52 / A92'          => [8, 7, 0, 14, 4, 6],
                'OPPO A38'                => [6, 2, 0, 6, 6, 4],
                'OPPO A15'                => [7, 0, 0, 17, 2, 2],
                'OPPO Reno 4F / 4'        => [21, 4, 1, 0, 0, 2],
                'OPPO Reno 2F'            => [2, 2, 0, 1, 0, 0],
                'OPPO A6'                 => [4, 0, 0, 2, 1, 1],
                'OPPO F3'                 => [3, 0, 0, 0, 0, 0],
                'OPPO F7 / A35'           => [16, 6, 3, 7, 8, 0],
                'OPPO A11K'               => [8, 5, 2, 3, 5, 2],
                'OPPO A39'                => [1, 2, 0, 0, 0, 0],
                'OPPO A31 New'            => [10, 10, 0, 1, 1, 0],
                'OPPO F11'                => [1, 2, 2, 3, 0, 0],
                'OPPO A31'                => [2, 1, 1, 1, 3, 0],
                'OPPO A77S'               => [14, 0, 0, 3, 2, 2],
                'OPPO A57'                => [13, 0, 0, 0, 2, 0],
                'OPPO Reno 5'             => [4, 0, 0, 0, 0, 0],
                'OPPO A83'                => [0, 4, 0, 3, 0, 0],
                'OPPO F3 Pro'             => [0, 4, 0, 0, 0, 0],
                'OPPO A58'                => [3, 3, 0, 1, 3, 0],
                'OPPO S5'                 => [1, 0, 0, 1, 0, 6],
                'OPPO A17'                => [9, 5, 3, 5, 3, 2],
                'OPPO A36'                => [0, 10, 10, 10, 0, 0],
                'OPPO A3x'                => [0, 7, 0, 2, 0, 8],
                'OPPO A55 / F9 / A7 / A12' => [18, 5, 1, 0, 5, 0],
                'OPPO Reno 8'             => [4, 3, 2, 3, 4, 1],
                'OPPO A78'                => [15, 8, 0, 10, 3, 2],
                'OPPO A60'                => [9, 8, 0, 0, 0, 5],
                'OPPO A96'                => [12, 9, 3, 2, 0, 10],
                'OPPO F15 / Reno 3'       => [5, 0, 0, 0, 0, 0],
                'OPPO A76'                => [0, 1, 0, 6, 3, 2],
                'OPPO A55'                => [6, 2, 2, 2, 3, 2],
                'OPPO A95'                => [6, 0, 0, 5, 0, 0],
                'OPPO A74'                => [3, 8, 0, 7, 0, 0],
                'OPPO A18'                => [5, 10, 0, 3, 3, 3],
                'OPPO A3 Pro'             => [2, 3, 0, 3, 0, 3],
                'OPPO A98'                => [11, 12, 0, 0, 1, 1],
                'OPPO A94'                => [15, 9, 0, 9, 3, 2],
                'OPPO A54'                => [0, 2, 0, 5, 4, 0],
                'OPPO A57 New'            => [1, 1, 5, 1, 5, 1],
                'OPPO A31 / Note 5'       => [5, 0, 0, 1, 0, 0],
                'OPPO A37 / Note 9'       => [9, 3, 0, 6, 2, 0],
                'OPPO Reno 12'            => [3, 0, 0, 0, 0, 0],
                'OPPO F1S / F59'          => [6, 6, 0, 0, 0, 0],
                'OPPO Reno 7'             => [0, 5, 3, 3, 1, 0],
            ],
            'samsung' => [
                'Samsung A23'             => [2, 3, 0, 0, 10, 2],
                'Samsung A35'             => [12, 8, 0, 0, 0, 0],
                'Samsung A04S'            => [0, 6, 7, 12, 10, 10],
                'Samsung A25'             => [8, 3, 3, 3, 0, 3],
                'Samsung A53'             => [6, 0, 5, 0, 0, 0],
                'Samsung A05S'            => [9, 3, 0, 1, 2, 8],
                'Samsung A22'             => [1, 4, 8, 3, 9, 0],
                'Samsung A24'             => [9, 10, 0, 10, 2, 6],
                'Samsung A02 / A02S'      => [5, 0, 8, 7, 9, 2],
                'Samsung A14'             => [5, 0, 0, 2, 2, 0],
                'Samsung A30 / A30S'      => [7, 13, 3, 6, 7, 1],
                'Samsung A33'             => [15, 5, 4, 12, 10, 3],
                'Samsung A34'             => [2, 11, 0, 1, 3, 6],
                'Samsung A54'             => [7, 6, 0, 7, 3, 2],
                'Samsung A20'             => [9, 8, 3, 5, 4, 3],
                'Samsung A32'             => [2, 1, 3, 4, 0, 1],
                'Samsung A03'             => [3, 0, 0, 0, 1, 0],
                'Samsung A03 Core'        => [6, 6, 2, 3, 0, 0],
                'Samsung A06'             => [8, 2, 0, 0, 1, 12],
                'Samsung A51'             => [2, 0, 2, 0, 0, 2],
                'Samsung A13'             => [0, 0, 1, 5, 8, 0],
                'Samsung A05'             => [11, 6, 0, 0, 2, 8],
                'Samsung A15'             => [3, 5, 3, 1, 0, 0],
                'Samsung A04'             => [7, 4, 8, 9, 4, 3],
                'Samsung A03S'            => [0, 2, 5, 8, 5, 3],
                'Samsung A16'             => [8, 7, 0, 0, 0, 5],
                'Samsung A36'             => [11, 5, 0, 1, 1, 8],
                'Samsung A52'             => [12, 0, 0, 1, 1, 0],
                'Samsung A71'             => [4, 0, 2, 0, 5, 0],
                'Samsung M51'             => [3, 0, 0, 0, 0, 2],
                'Samsung A20S'            => [2, 0, 0, 4, 3, 4],
                'Samsung M20S'            => [0, 2, 8, 1, 3, 0],
                'Samsung M10 / A10S'      => [0, 3, 3, 10, 0, 2],
                'Samsung A72'             => [0, 5, 0, 5, 0, 2],
                'Samsung A70'             => [0, 2, 0, 0, 0, 0],
                'Samsung A21S'            => [11, 3, 0, 4, 0, 0],
                'Samsung A11'             => [1, 0, 0, 10, 2, 4],
                'Samsung A31'             => [4, 3, 0, 0, 0, 0],
                'Samsung A21'             => [4, 5, 0, 11, 0, 1],
                'Samsung A12'             => [5, 1, 3, 7, 4, 1],
                'Samsung M20'             => [11, 4, 1, 7, 0, 0],
                'Samsung M31'             => [7, 8, 6, 8, 7, 0],
                'Samsung A01 / A40'       => [5, 3, 3, 1, 0, 0],
                'Samsung M01 Core'        => [0, 5, 3, 5, 0, 0],
                'Samsung J3'              => [2, 0, 0, 0, 0, 0],
                'Samsung J2 Pro'          => [12, 0, 0, 0, 0, 0],
                'Samsung M01'             => [3, 0, 5, 0, 0, 0],
                'Samsung A6'              => [1, 0, 0, 0, 0, 0],
                'Samsung J1 Mini'         => [5, 0, 0, 0, 0, 0],
                'Samsung J2 Core'         => [4, 5, 0, 0, 0, 0],
                'Samsung A9'              => [5, 0, 0, 0, 0, 0],
                'Samsung A8+'             => [2, 0, 0, 0, 0, 0],
                'Samsung A73'             => [3, 0, 0, 3, 7, 0],
                'Samsung Note 3'          => [5, 0, 0, 0, 0, 0],
                'Samsung A5 2017'         => [0, 1, 0, 0, 0, 0],
                'Samsung A8 2018'         => [4, 0, 0, 0, 0, 0],
                'Samsung A7 2018'         => [1, 1, 0, 0, 0, 0],
                'Samsung J8 2018'         => [2, 4, 0, 0, 0, 0],
                'Samsung M53'             => [3, 0, 0, 0, 0, 0],
                'Samsung J2 Prime'        => [1, 1, 0, 0, 2, 0],
                'Samsung J6'              => [4, 4, 0, 0, 0, 0],
                'Samsung A7 2016'         => [3, 4, 0, 0, 0, 0],
                'Samsung A01 Core'        => [9, 3, 0, 9, 0, 0],
                'Samsung J5 2016'         => [7, 2, 0, 0, 0, 0],
                'Samsung A5 2018'         => [2, 0, 0, 0, 0, 0],
                'Samsung J5 Prime'        => [3, 3, 0, 0, 0, 0],
                'Samsung J7 Prime'        => [2, 1, 0, 0, 0, 0],
                'Samsung M30S'            => [5, 0, 3, 0, 0, 0],
                'Samsung J2'              => [10, 0, 0, 0, 0, 0],
                'Samsung J3 Pro'          => [2, 1, 0, 0, 0, 0],
                'Samsung J2 2015'         => [6, 0, 0, 0, 0, 0],
                'Samsung Note 9'          => [2, 0, 0, 0, 0, 0],
                'Samsung A76'             => [2, 0, 0, 0, 0, 0],
                'Samsung A80'             => [1, 1, 0, 0, 0, 0],
                'Samsung J4+ / J6+'       => [3, 0, 0, 0, 0, 0],
                'Samsung Note 4'          => [3, 0, 0, 0, 0, 0],
                'Samsung M21'             => [3, 3, 0, 0, 2, 0],
                'Samsung J4 Core'         => [2, 0, 0, 0, 0, 0],
                'Samsung A9 2018'         => [6, 1, 0, 0, 0, 0],
                'Samsung J1'              => [10, 0, 0, 0, 0, 0],
                'Samsung J1 2016'         => [5, 0, 0, 0, 0, 0],
                'Samsung A3 2017'         => [3, 0, 0, 0, 0, 0],
                'Samsung J7 Pro'          => [0, 4, 0, 0, 0, 0],
                'Samsung J4'              => [4, 2, 0, 0, 0, 0],
                'Samsung A02 Core'        => [3, 3, 0, 0, 0, 0],
                'Samsung J5'              => [2, 0, 0, 0, 0, 0],
                'Samsung Galaksi V'       => [5, 0, 0, 0, 0, 0],
            ],
            'xiaomi' => [
                'Redmi Note 10'      => [5, 12, 2, 30, 18, 10],
                'Redmi Note 13'      => [12, 10, 0, 1, 0, 1],
                'Redmi Note 11 Pro'  => [13, 8, 2, 13, 1, 10],
                'Redmi 9'            => [0, 0, 0, 4, 2, 3],
                'Redmi 12C'          => [2, 0, 0, 3, 0, 0],
                'Redmi Note 8'       => [0, 0, 3, 2, 1, 0],
                'Redmi Note 10S'     => [6, 0, 3, 6, 12, 0],
                'Redmi Note 13 Pro'  => [10, 4, 0, 0, 0, 7],
                'Redmi 13C'          => [10, 0, 0, 0, 0, 6],
                'Redmi 10'           => [0, 2, 0, 6, 5, 0],
                'Redmi A3'           => [12, 12, 0, 5, 4, 0],
                'Redmi 8'            => [6, 8, 2, 3, 0, 0],
                'Redmi 12'           => [9, 8, 0, 11, 1, 9],
                'Redmi 14C'          => [3, 11, 0, 0, 0, 8],
                'Redmi 11'           => [3, 2, 0, 0, 0, 2],
                'Redmi Note 9'       => [0, 4, 2, 3, 0, 0],
                'Redmi Note 10 Pro'  => [6, 6, 0, 6, 0, 0],
                'Redmi Note 14'      => [5, 11, 0, 0, 0, 7],
                'Redmi A1'           => [13, 3, 0, 1, 4, 2],
                'Redmi Note 12'      => [11, 1, 0, 1, 2, 9],
                'Redmi 13'           => [10, 6, 0, 0, 0, 8],
                'Redmi A2'           => [1, 1, 0, 3, 0, 0],
                'Redmi Note 12 Pro'  => [10, 1, 0, 3, 3, 2],
                'Redmi 9A / 9C'      => [3, 9, 0, 0, 4, 0],
                'Redmi Note 11'      => [9, 1, 2, 2, 10, 10],
                'Redmi Note 9 Pro'   => [25, 5, 0, 7, 0, 6],
                'Redmi 10A'          => [12, 5, 0, 3, 1, 1],
                'Redmi Note 5 Pro'   => [7, 5, 2, 3, 0, 1],
                'Redmi 6A'           => [0, 2, 0, 3, 6, 1],
                'Mi 7A'              => [7, 9, 0, 9, 4, 0],
                'Redmi 8A'           => [4, 5, 0, 5, 0, 3],
                'Redmi 5+'           => [6, 6, 0, 0, 0, 0],
                'Redmi A5'           => [1, 3, 0, 4, 5, 0],
                'Redmi 8 Pro'        => [5, 2, 0, 1, 0, 0],
                'Poco F3'            => [7, 4, 0, 6, 0, 0],
                'Mi 6X / A2'         => [10, 9, 0, 0, 0, 0],
                'Redmi Note 8 Pro'   => [10, 3, 2, 1, 7, 0],
                'Poco X3'            => [10, 6, 0, 9, 1, 0],
                'Redmi 5X'           => [4, 1, 0, 0, 0, 0],
                'Redmi Note 1'       => [2, 0, 0, 0, 0, 0],
                'Redmi Note 7 Pro'   => [10, 10, 0, 0, 5, 0],
                'Redmi 8A Pro'       => [6, 11, 0, 5, 4, 0],
                'Redmi 4A'           => [0, 2, 0, 4, 9, 0],
                'Poco X Pro'         => [3, 1, 0, 5, 0, 0],
                'Poco X3 Pro'        => [1, 10, 0, 6, 7, 0],
                'Poco M3'            => [0, 0, 6, 9, 2, 0],
                'Redmi 3S / 3 Pro'   => [3, 6, 0, 0, 0, 0],
                'Redmi 7'            => [4, 8, 0, 4, 7, 0],
                'Redmi Note 7'       => [4, 6, 0, 3, 10, 2],
                'Redmi Note 6 Pro'   => [5, 0, 0, 0, 0, 0],
                'Redmi 5A'           => [0, 9, 0, 0, 4, 0],
                'Redmi 6 Pro'        => [39, 3, 0, 0, 0, 0],
                'Poco M3 Pro'        => [4, 0, 0, 4, 3, 0],
                'Redmi 5'            => [8, 6, 0, 0, 0, 0],
                'Mi 8 Lite'          => [3, 3, 0, 0, 0, 0],
                'Redmi GT'           => [0, 0, 0, 2, 2, 0],
                'Redmi S2'           => [5, 1, 0, 0, 0, 0],
                'Redmi 6'            => [2, 3, 0, 0, 0, 0],
                'Redmi Note 6'       => [1, 9, 0, 0, 0, 0],
            ],
            'infinix' => [
                'Infinix Hot 11'      => [0, 10, 0, 15, 0, 10],
                'Infinix Note 9'      => [9, 4, 0, 0, 0, 0],
                'Infinix Smart 5'     => [4, 3, 0, 2, 4, 0],
                'Infinix Hot 20'      => [5, 0, 0, 0, 0, 0],
                'Infinix Smart 4'     => [4, 5, 0, 9, 0, 0],
                'Infinix Hot 10 Play' => [18, 6, 1, 9, 2, 0],
                'Infinix Note 7'      => [11, 4, 0, 0, 0, 0],
                'Infinix Hot 9'       => [4, 0, 0, 5, 0, 10],
                'Infinix Note 8'      => [1, 8, 0, 0, 0, 0],
                'Infinix Hot 50i'     => [4, 10, 0, 0, 0, 7],
                'Infinix Smart 9'     => [6, 9, 0, 0, 0, 9],
                'Infinix Smart 6'     => [3, 0, 6, 3, 4, 10],
                'Infinix Hot 8'       => [5, 2, 0, 3, 4, 0],
                'Infinix Hot 20 Play' => [3, 0, 0, 0, 3, 1],
                'Infinix Hot 9 Play'  => [0, 2, 0, 5, 4, 0],
                'Infinix Hot 11 Play' => [0, 3, 2, 0, 2, 0],
                'Infinix Note 11 Pro' => [1, 5, 0, 0, 3, 0],
                'Infinix Hot 40i'     => [0, 0, 0, 0, 0, 9],
                'Infinix Hot 40'      => [3, 6, 0, 0, 0, 0],
                'Infinix Hot 10'      => [6, 1, 0, 3, 2, 0],
                'Infinix Hot 10S'     => [7, 7, 0, 3, 1, 0],
                'Infinix Note 10'     => [6, 4, 0, 0, 3, 0],
                'Infinix Note 12'     => [0, 2, 0, 3, 0, 0],
                'Infinix Hot 11S'     => [3, 0, 0, 0, 0, 0],
            ],
            'vivo' => [
                'Vivo Y53'             => [5, 1, 0, 4, 4, 0],
                'Vivo Y12 / Y15 / Y17' => [7, 8, 1, 0, 2, 8],
                'Vivo V17 Pro'         => [1, 2, 0, 0, 0, 0],
                'Vivo V15 Pro'         => [8, 11, 1, 9, 0, 0],
                'Vivo V51S'            => [16, 12, 0, 1, 3, 0],
                'Vivo Y31'             => [3, 0, 0, 3, 0, 0],
                'Vivo V51 Pro'          => [5, 1, 0, 2, 0, 0],
                'Vivo Y21'             => [5, 0, 0, 0, 0, 0],
                'Vivo Y33'             => [7, 2, 3, 9, 3, 0],
                'Vivo V19'             => [3, 1, 5, 7, 5, 0],
                'Vivo V71'             => [8, 2, 0, 0, 0, 0],
                'Vivo S1'              => [2, 2, 0, 1, 0, 0],
                'Vivo V16'             => [4, 0, 4, 2, 2, 2],
                'Vivo Y51 2020'        => [3, 0, 0, 0, 0, 0],
                'Vivo V7'              => [12, 14, 0, 10, 0, 0],
                'Vivo Y15'             => [1, 4, 0, 3, 0, 0],
                'Vivo V51'             => [2, 2, 2, 3, 0, 0],
                'Vivo Y51 2017'        => [4, 0, 0, 0, 0, 0],
                'Vivo Y02'             => [2, 4, 0, 3, 3, 0],
                'Vivo Y77'             => [3, 3, 0, 0, 0, 0],
                'Vivo V21 5G 2023'     => [4, 0, 0, 0, 2, 0],
                'Vivo Y20S'            => [11, 0, 3, 2, 0, 0],
                'Vivo V5+'             => [2, 4, 0, 0, 0, 0],
                'Vivo Y30 / Y50i'      => [6, 1, 0, 6, 5, 0],
                'Vivo V11'             => [6, 0, 0, 0, 0, 0],
                'Vivo Y91 / Y93 / Y95' => [0, 0, 0, 1, 6, 0],
                'Vivo V9'              => [3, 9, 0, 4, 2, 0],
                'Vivo Y69'             => [2, 2, 0, 0, 0, 0],
                'Vivo Y18'             => [3, 3, 0, 3, 3, 0],
                'Vivo Y21S'            => [9, 10, 0, 0, 0, 2],
                'Vivo Y11'             => [8, 3, 0, 4, 0, 0],
                'Vivo V23'             => [2, 0, 3, 1, 0, 0],
                'Vivo Y55S'            => [3, 0, 0, 0, 0, 0],
                'Vivo V11i'            => [2, 2, 0, 0, 0, 0],
                'Vivo V7+'             => [1, 2, 0, 0, 0, 0],
                'Vivo Y28'             => [0, 0, 0, 3, 0, 0],
                'Vivo V21 4G'          => [4, 0, 0, 0, 0, 0],
                'Vivo S2 / Y2'         => [0, 2, 0, 0, 0, 0],
                'Vivo Y03'             => [0, 2, 0, 1, 0, 0],
                'Vivo V11 Pro'         => [2, 4, 0, 0, 0, 0],
                'Vivo Z1 Pro'          => [2, 7, 0, 3, 0, 0],
                'Vivo V20 SE'          => [6, 3, 0, 5, 0, 0],
                'Vivo Y22'             => [3, 2, 0, 0, 0, 0],
                'Vivo Y20 / Y20i'      => [2, 1, 1, 6, 3, 0],
                'Vivo Y53S'            => [14, 2, 0, 0, 0, 0],
                'Vivo Y51A'            => [0, 0, 2, 3, 3, 0],
                'Vivo V27'             => [3, 3, 0, 0, 0, 0],
                'Vivo V20'             => [3, 9, 1, 3, 0, 0],
                'Vivo V17'             => [3, 5, 0, 6, 0, 1],
                'Vivo Y81 / Y83'       => [19, 8, 0, 2, 3, 0],
                'Vivo Y27'             => [0, 1, 0, 0, 0, 0],
                'Vivo Y67 / Y55'       => [4, 0, 0, 0, 0, 0],
                'Vivo Y85 / Y83'       => [5, 4, 0, 5, 0, 0],
            ],
            'lainnya' => [
                'Zenfone Live'        => [2, 0, 0, 0, 0, 0],
                'Zenfone 3 Max'       => [2, 0, 6, 0, 0, 0],
                'Lenovo 2010'          => [5, 0, 0, 0, 0, 0],
                'Lenovo A6000'        => [5, 0, 0, 0, 0, 0],
                'Universal 6.0'       => [7, 0, 0, 0, 0, 0],
                'Universal 5.5'       => [5, 0, 0, 0, 0, 0],
                'Zenfone Max M2'      => [3, 2, 0, 0, 0, 0],
                'Lenovo A1000'        => [3, 0, 0, 0, 0, 0],
                'Zenfone 5'           => [3, 0, 0, 0, 0, 0],
                'Universal 5.7'       => [3, 0, 0, 0, 0, 0],
                'Universal 5.3'       => [2, 0, 0, 0, 0, 0],
                'Lenovo 6010'         => [3, 0, 0, 0, 0, 0],
                'Zenfone 5Z'          => [6, 1, 0, 0, 0, 0],
                'Universal 4.0'       => [5, 0, 0, 0, 0, 0],
                'Lenovo K4 Note'      => [2, 0, 0, 0, 0, 0],
                'Zenfone Max Pro M2'  => [4, 0, 0, 0, 0, 0],
                'Lenovo A2020'        => [3, 0, 0, 0, 0, 0],
                'Zenfone M1'          => [0, 3, 0, 0, 0, 0],
                'Universal 4.5'       => [7, 0, 0, 0, 0, 0],
                'Zenfone Live L1'     => [2, 0, 0, 0, 0, 0],
            ],
        ];

        $typeKeys = ['clear', 'clear-full', 'blue-ray', 'blue-ray-full', 'matte', 'anti-spy'];
        $createdCount = 0;

        foreach ($stokData as $brandKey => $models) {
            foreach ($models as $modelName => $stocks) {
                
                // Sanitasi Teks Nama Model
                $cleanModelName = trim($modelName);

                foreach ($typeKeys as $index => $typeKey) {
                    $stockQty = $stocks[$index] ?? 0;

                    // Buat kode produk unik
                    $typeShort = strtoupper(str_replace('-', '', $typeKey));
                    $brandShort = strtoupper(substr($brandKey, 0, 3));
                    $cleanModelCode = strtoupper(str_replace([' ', '/', '-', '.'], '', $cleanModelName));
                    
                    $productCode = "AG-{$brandShort}-{$cleanModelCode}-{$typeShort}";
                    
                    // NAMA PRODUK DENGAN TAG VARIAN EKSPLISIT [TAG] UNTUK MEMUDAHKAN PRESI DI FRONTEND
                    $variantTag = strtoupper($typeKey);
                    $productName = "Antigores {$cleanModelName} [{$variantTag}]";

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
            $this->command->info("Seeder Antigores Berhasil! Total {$createdCount} varian produk telah dimasukkan ke Store ID {$targetStoreId}.");
        }
    }
}