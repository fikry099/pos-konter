{{-- resources/views/pos/partials/catalog/hp-brands.blade.php --}}

{{-- LEVEL 3: MEREK HP (STYLE PERSIS SAMA DENGAN SUB-PROVIDERS & KATEGORI UTAMA) --}}
<div id="view_hp_brands_grid" class="hidden">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        @php
            $hpBrands = [
                ['key' => 'iphone', 'name' => 'iPhone / Apple', 'desc' => 'Tempered Glass & Antigores Apple', 'img' => '/img/brand/apple.png', 'bg' => 'bg-slate-100/80'],
                ['key' => 'samsung', 'name' => 'Samsung', 'desc' => 'Tempered Glass & Antigores Samsung', 'img' => '/img/brand/samsung.png', 'bg' => 'bg-blue-50/80'],
                ['key' => 'oppo', 'name' => 'OPPO', 'desc' => 'Tempered Glass & Antigores OPPO', 'img' => '/img/brand/oppo.png', 'bg' => 'bg-emerald-50/80'],
                ['key' => 'vivo', 'name' => 'Vivo', 'desc' => 'Tempered Glass & Antigores Vivo', 'img' => '/img/brand/vivo.png', 'bg' => 'bg-indigo-50/80'],
                ['key' => 'xiaomi', 'name' => 'Redmi / Xiaomi / Poco', 'desc' => 'Tempered Glass Xiaomi, Redmi & Poco', 'img' => '/img/brand/xiaomi.png', 'bg' => 'bg-orange-50/80'],
                ['key' => 'realme', 'name' => 'Realme', 'desc' => 'Tempered Glass & Antigores Realme', 'img' => '/img/brand/realme.png', 'bg' => 'bg-amber-50/80'],
                ['key' => 'infinix', 'name' => 'Infinix', 'desc' => 'Tempered Glass & Antigores Infinix', 'img' => '/img/brand/infinix.png', 'bg' => 'bg-teal-50/80'],
                ['key' => 'lainnya', 'name' => 'Lainnya / Universal', 'desc' => 'Zenfone, Lenovo & Universal Size', 'img' => '/img/brand/universal.png', 'bg' => 'bg-purple-50/80', 'icon' => 'fa-solid fa-mobile-screen-button'],
            ];
        @endphp

        @foreach ($hpBrands as $brand)
            <div onclick="selectHpBrandForAcc('{{ $brand['key'] }}', '{{ $brand['name'] }}')"
                 class="bg-white rounded-3xl p-6 border border-slate-100 shadow-sm hover:shadow-md hover:border-indigo-500 cursor-pointer transition active:scale-98 flex flex-col items-center justify-center text-center space-y-3 group">
                <div class="w-14 h-14 rounded-2xl {{ $brand['bg'] }} flex items-center justify-center p-2.5 group-hover:scale-110 transition shrink-0">
                    @if (!empty($brand['img']))
                        <img src="{{ asset($brand['img']) }}" 
                             alt="{{ $brand['name'] }}" 
                             class="w-full h-full object-contain"
                             onerror="this.onerror=null; this.parentNode.innerHTML='<i class=\'{{ $brand['icon'] ?? 'fa-solid fa-mobile-screen' }} text-2xl text-indigo-600\'></i>';">
                    @else
                        <i class="{{ $brand['icon'] ?? 'fa-solid fa-mobile-screen' }} text-2xl text-indigo-600"></i>
                    @endif
                </div>
                <div>
                    <h4 class="font-extrabold text-slate-800 text-sm group-hover:text-indigo-600 transition">{{ $brand['name'] }}</h4>
                    <p class="text-[11px] text-slate-400 font-medium mt-0.5">{{ $brand['desc'] }}</p>
                </div>
            </div>
        @endforeach
    </div>
</div>

{{-- LEVEL 4: TIPE MODEL HP --}}
<div id="view_hp_models_grid" class="hidden">
    <div id="hp_models_container" class="grid grid-cols-1 md:grid-cols-3 gap-4">
        {{-- Diisi secara dinamis oleh JS berdasarkan Merek yang diklik --}}
    </div>
</div>

{{-- LEVEL 5: 6 VARIAN ANTIGORES DENGAN DATA STOK & HARGA REAL DARI DATABASE --}}
<div id="view_antigores_types_grid" class="hidden">
    <div id="antigores_types_container" class="grid grid-cols-1 md:grid-cols-3 gap-4">
    </div>
</div>