<div class="lg:col-span-7 xl:col-span-8 flex flex-col h-[calc(100vh-120px)] space-y-4">
    
    <!-- HEADER & SEARCH BAR -->
    @include('pos.partials.catalog.header-search')

    <!-- AREA NAVIGATION GRID & PRODUCTS -->
    <div class="flex-1 overflow-y-auto pr-1">
        <!-- LEVEL 1: GRID KATEGORI UTAMA -->
        @include('pos.partials.catalog.main-categories')

        <!-- LEVEL 2 & 3: GRID BRAND / OPERATOR / BANK / SUB-AKSESORIS / MEREK HP -->
        @include('pos.partials.catalog.sub-providers')
        @include('pos.partials.catalog.hp-brands')

        <!-- LEVEL 4: GRID TIPE MODEL HP -->
        @include('pos.partials.catalog.hp-models')

        <!-- LEVEL 5: GRID VARIAN ANTIGORES & CASING -->
        @include('pos.partials.catalog.variant-types')

        <!-- LEVEL 6: GRID KATALOG PRODUK REAL / GENERAL -->
        @include('pos.partials.catalog.products-grid')
    </div>

</div>

<!-- INJEKSI CONFIG LARAVEL KE JAVASCRIPT -->
<script>
    window.CATALOG_CONFIG = {
        ANTIGORES_HP_MODELS: @json(config('catalog.antigores_models')),
        CASING_HP_MODELS: @json(config('catalog.casing_models')),
        ACCESSORY_BRANDS: @json(config('catalog.accessory_brands'))
    };
</script>

<!-- INCLUDE BLADE TEMPLATES UNTUK KLONING DYNAMIC CARDS VIA JS -->
@include('pos.partials.catalog.templates.product-cards')