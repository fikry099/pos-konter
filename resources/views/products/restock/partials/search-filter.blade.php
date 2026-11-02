@php
    $currentCategory = request('category', 'all');
    $currentSub = request('sub_filter', '');

    $subFilterConfigs = [
        'all' => [
            'label' => 'Filter Cepat:',
            'items' => [
                ['name' => 'Semua', 'key' => ''],
                ['name' => 'Voucher', 'key' => 'voucher'],
                ['name' => 'Perdana', 'key' => 'perdana'],
                ['name' => 'Proteksi', 'key' => 'proteksi'],
                ['name' => 'Power', 'key' => 'power'],
                ['name' => 'Audio', 'key' => 'audio'],
                ['name' => 'Penyimpanan', 'key' => 'penyimpanan'],
            ]
        ],
        'voucher' => [
            'label' => 'Operator Voucher:',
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
            'label' => 'Operator Perdana:',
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
            'label' => 'Sub Kategori Aksesoris:',
            'items' => [
                ['name' => 'Semua Aksesoris', 'key' => ''],
                ['name' => 'Proteksi', 'key' => 'proteksi'],
                ['name' => 'Power', 'key' => 'power'],
                ['name' => 'Audio', 'key' => 'audio'],
                ['name' => 'Penyimpanan', 'key' => 'penyimpanan'],
                ['name' => 'Mount & Stand', 'key' => 'mount'],
            ]
        ],
    ];

    $activeConfig = $subFilterConfigs[$currentCategory] ?? $subFilterConfigs['all'];
@endphp

<!-- BAR PENCARIAN & SUB-FILTER DINAMIS -->
<div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm space-y-3">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
        
        <!-- SUB-FILTER PILLS DINAMIS -->
        <div class="flex items-center space-x-2 overflow-x-auto w-full sm:w-auto pb-1 sm:pb-0 no-scrollbar min-w-0">
            <span class="text-[11px] sm:text-xs text-gray-400 font-bold uppercase tracking-wider shrink-0 mr-1" id="filter_label">
                {{ $activeConfig['label'] }}
            </span>
            <div id="provider_pills_container" class="flex items-center space-x-2 shrink-0">
                @foreach($activeConfig['items'] as $item)
                    @php
                        $isSelected = strtolower($currentSub) === strtolower($item['key']);
                        $pillUrl = route('products.restock.index', array_merge(request()->except(['sub_filter', 'page']), ['sub_filter' => $item['key']]));
                    @endphp
                    <a href="{{ $pillUrl }}" 
                       class="prov-pill {{ $isSelected ? 'bg-indigo-100 text-indigo-800 border border-indigo-200 font-bold' : 'bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold' }} text-[11px] px-3 py-1 rounded-lg shrink-0 transition whitespace-nowrap cursor-pointer">
                        {{ $item['name'] }}
                    </a>
                @endforeach
            </div>
        </div>

        <!-- SEARCH INPUT -->
        <div class="relative w-full sm:w-72 md:w-80 shrink-0">
            <input type="text" 
                   id="search_product_input" 
                   value="{{ request('search') }}" 
                   oninput="handleSearchInput(this.value)" 
                   placeholder="Cari nama produk / kode SKU..." 
                   class="w-full pl-10 pr-4 py-2.5 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:bg-white font-medium transition">
            <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-3 text-gray-400 text-xs sm:text-sm"></i>
        </div>

    </div>
</div>