// ==========================================
// VARIABLE GLOBAL NAVIGASI KATALOG BERTINGKAT
// ==========================================
let navLevel = 1;
let selectedCategory = '';
let selectedProvider = '';
let selectedHpBrand = '';
let selectedHpBrandName = '';
let selectedHpModel = '';
let selectedAntigoresType = '';
let selectedBrand = 'all';
window.selectedProviderTitle = '';

let posCurrentPage = 1;
let posItemsPerPage = 12;
let posVisibleProducts = [];

// AMBIL DATA DARI CONFIG LARAVEL
const ANTIGORES_HP_MODELS = window.CATALOG_CONFIG?.ANTIGORES_HP_MODELS || {};
const CASING_HP_MODELS = window.CATALOG_CONFIG?.CASING_HP_MODELS || {};
const ACCESSORY_BRANDS = window.CATALOG_CONFIG?.ACCESSORY_BRANDS || {};

function togglePriceFilterVisibility(show) {
    let priceFilter = document.getElementById('price_filter_container');
    let minInput = document.getElementById('filter_min_price');
    let maxInput = document.getElementById('filter_max_price');

    if (priceFilter) {
        if (show) {
            priceFilter.classList.remove('hidden');
            priceFilter.classList.add('flex');
        } else {
            priceFilter.classList.remove('flex');
            priceFilter.classList.add('hidden');
            if (minInput) minInput.value = '';
            if (maxInput) maxInput.value = '';
        }
    }
}

function hideAllCatalogViews() {
    ['view_main_categories', 'view_sub_providers', 'view_hp_brands_grid', 'view_hp_models_grid', 'view_antigores_types_grid', 'view_products_grid'].forEach(id => {
        let el = document.getElementById(id);
        if (el) el.classList.add('hidden');
    });
}

function navigateToSubCategory(catType, title) {
    navLevel = 2;
    selectedCategory = catType.toLowerCase();
    selectedProvider = '';
    selectedHpBrand = '';
    selectedHpBrandName = '';
    selectedHpModel = '';
    selectedAntigoresType = '';

    hideAllCatalogViews();
    document.getElementById('view_sub_providers')?.classList.remove('hidden');
    togglePriceFilterVisibility(false);
    
    let backBtn = document.getElementById('btn_back_category');
    if (backBtn) backBtn.classList.remove('hidden');

    let titleText = document.getElementById('catalog_title_text');
    if (titleText) titleText.innerHTML = '<i class="fa-solid fa-list mr-2 text-indigo-600"></i> Pilih ' + title;

    ['sub_cellular_grid', 'sub_ewallet_grid', 'sub_bank_grid', 'sub_handphone_grid', 'sub_aksesoris_grid'].forEach(g => {
        document.getElementById(g)?.classList.add('hidden');
    });

    let normalizedType = catType.toLowerCase();
    if (normalizedType.includes('handphone') || normalizedType === 'hp') document.getElementById('sub_handphone_grid')?.classList.remove('hidden');
    else if (normalizedType.includes('wallet')) document.getElementById('sub_ewallet_grid')?.classList.remove('hidden');
    else if (normalizedType.includes('bank') || normalizedType.includes('transfer')) document.getElementById('sub_bank_grid')?.classList.remove('hidden');
    else if (normalizedType.includes('aksesoris')) document.getElementById('sub_aksesoris_grid')?.classList.remove('hidden');
    else document.getElementById('sub_cellular_grid')?.classList.remove('hidden');
}

function selectProviderFilter(providerKey, title) {
    let catLower = (selectedCategory || '').toLowerCase();
    let provLower = (providerKey || '').toLowerCase();

    let isAntigoresOrCase = provLower.includes('antigores') || provLower.includes('tempered') || 
                            provLower.includes('hydrogel') || provLower.includes('softcase') || 
                            provLower.includes('casing') || provLower.includes('case');

    if (isAntigoresOrCase) {
        navLevel = 3;
        selectedProvider = provLower;
        window.selectedProviderTitle = title || providerKey;

        document.getElementById('brand_sidebar_container')?.classList.add('hidden');
        hideAllCatalogViews();
        document.getElementById('view_hp_brands_grid')?.classList.remove('hidden');

        let titleText = document.getElementById('catalog_title_text');
        if (titleText) titleText.innerHTML = `<i class="fa-solid fa-mobile-screen mr-2 text-indigo-600"></i> ${window.selectedProviderTitle} - Pilih Merek HP`;

        togglePriceFilterVisibility(false);
        return;
    }

    let isVoucherOrPerdana = catLower.includes('voucher') || catLower.includes('vocer') || catLower.includes('perdana') || catLower.includes('kartu');
    let isBankOrWalletTarget = (catLower.includes('wallet') || catLower.includes('ewallet') || catLower.includes('bank') || catLower.includes('transfer') || ['dana', 'gopay', 'ovo', 'shopee', 'shopeepay', 'linkaja', 'maxim', 'bca', 'bri', 'mandiri', 'bni', 'bsi', 'seabank', 'jago', 'cimb', 'permata', 'danamon', 'btn', 'bpd', 'lainnya'].includes(provLower)) && !provLower.includes('powerbank') && provLower !== 'pb';
    let isPulsaTarget = !isVoucherOrPerdana && (catLower.includes('pulsa') || ['tsel', 'telkomsel', 'isat', 'indosat', 'tri', 'three', '3', 'xl', 'axis', 'smartfren', 'smart', 'by.u'].includes(provLower));

    if (isBankOrWalletTarget || isPulsaTarget) {
        let displayTitle = title || providerKey;
        if ((catLower.includes('bank') || catLower.includes('transfer')) && !displayTitle.toLowerCase().includes('bank')) displayTitle = 'Bank ' + displayTitle;
        else if (isPulsaTarget && !displayTitle.toLowerCase().includes('pulsa')) displayTitle = 'Pulsa ' + displayTitle;
        
        window.selectedProviderTitle = displayTitle;
        openCustomAmountModal(displayTitle);
        return;
    }

    navLevel = 3;
    selectedProvider = providerKey.toLowerCase();
    selectedBrand = 'all';
    window.selectedProviderTitle = title || providerKey;

    hideAllCatalogViews();
    document.getElementById('view_products_grid')?.classList.remove('hidden');

    let brandSidebar = document.getElementById('brand_sidebar_container');
    let isPowerbank   = provLower.includes('powerbank') || provLower.includes('pb');
    let isStorage     = provLower.includes('mmc') || provLower.includes('flashdisk') || provLower.includes('memori') || provLower.includes('memory') || provLower.includes('fd');
    let isHeadset     = provLower.includes('headset') || provLower.includes('earphone') || provLower.includes('tws') || provLower.includes('hf') || provLower.includes('handsfree');
    let isCableData   = provLower.includes('cable') || provLower.includes('kabel') || provLower.includes('aux');
    let isChargerSet  = (provLower.includes('charger') && provLower.includes('set')) || provLower.includes('car-charger') || provLower.includes('adaptor-set');
    let isAdapterHead = provLower.includes('adaptor-kepala') || provLower.includes('kepala') || provLower === 'adaptor' || (provLower.includes('charger') && !provLower.includes('set'));

    if (brandSidebar) {
        if (isPowerbank || isStorage || isHeadset || isCableData || isChargerSet || isAdapterHead) {
            brandSidebar.classList.remove('hidden');
            renderDynamicBrandList(selectedCategory, selectedProvider);
        } else {
            brandSidebar.classList.add('hidden');
        }
    }

    togglePriceFilterVisibility(true);
    let titleText = document.getElementById('catalog_title_text');
    if (titleText) titleText.innerHTML = '<i class="fa-solid fa-boxes-stacked mr-2 text-indigo-600"></i> Produk ' + title;

    fetchProductsFromServer(selectedCategory, selectedProvider);
}

// LEVEL 3 -> LEVEL 4 (MENGGUNAKAN TEMPLATE KLONING)
function selectHpBrandForAcc(brandKey, brandName) {
    navLevel = 4;
    selectedHpBrand = brandKey;
    selectedHpBrandName = brandName;
    
    let provLower = (selectedProvider || '').toLowerCase();
    let isCasing = provLower.includes('casing') || provLower.includes('softcase') || provLower.includes('case');
    let categoryTitle = isCasing ? 'Casing / Softcase' : 'Antigores';

    let titleText = document.getElementById('catalog_title_text');
    if (titleText) titleText.innerHTML = `<i class="fa-solid fa-mobile-screen-button mr-2 text-indigo-600"></i> ${categoryTitle} ${brandName} - Pilih Tipe Model HP`;

    hideAllCatalogViews();
    
    let modelsContainer = document.getElementById('hp_models_container');
    let template = document.getElementById('tpl-hp-model-card');

    if (modelsContainer && template) {
        modelsContainer.innerHTML = '';
        let modelsSource = isCasing ? CASING_HP_MODELS : ANTIGORES_HP_MODELS;
        let models = modelsSource[brandKey] || [`${brandName} Series`];

        models.forEach(modelName => {
            let clone = template.content.cloneNode(true);
            let root = clone.querySelector('.hp-model-item');
            
            root.setAttribute('onclick', `selectHpModelForAcc('${modelName}')`);
            root.setAttribute('data-model-name', modelName.toLowerCase());
            clone.querySelector('.model-name').textContent = modelName;

            modelsContainer.appendChild(clone);
        });
    }

    document.getElementById('view_hp_models_grid')?.classList.remove('hidden');

    let searchInput = document.getElementById('search_product');
    if (searchInput) {
        searchInput.value = '';
        searchInput.placeholder = `Cari tipe ${brandName} (misal: A03, 11)...`;
        searchInput.focus();
    }
}

function selectHpModelForAcc(modelName) {
    navLevel = 5;
    selectedHpModel = modelName;

    let provLower = (selectedProvider || '').toLowerCase();
    let isCasing = provLower.includes('casing') || provLower.includes('softcase') || provLower.includes('case');

    let searchInput = document.getElementById('search_product');
    if (searchInput) {
        searchInput.value = '';
        searchInput.placeholder = 'Cari nama / kode...';
    }

    let titleText = document.getElementById('catalog_title_text');
    if (titleText) {
        let label = isCasing ? 'Casing / Softcase' : 'Antigores';
        titleText.innerHTML = `<i class="fa-solid fa-layer-group mr-2 text-indigo-600"></i> ${modelName} - Pilih Varian ${label}`;
    }

    hideAllCatalogViews();

    let antigoresGrid = document.getElementById('view_antigores_types_grid');
    let container = document.getElementById('antigores_types_container');

    if (antigoresGrid) antigoresGrid.classList.remove('hidden');

    if (container) {
        container.innerHTML = `
            <div class="col-span-full bg-white rounded-3xl p-10 text-center text-indigo-600 border border-indigo-100 shadow-sm">
                <i class="fa-solid fa-circle-notch fa-spin text-3xl mb-3"></i>
                <p class="text-sm font-bold text-slate-700">Memuat varian & stok ${modelName}...</p>
            </div>
        `;
    }

    let cleanModelName = modelName.replace(/\s+\(Baris\s+\d+\)/i, '').trim();
    let catQuery = isCasing ? 'casing' : (selectedCategory || 'antigores');

    fetch(`/pos/products/by-category?category=${encodeURIComponent(catQuery)}&provider=${encodeURIComponent(cleanModelName)}`)
        .then(response => response.json())
        .then(products => {
            if (isCasing) {
                renderSoftcaseVariantsWithStock(products, container);
            } else {
                renderAntigoresVariantsWithStock(products, container);
            }
        })
        .catch(error => {
            console.error('Error fetching variants:', error);
            if (container) {
                container.innerHTML = `
                    <div class="col-span-full bg-white rounded-3xl p-8 text-center text-rose-500 border border-rose-100">
                        <i class="fa-solid fa-triangle-exclamation text-3xl mb-2"></i>
                        <p class="text-sm font-bold">Gagal memuat varian produk.</p>
                    </div>
                `;
            }
        });
}

function renderAntigoresVariantsWithStock(products, container) {
    if (!container) return;
    container.innerHTML = '';

    const variantDefinitions = [
        { key: 'clear', name: 'Clear', tag: '[CLEAR]', desc: 'Bening standar non-full', img: '/img/antigores/clear.png' },
        { key: 'clear-full', name: 'Clear Full', tag: '[CLEAR-FULL]', desc: 'Bening full layar / full glue', img: '/img/antigores/clear.png' },
        { key: 'blue-ray', name: 'Blue Ray', tag: '[BLUE-RAY]', desc: 'Anti sinar biru non-full', img: '/img/antigores/blue-ray.png' },
        { key: 'blue-ray-full', name: 'Blue Ray Full', tag: '[BLUE-RAY-FULL]', desc: 'Anti sinar biru full layar', img: '/img/antigores/blue-ray.png' },
        { key: 'matte', name: 'Matte', tag: '[MATTE]', desc: 'Anti glare / doff & bebas sidik jari', img: '/img/antigores/matte.png' },
        { key: 'anti-spy', name: 'Anti Spy', tag: '[ANTI-SPY]', desc: 'Privacy glass gelap dari samping', img: '/img/antigores/anti-spy.png' }
    ];

    let rawModel = (typeof selectedHpModel !== 'undefined' ? selectedHpModel : '').trim();
    let cleanModel = rawModel.replace(/\s*\([^)]*\)/g, '').trim(); 
    let cleanModelLower = cleanModel.toLowerCase();

    let modelProducts = (products || []).filter(p => {
        let pName = (p.name || '').toLowerCase();
        if (!pName.includes(cleanModelLower)) return false;

        let idx = pName.indexOf(cleanModelLower);
        let afterText = pName.substring(idx + cleanModelLower.length).trim();

        if (!cleanModelLower.endsWith('i') && /^i(\b|\s|[^a-z0-9])/i.test(afterText)) return false;
        if (!cleanModelLower.includes('pro') && /^pro(\b|\s|[^a-z0-9])/i.test(afterText)) return false;

        return true;
    });

    renderVariantCardsFromTemplate(variantDefinitions, modelProducts, cleanModel, container, 'shield-halved');
}

function renderSoftcaseVariantsWithStock(products, container) {
    if (!container) return;
    container.innerHTML = '';

    // PENYESUAIAN PATH & NAMA FILE GAMBAR
    const variantDefinitions = [
        { key: 'choice', name: 'Choice', tag: '[CHOICE]', desc: 'Casing standar ekonomis', img: '/img/case/choice.png' },
        { key: 'carbon', name: 'Carbon', tag: '[CARBON]', desc: 'Tekstur serat karbon elegan', img: '/img/case/carbon.png' },
        { key: 'macaron', name: 'Macaron', tag: '[MACARON]', desc: 'Warna pastel polos lembut', img: '/img/case/macaron.png' },
        { key: 'silikon', name: 'Silikon', tag: '[SILIKON]', desc: 'Bahan TPU elastis & presisi', img: '/img/case/silicon.png' },     // <-- silicon.png
        { key: 'new-case', name: 'New Case', tag: '[NEW-CASE]', desc: 'Desain tren terbaru', img: '/img/case/new-case.png' },
        { key: 'lensa-pro', name: 'Lensa Pro', tag: '[LENSA-PRO]', desc: 'Pelindung kamera ekstra tinggi', img: '/img/case/lensa-pro.png' },
        { key: 'hologram', name: 'Hologram', tag: '[HOLOGRAM]', desc: 'Efek kilau hologram mewah', img: '/img/case/holo.png' }        // <-- holo.png
    ];

    let rawModel = (typeof selectedHpModel !== 'undefined' ? selectedHpModel : '').trim();
    let cleanModel = rawModel.replace(/\s*\([^)]*\)/g, '').trim(); 
    renderVariantCardsFromTemplate(variantDefinitions, products || [], cleanModel, container, 'mobile-screen-button');
}

// HELPER LOGIKA KLONING VARIAN DENGAN TEMPLATE
function renderVariantCardsFromTemplate(variantDefinitions, modelProducts, cleanModel, container, fallbackIcon) {
    let template = document.getElementById('tpl-variant-card');
    if (!template) return;

    variantDefinitions.forEach(variant => {
        let matchedProduct = modelProducts.find(p => (p.name || '').toUpperCase().includes(variant.tag));

        let stock = matchedProduct ? parseInt(matchedProduct.current_stock ?? matchedProduct.stock ?? 0) : 0;
        let price = matchedProduct ? parseFloat(matchedProduct.selling_price || 0) : 0;
        let formattedPrice = new Intl.NumberFormat('id-ID').format(price);
        let isOutOfStock = !matchedProduct || stock <= 0;

        let clone = template.content.cloneNode(true);
        let card = clone.querySelector('.variant-card');

        card.className += isOutOfStock 
            ? ' opacity-60 bg-slate-50 border-slate-200 cursor-not-allowed' 
            : ' bg-white border-slate-100 hover:shadow-md hover:border-indigo-500 cursor-pointer active:scale-98';

        if (matchedProduct && !isOutOfStock) {
            card.addEventListener('click', () => openAddToCartModal(matchedProduct));
        }

        clone.querySelector('.model-badge').textContent = cleanModel;

        let stockBadge = clone.querySelector('.stock-badge');
        stockBadge.textContent = isOutOfStock ? (matchedProduct ? 'Stok Habis' : 'Belum Ada Stok') : 'Stok: ' + stock;
        stockBadge.className += isOutOfStock 
            ? ' bg-rose-100 text-rose-700 font-extrabold' 
            : (stock <= 2 ? ' bg-amber-100 text-amber-700 font-bold' : ' bg-emerald-100 text-emerald-700 font-bold');

        let img = clone.querySelector('.variant-img');
        img.src = variant.img;
        img.alt = variant.name;
        img.onerror = function() {
            this.parentNode.innerHTML = `<i class="fa-solid fa-${fallbackIcon} text-3xl text-indigo-600"></i>`;
        };

        clone.querySelector('.variant-name').textContent = variant.name;
        clone.querySelector('.variant-desc').textContent = variant.desc;
        clone.querySelector('.variant-price').textContent = matchedProduct ? 'Rp ' + formattedPrice : 'Rp -';

        let btn = clone.querySelector('.action-btn');
        let icon = clone.querySelector('.btn-icon');
        let text = clone.querySelector('.btn-text');

        if (isOutOfStock) {
            btn.disabled = true;
            btn.className += ' bg-slate-200 text-slate-400 cursor-not-allowed';
            icon.className += ' fa-ban';
            text.textContent = matchedProduct ? 'Stok Habis' : 'Kosong';
        } else {
            btn.className += ' bg-indigo-600 group-hover:bg-indigo-700 text-white shadow-xs active:scale-95';
            icon.className += ' fa-plus';
            text.textContent = 'Tambah Ke Keranjang';
        }

        container.appendChild(clone);
    });
}

function selectAntigoresTypeAndFetch(typeKey, typeName) {
    navLevel = 6;
    selectedAntigoresType = typeKey;

    let titleText = document.getElementById('catalog_title_text');
    if (titleText) titleText.innerHTML = `<i class="fa-solid fa-boxes-stacked mr-2 text-indigo-600"></i> Stok ${selectedHpModel} (${typeName})`;

    hideAllCatalogViews();
    document.getElementById('view_products_grid')?.classList.remove('hidden');
    togglePriceFilterVisibility(true);

    let combinedQuery = `${selectedHpBrand} ${selectedHpModel} ${typeKey}`;
    fetchProductsFromServer(selectedCategory, combinedQuery);
}

function applyProductFilters() {
    let searchInput = document.getElementById('search_product');
    let searchKeyword = searchInput ? searchInput.value.toLowerCase().trim() : '';

    if (navLevel === 4) {
        document.querySelectorAll('#hp_models_container .hp-model-item').forEach(item => {
            let name = item.getAttribute('data-model-name') || '';
            if (searchKeyword === '' || name.includes(searchKeyword)) item.classList.remove('hidden');
            else item.classList.add('hidden');
        });
        return;
    }

    if (navLevel === 5) return;

    let minPriceInput = document.getElementById('filter_min_price');
    let maxPriceInput = document.getElementById('filter_max_price');
    
    let minPrice = minPriceInput && minPriceInput.value !== '' ? parseFloat(minPriceInput.value.replace(/\./g, '')) : 0;
    let maxPrice = maxPriceInput && maxPriceInput.value !== '' ? parseFloat(maxPriceInput.value.replace(/\./g, '')) : Infinity;

    posVisibleProducts = [];

    document.querySelectorAll('.product-item').forEach(item => {
        if (item.id === 'card_custom_amount') {
            let name = (item.getAttribute('data-name') || '').toLowerCase();
            if (searchKeyword === '' || name.includes(searchKeyword)) posVisibleProducts.push(item);
            else item.classList.add('hidden');
            return;
        }

        let name = (item.getAttribute('data-name') || '').toLowerCase();
        let code = (item.getAttribute('data-code') || '').toLowerCase();
        let brand = (item.getAttribute('data-brand') || '').toLowerCase();
        let price = parseFloat(item.getAttribute('data-price')) || 0;

        let matchSearch = searchKeyword === '' || name.includes(searchKeyword) || code.includes(searchKeyword);
        let matchPrice = (price >= minPrice && price <= maxPrice);

        let matchBrand = false;
        if (selectedBrand === 'all') {
            matchBrand = true;
        } else {
            let cleanSelectedBrand = selectedBrand.replace('-', '');
            let cleanBrandAttr = brand.replace('-', '');
            let cleanName = name.replace('-', '');

            matchBrand = cleanBrandAttr.includes(cleanSelectedBrand) || cleanName.includes(cleanSelectedBrand) || name.includes(selectedBrand);
        }

        if (matchSearch && matchPrice && matchBrand) posVisibleProducts.push(item);
        else item.classList.add('hidden');
    });

    let selectEl = document.getElementById('pos_items_per_page');
    if (selectEl) posItemsPerPage = parseInt(selectEl.value) || 12;

    posCurrentPage = 1;
    renderPosPagination();
}

function filterProducts(event) {
    applyProductFilters();
}

function resetCategoryNavigation() {
    if (navLevel === 6) {
        navLevel = 5;
        selectedAntigoresType = '';
        selectHpModelForAcc(selectedHpModel);
        return;
    }

    if (navLevel === 5) {
        navLevel = 4;
        selectedHpModel = '';
        selectHpBrandForAcc(selectedHpBrand, selectedHpBrandName);
        return;
    }

    if (navLevel === 4) {
        navLevel = 3;
        selectedHpBrand = '';
        selectedHpBrandName = '';
        hideAllCatalogViews();
        document.getElementById('view_hp_brands_grid')?.classList.remove('hidden');
        
        let titleText = document.getElementById('catalog_title_text');
        if (titleText) titleText.innerHTML = `<i class="fa-solid fa-mobile-screen mr-2 text-indigo-600"></i> ${window.selectedProviderTitle} - Pilih Merek HP`;

        let searchInput = document.getElementById('search_product');
        if (searchInput) {
            searchInput.value = '';
            searchInput.placeholder = 'Cari nama / kode...';
        }
        return;
    }

    if (navLevel === 3) {
        navLevel = 2;
        selectedProvider = '';
        selectedHpBrand = '';
        selectedHpBrandName = '';
        selectedBrand = 'all';
        window.selectedProviderTitle = '';
        
        hideAllCatalogViews();
        document.getElementById('view_sub_providers')?.classList.remove('hidden');
        document.getElementById('brand_sidebar_container')?.classList.add('hidden');
        togglePriceFilterVisibility(false);
        
        let titleText = document.getElementById('catalog_title_text');
        if (titleText) {
            let labelTitle = 'Operator / Provider';
            if (selectedCategory.includes('handphone') || selectedCategory === 'hp') labelTitle = 'Tipe Handphone';
            else if (selectedCategory.includes('aksesoris')) labelTitle = 'Aksesoris HP';
            else if (selectedCategory.includes('ewallet') || selectedCategory.includes('wallet')) labelTitle = 'E-Wallet';
            else if (selectedCategory.includes('bank') || selectedCategory.includes('transfer')) labelTitle = 'Bank';

            titleText.innerHTML = '<i class="fa-solid fa-list mr-2 text-indigo-600"></i> Pilih ' + labelTitle;
        }

        ['sub_cellular_grid', 'sub_ewallet_grid', 'sub_bank_grid', 'sub_handphone_grid', 'sub_aksesoris_grid'].forEach(g => {
            document.getElementById(g)?.classList.add('hidden');
        });

        if (selectedCategory.includes('handphone') || selectedCategory === 'hp') document.getElementById('sub_handphone_grid')?.classList.remove('hidden');
        else if (selectedCategory.includes('ewallet') || selectedCategory.includes('wallet')) document.getElementById('sub_ewallet_grid')?.classList.remove('hidden');
        else if (selectedCategory.includes('bank') || selectedCategory.includes('transfer')) document.getElementById('sub_bank_grid')?.classList.remove('hidden');
        else if (selectedCategory.includes('aksesoris')) document.getElementById('sub_aksesoris_grid')?.classList.remove('hidden');
        else document.getElementById('sub_cellular_grid')?.classList.remove('hidden');

        return;
    }

    navLevel = 1;
    selectedCategory = '';
    selectedProvider = '';
    selectedHpBrand = '';
    selectedHpBrandName = '';
    selectedHpModel = '';
    selectedAntigoresType = '';
    selectedBrand = 'all';
    window.selectedProviderTitle = '';
    
    hideAllCatalogViews();
    document.getElementById('view_main_categories')?.classList.remove('hidden');
    document.getElementById('brand_sidebar_container')?.classList.add('hidden');
    togglePriceFilterVisibility(false);
    document.getElementById('btn_back_category')?.classList.add('hidden');

    let titleText = document.getElementById('catalog_title_text');
    if (titleText) titleText.innerHTML = '<i class="fa-solid fa-boxes-stacked mr-2 text-indigo-600"></i> Katalog Utama';
}

function formatPriceInput(input) {
    let rawValue = input.value.replace(/\D/g, '');
    input.value = rawValue === '' ? '' : parseInt(rawValue, 10).toLocaleString('id-ID');
    applyProductFilters();
}

function renderDynamicBrandList(category, provider) {
    let provLower = (provider || '').toLowerCase();
    let wrapper = document.getElementById('brand_list_wrapper');
    if (!wrapper) return;

    let isPowerbank   = provLower.includes('powerbank') || provLower.includes('pb');
    let isStorage     = provLower.includes('mmc') || provLower.includes('flashdisk') || provLower.includes('memori') || provLower.includes('memory') || provLower.includes('fd');
    let isHeadset     = provLower.includes('headset') || provLower.includes('earphone') || provLower.includes('tws') || provLower.includes('hf') || provLower.includes('handsfree');
    let isCableData   = provLower.includes('cable') || provLower.includes('kabel') || provLower.includes('aux');
    let isChargerSet  = (provLower.includes('charger') && provLower.includes('set')) || provLower.includes('car-charger') || provLower.includes('adaptor-set');
    let isAdapterHead = provLower.includes('adaptor-kepala') || provLower.includes('kepala') || provLower === 'adaptor' || (provLower.includes('charger') && !provLower.includes('set'));

    let brandArray = [];
    if (isPowerbank) brandArray = ACCESSORY_BRANDS.powerbank || [];
    else if (isStorage) brandArray = ACCESSORY_BRANDS.storage || [];
    else if (isHeadset) brandArray = ACCESSORY_BRANDS.headset || [];
    else if (isCableData) brandArray = ACCESSORY_BRANDS.cable_data || [];
    else if (isChargerSet) brandArray = ACCESSORY_BRANDS.charger_set || [];
    else if (isAdapterHead) brandArray = ACCESSORY_BRANDS.adapter_head || [];

    let countBadge = document.getElementById('brand_count_badge');
    if (countBadge) countBadge.innerText = brandArray.length;

    if (brandArray.length > 0) {
        let html = `
            <button type="button" onclick="selectBrandFilter('all')" data-brand-btn="all"
                    class="brand-filter-btn shrink-0 text-left px-3.5 py-2 rounded-xl bg-indigo-600 text-white font-bold transition flex items-center justify-between space-x-2">
                <span class="whitespace-nowrap">Semua Merek</span>
                <i class="fa-solid fa-check text-[10px]"></i>
            </button>
        `;

        brandArray.forEach(b => {
            html += `
                <button type="button" onclick="selectBrandFilter('${b.key}')" data-brand-btn="${b.key}"
                        class="brand-filter-btn shrink-0 text-left px-3.5 py-2 rounded-xl hover:bg-slate-100 text-slate-700 font-bold transition flex items-center justify-between whitespace-nowrap">
                    <span>${b.name}</span>
                </button>
            `;
        });

        wrapper.innerHTML = html;
    } else {
        resetBrandSidebarUI();
    }

    let searchInput = document.getElementById('search_brand_input');
    if (searchInput) searchInput.value = '';
    filterBrandList();
}

function navigateToDirectCategory(slugKey, title) {
    navLevel = 3;
    selectedCategory = slugKey.toLowerCase();
    selectedProvider = '';
    selectedBrand = 'all';
    window.selectedProviderTitle = title || '';

    hideAllCatalogViews();
    document.getElementById('view_products_grid')?.classList.remove('hidden');
    document.getElementById('brand_sidebar_container')?.classList.add('hidden');
    togglePriceFilterVisibility(true);
    document.getElementById('btn_back_category')?.classList.remove('hidden');

    let titleText = document.getElementById('catalog_title_text');
    if (titleText) titleText.innerHTML = '<i class="fa-solid fa-boxes-stacked mr-2 text-indigo-600"></i> ' + title;

    fetchProductsFromServer(selectedCategory, '');
}

function showAllProducts() {
    navLevel = 3;
    selectedCategory = 'all';
    selectedProvider = '';
    selectedBrand = 'all';
    window.selectedProviderTitle = '';

    hideAllCatalogViews();
    document.getElementById('view_products_grid')?.classList.remove('hidden');
    document.getElementById('brand_sidebar_container')?.classList.add('hidden');
    togglePriceFilterVisibility(true);
    document.getElementById('btn_back_category')?.classList.remove('hidden');

    let titleText = document.getElementById('catalog_title_text');
    if (titleText) titleText.innerHTML = '<i class="fa-solid fa-boxes-stacked mr-2 text-indigo-600"></i> Semua Produk';

    fetchProductsFromServer('all', '');
}

function fetchProductsFromServer(category, provider) {
    let gridView = document.getElementById('view_products_grid');
    if (!gridView) return;

    let container = gridView.querySelector('.grid');
    if (!container) return;

    document.getElementById('pos_pagination_container')?.classList.add('hidden');

    container.innerHTML = `
        <div class="col-span-full bg-white rounded-3xl p-10 text-center text-indigo-600 border border-indigo-100 shadow-sm">
            <i class="fa-solid fa-circle-notch fa-spin text-3xl mb-3"></i>
            <p class="text-sm font-bold text-slate-700">Memuat produk...</p>
        </div>
    `;

    fetch(`/pos/products/by-category?category=${category}&provider=${provider}`)
        .then(response => response.json())
        .then(products => {
            renderProductsHTML(products, container);
        })
        .catch(error => {
            console.error('Error fetching products:', error);
            container.innerHTML = `
                <div class="col-span-full bg-white rounded-3xl p-10 text-center text-rose-500 border border-rose-100">
                    <i class="fa-solid fa-triangle-exclamation text-3xl mb-2"></i>
                    <p class="text-sm font-bold">Gagal memuat daftar produk. Silakan coba lagi.</p>
                </div>
            `;
        });
}

// RENDER KLONING PRODUK REAL
function renderProductsHTML(products, container) {
    container.innerHTML = '';

    let catStr = (selectedCategory || '').toLowerCase();
    let provStr = (selectedProvider || '').toLowerCase();
    
    let isVoucherOrPerdana = catStr.includes('voucher') || catStr.includes('vocer') || catStr.includes('perdana') || catStr.includes('kartu');
    let isBankOrWallet = (catStr.includes('bank') || catStr.includes('ewallet') || catStr.includes('wallet') || catStr.includes('transfer') || provStr.includes('bank') || provStr.includes('ewallet') || provStr.includes('bca') || provStr.includes('bri') || provStr.includes('bni') || provStr.includes('mandiri') || provStr.includes('dana') || provStr.includes('ovo') || provStr.includes('gopay') || provStr.includes('shopeepay') || provStr.includes('linkaja')) && !provStr.includes('powerbank') && provStr !== 'pb';
    let isPulsaContext = !isVoucherOrPerdana && (catStr.includes('pulsa') || catStr.includes('cellular') || catStr.includes('seluler') || ['tsel', 'telkomsel', 'isat', 'indosat', 'tri', 'three', '3', 'xl', 'axis', 'smartfren', 'smart'].includes(provStr));

    let shouldShowCustomCard = isBankOrWallet || isPulsaContext;

    if (shouldShowCustomCard) {
        let tplCustom = document.getElementById('tpl-custom-amount-card');
        if (tplCustom) {
            let clone = tplCustom.content.cloneNode(true);
            let card = clone.querySelector('#card_custom_amount');
            let providerTitleParam = (window.selectedProviderTitle || selectedProvider || '').replace(/'/g, "\\'");
            let customDataName = (catStr.includes('bank') || provStr.includes('bank') || catStr.includes('transfer'))
                ? "nominal bebas kustom transfer bank " + provStr
                : "nominal bebas kustom pulsa transfer topup " + provStr;

            card.setAttribute('onclick', `openCustomAmountModal('${providerTitleParam}')`);
            card.setAttribute('data-name', customDataName);
            container.appendChild(clone);
        }
    }

    if ((!products || products.length === 0) && !shouldShowCustomCard) {
        container.innerHTML = `
            <div class="col-span-full bg-white rounded-3xl p-10 text-center text-gray-400 border border-gray-200">
                <i class="fa-solid fa-box-open text-4xl mb-2"></i>
                <p class="text-sm font-semibold">Tidak ada produk yang tersedia pada kategori ini.</p>
            </div>
        `;
        document.getElementById('pos_pagination_container')?.classList.add('hidden');
        return;
    }

    let tplProduct = document.getElementById('tpl-product-card');

    if (products && products.length > 0 && tplProduct) {
        products.forEach(product => {
            let clone = tplProduct.content.cloneNode(true);
            let card = clone.querySelector('.product-item');

            let productType = (product.type || 'physical').toLowerCase().trim();
            let isDigital = (productType === 'digital');
            let actualStock = parseInt(product.current_stock !== undefined ? product.current_stock : product.stock) || 0;
            let minStock = parseInt(product.min_stock) || 0;
            let isOutOfStock = !isDigital && (actualStock <= 0);

            let formattedPrice = new Intl.NumberFormat('id-ID').format(product.selling_price || 0);

            card.className += ` cat-${product.category_id} ` + (isOutOfStock ? 'opacity-60 bg-gray-50 border-rose-200 cursor-not-allowed' : 'hover:border-indigo-500 cursor-pointer active:scale-98 bg-white');
            card.setAttribute('data-name', (product.name || '').toLowerCase());
            card.setAttribute('data-code', (product.code || '').toLowerCase());
            card.setAttribute('data-brand', (product.brand || '').toLowerCase().trim());
            card.setAttribute('data-price', product.selling_price);

            if (!isOutOfStock) {
                card.addEventListener('click', () => openAddToCartModal(product));
            }

            let typeBadge = clone.querySelector('.type-badge');
            typeBadge.textContent = isDigital ? 'Digital' : 'Fisik';
            typeBadge.className += isDigital ? ' bg-blue-100 text-blue-700' : (isOutOfStock ? ' bg-rose-100 text-rose-700' : ' bg-green-100 text-green-700');

            let stockBadge = clone.querySelector('.stock-badge');
            if (!isDigital) {
                stockBadge.textContent = isOutOfStock ? 'Stok Habis' : 'Stok: ' + actualStock;
                stockBadge.className += isOutOfStock ? ' text-rose-600 font-black' : (actualStock <= minStock ? ' text-amber-600 font-bold animate-pulse' : ' text-gray-500');
            } else {
                stockBadge.remove();
            }

            clone.querySelector('.product-name').textContent = product.name;
            clone.querySelector('.product-code').textContent = product.code || '-';
            clone.querySelector('.product-price').textContent = 'Rp ' + formattedPrice;

            let btn = clone.querySelector('.action-btn');
            let icon = clone.querySelector('.btn-icon');
            let text = clone.querySelector('.btn-text');

            if (isOutOfStock) {
                btn.disabled = true;
                btn.className += ' bg-gray-200 text-gray-400 cursor-not-allowed';
                icon.className += ' fa-ban';
                text.textContent = 'Stok Habis';
            } else {
                btn.className += ' bg-indigo-600 hover:bg-indigo-700 text-white shadow-sm active:scale-95';
                icon.className += ' fa-plus';
                text.textContent = 'Tambah';
            }

            container.appendChild(clone);
        });
    }

    applyProductFilters();
}

function filterBrandList() {
    let input = document.getElementById('search_brand_input');
    let filter = input ? input.value.toLowerCase().trim() : '';

    document.querySelectorAll('#brand_list_wrapper .brand-filter-btn').forEach(btn => {
        let brandName = btn.innerText.toLowerCase();
        let brandAttr = btn.getAttribute('data-brand-btn');
        if (brandAttr === 'all' || brandName.includes(filter)) btn.classList.remove('hidden');
        else btn.classList.add('hidden');
    });
}

function selectBrandFilter(brandKey) {
    selectedBrand = brandKey.toLowerCase();

    document.querySelectorAll('#brand_list_wrapper .brand-filter-btn').forEach(btn => {
        let attr = btn.getAttribute('data-brand-btn');
        if (attr === selectedBrand) {
            btn.className = 'brand-filter-btn shrink-0 text-left px-3.5 py-2 rounded-xl bg-indigo-600 text-white font-bold transition flex items-center justify-between space-x-2';
            if (!btn.querySelector('.fa-check')) btn.insertAdjacentHTML('beforeend', '<i class="fa-solid fa-check text-[10px]"></i>');
        } else {
            btn.className = 'brand-filter-btn shrink-0 text-left px-3.5 py-2 rounded-xl hover:bg-slate-100 text-slate-700 font-bold transition flex items-center justify-between whitespace-nowrap';
            btn.querySelector('.fa-check')?.remove();
        }
    });

    applyProductFilters();
}

function resetBrandSidebarUI() {
    let searchInput = document.getElementById('search_brand_input');
    if (searchInput) searchInput.value = '';
    filterBrandList();
    selectBrandFilter('all');
}

function renderPosPagination() {
    let pagContainer = document.getElementById('pos_pagination_container');
    if (!pagContainer) return;

    let totalItems = posVisibleProducts.length;
    if (totalItems === 0) {
        pagContainer.classList.add('hidden');
        return;
    }

    pagContainer.classList.remove('hidden');

    let totalPages = Math.ceil(totalItems / posItemsPerPage) || 1;
    if (posCurrentPage > totalPages) posCurrentPage = totalPages;

    let start = (posCurrentPage - 1) * posItemsPerPage;
    let end = start + posItemsPerPage;

    document.querySelectorAll('.product-item').forEach(item => item.classList.add('hidden'));
    posVisibleProducts.slice(start, end).forEach(item => item.classList.remove('hidden'));

    let infoEl = document.getElementById('pos_pagination_info');
    if (infoEl) {
        let showingStart = start + 1;
        let showingEnd = Math.min(end, totalItems);
        infoEl.innerText = `Menampilkan ${showingStart} - ${showingEnd} dari ${totalItems} produk`;
    }

    let btnContainer = document.getElementById('pos_pagination_buttons');
    if (!btnContainer) return;

    btnContainer.innerHTML = '';

    let prevBtn = document.createElement('button');
    prevBtn.type = 'button';
    prevBtn.disabled = posCurrentPage === 1;
    prevBtn.onclick = () => goToPosPage(posCurrentPage - 1);
    prevBtn.className = `px-2.5 py-1.5 rounded-xl border border-gray-200 text-xs font-bold transition cursor-pointer ${posCurrentPage === 1 ? 'opacity-40 cursor-not-allowed bg-gray-50 text-gray-400' : 'bg-white hover:bg-gray-50 text-gray-700'}`;
    prevBtn.innerHTML = '<i class="fa-solid fa-chevron-left text-[10px]"></i>';
    btnContainer.appendChild(prevBtn);

    for (let i = 1; i <= totalPages; i++) {
        if (totalPages > 5 && (i < posCurrentPage - 1 || i > posCurrentPage + 1) && i !== 1 && i !== totalPages) {
            if (i === posCurrentPage - 2 || i === posCurrentPage + 2) {
                let dots = document.createElement('span');
                dots.className = 'px-1 text-xs text-gray-400';
                dots.innerText = '...';
                btnContainer.appendChild(dots);
            }
            continue;
        }

        let pageBtn = document.createElement('button');
        pageBtn.type = 'button';
        pageBtn.onclick = () => goToPosPage(i);
        pageBtn.className = `px-3 py-1.5 rounded-xl text-xs font-bold transition cursor-pointer ${i === posCurrentPage ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white border border-gray-200 hover:bg-gray-50 text-gray-700'}`;
        pageBtn.innerText = i;
        btnContainer.appendChild(pageBtn);
    }

    let nextBtn = document.createElement('button');
    nextBtn.type = 'button';
    nextBtn.disabled = posCurrentPage === totalPages || totalItems === 0;
    nextBtn.onclick = () => goToPosPage(posCurrentPage + 1);
    nextBtn.className = `px-2.5 py-1.5 rounded-xl border border-gray-200 text-xs font-bold transition cursor-pointer ${(posCurrentPage === totalPages || totalItems === 0) ? 'opacity-40 cursor-not-allowed bg-gray-50 text-gray-400' : 'bg-white hover:bg-gray-50 text-gray-700'}`;
    nextBtn.innerHTML = '<i class="fa-solid fa-chevron-right text-[10px]"></i>';
    btnContainer.appendChild(nextBtn);
}

function goToPosPage(page) {
    posCurrentPage = page;
    renderPosPagination();
}

function changePosPerPage() {
    let selectEl = document.getElementById('pos_items_per_page');
    posItemsPerPage = parseInt(selectEl ? selectEl.value : 12) || 12;
    posCurrentPage = 1;
    renderPosPagination();
}