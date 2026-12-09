<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\PpobDeposit;
use App\Models\PpobServer;
use App\Models\PpobServerBalance;
use App\Models\Product;
use App\Models\Shift;
use App\Models\Store;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnerPpobServerSummaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_summary_uses_the_selected_branch_for_balance_usage_and_top_ups(): void
    {
        $this->travelTo(Carbon::parse('2026-12-08 12:00:00'));

        $firstStore = Store::create(['name' => 'Toko Utama', 'code' => 'UTAMA']);
        $secondStore = Store::create(['name' => 'Toko Cabang', 'code' => 'CABANG']);
        $owner = User::factory()->create([
            'role' => 'owner',
            'store_id' => $secondStore->id,
        ]);
        $firstCashier = User::factory()->create(['role' => 'karyawan', 'store_id' => $firstStore->id]);
        $secondCashier = User::factory()->create(['role' => 'karyawan', 'store_id' => $secondStore->id]);
        $firstShift = $this->createShift($firstStore, $firstCashier);
        $secondShift = $this->createShift($secondStore, $secondCashier);

        $category = Category::create(['name' => 'Digital', 'slug' => 'digital']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Pulsa',
            'type' => 'digital',
            'cost_price' => 1000,
            'selling_price' => 2000,
        ]);
        $firstServer = PpobServer::create(['name' => 'Provider A', 'is_active' => true]);
        $secondServer = PpobServer::create(['name' => 'Provider B', 'is_active' => true]);
        PpobServer::create(['name' => 'Provider C', 'is_active' => true]);

        PpobServerBalance::create([
            'store_id' => $firstStore->id,
            'ppob_server_id' => $firstServer->id,
            'balance' => 12000,
        ]);
        PpobServerBalance::create([
            'store_id' => $firstStore->id,
            'ppob_server_id' => $secondServer->id,
            'balance' => 3000,
        ]);
        PpobServerBalance::create([
            'store_id' => $secondStore->id,
            'ppob_server_id' => $firstServer->id,
            'balance' => 45000,
        ]);
        PpobServerBalance::create([
            'store_id' => $secondStore->id,
            'ppob_server_id' => $secondServer->id,
            'balance' => 5000,
        ]);

        $this->createDigitalSale($firstStore, $firstCashier, $firstShift, $product, 'pRoViDeR A', 3000, 2);
        $this->createDigitalSale($firstStore, $firstCashier, $firstShift, $product, 'Provider A', 1500, 1, 'cancelled');
        $this->createDigitalSale($firstStore, $firstCashier, $firstShift, $product, 'Provider B', 2000, 1);
        $this->createDigitalSale($secondStore, $secondCashier, $secondShift, $product, 'Provider A', 4000, 1);
        $this->createDigitalSale(
            $firstStore,
            $firstCashier,
            $firstShift,
            $product,
            'Provider A',
            11000,
            1,
            createdAt: '2026-12-07 23:59:59',
        );
        $this->createDigitalSale(
            $firstStore,
            $firstCashier,
            $firstShift,
            $product,
            'Provider A',
            13000,
            1,
            createdAt: '2026-12-09 00:00:00',
        );
        $this->createDigitalSale($firstStore, $firstCashier, $firstShift, $product, 'Unknown Provider', 7000, 1);

        $this->createDeposit($firstStore, $firstCashier, $firstServer, 10000);
        $this->createDeposit($firstStore, $firstCashier, $firstServer, 20000);
        $this->createDeposit($firstStore, $firstCashier, $secondServer, 5000);
        $this->createDeposit($secondStore, $secondCashier, $firstServer, 50000);
        $yesterdayDeposit = $this->createDeposit($firstStore, $firstCashier, $firstServer, 1000);
        $yesterdayDeposit->forceFill(['created_at' => '2026-12-07 23:59:59'])->save();
        $tomorrowDeposit = $this->createDeposit($firstStore, $firstCashier, $firstServer, 2000);
        $tomorrowDeposit->forceFill(['created_at' => '2026-12-09 00:00:00'])->save();

        $response = $this->actingAs($owner)
            ->withSession(['selected_store_id' => $firstStore->id])
            ->get(route('owner.ppob-server-summary'));

        $response->assertOk()
            ->assertViewIs('owner.ppob-server-summary.index')
            ->assertSeeText('Ringkasan Saldo Server')
            ->assertSee('href="'.route('owner.ppob-server-summary').'"', false)
            ->assertSeeText('Toko Utama - 08/12/2026')
            ->assertSeeText('Toko Utama')
            ->assertSeeInOrder([
                'Provider A',
                'Rp 12.000',
                'Provider B',
                'Rp 3.000',
                'Provider C',
                'Rp 0',
                'Ringkasan Detail Hari Ini',
            ])
            ->assertSeeText('Rp 15.000')
            ->assertSeeText('Rp 9.500')
            ->assertSeeText('Rp 35.000')
            ->assertSeeText('Rp 10.000')
            ->assertSeeText('Rp 20.000')
            ->assertSeeText('Detail')
            ->assertSee('showModal()', false)
            ->assertSeeText('Riwayat Top-up')
            ->assertSeeText('Top up test')
            ->assertSeeText('Belum ada top-up');

        $branchSummaries = collect($response->viewData('branchSummaries'))
            ->keyBy(fn (array $branchSummary): int => $branchSummary['store']->id);
        $firstBranchSummary = $branchSummaries->get($firstStore->id);

        $this->assertSame(1, $branchSummaries->count());
        $this->assertSame($firstStore->id, $firstBranchSummary['store']->id);
        $this->assertSame(15000.0, $firstBranchSummary['totals']['current_balance']);
        $this->assertSame(9500.0, $firstBranchSummary['totals']['usage_on_date']);
        $this->assertSame(3, $firstBranchSummary['totals']['top_up_count']);
        $this->assertSame(35000.0, $firstBranchSummary['totals']['top_up_total']);

        $firstProviderSummary = collect($firstBranchSummary['serverSummaries'])
            ->first(fn (array $summary): bool => $summary['server']->id === $firstServer->id);

        $this->assertSame(2, $firstProviderSummary['top_up_count']);
        $this->assertSame(
            [10000.0, 20000.0],
            $firstProviderSummary['top_ups']
                ->map(fn (PpobDeposit $deposit): float => (float) $deposit->amount)
                ->all(),
        );

        $previousDateResponse = $this->actingAs($owner)
            ->withSession(['selected_store_id' => $firstStore->id])
            ->get(route('owner.ppob-server-summary', ['date' => '2026-12-07']));

        $previousDateResponse->assertOk()
            ->assertSeeText('Ringkasan Detail Tanggal 07/12/2026')
            ->assertSee('value="2026-12-07"', false)
            ->assertSeeText('Rp 11.000')
            ->assertSeeText('Rp 1.000');

        $previousDateSummary = collect($previousDateResponse->viewData('branchSummaries'))->first();
        $previousDateProviderSummary = collect($previousDateSummary['serverSummaries'])
            ->first(fn (array $summary): bool => $summary['server']->id === $firstServer->id);

        $this->assertSame(11000.0, $previousDateSummary['totals']['usage_on_date']);
        $this->assertSame(1, $previousDateSummary['totals']['top_up_count']);
        $this->assertSame(1000.0, $previousDateSummary['totals']['top_up_total']);
        $this->assertSame([1000.0], $previousDateProviderSummary['top_ups']
            ->map(fn (PpobDeposit $deposit): float => (float) $deposit->amount)
            ->all());
    }

    public function test_owner_summary_rejects_an_invalid_report_date(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $summaryUrl = route('owner.ppob-server-summary');

        $this->actingAs($owner)
            ->from($summaryUrl)
            ->get(route('owner.ppob-server-summary', ['date' => '2026-99-99']))
            ->assertRedirect($summaryUrl)
            ->assertSessionHasErrors('date');
    }

    public function test_owner_summary_shows_all_branches_only_when_aggregate_scope_is_selected(): void
    {
        $firstStore = Store::create(['name' => 'Toko Utama', 'code' => 'UTAMA']);
        $secondStore = Store::create(['name' => 'Toko Cabang', 'code' => 'CABANG']);
        $owner = User::factory()->create(['role' => 'owner']);

        $response = $this->actingAs($owner)
            ->withSession(['selected_store_id' => 0])
            ->get(route('owner.ppob-server-summary'));

        $response->assertOk()
            ->assertSeeText('Semua cabang')
            ->assertSeeText('Toko Utama')
            ->assertSeeText('Toko Cabang');
        $this->assertSame(2, collect($response->viewData('branchSummaries'))->count());
    }

    public function test_owner_summary_defaults_to_the_owners_branch_without_a_selection(): void
    {
        $firstStore = Store::create(['name' => 'Toko Utama', 'code' => 'UTAMA']);
        $secondStore = Store::create(['name' => 'Toko Cabang', 'code' => 'CABANG']);
        $owner = User::factory()->create([
            'role' => 'owner',
            'store_id' => $secondStore->id,
        ]);

        $response = $this->actingAs($owner)->get(route('owner.ppob-server-summary'));

        $response->assertOk()
            ->assertSeeText('Toko Cabang')
            ->assertSeeText('Toko Cabang -');
        $this->assertSame(
            [$secondStore->id],
            collect($response->viewData('branchSummaries'))
                ->map(fn (array $branchSummary): int => $branchSummary['store']->id)
                ->all(),
        );
    }

    public function test_guest_and_non_owner_are_redirected_from_the_summary(): void
    {
        $store = Store::create(['name' => 'Toko Utama', 'code' => 'UTAMA']);
        $cashier = User::factory()->create(['role' => 'karyawan', 'store_id' => $store->id]);

        $this->get(route('owner.ppob-server-summary'))
            ->assertRedirect(route('login'));

        $this->actingAs($cashier)
            ->get(route('owner.ppob-server-summary'))
            ->assertRedirect(route('pos.index'))
            ->assertSessionHas('error', 'Akses ditolak! Halaman ini hanya untuk Owner.');
    }

    public function test_owner_can_adjust_a_branch_server_balance_and_view_its_audit_history(): void
    {
        $store = Store::create(['name' => 'Toko Utama', 'code' => 'UTAMA']);
        $otherStore = Store::create(['name' => 'Toko Cabang', 'code' => 'CABANG']);
        $owner = User::factory()->create(['role' => 'owner']);
        $server = PpobServer::create(['name' => 'Propana', 'is_active' => true]);
        PpobServerBalance::create([
            'store_id' => $store->id,
            'ppob_server_id' => $server->id,
            'balance' => 10000,
        ]);
        PpobServerBalance::create([
            'store_id' => $otherStore->id,
            'ppob_server_id' => $server->id,
            'balance' => 20000,
        ]);
        $reason = "Saldo dikoreksi <script>alert('x')</script>";

        $response = $this->actingAs($owner)
            ->withSession(['selected_store_id' => $store->id])
            ->from(route('owner.ppob-server-summary'))
            ->post(route('owner.ppob-server-summary.balance.update', [
                'store' => $store->id,
                'server' => $server->id,
            ]), [
                'balance' => '12.500',
                'reason' => $reason,
                'date' => '2026-12-09',
                'editing_store_id' => $store->id,
                'editing_server_id' => $server->id,
            ]);

        $response->assertRedirect(route('owner.ppob-server-summary', ['date' => '2026-12-09']))
            ->assertSessionHas('success', 'Saldo Propana berhasil disesuaikan.');
        $this->assertDatabaseHas('ppob_server_balances', [
            'store_id' => $store->id,
            'ppob_server_id' => $server->id,
            'balance' => '12500.00',
        ]);
        $this->assertDatabaseHas('ppob_server_balances', [
            'store_id' => $otherStore->id,
            'ppob_server_id' => $server->id,
            'balance' => '20000.00',
        ]);
        $this->assertDatabaseHas('ppob_server_balance_adjustments', [
            'store_id' => $store->id,
            'ppob_server_id' => $server->id,
            'user_id' => $owner->id,
            'previous_balance' => '10000.00',
            'new_balance' => '12500.00',
            'reason' => $reason,
        ]);

        $summaryResponse = $this->actingAs($owner)
            ->withSession(['selected_store_id' => $store->id])
            ->get(route('owner.ppob-server-summary', ['date' => '2026-12-09']));

        $summaryResponse->assertOk()
            ->assertSeeText('Riwayat Penyesuaian Saldo')
            ->assertSee('showModal()', false)
            ->assertSee('aria-label="Sesuaikan saldo Propana"', false)
            ->assertSeeText('Sesuaikan Saldo Server')
            ->assertSee('value="12.500"', false)
            ->assertSeeText('Rp 12.500')
            ->assertSee('Saldo dikoreksi &lt;script&gt;', false)
            ->assertDontSee('<script>alert(\'x\')</script>', false)
            ->assertSeeText('Owner');
    }

    public function test_guest_and_non_owner_cannot_adjust_a_server_balance(): void
    {
        $store = Store::create(['name' => 'Toko Utama', 'code' => 'UTAMA']);
        $cashier = User::factory()->create(['role' => 'karyawan', 'store_id' => $store->id]);
        $server = PpobServer::create(['name' => 'Propana', 'is_active' => true]);
        PpobServerBalance::create([
            'store_id' => $store->id,
            'ppob_server_id' => $server->id,
            'balance' => 10000,
        ]);

        $this->from(route('owner.ppob-server-summary'))
            ->post(route('owner.ppob-server-summary.balance.update', [
                'store' => $store->id,
                'server' => $server->id,
            ]), [
                'balance' => 5000,
                'reason' => 'Tidak berwenang',
            ])
            ->assertRedirect(route('login'));

        $this->actingAs($cashier)
            ->from(route('owner.ppob-server-summary'))
            ->post(route('owner.ppob-server-summary.balance.update', [
                'store' => $store->id,
                'server' => $server->id,
            ]), [
                'balance' => 5000,
                'reason' => 'Tidak berwenang',
            ])
            ->assertRedirect(route('pos.index'))
            ->assertSessionHas('error', 'Akses ditolak! Halaman ini hanya untuk Owner.');

        $this->assertDatabaseHas('ppob_server_balances', [
            'store_id' => $store->id,
            'ppob_server_id' => $server->id,
            'balance' => '10000.00',
        ]);
        $this->assertDatabaseCount('ppob_server_balance_adjustments', 0);
    }

    public function test_balance_adjustment_rejects_negative_amount_but_allows_an_empty_reason(): void
    {
        $store = Store::create(['name' => 'Toko Utama', 'code' => 'UTAMA']);
        $owner = User::factory()->create(['role' => 'owner']);
        $server = PpobServer::create(['name' => 'Propana', 'is_active' => true]);
        PpobServerBalance::create([
            'store_id' => $store->id,
            'ppob_server_id' => $server->id,
            'balance' => 10000,
        ]);

        $this->actingAs($owner)
            ->from(route('owner.ppob-server-summary'))
            ->post(route('owner.ppob-server-summary.balance.update', [
                'store' => $store->id,
                'server' => $server->id,
            ]), [
                'balance' => -1,
                'reason' => '',
            ])
            ->assertRedirect(route('owner.ppob-server-summary'))
            ->assertSessionHasErrors(['balance' => 'Saldo baru tidak boleh kurang dari 0.']);

        $this->assertDatabaseHas('ppob_server_balances', [
            'store_id' => $store->id,
            'ppob_server_id' => $server->id,
            'balance' => '10000.00',
        ]);
        $this->assertDatabaseCount('ppob_server_balance_adjustments', 0);
    }

    public function test_balance_adjustment_rejects_decimal_amounts(): void
    {
        $store = Store::create(['name' => 'Toko Utama', 'code' => 'UTAMA']);
        $owner = User::factory()->create(['role' => 'owner']);
        $server = PpobServer::create(['name' => 'Propana', 'is_active' => true]);
        PpobServerBalance::create([
            'store_id' => $store->id,
            'ppob_server_id' => $server->id,
            'balance' => 10000,
        ]);

        $this->actingAs($owner)
            ->from(route('owner.ppob-server-summary'))
            ->post(route('owner.ppob-server-summary.balance.update', [
                'store' => $store->id,
                'server' => $server->id,
            ]), [
                'balance' => '10000.001',
                'reason' => 'Koreksi nominal',
            ])
            ->assertRedirect(route('owner.ppob-server-summary'))
            ->assertSessionHasErrors([
                'balance' => 'Saldo baru harus berupa angka Rupiah tanpa desimal.',
            ]);

        $this->assertDatabaseHas('ppob_server_balances', [
            'store_id' => $store->id,
            'ppob_server_id' => $server->id,
            'balance' => '10000.00',
        ]);
        $this->assertDatabaseCount('ppob_server_balance_adjustments', 0);
    }

    public function test_owner_can_adjust_balance_without_a_reason_using_rupiah_grouping(): void
    {
        $store = Store::create(['name' => 'Toko Utama', 'code' => 'UTAMA']);
        $owner = User::factory()->create(['role' => 'owner', 'store_id' => $store->id]);
        $server = PpobServer::create(['name' => 'Propana', 'is_active' => true]);
        PpobServerBalance::create([
            'store_id' => $store->id,
            'ppob_server_id' => $server->id,
            'balance' => 10000,
        ]);

        $this->actingAs($owner)
            ->post(route('owner.ppob-server-summary.balance.update', [
                'store' => $store->id,
                'server' => $server->id,
            ]), [
                'balance' => '12.345.678',
                'date' => '2026-12-09',
            ])
            ->assertRedirect(route('owner.ppob-server-summary', ['date' => '2026-12-09']))
            ->assertSessionHas('success', 'Saldo Propana berhasil disesuaikan.');

        $this->assertDatabaseHas('ppob_server_balances', [
            'store_id' => $store->id,
            'ppob_server_id' => $server->id,
            'balance' => '12345678.00',
        ]);
        $this->assertDatabaseHas('ppob_server_balance_adjustments', [
            'store_id' => $store->id,
            'ppob_server_id' => $server->id,
            'user_id' => $owner->id,
            'new_balance' => '12345678.00',
            'reason' => '',
        ]);

        $this->actingAs($owner)
            ->withSession(['selected_store_id' => $store->id])
            ->get(route('owner.ppob-server-summary'))
            ->assertOk()
            ->assertSeeText('Rp 12.345.678')
            ->assertSeeText('Tanpa alasan')
            ->assertSee('value="12.345.678"', false);
    }

    private function createShift(Store $store, User $cashier): Shift
    {
        return Shift::create([
            'store_id' => $store->id,
            'user_id' => $cashier->id,
            'user_ids' => [$cashier->id],
            'start_time' => now(),
            'cash_initial' => 0,
            'status' => 'open',
        ]);
    }

    private function createDigitalSale(
        Store $store,
        User $cashier,
        Shift $shift,
        Product $product,
        string $provider,
        int $costPrice,
        int $quantity,
        string $status = 'completed',
        ?string $createdAt = null,
    ): Transaction {
        $costTotal = $costPrice * $quantity;
        $transaction = Transaction::create([
            'store_id' => $store->id,
            'invoice_code' => 'TEST-'.$store->id.'-'.$cashier->id.'-'.(Transaction::count() + 1),
            'user_id' => $cashier->id,
            'shift_id' => $shift->id,
            'total_cost' => $costTotal,
            'total_price' => $costTotal + 1000,
            'total_profit' => 1000,
            'pay_amount' => $costTotal + 1000,
            'change_amount' => 0,
            'payment_method' => 'cash',
            'status' => $status,
        ]);

        if ($createdAt !== null) {
            $transaction->forceFill(['created_at' => $createdAt])->save();
        }

        TransactionDetail::create([
            'transaction_id' => $transaction->id,
            'product_id' => $product->id,
            'custom_name' => $provider,
            'target_phone' => '08123456789',
            'digital_provider' => $provider,
            'qty' => $quantity,
            'cost_price' => $costPrice,
            'selling_price' => $costPrice + 1000,
            'subtotal' => ($costPrice + 1000) * $quantity,
            'profit' => 1000,
        ]);

        return $transaction;
    }

    private function createDeposit(Store $store, User $cashier, PpobServer $server, int $amount): PpobDeposit
    {
        return PpobDeposit::create([
            'store_id' => $store->id,
            'ppob_server_id' => $server->id,
            'amount' => $amount,
            'notes' => 'Top up test',
            'user_id' => $cashier->id,
        ]);
    }
}
