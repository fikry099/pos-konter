<!-- TEMPLATE KARTU TIPE HP (LEVEL 4) -->
<template id="tpl-hp-model-card">
    <div class="hp-model-item bg-white rounded-2xl p-3.5 border border-slate-200/80 shadow-2xs hover:shadow-sm hover:border-indigo-500 cursor-pointer transition active:scale-97 flex items-center space-x-3 group">
        <div class="w-9 h-9 rounded-xl bg-indigo-50/80 flex items-center justify-center shrink-0 group-hover:bg-indigo-600 transition">
            <i class="fa-solid fa-mobile-screen text-indigo-600 text-sm group-hover:text-white transition"></i>
        </div>
        <div class="min-w-0 flex-1">
            <h4 class="model-name font-extrabold text-slate-800 text-xs sm:text-sm truncate group-hover:text-indigo-600 transition leading-tight"></h4>
            <span class="text-[10px] text-slate-400 font-medium block truncate mt-0.5">Pilih Varian &rarr;</span>
        </div>
    </div>
</template>

<!-- TEMPLATE KARTU VARIAN ANTIGORES & CASING (LEVEL 5) -->
<template id="tpl-variant-card">
    <div class="variant-card rounded-3xl p-5 border shadow-sm transition flex flex-col justify-between items-center text-center space-y-3 group">
        <div class="w-full flex items-center justify-between">
            <span class="model-badge text-[10px] uppercase font-extrabold px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-600 truncate max-w-[130px]"></span>
            <span class="stock-badge text-[10px] px-2.5 py-0.5 rounded-full"></span>
        </div>

        <div class="img-wrapper w-14 h-14 flex items-center justify-center group-hover:scale-110 transition shrink-0">
            <img src="" alt="" class="variant-img w-full h-full object-contain">
        </div>

        <div>
            <h4 class="variant-name font-extrabold text-slate-800 text-sm group-hover:text-indigo-600 transition"></h4>
            <p class="variant-desc text-[11px] text-slate-400 mt-0.5"></p>
        </div>

        <div class="w-full pt-1 border-t border-slate-100">
            <div class="variant-price text-sm font-black text-indigo-700 mb-2"></div>
            <button type="button" class="action-btn w-full text-xs font-bold py-2 rounded-xl transition flex items-center justify-center space-x-1">
                <i class="btn-icon fa-solid text-[10px]"></i>
                <span class="btn-text"></span>
            </button>
        </div>
    </div>
</template>

<!-- TEMPLATE KARTU KUSTOM NOMINAL (PULSA/BANK) -->
<template id="tpl-custom-amount-card">
    <div id="card_custom_amount" 
         class="product-item bg-gradient-to-br from-indigo-600 to-indigo-700 text-white rounded-2xl shadow-md hover:shadow-indigo-200 p-3.5 flex flex-col justify-between transition cursor-pointer active:scale-98 group">
        <div>
            <div class="flex items-center justify-between mb-2">
                <span class="text-[10px] uppercase font-extrabold px-2 py-0.5 rounded-full bg-white/20 text-white backdrop-blur-sm">Kustom</span>
                <i class="fa-solid fa-pen-to-square text-xs text-indigo-200"></i>
            </div>
            <h4 class="font-extrabold text-white text-xs md:text-sm line-clamp-2 mb-1 leading-snug">Nominal Bebas / Lainnya</h4>
            <p class="text-[11px] text-indigo-100 mb-2">Contoh: Rp 7.000, Rp 11.000, Rp 23.000, dll</p>
        </div>
        <div>
            <div class="text-xs font-semibold text-indigo-200 mb-2">Rp Bebas + Admin/Margin</div>
            <button type="button" class="w-full bg-white text-indigo-700 hover:bg-indigo-50 text-xs font-black py-2.5 rounded-xl transition flex items-center justify-center space-x-1.5 shadow-sm active:scale-95">
                <i class="fa-solid fa-keyboard text-xs"></i>
                <span>Input Nominal</span>
            </button>
        </div>
    </div>
</template>

<!-- TEMPLATE KARTU PRODUK REAL SERVER (LEVEL 6) -->
<template id="tpl-product-card">
    <div class="product-item rounded-2xl shadow-sm border border-gray-200/90 p-3.5 flex flex-col justify-between transition group">
        <div>
            <div class="flex items-center justify-between mb-2">
                <span class="type-badge text-[10px] uppercase font-bold px-2.5 py-0.5 rounded-full"></span>
                <span class="stock-badge text-[11px] font-semibold"></span>
            </div>
            <h4 class="product-name font-bold text-gray-800 text-xs md:text-sm line-clamp-2 mb-1 group-hover:text-indigo-600 transition leading-snug"></h4>
            <p class="product-code text-[11px] text-gray-400 mb-2 font-mono"></p>
        </div>

        <div>
            <div class="product-price text-sm md:text-base font-black text-indigo-700 mb-2"></div>
            <button type="button" class="action-btn w-full text-xs font-bold py-2.5 rounded-xl transition flex items-center justify-center space-x-1.5 shadow-sm active:scale-95">
                <i class="btn-icon fa-solid text-xs"></i>
                <span class="btn-text"></span>
            </button>
        </div>
    </div>
</template>