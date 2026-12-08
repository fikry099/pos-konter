<?php

namespace App\Http\Controllers;

use App\Exports\ProductStockExport;
use App\Models\Category;
use App\Models\Product;
use App\Models\Restock;
use App\Models\StoreProductStock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class ProductController extends Controller
{
    private function getActiveStoreId()
    {
        if (session()->has('selected_store_id')) {
            $selectedStoreId = (int) session('selected_store_id');

            return $selectedStoreId > 0 ? $selectedStoreId : null;
        }

        return auth()->user()->store_id ?? 1;
    }

    /**
     * Menampilkan Daftar Seluruh Produk dengan Server-Side Pagination
     */
    public function index(Request $request)
    {
        $storeId = $this->getActiveStoreId();
        $perPage = $request->input('per_page', 25);

        $query = Product::select('id', 'category_id', 'name', 'code', 'type', 'cost_price', 'selling_price', 'is_active')
            ->where(function ($q) use ($storeId) {
                $q->where('type', 'digital')
                    ->orWhereIn('id', function ($sub) use ($storeId) {
                        $sub->select('product_id')
                            ->from('store_product_stocks')
                            ->where('store_id', $storeId);
                    });
            })
            ->with([
                'category:id,name,slug,parent_id',
                'category.parent:id,name,slug,parent_id',
                'category.parent.parent:id,name,slug,parent_id',
                'stocks' => function ($q) use ($storeId) {
                    $q->select('id', 'store_id', 'product_id', 'stock', 'min_stock', 'cost_price', 'selling_price')
                        ->where('store_id', '=', $storeId);
                },
            ]);

        // Filter Utama Kategori (Perbaikan Multi-Level Parent)
        if ($request->filled('category') && $request->category !== 'all') {
            $catKey = strtolower($request->category);
            $query->whereHas('category', function ($q) use ($catKey) {
                $q->where('slug', 'like', "%{$catKey}%")
                    ->orWhere('name', 'like', "%{$catKey}%")
                    ->orWhereHas('parent', function ($qp) use ($catKey) {
                        $qp->where('slug', 'like', "%{$catKey}%")
                            ->orWhere('name', 'like', "%{$catKey}%")
                            ->orWhereHas('parent', function ($qpp) use ($catKey) {
                                $qpp->where('slug', 'like', "%{$catKey}%")
                                    ->orWhere('name', 'like', "%{$catKey}%");
                            });
                    });
            });
        }

        // Sub Filter
        if ($request->filled('sub_filter')) {
            $subKey = strtolower($request->sub_filter);
            $query->where(function ($q) use ($subKey) {
                $q->where('name', 'like', "%{$subKey}%")
                    ->orWhereHas('category', function ($qc) use ($subKey) {
                        $qc->where('slug', 'like', "%{$subKey}%")
                            ->orWhere('name', 'like', "%{$subKey}%");
                    });
            });
        }

        // Filter Pencarian Text
        if ($request->filled('search')) {
            $search = strtolower(trim($request->search));
            $query->where(function ($q) use ($search) {
                $q->where('products.name', 'like', "%{$search}%")
                    ->orWhere('products.code', 'like', "%{$search}%");
            });
        }

        $products = $query->latest()->paginate($perPage)->withQueryString();

        $products->getCollection()->transform(function ($product) {
            $storeStock = $product->stocks->first();
            if ($storeStock) {
                if ($storeStock->selling_price !== null) {
                    $product->selling_price = $storeStock->selling_price;
                }
                if ($storeStock->cost_price !== null) {
                    $product->cost_price = $storeStock->cost_price;
                }
            }

            return $product;
        });

        return view('products.index', compact('products', 'storeId'));
    }

    public function create()
    {
        $categories = Category::whereNull('parent_id')
            ->select('id', 'name', 'slug', 'parent_id')
            ->with([
                'children:id,name,slug,parent_id',
                'children.children:id,name,slug,parent_id',
            ])
            ->orderBy('name', 'asc')
            ->get();

        return view('products.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50|unique:products,code',
            'type' => 'required|in:physical,digital',
            'cost_price' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'stock' => 'required_if:type,physical|nullable|numeric|min:0',
            'min_stock' => 'required_if:type,physical|nullable|numeric|min:0',
        ]);

        $storeId = $this->getActiveStoreId();
        if ($storeId === null) {
            return back()->withInput()->withErrors([
                'store_id' => 'Pilih satu cabang terlebih dahulu sebelum menambahkan produk.',
            ]);
        }

        DB::transaction(function () use ($request, $storeId): void {
            $product = Product::create([
                'category_id' => $request->category_id,
                'name' => $request->name,
                'code' => $request->code ?? 'PRD-'.strtoupper(Str::random(6)),
                'type' => $request->type,
                'cost_price' => $request->cost_price,
                'selling_price' => $request->selling_price,
                'stock' => 0,
                'min_stock' => 0,
                'is_active' => $request->has('is_active'),
            ]);

            StoreProductStock::create([
                'store_id' => $storeId,
                'product_id' => $product->id,
                'stock' => $request->type === 'physical' ? ($request->stock ?? 0) : 0,
                'min_stock' => $request->type === 'physical' ? ($request->min_stock ?? 5) : 0,
                'cost_price' => $request->cost_price,
                'selling_price' => $request->selling_price,
            ]);
        });

        return redirect()->route('products.index')->with('success', 'Produk berhasil ditambahkan!');
    }

    public function edit($id)
    {
        $product = Product::findOrFail($id);
        $categories = Category::whereNull('parent_id')
            ->select('id', 'name', 'slug', 'parent_id')
            ->with([
                'children:id,name,slug,parent_id',
                'children.children:id,name,slug,parent_id',
            ])
            ->orderBy('name', 'asc')
            ->get();

        $storeId = $this->getActiveStoreId();
        $storeStock = StoreProductStock::where('store_id', $storeId)
            ->where('product_id', $product->id)
            ->first();

        $product->current_store_stock = $storeStock ? $storeStock->stock : 0;
        $product->current_min_stock = $storeStock ? $storeStock->min_stock : 5;

        if ($storeStock) {
            if ($storeStock->selling_price !== null) {
                $product->selling_price = $storeStock->selling_price;
            }
            if ($storeStock->cost_price !== null) {
                $product->cost_price = $storeStock->cost_price;
            }
        }

        return view('products.edit', compact('product', 'categories'));
    }

    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);
        $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50|unique:products,code,'.$id,
            'type' => 'required|in:physical,digital',
            'cost_price' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'stock' => 'required_if:type,physical|nullable|numeric|min:0',
            'min_stock' => 'required_if:type,physical|nullable|numeric|min:0',
        ]);

        $product->update([
            'category_id' => $request->category_id,
            'name' => $request->name,
            'code' => $request->code,
            'type' => $request->type,
            'is_active' => $request->has('is_active'),
        ]);

        $storeId = $this->getActiveStoreId();
        StoreProductStock::updateOrCreate(
            [
                'store_id' => $storeId,
                'product_id' => $product->id,
            ],
            [
                'stock' => $request->type === 'physical' ? ($request->stock ?? 0) : 0,
                'min_stock' => $request->type === 'physical' ? ($request->min_stock ?? 5) : 0,
                'cost_price' => $request->cost_price,
                'selling_price' => $request->selling_price,
            ]
        );

        return redirect()->route('products.index')->with('success', 'Data produk berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $product = Product::findOrFail($id);
        StoreProductStock::where('product_id', $product->id)->delete();
        $product->delete();

        return redirect()->route('products.index')->with('success', 'Produk berhasil dihapus!');
    }

    /**
     * Menampilkan Rekomendasi Reorder dengan Server-Side Pagination & Agregasi Terpisah
     */
    public function reorderOrder(Request $request)
    {
        $storeId = $this->getActiveStoreId();
        $perPage = $request->input('per_page', 25);

        $query = StoreProductStock::with([
            'product' => function ($qp) {
                $qp->select('id', 'category_id', 'name', 'code', 'type', 'selling_price', 'cost_price')
                    ->with('category.parent.parent');
            },
        ])
            ->where('store_id', $storeId)
            ->whereHas('product', function ($query) {
                $query->where('type', 'physical')->where('is_active', true);
            })
            ->whereColumn('stock', '<', 'min_stock');

        // Filter Pencarian Text
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->whereHas('product', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        // Hitung total dari seluruh database (bukan per halaman)
        $totalItemTypes = (clone $query)->count();
        $totalPcsOrder = (clone $query)->selectRaw('SUM(min_stock - stock) as total_pcs')->value('total_pcs') ?? 0;

        // Hasil paginasi untuk tabel
        $lowStockProducts = $query->paginate($perPage)->withQueryString();

        $categories = Category::whereNull('parent_id')
            ->select('id', 'name', 'slug')
            ->with('allChildren:id,parent_id,name,slug')
            ->get();

        return view('products.reorder', compact('lowStockProducts', 'categories', 'totalItemTypes', 'totalPcsOrder'));
    }

    /**
     * Menampilkan Halaman Restok dengan Server-Side Pagination
     */
    public function restockView(Request $request)
    {
        $storeId = $this->getActiveStoreId();
        $perPage = $request->input('per_page', 25);

        $query = StoreProductStock::with([
            'product' => function ($q) {
                $q->select('id', 'category_id', 'name', 'code', 'type', 'selling_price', 'is_active')
                    ->with('category:id,name,parent_id');
            },
        ])
            ->where('store_id', $storeId)
            ->whereHas('product', function ($q) {
                $q->where('type', 'physical')->where('is_active', true);
            });

        // 1. Filter Pencarian Text
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->whereHas('product', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        // 2. Filter Kategori (Perbaikan Multi-Level Parent)
        if ($request->filled('category') && $request->category !== 'all') {
            $catKey = strtolower($request->category);
            $query->whereHas('product.category', function ($q) use ($catKey) {
                $q->where('slug', 'like', "%{$catKey}%")
                    ->orWhere('name', 'like', "%{$catKey}%")
                    ->orWhereHas('parent', function ($qp) use ($catKey) {
                        $qp->where('slug', 'like', "%{$catKey}%")
                            ->orWhere('name', 'like', "%{$catKey}%")
                            ->orWhereHas('parent', function ($qpp) use ($catKey) {
                                $qpp->where('slug', 'like', "%{$catKey}%")
                                    ->orWhere('name', 'like', "%{$catKey}%");
                            });
                    });
            });
        }

        // 3. Filter Operator / Sub-Kategori
        if ($request->filled('sub_filter')) {
            $subKey = strtolower(trim($request->input('sub_filter')));
            $query->whereHas('product', function ($productQuery) use ($subKey) {
                $productQuery->where('name', 'like', "%{$subKey}%")
                    ->orWhereHas('category', function ($categoryQuery) use ($subKey) {
                        $categoryQuery->where('slug', 'like', "%{$subKey}%")
                            ->orWhere('name', 'like', "%{$subKey}%")
                            ->orWhereHas('parent', function ($parentQuery) use ($subKey) {
                                $parentQuery->where('slug', 'like', "%{$subKey}%")
                                    ->orWhere('name', 'like', "%{$subKey}%")
                                    ->orWhereHas('parent', function ($grandParentQuery) use ($subKey) {
                                        $grandParentQuery->where('slug', 'like', "%{$subKey}%")
                                            ->orWhere('name', 'like', "%{$subKey}%");
                                    });
                            });
                    });
            });
        }

        $stocks = $query->latest()->paginate($perPage)->withQueryString();
        $products = $stocks;

        $categories = Category::whereNull('parent_id')
            ->select('id', 'name', 'slug')
            ->with('allChildren:id,parent_id,name,slug')
            ->get();

        return view('products.restock', compact('stocks', 'products', 'categories', 'storeId'));
    }

    public function processRestock(Request $request)
    {
        $qtyAdd = $request->input('qty_add') ?? $request->input('quantity');
        $request->merge(['qty_add' => $qtyAdd]);

        $request->validate([
            'product_id' => 'required|exists:products,id',
            'qty_add' => 'required|numeric|min:1',
            'notes' => 'nullable|string|max:255',
        ]);

        $storeId = $this->getActiveStoreId();
        $storeStock = StoreProductStock::firstOrCreate(
            [
                'store_id' => $storeId,
                'product_id' => $request->product_id,
            ],
            [
                'stock' => 0,
                'min_stock' => 5,
            ]
        );

        $storeStock->increment('stock', $qtyAdd);
        $storeStock->refresh();

        $product = Product::find($request->product_id);
        $costPrice = $product ? (float) $product->cost_price : 0;
        $totalCost = $costPrice * (int) $qtyAdd;

        Restock::create([
            'store_id' => $storeId,
            'product_id' => $request->product_id,
            'user_id' => auth()->id(),
            'qty_add' => (int) $qtyAdd,
            'cost_price' => $costPrice,
            'total_cost' => $totalCost,
            'notes' => $request->notes,
        ]);

        $message = "Berhasil menambahkan {$qtyAdd} pcs stok untuk {$product->name}. Stok cabang sekarang: {$storeStock->stock} pcs.";

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'new_stock' => $storeStock->stock,
                'product' => [
                    'id' => $product->id,
                    'name' => $product->name,
                ],
            ]);
        }

        return redirect()->back()->with('success', $message);
    }

    public function exportExcel(Request $request)
    {
        $storeId = $this->getActiveStoreId();
        $query = StoreProductStock::with([
            'product' => function ($q) {
                $q->select('id', 'category_id', 'name', 'code', 'type', 'selling_price', 'is_active')
                    ->with('category.parent');
            },
        ])
            ->where('store_id', $storeId)
            ->whereHas('product', function ($q) {
                $q->where('type', 'physical')->where('is_active', true);
            });

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->whereHas('product', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $stocks = $query->latest()->get();

        $products = $stocks->map(function ($stock) {
            $prod = $stock->product;
            if ($prod) {
                $prod->stock = $stock->stock;
                if ($stock->selling_price !== null) {
                    $prod->selling_price = $stock->selling_price;
                }
            }

            return $prod;
        })->filter();

        $fileName = 'Laporan_Stok_'.ucfirst($request->category ?? 'Semua').'_'.date('Ymd_His').'.xlsx';

        return Excel::download(new ProductStockExport($products), $fileName);
    }
}
