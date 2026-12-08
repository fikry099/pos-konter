<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Shift;
use App\Models\Store;
use App\Models\StoreProductStock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductCatalogBranchTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_cannot_create_a_physical_product_while_all_stores_are_selected(): void
    {
        $store = Store::create(['name' => 'Toko Utama', 'code' => 'UTAMA']);
        $owner = User::factory()->create(['role' => 'owner']);
        $category = Category::create(['name' => 'Aksesoris', 'slug' => 'aksesoris']);

        $response = $this->actingAs($owner)
            ->withSession(['selected_store_id' => 0])
            ->from(route('products.create'))
            ->post(route('products.store'), [
                'category_id' => $category->id,
                'name' => 'Charger Baru',
                'code' => 'CHARGER-BARU',
                'type' => 'physical',
                'cost_price' => 10000,
                'selling_price' => 15000,
                'stock' => 4,
                'min_stock' => 1,
                'is_active' => 1,
            ]);

        $response->assertRedirect(route('products.create'))
            ->assertSessionHasErrors([
                'store_id' => 'Pilih satu cabang terlebih dahulu sebelum menambahkan produk.',
            ]);

        $this->assertDatabaseMissing('products', ['code' => 'CHARGER-BARU']);
        $this->assertDatabaseMissing('store_product_stocks', ['store_id' => $store->id]);
    }

    public function test_new_physical_product_is_only_available_in_the_selected_branch_catalog(): void
    {
        $selectedStore = Store::create(['name' => 'Toko Utama', 'code' => 'UTAMA']);
        $otherStore = Store::create(['name' => 'Toko Cabang', 'code' => 'CABANG']);
        $owner = User::factory()->create(['role' => 'owner']);
        $selectedCashier = User::factory()->create([
            'role' => 'karyawan',
            'store_id' => $selectedStore->id,
        ]);
        $otherCashier = User::factory()->create([
            'role' => 'karyawan',
            'store_id' => $otherStore->id,
        ]);
        Shift::create([
            'store_id' => $selectedStore->id,
            'user_id' => $selectedCashier->id,
            'start_time' => now(),
            'cash_initial' => 0,
            'status' => 'open',
        ]);
        Shift::create([
            'store_id' => $otherStore->id,
            'user_id' => $otherCashier->id,
            'start_time' => now(),
            'cash_initial' => 0,
            'status' => 'open',
        ]);
        $category = Category::create(['name' => 'Aksesoris', 'slug' => 'aksesoris']);

        $response = $this->actingAs($owner)
            ->withSession(['selected_store_id' => $selectedStore->id])
            ->post(route('products.store'), [
                'category_id' => $category->id,
                'name' => 'Charger Type C',
                'code' => 'CHARGER-TYPE-C',
                'type' => 'physical',
                'cost_price' => 10000,
                'selling_price' => 15000,
                'stock' => 4,
                'min_stock' => 1,
                'is_active' => 1,
            ]);

        $response->assertRedirect(route('products.index'));

        $product = Product::where('code', 'CHARGER-TYPE-C')->firstOrFail();
        $this->assertModelExists($product);
        $this->assertDatabaseHas('store_product_stocks', [
            'store_id' => $selectedStore->id,
            'product_id' => $product->id,
            'stock' => 4,
        ]);
        $this->assertDatabaseMissing('store_product_stocks', [
            'store_id' => $otherStore->id,
            'product_id' => $product->id,
        ]);

        $selectedCatalog = $this->actingAs($selectedCashier)
            ->withSession(['selected_store_id' => null])
            ->get(route('pos.products.by-category', ['category' => 'all']));
        $selectedCatalog->assertOk()
            ->assertJsonFragment(['id' => $product->id, 'name' => 'Charger Type C']);

        $otherCatalog = $this->actingAs($otherCashier)
            ->withSession(['selected_store_id' => null])
            ->get(route('pos.products.by-category', ['category' => 'all']));
        $otherCatalog->assertOk()
            ->assertJsonMissing(['id' => $product->id, 'name' => 'Charger Type C']);
    }

    public function test_owner_cannot_create_a_digital_product_while_all_stores_are_selected(): void
    {
        $store = Store::create(['name' => 'Toko Utama', 'code' => 'UTAMA']);
        $owner = User::factory()->create(['role' => 'owner']);
        $category = Category::create(['name' => 'Pulsa', 'slug' => 'pulsa']);

        $response = $this->actingAs($owner)
            ->withSession(['selected_store_id' => 0])
            ->from(route('products.create'))
            ->post(route('products.store'), [
                'category_id' => $category->id,
                'name' => 'Pulsa Digital',
                'code' => 'PULSA-DIGITAL',
                'type' => 'digital',
                'cost_price' => 10000,
                'selling_price' => 12000,
                'is_active' => 1,
            ]);

        $response->assertRedirect(route('products.create'))
            ->assertSessionHasErrors([
                'store_id' => 'Pilih satu cabang terlebih dahulu sebelum menambahkan produk.',
            ]);

        $this->assertDatabaseMissing('products', ['code' => 'PULSA-DIGITAL']);
        $this->assertDatabaseMissing('store_product_stocks', ['store_id' => $store->id]);
    }

    public function test_catalog_provider_filter_includes_products_matching_their_category(): void
    {
        $store = Store::create(['name' => 'Toko Utama', 'code' => 'UTAMA']);
        $cashier = User::factory()->create([
            'role' => 'karyawan',
            'store_id' => $store->id,
        ]);
        Shift::create([
            'store_id' => $store->id,
            'user_id' => $cashier->id,
            'start_time' => now(),
            'cash_initial' => 0,
            'status' => 'open',
        ]);
        $voucherRoot = Category::create(['name' => 'Voucher Internet', 'slug' => 'voucher-internet']);
        $telkomselCategory = Category::create([
            'parent_id' => $voucherRoot->id,
            'name' => 'Voucher Telkomsel',
            'slug' => 'voucher-telkomsel',
        ]);
        $xlCategory = Category::create([
            'parent_id' => $voucherRoot->id,
            'name' => 'Voucher XL',
            'slug' => 'voucher-xl',
        ]);
        $customNamedProduct = Product::create([
            'category_id' => $telkomselCategory->id,
            'name' => 'fdsasaf',
            'code' => 'PRD-FDSASAF',
            'type' => 'physical',
            'cost_price' => 10000,
            'selling_price' => 12000,
            'is_active' => true,
        ]);
        $otherProviderProduct = Product::create([
            'category_id' => $xlCategory->id,
            'name' => 'Produk XL',
            'code' => 'PRD-XL',
            'type' => 'physical',
            'cost_price' => 10000,
            'selling_price' => 12000,
            'is_active' => true,
        ]);
        StoreProductStock::create([
            'store_id' => $store->id,
            'product_id' => $customNamedProduct->id,
            'stock' => 1,
        ]);
        StoreProductStock::create([
            'store_id' => $store->id,
            'product_id' => $otherProviderProduct->id,
            'stock' => 1,
        ]);

        $response = $this->actingAs($cashier)->get(route('pos.products.by-category', [
            'category' => 'voucher',
            'provider' => 'telkomsel',
        ]));

        $response->assertOk()
            ->assertJsonFragment(['id' => $customNamedProduct->id, 'name' => 'fdsasaf'])
            ->assertJsonMissingExact(['id' => $otherProviderProduct->id, 'name' => 'Produk XL']);
    }
}
