@php
    $currentCategory = request('category', 'all');
@endphp

<!-- TAB KATEGORI UTAMA (HANYA PRODUK FISIK) -->
<div class="bg-white p-2.5 rounded-2xl border border-slate-200 shadow-sm flex items-center space-x-2 overflow-x-auto no-scrollbar">
    
    <!-- TAB SEMUA BARANG FISIK -->
    <a href="{{ route('products.restock.index', array_merge(request()->except(['category', 'sub_filter', 'page']), ['category' => 'all'])) }}" 
       class="category-tab {{ $currentCategory === 'all' ? 'bg-indigo-600 text-white shadow-md shadow-indigo-200 font-extrabold' : 'bg-slate-50 text-gray-700 hover:bg-slate-100 font-bold border border-slate-200/60' }} px-4 sm:px-5 py-2.5 sm:py-3 rounded-xl text-xs sm:text-sm transition flex items-center space-x-2 shrink-0 whitespace-nowrap cursor-pointer">
        <i class="fa-solid fa-border-all text-xs sm:text-sm"></i>
        <span>Semua Barang Fisik ({{ $stocks->total() }})</span>
    </a>

    <!-- TAB VOUCHER INTERNET -->
    <a href="{{ route('products.restock.index', array_merge(request()->except(['category', 'sub_filter', 'page']), ['category' => 'voucher'])) }}" 
       class="category-tab {{ $currentCategory === 'voucher' ? 'bg-indigo-600 text-white shadow-md shadow-indigo-200 font-extrabold' : 'bg-slate-50 text-gray-700 hover:bg-slate-100 font-bold border border-slate-200/60' }} px-4 sm:px-5 py-2.5 sm:py-3 rounded-xl text-xs sm:text-sm transition flex items-center space-x-2 shrink-0 whitespace-nowrap cursor-pointer">
        <i class="fa-solid fa-ticket text-blue-500 text-xs sm:text-sm"></i>
        <span>Voucher Internet</span>
    </a>

    <!-- TAB KARTU PERDANA -->
    <a href="{{ route('products.restock.index', array_merge(request()->except(['category', 'sub_filter', 'page']), ['category' => 'perdana'])) }}" 
       class="category-tab {{ $currentCategory === 'perdana' ? 'bg-indigo-600 text-white shadow-md shadow-indigo-200 font-extrabold' : 'bg-slate-50 text-gray-700 hover:bg-slate-100 font-bold border border-slate-200/60' }} px-4 sm:px-5 py-2.5 sm:py-3 rounded-xl text-xs sm:text-sm transition flex items-center space-x-2 shrink-0 whitespace-nowrap cursor-pointer">
        <i class="fa-solid fa-sim-card text-rose-500 text-xs sm:text-sm"></i>
        <span>Kartu Perdana</span>
    </a>

    <!-- TAB AKSESORIS HP -->
    <a href="{{ route('products.restock.index', array_merge(request()->except(['category', 'sub_filter', 'page']), ['category' => 'aksesoris'])) }}" 
       class="category-tab {{ $currentCategory === 'aksesoris' ? 'bg-indigo-600 text-white shadow-md shadow-indigo-200 font-extrabold' : 'bg-slate-50 text-gray-700 hover:bg-slate-100 font-bold border border-slate-200/60' }} px-4 sm:px-5 py-2.5 sm:py-3 rounded-xl text-xs sm:text-sm transition flex items-center space-x-2 shrink-0 whitespace-nowrap cursor-pointer">
        <i class="fa-solid fa-plug text-purple-500 text-xs sm:text-sm"></i>
        <span>Aksesoris HP</span>
    </a>

</div>