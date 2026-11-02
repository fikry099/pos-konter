@extends('layouts.app')

@push('styles')
<!-- CDN SWEETALERT2 CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
@endpush

@section('content')
<div class="space-y-3.5 pb-16">

    <!-- 1. HEADER HALAMAN & TOMBOL MODAL RESTOK -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white p-4 rounded-2xl border border-slate-200 shadow-xs">
        <div>
            <h1 class="text-base sm:text-xl font-black text-slate-800 flex items-center">
                <i class="fa-solid fa-boxes-packing text-indigo-600 mr-2 text-lg sm:text-xl"></i> Restok Produk & Barang Masuk
            </h1>
            <p class="text-[11px] sm:text-xs text-slate-500 font-medium mt-0.5">
                Update kuantitas stok barang masuk cabang <span class="font-bold text-indigo-600">{{ auth()->user()->store?->name ?? 'Toko' }}</span> tanpa mengubah harga katalog
            </p>
        </div>

        <!-- TOMBOL AKSI KANAN (EKSPOR & RESTOK) -->
        <div class="flex items-center gap-2 shrink-0">
            <!-- TOMBOL EKSPOR EXCEL DENGAN PARAMETER FILTER DINAMIS -->
            <a href="#" id="export_excel_btn" onclick="triggerExportExcel(event)" class="bg-emerald-600 hover:bg-emerald-700 active:scale-95 text-white text-xs px-4 py-2 rounded-xl font-extrabold transition shadow-md shadow-emerald-200 flex items-center space-x-1.5 cursor-pointer whitespace-nowrap">
                <i class="fa-solid fa-file-excel text-xs"></i>
                <span>Ekspor Excel</span>
            </a>

            <!-- TOMBOL MODAL RESTOK -->
            <button type="button" onclick="openRestockModal()" class="bg-indigo-600 hover:bg-indigo-700 active:scale-95 text-white text-xs px-4 py-2 rounded-xl font-extrabold transition shadow-md shadow-indigo-200 flex items-center space-x-1.5 cursor-pointer whitespace-nowrap">
                <i class="fa-solid fa-plus text-xs"></i>
                <span>Restok Produk</span>
            </button>
        </div>
    </div>

    <!-- NOTIFIKASI SUKSES / ERROR (DARI SESSION) -->
    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 p-3 rounded-xl text-xs font-bold flex items-center space-x-2 shadow-xs">
            <i class="fa-solid fa-circle-check text-sm text-emerald-600"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <!-- 2. TAB KATEGORI UTAMA -->
    @include('products.restock.partials.category-tabs')

    <!-- 3. BAR PENCARIAN & SUB-FILTER DINAMIS -->
    @include('products.restock.partials.search-filter')

    <!-- 4. TABEL KATALOG PRODUK -->
    @include('products.restock.partials.product-table')

    <!-- 5. CONTAINER PAGINASI (SERVER-SIDE LARAVEL PAGINATOR CUSTOM TERANG) -->
    <div id="pagination_container" class="bg-white p-3.5 rounded-2xl border border-slate-200 shadow-xs flex flex-col sm:flex-row items-center justify-between gap-3 text-xs font-semibold text-slate-600">
        <!-- SELECT PER PAGE -->
        <div class="flex items-center space-x-2">
            <span>Tampilkan</span>
            <select id="items_per_page" onchange="changePerPage(this.value)" class="bg-slate-50 border border-slate-200 rounded-xl px-2 py-1 font-bold text-slate-800 focus:outline-none focus:border-indigo-500 cursor-pointer">
                <option value="10" {{ request('per_page') == 10 ? 'selected' : '' }}>10</option>
                <option value="25" {{ request('per_page', 25) == 25 ? 'selected' : '' }}>25</option>
                <option value="50" {{ request('per_page') == 50 ? 'selected' : '' }}>50</option>
                <option value="100" {{ request('per_page') == 100 ? 'selected' : '' }}>100</option>
            </select>
            <span>baris per halaman</span>
        </div>

        <!-- INFO TEKS HANYA SATU (BAHASA INDONESIA) -->
        <div id="pagination_info" class="text-slate-500 font-medium text-[11px] sm:text-xs">
            Menampilkan {{ $stocks->firstItem() ?? 0 }} - {{ $stocks->lastItem() ?? 0 }} dari {{ $stocks->total() }} item
        </div>

        <!-- TOMBOL ANGKA PAGINASI RINGKAS & TERANG -->
        <div id="pagination_buttons" class="flex items-center space-x-1 shrink-0">
            @if ($stocks->hasPages())
                <nav role="navigation" aria-label="Pagination Navigation" class="flex items-center space-x-1">
                    {{-- Previous Page Link --}}
                    @if ($stocks->onFirstPage())
                        <span class="px-2.5 py-1.5 rounded-xl border border-slate-200 bg-slate-100 text-slate-400 text-xs font-bold opacity-50 cursor-not-allowed">
                            <i class="fa-solid fa-chevron-left text-[10px]"></i>
                        </span>
                    @else
                        <a href="{{ $stocks->previousPageUrl() }}" class="px-2.5 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 text-xs font-bold transition">
                            <i class="fa-solid fa-chevron-left text-[10px]"></i>
                        </a>
                    @endif

                    {{-- Pagination Elements --}}
                    @foreach ($stocks->getUrlRange(max(1, $stocks->currentPage() - 1), min($stocks->lastPage(), $stocks->currentPage() + 1)) as $page => $url)
                        @if ($page == $stocks->currentPage())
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
                    @if ($stocks->hasMorePages())
                        <a href="{{ $stocks->nextPageUrl() }}" class="px-2.5 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 text-xs font-bold transition">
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
@endsection

@push('scripts')
<!-- CDN SWEETALERT2 JS -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- MODAL POPUP RESTOK -->
@include('products.restock.partials.restock-modal')

<script>
    // FUNGSI GANTI PER PAGE VIA URL
    function changePerPage(val) {
        let url = new URL(window.location.href);
        url.searchParams.set('per_page', val);
        url.searchParams.set('page', 1);
        window.location.href = url.toString();
    }

    // SUBMIT FORM SEARCH SINKRON URL
    let searchTimeout = null;
    function handleSearchInput(val) {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            let url = new URL(window.location.href);
            if (val.trim()) {
                url.searchParams.set('search', val.trim());
            } else {
                url.searchParams.delete('search');
            }
            url.searchParams.set('page', 1);
            window.location.href = url.toString();
        }, 600);
    }

    // --- FUNGSI SUBMIT RESTOK VIA AJAX MENGGUNAKAN SWEETALERT2 ---
    function submitRestockFormAjax(e) {
        if (e) e.preventDefault();

        const formElement = document.getElementById('restock_form');
        const btnSubmit = formElement.querySelector('button[type="submit"]');
        const originalBtnText = btnSubmit ? btnSubmit.innerHTML : 'Simpan Tambahan Stok';

        if (btnSubmit) {
            btnSubmit.disabled = true;
            btnSubmit.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i> Menyimpan...';
        }

        const formData = new FormData(formElement);

        fetch(formElement.action, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
            }
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Gagal memproses restok. Periksa kembali inputan Anda.');
            }
            return response.json();
        })
        .then(data => {
            if (data.success || data.status === 'success') {
                const productId = formData.get('product_id');
                const addedQty = parseInt(formData.get('quantity') || formData.get('qty_add') || 0, 10);

                updateTableRowStock(productId, addedQty, data.new_stock);
                closeRestockModal();

                Swal.fire({
                    icon: 'success',
                    title: 'Restok Berhasil!',
                    text: data.message || 'Stok produk berhasil ditambahkan.',
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true,
                    customClass: {
                        popup: 'rounded-2xl font-sans'
                    }
                });

                formElement.reset();
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal Restok',
                    text: data.message || 'Gagal memperbarui stok produk.',
                    customClass: { popup: 'rounded-2xl font-sans' }
                });
            }
        })
        .catch(err => {
            console.error('Error Restock AJAX:', err);
            Swal.fire({
                icon: 'error',
                title: 'Terjadi Kesalahan',
                text: err.message || 'Sistem mengalami kendala saat menyimpan stok.',
                customClass: { popup: 'rounded-2xl font-sans' }
            });
        })
        .finally(() => {
            if (btnSubmit) {
                btnSubmit.disabled = false;
                btnSubmit.innerHTML = originalBtnText;
            }
        });
    }

    // UPDATE ANGKA STOK DI TABEL SECARA REALTIME SESUAI ID PRODUK
    function updateTableRowStock(productId, addedQty, serverNewStock = null) {
        const stockValEl = document.getElementById(`stock-val-${productId}`);
        const stockBadgeEl = document.getElementById(`stock-badge-${productId}`);

        if (stockValEl && stockBadgeEl) {
            let currentStock = parseInt(stockValEl.innerText.trim(), 10) || 0;
            let finalStock = (serverNewStock !== null && serverNewStock !== undefined) ? serverNewStock : (currentStock + addedQty);
            
            stockValEl.innerText = finalStock;
            stockBadgeEl.setAttribute('data-stock', finalStock);

            stockBadgeEl.classList.remove('bg-slate-100', 'text-slate-800', 'border-slate-200');
            stockBadgeEl.classList.add('bg-emerald-500', 'text-white', 'border-emerald-600', 'scale-110');

            setTimeout(() => {
                stockBadgeEl.classList.remove('bg-emerald-500', 'text-white', 'border-emerald-600', 'scale-110');
                stockBadgeEl.classList.add('bg-slate-100', 'text-slate-800', 'border-slate-200');
            }, 1800);
        }

        const modalOpt = document.querySelector(`.modal-product-option[value="${productId}"]`);
        if (modalOpt) {
            let currentModalStock = parseInt(modalOpt.getAttribute('data-stock') || 0, 10);
            let newModalStock = (serverNewStock !== null && serverNewStock !== undefined) ? serverNewStock : (currentModalStock + addedQty);
            modalOpt.setAttribute('data-stock', newModalStock);
        }
    }

    // --- LOGIKA CASCADE HIRARKI KATEGORI DI MODAL RESTOK ---
    function openRestockModal(productId = null, catId = null, parentId = null, grandParentId = null) {
        const modal = document.getElementById('restock_modal');
        const mainSelect = document.getElementById('modal_main_category');
        const subL1Select = document.getElementById('modal_sub_l1_select');
        const subL2Select = document.getElementById('modal_sub_l2_select');
        const productSelect = document.getElementById('modal_product_select');

        mainSelect.value = '';
        subL1Select.value = '';
        subL2Select.value = '';
        productSelect.value = '';
        
        document.getElementById('modal_sub_l1_container').classList.add('hidden');
        document.getElementById('modal_sub_l2_container').classList.add('hidden');
        document.getElementById('modal_product_container').classList.add('hidden');
        document.getElementById('current_stock_badge_container').classList.add('hidden');
        productSelect.removeAttribute('required');

        if (productId) {
            let mainCatId = grandParentId ? grandParentId : (parentId ? parentId : catId);
            
            if (mainCatId) {
                mainSelect.value = mainCatId;
                handleModalMainCategoryChange();
                
                if (parentId && parentId !== mainCatId) {
                    subL1Select.value = parentId;
                    handleModalSubL1Change();
                } else if (catId !== mainCatId) {
                    subL1Select.value = catId;
                    handleModalSubL1Change();
                }

                if (grandParentId && catId) {
                    subL2Select.value = catId;
                    handleModalSubL2Change();
                }
            } else {
                document.getElementById('modal_product_container').classList.remove('hidden');
                document.querySelectorAll('.modal-product-option').forEach(opt => opt.classList.remove('hidden'));
            }

            productSelect.value = productId;
            productSelect.setAttribute('required', 'required');
            updateProductStockBadge();
        }
        
        modal.classList.remove('hidden');
    }

    function closeRestockModal() {
        document.getElementById('restock_modal').classList.add('hidden');
    }

    function handleModalMainCategoryChange() {
        let mainSelect = document.getElementById('modal_main_category');
        let parentId = String(mainSelect.value);
        let selectedOption = mainSelect.options[mainSelect.selectedIndex];
        let catName = selectedOption ? (selectedOption.getAttribute('data-name') || '') : '';

        let subL1Container = document.getElementById('modal_sub_l1_container');
        let subL1Select = document.getElementById('modal_sub_l1_select');
        let subL1Label = document.getElementById('modal_sub_l1_label');
        
        let subL2Container = document.getElementById('modal_sub_l2_container');
        let subL2Select = document.getElementById('modal_sub_l2_select');
        let productContainer = document.getElementById('modal_product_container');

        subL1Select.value = '';
        subL2Select.value = '';
        subL2Container.classList.add('hidden');
        productContainer.classList.add('hidden');
        document.getElementById('current_stock_badge_container').classList.add('hidden');

        if (!parentId) {
            subL1Container.classList.add('hidden');
            return;
        }

        if (catName.includes('pulsa') || catName.includes('paket') || catName.includes('voucher') || catName.includes('perdana')) {
            subL1Label.innerHTML = '2. Pilih Provider <span class="text-rose-500">*</span>';
        } else {
            subL1Label.innerHTML = '2. Sub-Kategori / Jenis <span class="text-rose-500">*</span>';
        }

        let l1Options = subL1Select.querySelectorAll('.modal-sub-l1-option');
        let hasChild = false;

        l1Options.forEach(opt => {
            if (String(opt.getAttribute('data-parent')) === parentId) {
                opt.classList.remove('hidden');
                hasChild = true;
            } else {
                opt.classList.add('hidden');
            }
        });

        if (hasChild) {
            subL1Container.classList.remove('hidden');
        } else {
            subL1Container.classList.add('hidden');
            showModalProducts(parentId, '', '');
        }
    }

    function handleModalSubL1Change() {
        let mainId = String(document.getElementById('modal_main_category').value);
        let subL1Select = document.getElementById('modal_sub_l1_select');
        let subL1Id = String(subL1Select.value);

        let subL2Container = document.getElementById('modal_sub_l2_container');
        let subL2Select = document.getElementById('modal_sub_l2_select');
        let productContainer = document.getElementById('modal_product_container');

        subL2Select.value = '';
        productContainer.classList.add('hidden');
        document.getElementById('current_stock_badge_container').classList.add('hidden');

        if (subL1Id) {
            let l2Options = subL2Select.querySelectorAll('.modal-sub-l2-option');
            let hasChild = false;

            l2Options.forEach(opt => {
                if (String(opt.getAttribute('data-parent')) === subL1Id) {
                    opt.classList.remove('hidden');
                    hasChild = true;
                } else {
                    opt.classList.add('hidden');
                }
            });

            if (hasChild) {
                subL2Container.classList.remove('hidden');
            } else {
                subL2Container.classList.add('hidden');
                showModalProducts(mainId, subL1Id, '');
            }
        } else {
            subL2Container.classList.add('hidden');
        }
    }

    function handleModalSubL2Change() {
        let mainId = String(document.getElementById('modal_main_category').value);
        let subL1Id = String(document.getElementById('modal_sub_l1_select').value);
        let subL2Id = String(document.getElementById('modal_sub_l2_select').value);

        if (subL2Id) {
            showModalProducts(mainId, subL1Id, subL2Id);
        } else {
            document.getElementById('modal_product_container').classList.add('hidden');
            document.getElementById('current_stock_badge_container').classList.add('hidden');
        }
    }

    function showModalProducts(mainId, subL1Id, subL2Id) {
        let productContainer = document.getElementById('modal_product_container');
        let productSelect = document.getElementById('modal_product_select');
        let productOptions = document.querySelectorAll('.modal-product-option');

        productSelect.value = '';
        let hasMatchingProduct = false;

        productOptions.forEach(opt => {
            let catId = String(opt.getAttribute('data-category-id'));
            let parentId = String(opt.getAttribute('data-parent-id'));
            let grandParentId = String(opt.getAttribute('data-grandparent-id'));

            let isMatch = false;

            if (subL2Id) {
                isMatch = (catId === subL2Id);
            } else if (subL1Id) {
                isMatch = (catId === subL1Id || parentId === subL1Id);
            } else if (mainId) {
                isMatch = (catId === mainId || parentId === mainId || grandParentId === mainId);
            }

            if (isMatch) {
                opt.classList.remove('hidden');
                hasMatchingProduct = true;
            } else {
                opt.classList.add('hidden');
            }
        });

        if (hasMatchingProduct) {
            productContainer.classList.remove('hidden');
            productSelect.setAttribute('required', 'required');
        } else {
            productContainer.classList.add('hidden');
            productSelect.removeAttribute('required');
        }
    }

    function updateProductStockBadge() {
        let productSelect = document.getElementById('modal_product_select');
        let selectedOption = productSelect.options[productSelect.selectedIndex];
        let badgeContainer = document.getElementById('current_stock_badge_container');
        let stockCountEl = document.getElementById('current_stock_count');

        if (selectedOption && selectedOption.value) {
            let stock = selectedOption.getAttribute('data-stock') || 0;
            stockCountEl.innerText = stock;
            badgeContainer.classList.remove('hidden');
        } else {
            badgeContainer.classList.add('hidden');
        }
    }

    function triggerExportExcel(e) {
        e.preventDefault();
        
        let urlParams = new URLSearchParams(window.location.search);
        let baseUrl = "{{ route('restocks.export_excel') }}";
        
        let finalUrl = baseUrl + (urlParams.toString() ? '?' + urlParams.toString() : '');
        window.location.href = finalUrl;
    }
</script>
@endpush