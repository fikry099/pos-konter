<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreProductStock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestockOperatorFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_restock_operator_filter_only_shows_matching_voucher_categories(): void
    {
        $store = Store::create(['name' => 'Toko Utama', 'code' => 'UTAMA']);
        $cashier = User::factory()->create(['role' => 'karyawan', 'store_id' => $store->id]);

        $voucherCategory = Category::create(['name' => 'Voucher Internet', 'slug' => 'voucher-internet']);
        $triCategory = Category::create([
            'parent_id' => $voucherCategory->id,
            'name' => 'Voucher Tri',
            'slug' => 'voucher-tri',
        ]);
        $triPlanCategory = Category::create([
            'parent_id' => $triCategory->id,
            'name' => 'Paket 6GB',
            'slug' => 'paket-6gb',
        ]);
        $xlCategory = Category::create([
            'parent_id' => $voucherCategory->id,
            'name' => 'Voucher XL',
            'slug' => 'voucher-xl',
        ]);

        $triProduct = Product::create([
            'category_id' => $triPlanCategory->id,
            'name' => 'Paket Data 6GB',
            'code' => 'PRD-TRI-001',
            'type' => 'physical',
            'cost_price' => 10000,
            'selling_price' => 12000,
        ]);
        $xlProduct = Product::create([
            'category_id' => $xlCategory->id,
            'name' => 'Paket Data 8GB',
            'code' => 'PRD-XL-001',
            'type' => 'physical',
            'cost_price' => 10000,
            'selling_price' => 12000,
        ]);

        StoreProductStock::create(['store_id' => $store->id, 'product_id' => $triProduct->id, 'stock' => 2]);
        StoreProductStock::create(['store_id' => $store->id, 'product_id' => $xlProduct->id, 'stock' => 2]);

        $response = $this->actingAs($cashier)->get(route('products.restock.index', [
            'category' => 'voucher',
            'sub_filter' => 'tri',
        ]));

        $response->assertOk();
        $this->assertSame(
            ['Paket Data 6GB'],
            $response->viewData('stocks')->getCollection()->pluck('product.name')->all(),
        );
    }
}
