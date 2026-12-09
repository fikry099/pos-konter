<?php

namespace Tests\Feature;

use App\Models\PpobDeposit;
use App\Models\PpobServer;
use App\Models\PpobServerBalance;
use App\Models\Shift;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PpobServerBranchBalanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_server_page_only_displays_the_active_branch_balance_and_top_up_history(): void
    {
        $firstStore = Store::create(['name' => 'Toko Utama', 'code' => 'UTAMA']);
        $secondStore = Store::create(['name' => 'Toko Cabang', 'code' => 'CABANG']);
        $cashier = User::factory()->create([
            'role' => 'karyawan',
            'store_id' => $firstStore->id,
        ]);
        $server = PpobServer::create(['name' => 'Propana', 'is_active' => true]);
        PpobServerBalance::create([
            'store_id' => $firstStore->id,
            'ppob_server_id' => $server->id,
            'balance' => 12000,
        ]);
        PpobServerBalance::create([
            'store_id' => $secondStore->id,
            'ppob_server_id' => $server->id,
            'balance' => 45000,
        ]);
        PpobDeposit::create([
            'store_id' => $firstStore->id,
            'ppob_server_id' => $server->id,
            'amount' => 12000,
            'notes' => 'Top up cabang utama',
            'user_id' => $cashier->id,
        ]);
        PpobDeposit::create([
            'store_id' => $secondStore->id,
            'ppob_server_id' => $server->id,
            'amount' => 45000,
            'notes' => 'Top up cabang lain',
            'user_id' => $cashier->id,
        ]);

        $response = $this->actingAs($cashier)->get(route('ppob_servers.index'));

        $response->assertOk()
            ->assertSeeText('Toko Utama')
            ->assertSeeText('Rp 12.000')
            ->assertSeeText('Top up cabang utama')
            ->assertDontSeeText('Rp 45.000')
            ->assertDontSeeText('Top up cabang lain');

        $owner = User::factory()->create(['role' => 'owner']);
        $ownerResponse = $this->actingAs($owner)
            ->withSession(['selected_store_id' => $secondStore->id])
            ->get(route('ppob_servers.index'));

        $ownerResponse->assertOk()
            ->assertSeeText('Toko Cabang')
            ->assertSeeText('Rp 45.000')
            ->assertDontSeeText('Top up cabang utama');
    }

    public function test_top_up_changes_only_the_active_branch_balance(): void
    {
        $firstStore = Store::create(['name' => 'Toko Utama', 'code' => 'UTAMA']);
        $secondStore = Store::create(['name' => 'Toko Cabang', 'code' => 'CABANG']);
        $cashier = User::factory()->create([
            'role' => 'karyawan',
            'store_id' => $firstStore->id,
        ]);
        $server = PpobServer::create(['name' => 'Propana', 'is_active' => true]);
        PpobServerBalance::create([
            'store_id' => $firstStore->id,
            'ppob_server_id' => $server->id,
            'balance' => 1000,
        ]);
        PpobServerBalance::create([
            'store_id' => $secondStore->id,
            'ppob_server_id' => $server->id,
            'balance' => 8000,
        ]);

        $response = $this->actingAs($cashier)
            ->from(route('ppob_servers.index'))
            ->post(route('ppob_servers.deposit'), [
                'ppob_server_id' => $server->id,
                'store_id' => $secondStore->id,
                'amount' => 5000,
                'notes' => 'Tambah saldo cabang utama',
            ]);

        $response->assertRedirect(route('ppob_servers.index'));
        $this->assertDatabaseHas('ppob_server_balances', [
            'store_id' => $firstStore->id,
            'ppob_server_id' => $server->id,
            'balance' => 6000,
        ]);
        $this->assertDatabaseHas('ppob_server_balances', [
            'store_id' => $secondStore->id,
            'ppob_server_id' => $server->id,
            'balance' => 8000,
        ]);
        $this->assertDatabaseHas('ppob_deposits', [
            'store_id' => $firstStore->id,
            'ppob_server_id' => $server->id,
            'amount' => 5000,
        ]);
    }

    public function test_owner_cannot_top_up_when_all_branches_are_selected(): void
    {
        $store = Store::create(['name' => 'Toko Utama', 'code' => 'UTAMA']);
        $owner = User::factory()->create(['role' => 'owner']);
        $server = PpobServer::create(['name' => 'Propana', 'is_active' => true]);

        $response = $this->actingAs($owner)
            ->withSession(['selected_store_id' => 0])
            ->from(route('ppob_servers.index'))
            ->post(route('ppob_servers.deposit'), [
                'ppob_server_id' => $server->id,
                'amount' => 5000,
            ]);

        $response->assertRedirect(route('ppob_servers.index'))
            ->assertSessionHas('error', 'Pilih satu cabang terlebih dahulu untuk mengisi saldo server.');
        $this->assertDatabaseMissing('ppob_server_balances', [
            'store_id' => $store->id,
            'ppob_server_id' => $server->id,
        ]);
        $this->assertDatabaseMissing('ppob_deposits', [
            'ppob_server_id' => $server->id,
        ]);
    }

    public function test_new_server_starts_with_zero_balance_in_each_branch_and_has_no_global_balance_column(): void
    {
        $firstStore = Store::create(['name' => 'Toko Utama', 'code' => 'UTAMA']);
        $secondStore = Store::create(['name' => 'Toko Cabang', 'code' => 'CABANG']);
        $cashier = User::factory()->create([
            'role' => 'karyawan',
            'store_id' => $firstStore->id,
        ]);

        $response = $this->actingAs($cashier)
            ->from(route('ppob_servers.index'))
            ->post(route('ppob_servers.store'), [
                'name' => 'Server Baru',
            ]);

        $response->assertRedirect(route('ppob_servers.index'));
        $server = PpobServer::where('name', 'Server Baru')->firstOrFail();
        $this->assertDatabaseHas('ppob_server_balances', [
            'store_id' => $firstStore->id,
            'ppob_server_id' => $server->id,
            'balance' => 0,
        ]);
        $this->assertDatabaseHas('ppob_server_balances', [
            'store_id' => $secondStore->id,
            'ppob_server_id' => $server->id,
            'balance' => 0,
        ]);
        $this->assertFalse(Schema::hasColumn('ppob_servers', 'balance'));
    }

    public function test_legacy_top_ups_are_attributed_to_the_depositors_branch_when_available(): void
    {
        $store = Store::create(['name' => 'Toko Utama', 'code' => 'UTAMA']);
        $otherStore = Store::create(['name' => 'Toko Cabang', 'code' => 'CABANG']);
        $cashier = User::factory()->create([
            'role' => 'karyawan',
            'store_id' => $store->id,
        ]);
        $owner = User::factory()->create(['role' => 'owner', 'store_id' => null]);
        $server = PpobServer::create(['name' => 'Propana', 'is_active' => true]);
        $branchTopUp = PpobDeposit::create([
            'store_id' => null,
            'ppob_server_id' => $server->id,
            'amount' => 10000,
            'user_id' => $cashier->id,
        ]);
        $alreadyAttributedTopUp = PpobDeposit::create([
            'store_id' => $otherStore->id,
            'ppob_server_id' => $server->id,
            'amount' => 20000,
            'user_id' => $cashier->id,
        ]);
        $ownerTopUp = PpobDeposit::create([
            'store_id' => null,
            'ppob_server_id' => $server->id,
            'amount' => 5000,
            'user_id' => $owner->id,
        ]);

        $migration = require database_path('migrations/2026_12_08_222539_backfill_legacy_ppob_deposit_stores.php');
        $migration->up();
        $migration->up();

        $this->assertDatabaseHas('ppob_deposits', [
            'id' => $branchTopUp->id,
            'store_id' => $store->id,
        ]);
        $this->assertDatabaseHas('ppob_deposits', [
            'id' => $ownerTopUp->id,
            'store_id' => null,
        ]);
        $this->assertDatabaseHas('ppob_deposits', [
            'id' => $alreadyAttributedTopUp->id,
            'store_id' => $otherStore->id,
        ]);
    }

    public function test_digital_sale_decrements_only_the_active_branch_balance(): void
    {
        $firstStore = Store::create(['name' => 'Toko Utama', 'code' => 'UTAMA']);
        $secondStore = Store::create(['name' => 'Toko Cabang', 'code' => 'CABANG']);
        $cashier = User::factory()->create([
            'role' => 'karyawan',
            'store_id' => $firstStore->id,
        ]);
        Shift::create([
            'store_id' => $firstStore->id,
            'user_id' => $cashier->id,
            'start_time' => now(),
            'cash_initial' => 0,
            'status' => 'open',
        ]);
        $server = PpobServer::create(['name' => 'Propana', 'is_active' => true]);
        PpobServerBalance::create([
            'store_id' => $firstStore->id,
            'ppob_server_id' => $server->id,
            'balance' => 10000,
        ]);
        PpobServerBalance::create([
            'store_id' => $secondStore->id,
            'ppob_server_id' => $server->id,
            'balance' => 20000,
        ]);

        $response = $this->actingAs($cashier)
            ->withSession([
                'pos_cart' => [[
                    'type' => 'digital',
                    'name' => 'Pulsa',
                    'product_id' => null,
                    'target_phone' => '08123456789',
                    'qty' => 1,
                    'cost_price' => 3000,
                    'selling_price' => 5000,
                    'subtotal' => 5000,
                    'profit' => 2000,
                    'digital_provider' => 'Propana',
                ]],
            ])
            ->post(route('pos.checkout'), [
                'payment_method' => 'cash',
                'pay_amount' => 5000,
            ]);

        $response->assertRedirect(route('transactions.index'));
        $this->assertDatabaseHas('ppob_server_balances', [
            'store_id' => $firstStore->id,
            'ppob_server_id' => $server->id,
            'balance' => 7000,
        ]);
        $this->assertDatabaseHas('ppob_server_balances', [
            'store_id' => $secondStore->id,
            'ppob_server_id' => $server->id,
            'balance' => 20000,
        ]);
    }
}
