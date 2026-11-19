@extends('layouts.app')

@section('content')
<style>
    .no-scrollbar::-webkit-scrollbar { display: none; }
    .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
</style>

<div class="space-y-3 -mt-6 sm:-mt-8 pb-36 sm:pb-16">
    <!-- HEADER KELOLA KATALOG -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 bg-white p-3.5 sm:p-4 rounded-2xl border border-slate-200 shadow-sm">
        <div>
            <h1 class="text-base sm:text-xl font-black text-slate-800 flex items-center">
                <i class="fa-solid fa-boxes-stacked text-indigo-600 mr-2 text-lg sm:text-xl"></i> Kelola Katalog & Stok
            </h1>
            <p class="text-[11px] sm:text-xs text-slate-500 font-medium mt-0.5">Total {{ $products->total() }} produk terdaftar dalam sistem konter</p>
        </div>
        <a href="{{ route('products.create') }}" class="bg-indigo-600 hover:bg-indigo-700 active:scale-95 text-white text-xs font-extrabold px-3.5 py-2.5 rounded-xl shadow-md shadow-indigo-200 transition flex items-center justify-center space-x-1.5 shrink-0">
            <i class="fa-solid fa-plus text-xs"></i>
            <span>Tambah Produk Baru</span>
        </a>
    </div>

    <!-- TAB KATEGORI UTAMA -->
    <div class="bg-white p-1.5 sm:p-2 rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="flex items-center space-x-1.5 overflow-x-auto no-scrollbar py-0.5 px-0.5">
            @php $currentCat = request('category', 'all'); @endphp
            <a href="{{ request()->fullUrlWithQuery(['category' => 'all', 'sub_filter' => null, 'page' => 1]) }}" class="category-tab {{ $currentCat == 'all' ? 'bg-indigo-600 text-white font-extrabold shadow-sm shadow-indigo-200' : 'bg-slate-50 text-slate-700 hover:bg-slate-100 font-bold' }} px-3.5 py-2.5 rounded-xl text-xs transition flex items-center space-x-1.5 shrink-0 border border-slate-200/80 active:scale-95">
                <i class="fa-solid fa-border-all text-xs"></i>
                <span>Semua</span>
            </a>
            <a href="{{ request()->fullUrlWithQuery(['category' => 'handphone', 'sub_filter' => null, 'page' => 1]) }}" class="category-tab {{ $currentCat == 'handphone' ? 'bg-indigo-600 text-white font-extrabold shadow-sm shadow-indigo-200' : 'bg-slate-50 text-slate-700 hover:bg-slate-100 font-bold' }} px-3.5 py-2.5 rounded-xl text-xs transition flex items-center space-x-1.5 shrink-0 border border-slate-200/80 active:scale-95">
                <i class="fa-solid fa-mobile-screen-button text-sky-500"></i>
                <span>Handphone</span>
            </a>
            <a href="{{ request()->fullUrlWithQuery(['category' => 'pulsa', 'sub_filter' => null, 'page' => 1]) }}" class="category-tab {{ $currentCat == 'pulsa' ? 'bg-indigo-600 text-white font-extrabold shadow-sm shadow-indigo-200' : 'bg-slate-50 text-slate-700 hover:bg-slate-100 font-bold' }} px-3.5 py-2.5 rounded-xl text-xs transition flex items-center space-x-1.5 shrink-0 border border-slate-200/80 active:scale-95">
                <i class="fa-solid fa-mobile-screen-button text-indigo-500"></i>
                <span>Pulsa</span>
            </a>
            <a href="{{ request()->fullUrlWithQuery(['category' => 'voucher', 'sub_filter' => null, 'page' => 1]) }}" class="category-tab {{ $currentCat == 'voucher' ? 'bg-indigo-600 text-white font-extrabold shadow-sm shadow-indigo-200' : 'bg-slate-50 text-slate-700 hover:bg-slate-100 font-bold' }} px-3.5 py-2.5 rounded-xl text-xs transition flex items-center space-x-1.5 shrink-0 border border-slate-200/80 active:scale-95">
                <i class="fa-solid fa-ticket text-blue-500"></i>
                <span>Voucher</span>
            </a>
            <a href="{{ request()->fullUrlWithQuery(['category' => 'perdana', 'sub_filter' => null, 'page' => 1]) }}" class="category-tab {{ $currentCat == 'perdana' ? 'bg-indigo-600 text-white font-extrabold shadow-sm shadow-indigo-200' : 'bg-slate-50 text-slate-700 hover:bg-slate-100 font-bold' }} px-3.5 py-2.5 rounded-xl text-xs transition flex items-center space-x-1.5 shrink-0 border border-slate-200/80 active:scale-95">
                <i class="fa-solid fa-sim-card text-rose-500"></i>
                <span>Perdana</span>
            </a>
            <a href="{{ request()->fullUrlWithQuery(['category' => 'aksesoris', 'sub_filter' => null, 'page' => 1]) }}" class="category-tab {{ $currentCat == 'aksesoris' ? 'bg-indigo-600 text-white font-extrabold shadow-sm shadow-indigo-200' : 'bg-slate-50 text-slate-700 hover:bg-slate-100 font-bold' }} px-3.5 py-2.5 rounded-xl text-xs transition flex items-center space-x-1.5 shrink-0 border border-slate-200/80 active:scale-95">
                <i class="fa-solid fa-plug text-purple-500"></i>
                <span>Aksesoris</span>
            </a>
            <a href="{{ request()->fullUrlWithQuery(['category' => 'pln', 'sub_filter' => null, 'page' => 1]) }}" 
            class="category-tab {{ $currentCat == 'pln' ? 'bg-indigo-600 text-white font-extrabold shadow-sm shadow-indigo-200' : 'bg-slate-50 text-slate-700 hover:bg-slate-100 font-bold' }} px-3.5 py-2.5 rounded-xl text-xs transition flex items-center space-x-1.5 shrink-0 border border-slate-200/80 active:scale-95">
                <i class="fa-solid fa-bolt text-amber-500"></i>
                <span>PLN / Listrik</span>
            </a>
        </div>
    </div>

    @php
        $currentSub = request('sub_filter', '');
        
        $subFilterConfigs = [
            'all' => [
                'label' => 'FILTER CEPAT:',
                'items' => [
                    ['name' => 'Semua', 'key' => ''],
                    ['name' => 'Kabel Data & AUX', 'key' => 'kabel'],
                    ['name' => 'Adaptor Charger', 'key' => 'charger'],
                    ['name' => 'Proteksi', 'key' => 'proteksi'],
                    ['name' => 'Audio', 'key' => 'audio'],
                    ['name' => 'Penyimpanan', 'key' => 'penyimpanan'],
                    ['name' => 'Telkomsel', 'key' => 'telkomsel'],
                    ['name' => 'Indosat', 'key' => 'indosat'],
                    ['name' => 'XL Axiata', 'key' => 'xl'],
                ]
            ],
            'handphone' => [
                'label' => 'KONDISI / MERK:',
                'items' => [
                    ['name' => 'Semua', 'key' => ''],
                    ['name' => 'Baru (New)', 'key' => 'baru'],
                    ['name' => 'Second / Bekas', 'key' => 'second'],
                    ['name' => 'Samsung', 'key' => 'samsung'],
                    ['name' => 'Oppo', 'key' => 'oppo'],
                    ['name' => 'Vivo', 'key' => 'vivo'],
                    ['name' => 'Xiaomi', 'key' => 'xiaomi'],
                    ['name' => 'iPhone', 'key' => 'iphone'],
                ]
            ],
            'pulsa' => [
                'label' => 'OPERATOR:',
                'items' => [
                    ['name' => 'Semua Operator', 'key' => ''],
                    ['name' => 'Telkomsel', 'key' => 'telkomsel'],
                    ['name' => 'Indosat', 'key' => 'indosat'],
                    ['name' => 'XL Axiata', 'key' => 'xl'],
                    ['name' => 'Tri (3)', 'key' => 'tri'],
                    ['name' => 'Axis', 'key' => 'axis'],
                    ['name' => 'Smartfren', 'key' => 'smartfren'],
                ]
            ],
            'voucher' => [
                'label' => 'OPERATOR VOUCHER:',
                'items' => [
                    ['name' => 'Semua Operator', 'key' => ''],
                    ['name' => 'Telkomsel', 'key' => 'telkomsel'],
                    ['name' => 'Indosat', 'key' => 'indosat'],
                    ['name' => 'XL Axiata', 'key' => 'xl'],
                    ['name' => 'Tri (3)', 'key' => 'tri'],
                    ['name' => 'Axis', 'key' => 'axis'],
                    ['name' => 'Smartfren', 'key' => 'smartfren'],
                ]
            ],
            'perdana' => [
                'label' => 'OPERATOR PERDANA:',
                'items' => [
                    ['name' => 'Semua Operator', 'key' => ''],
                    ['name' => 'Telkomsel', 'key' => 'telkomsel'],
                    ['name' => 'Indosat', 'key' => 'indosat'],
                    ['name' => 'XL Axiata', 'key' => 'xl'],
                    ['name' => 'Tri (3)', 'key' => 'tri'],
                    ['name' => 'Axis', 'key' => 'axis'],
                    ['name' => 'Smartfren', 'key' => 'smartfren'],
                ]
            ],
            'aksesoris' => [
                'label' => 'SUB-KATEGORI AKSESORIS:',
                'items' => [
                    ['name' => 'Semua Aksesoris', 'key' => ''],
                    ['name' => 'Cable Data & AUX', 'key' => 'cable'],
                    ['name' => 'Kepala Adaptor', 'key' => 'adaptor-kepala'],
                    ['name' => 'Charger Set & Car', 'key' => 'adaptor-set-car'],
                    ['name' => 'Softcase & Cover', 'key' => 'softcase'],
                    ['name' => 'Tempered Glass', 'key' => 'antigores'],
                    ['name' => 'Headset & Audio', 'key' => 'audio'],
                    ['name' => 'Powerbank', 'key' => 'powerbank'],
                    ['name' => 'Penyimpanan', 'key' => 'penyimpanan'],
                ]
            ],
            'pln' => [
                'label' => 'JENIS PRODUK PLN:',
                'items' => [
                    ['name' => 'Semua Produk PLN', 'key' => ''],
                ]
            ],
        ];

        $activeConfig = $subFilterConfigs[$currentCat] ?? $subFilterConfigs['all'];
    @endphp

    <!-- FILTER SUB-KATEGORI & PENCARIAN SERVER-SIDE -->
    <div class="bg-white p-3 rounded-2xl border border-slate-200 shadow-sm space-y-2.5">
        <!-- SUB-FILTER PILLS DINAMIS -->
        <div class="flex items-center space-x-2 overflow-x-auto no-scrollbar py-0.5">
            <span class="text-[10px] text-slate-400 font-extrabold uppercase tracking-wider shrink-0 mr-1">
                {{ $activeConfig['label'] }}
            </span>
            <div class="flex items-center space-x-1.5 shrink-0">
                @foreach($activeConfig['items'] as $item)
                    @php
                        $isSelected = strtolower($currentSub) === strtolower($item['key']);
                        $pillUrl = request()->fullUrlWithQuery(['sub_filter' => $item['key'] != '' ? $item['key'] : null, 'page' => 1]);
                    @endphp
                    <a href="{{ $pillUrl }}" 
                       class="prov-pill {{ $isSelected ? 'bg-indigo-100 text-indigo-800 border border-indigo-200 font-extrabold' : 'bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold' }} text-[11px] px-3 py-1.5 rounded-xl shrink-0 transition cursor-pointer active:scale-95 whitespace-nowrap">
                        {{ $item['name'] }}
                    </a>
                @endforeach
            </div>
        </div>

        <!-- SEARCH FORM -->
        <form method="GET" action="{{ route('products.index') }}" class="relative w-full">
            @if(request('category')) <input type="hidden" name="category" value="{{ request('category') }}"> @endif
            @if(request('sub_filter')) <input type="hidden" name="sub_filter" value="{{ request('sub_filter') }}"> @endif
            @if(request('per_page')) <input type="hidden" name="per_page" value="{{ request('per_page') }}"> @endif
            
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama produk / SKU (Tekan Enter)..." class="w-full pl-9 pr-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:bg-white font-bold text-slate-800 transition">
            <i class="fa-solid fa-magnifying-glass absolute left-3 top-3 text-slate-400 text-xs"></i>
        </form>
    </div>

    <!-- TABEL KATALOG -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto no-scrollbar">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-[11px] font-extrabold uppercase text-slate-500 border-b border-slate-200">
                        <th class="py-3 px-3">Produk & SKU</th>
                        <th class="py-3 px-3">Kategori</th>
                        <th class="py-3 px-3 text-right">Modal / Jual</th>
                        <th class="py-3 px-3 text-right">Margin</th>
                        <th class="py-3 px-3 text-center">Stok Cabang</th>
                        <th class="py-3 px-3 text-center">Status</th>
                        <th class="py-3 px-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs font-medium text-slate-700">
                    @forelse($products as $product)
                        @php
                            $currentCatObj = $product->category;
                            $parentCat = $currentCatObj ? $currentCatObj->parent : null;
                            $storeStockRecord = $product->stocks->first();
                            $currentCostPrice = ($storeStockRecord && $storeStockRecord->cost_price !== null) ? $storeStockRecord->cost_price : $product->cost_price;
                            $currentSellingPrice = ($storeStockRecord && $storeStockRecord->selling_price !== null) ? $storeStockRecord->selling_price : $product->selling_price;
                            $margin = $currentSellingPrice - $currentCostPrice;
                            $currentStock = $storeStockRecord ? $storeStockRecord->stock : 0;
                            $minStock = $storeStockRecord ? $storeStockRecord->min_stock : 5;
                        @endphp
                        <tr class="hover:bg-indigo-50/40 transition">
                            <td class="py-3 px-3 min-w-[140px]">
                                <div class="font-extrabold text-slate-800 text-xs leading-snug">{{ $product->name }}</div>
                                <div class="flex items-center space-x-1 mt-1">
                                    <span class="text-[10px] font-mono text-slate-400">{{ $product->code ?? '-' }}</span>
                                    <span class="px-1.5 py-0.5 rounded font-black uppercase text-[9px] {{ $product->type === 'digital' ? 'bg-blue-100 text-blue-700' : 'bg-emerald-100 text-emerald-700' }}">
                                        {{ $product->type === 'digital' ? 'Digital' : 'Fisik' }}
                                    </span>
                                </div>
                            </td>
                            <td class="py-3 px-3">
                                <span class="px-2 py-1 rounded-lg bg-slate-100 text-slate-700 font-bold text-[10px] border border-slate-200 inline-block whitespace-nowrap">
                                    @if($parentCat)
                                        <span class="text-slate-400 font-normal">{{ $parentCat->name }} &rsaquo;</span>
                                    @endif
                                    <span class="text-indigo-700 font-extrabold">{{ $currentCatObj->name ?? 'Tanpa Kategori' }}</span>
                                </span>
                            </td>
                            <td class="py-3 px-3 text-right whitespace-nowrap">
                                <div class="text-[10px] text-slate-400 font-mono">M: Rp {{ number_format($currentCostPrice, 0, ',', '.') }}</div>
                                <div class="font-black text-indigo-700 font-mono text-xs mt-0.5">J: Rp {{ number_format($currentSellingPrice, 0, ',', '.') }}</div>
                            </td>
                            <td class="py-3 px-3 text-right font-bold font-mono text-xs whitespace-nowrap {{ $margin > 0 ? 'text-emerald-600' : 'text-rose-500' }}">
                                +Rp {{ number_format($margin, 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-3 text-center font-bold text-xs whitespace-nowrap">
                                @if($product->type === 'physical')
                                    <span class="{{ $currentStock <= $minStock ? 'text-rose-600 font-black animate-pulse' : 'text-slate-800' }}">
                                        {{ $currentStock }} Pcs
                                    </span>
                                @else
                                    <span class="text-slate-400 font-mono text-base">∞</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-center whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $product->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                    {{ $product->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="py-3 px-3 text-center whitespace-nowrap">
                                <a href="{{ route('products.edit', $product->id) }}" class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold px-3.5 py-1.5 rounded-xl shadow-xs transition inline-flex items-center space-x-1.5">
                                    <i class="fa-solid fa-pen-to-square text-xs"></i>
                                    <span>Edit</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-400">
                                <i class="fa-solid fa-box-open text-4xl mb-2 text-slate-300 block"></i>
                                <p class="text-xs font-bold text-slate-500">Belum ada data produk yang sesuai.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <!-- FOOTER PAGINASI TERANG & RINGKAS -->
        <div id="index_pagination_container" class="p-3 border-t border-slate-100 bg-slate-50 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs font-semibold text-slate-600">
            <!-- SELECT PER PAGE -->
            <div class="flex items-center space-x-2">
                <span>Tampilkan</span>
                <select id="index_items_per_page" onchange="changeIndexPerPage(this.value)" class="bg-white border border-slate-200 rounded-xl px-2 py-1 font-bold text-slate-800 focus:outline-none focus:border-indigo-500 cursor-pointer">
                    <option value="10" {{ request('per_page') == 10 ? 'selected' : '' }}>10</option>
                    <option value="25" {{ request('per_page', 25) == 25 ? 'selected' : '' }}>25</option>
                    <option value="50" {{ request('per_page') == 50 ? 'selected' : '' }}>50</option>
                    <option value="100" {{ request('per_page') == 100 ? 'selected' : '' }}>100</option>
                </select>
                <span>baris per halaman</span>
            </div>

            <!-- TEKS INFO ITEM -->
            <div id="index_pagination_info" class="text-slate-500 font-medium text-[11px] sm:text-xs">
                Menampilkan {{ $products->firstItem() ?? 0 }} - {{ $products->lastItem() ?? 0 }} dari {{ $products->total() }} produk
            </div>

            <!-- TOMBOL PAGINASI RINGKAS -->
            <div id="index_pagination_buttons" class="flex items-center space-x-1 shrink-0">
                @if ($products->hasPages())
                    <nav role="navigation" aria-label="Pagination Navigation" class="flex items-center space-x-1">
                        {{-- Previous Page Link --}}
                        @if ($products->onFirstPage())
                            <span class="px-2.5 py-1.5 rounded-xl border border-slate-200 bg-slate-100 text-slate-400 text-xs font-bold opacity-50 cursor-not-allowed">
                                <i class="fa-solid fa-chevron-left text-[10px]"></i>
                            </span>
                        @else
                            <a href="{{ $products->previousPageUrl() }}" class="px-2.5 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 text-xs font-bold transition">
                                <i class="fa-solid fa-chevron-left text-[10px]"></i>
                            </a>
                        @endif

                        {{-- Pagination Elements --}}
                        @foreach ($products->getUrlRange(max(1, $products->currentPage() - 1), min($products->lastPage(), $products->currentPage() + 1)) as $page => $url)
                            @if ($page == $products->currentPage())
                                <span class="px-3 py-1.5 rounded-xl bg-indigo-600 text-white text-xs font-extrabold shadow-xs shadow-indigo-200">
                                    {{ $page }}
                                </span>
                            @else
                                <a href="{{ $url }}" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 text-xs font-bold transition">
                                    {{ $page }}
                                </a>
                            @endif
                        @endforeach

                        {{-- Next Page Link --}}
                        @if ($products->hasMorePages())
                            <a href="{{ $products->nextPageUrl() }}" class="px-2.5 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 text-xs font-bold transition">
                                <i class="fa-solid fa-chevron-right text-[10px]"></i>
                            </a>
                        @else
                            <span class="px-2.5 py-1.5 rounded-xl border border-slate-200 bg-slate-100 text-slate-400 text-xs font-bold opacity-50 cursor-not-allowed">
                                <i class="fa-solid fa-chevron-right text-[10px]"></i>
                            </span>
                        @endif
                    </nav>
                @endif
            </div>
        </div>
    </div>
</div>

<script>
    function changeIndexPerPage(val) {
        let url = new URL(window.location.href);
        url.searchParams.set('per_page', val);
        url.searchParams.set('page', 1);
        window.location.href = url.toString();
    }
</script>
@endsection