<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreProductStock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductRestockPriceTest extends TestCase
{
    use RefreshDatabase;

    public function test_restock_table_displays_each_branch_own_selling_price(): void
    {
        $firstStore = Store::create(['name' => 'Toko Utama', 'code' => 'UTAMA']);
        $secondStore = Store::create(['name' => 'Toko Cabang', 'code' => 'CABANG']);
        $firstCashier = User::factory()->create(['role' => 'karyawan', 'store_id' => $firstStore->id]);
        $secondCashier = User::factory()->create(['role' => 'karyawan', 'store_id' => $secondStore->id]);
        $category = Category::create(['name' => 'Aksesoris HP', 'slug' => 'aksesoris-hp']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Charger USB',
            'code' => 'PRD-CHARGER',
            'type' => 'physical',
            'cost_price' => 10000,
            'selling_price' => 12000,
        ]);

        StoreProductStock::create([
            'store_id' => $firstStore->id,
            'product_id' => $product->id,
            'stock' => 2,
            'selling_price' => 15000,
        ]);
        StoreProductStock::create([
            'store_id' => $secondStore->id,
            'product_id' => $product->id,
            'stock' => 3,
            'selling_price' => 18000,
        ]);

        $firstStoreResponse = $this->actingAs($firstCashier)->get(route('products.restock.index'));

        $firstStoreResponse->assertOk()
            ->assertSeeText('Rp 15.000')
            ->assertDontSeeText('Rp 18.000')
            ->assertDontSeeText('Rp 12.000');

        $secondStoreResponse = $this->actingAs($secondCashier)->get(route('products.restock.index'));

        $secondStoreResponse->assertOk()
            ->assertSeeText('Rp 18.000')
            ->assertDontSeeText('Rp 15.000')
            ->assertDontSeeText('Rp 12.000');
    }
}
