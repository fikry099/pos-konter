<?php

namespace Tests\Feature;

use App\Exports\TransactionHistoryExport;
use App\Models\Expense;
use App\Models\ProductReturn;
use App\Models\Shift;
use App\Models\Store;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShiftCashAuditSummaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_monitoring_uses_cash_sales_for_shift_detail_and_monthly_difference(): void
    {
        $this->travelTo(Carbon::parse('2026-12-08 12:00:00'));

        $store = Store::create(['name' => 'Toko Utama', 'code' => 'UTAMA']);
        $otherStore = Store::create(['name' => 'Toko Lain', 'code' => 'LAIN']);
        $owner = User::factory()->create(['role' => 'owner', 'store_id' => $store->id]);
        $cashier = User::factory()->create(['role' => 'karyawan', 'store_id' => $store->id]);
        $otherCashier = User::factory()->create(['role' => 'karyawan', 'store_id' => $otherStore->id]);

        $shift = $this->createClosedShift($store, $cashier, 10000, 13500);
        $this->createTransaction($store, $cashier, $shift, 'TRX-CASH', 4000, 'cash');
        $this->createTransaction($store, $cashier, $shift, 'TRX-QRIS', 2000, 'qris');
        $this->createTransaction($store, $cashier, $shift, 'TRX-CANCELLED', 5000, 'cash', 'cancelled');
        $this->createExpense($store, $cashier, $shift, 1000);

        $secondShift = $this->createClosedShift($store, $cashier, 20000, 20200);
        $this->createTransaction($store, $cashier, $secondShift, 'TRX-SECOND-CASH', 1000, 'cash');
        $this->createExpense($store, $cashier, $secondShift, 500);

        $lastMonthShift = $this->createClosedShift($store, $cashier, 50000, 100000);
        $lastMonthShift->forceFill(['created_at' => Carbon::parse('2026-11-30 23:59:59')])->save();

        $this->createClosedShift($otherStore, $otherCashier, 50000, 100000);

        $activeShift = Shift::create([
            'store_id' => $store->id,
            'user_id' => $cashier->id,
            'user_ids' => [$cashier->id],
            'start_time' => now()->subHours(2),
            'cash_initial' => 3000,
            'status' => 'open',
        ]);
        $this->createTransaction($store, $cashier, $activeShift, 'TRX-ACTIVE-CASH', 5000, 'cash');
        $this->createTransaction($store, $cashier, $activeShift, 'TRX-ACTIVE-QRIS', 2000, 'qris');
        $this->createTransaction($store, $cashier, $activeShift, 'TRX-ACTIVE-CANCELLED', 9000, 'cash', 'cancelled');
        $this->createExpense($store, $cashier, $activeShift, 1000);

        $response = $this->actingAs($owner)->get(route('owner.monitoring'));

        $response->assertOk()
            ->assertSee("cashSales: 'Rp 4.000'", false)
            ->assertDontSee("cashSales: 'Rp 6.000'", false)
            ->assertSee("expected: 'Rp 13.000'", false)
            ->assertSee("difference: 'Rp 500'", false);

        $this->assertSame(200.0, (float) $response->viewData('totalSelisihBulanIni'));
        $this->assertSame(7000.0, (float) $response->viewData('currentExpectedCash'));

        $export = (new TransactionHistoryExport(collect(), $shift))->view()->render();

        $this->assertStringContainsString('4000', $export);
        $this->assertStringContainsString('2000', $export);
        $this->assertStringContainsString('13000', $export);
        $this->assertStringContainsString('+500', $export);
    }

    public function test_return_price_differences_are_counted_as_cash_on_the_processing_shift(): void
    {
        $this->travelTo(Carbon::parse('2026-12-08 12:00:00'));

        $store = Store::create(['name' => 'Toko Utama', 'code' => 'UTAMA']);
        $owner = User::factory()->create(['role' => 'owner', 'store_id' => $store->id]);
        $cashier = User::factory()->create(['role' => 'karyawan', 'store_id' => $store->id]);

        $originalShift = $this->createClosedShift($store, $cashier, 0, 100000);
        $cashTransaction = $this->createTransaction($store, $cashier, $originalShift, 'TRX-RETURN-CASH', 105000, 'cash');
        $qrisTransaction = $this->createTransaction($store, $cashier, $originalShift, 'TRX-RETURN-QRIS', 55000, 'qris');

        $returnShift = Shift::create([
            'store_id' => $store->id,
            'user_id' => $cashier->id,
            'user_ids' => [$cashier->id],
            'start_time' => now()->subHours(2),
            'cash_initial' => 10000,
            'status' => 'open',
        ]);

        foreach ([$cashTransaction, $qrisTransaction] as $index => $transaction) {
            ProductReturn::create([
                'store_id' => $store->id,
                'transaction_id' => $transaction->id,
                'user_id' => $cashier->id,
                'shift_id' => $returnShift->id,
                'return_code' => 'RET-'.($index + 1),
                'returned_total' => 20000,
                'replacement_total' => 25000,
                'price_difference' => 5000,
                'payment_method' => 'cash',
            ]);
        }

        $response = $this->actingAs($owner)->get(route('owner.monitoring'));

        $response->assertOk()
            ->assertSee("cashReturnReceipts: 'Rp 10.000'", false)
            ->assertSee("expected: 'Rp 20.000'", false);

        $this->assertSame(100000.0, (float) $originalShift->fresh()->total_cash_sales);
        $this->assertSame(50000.0, (float) $originalShift->fresh()->total_qris_sales);
        $this->assertSame(10000.0, (float) $returnShift->fresh()->total_cash_return_receipts);
        $this->assertSame(20000.0, $returnShift->fresh()->calculateExpectedCash());
    }

    private function createClosedShift(Store $store, User $cashier, int $cashInitial, int $cashActual): Shift
    {
        return Shift::create([
            'store_id' => $store->id,
            'user_id' => $cashier->id,
            'user_ids' => [$cashier->id],
            'start_time' => now()->subHours(8),
            'end_time' => now(),
            'cash_initial' => $cashInitial,
            'cash_expected' => 0,
            'cash_actual' => $cashActual,
            'difference' => 0,
            'status' => 'closed',
        ]);
    }

    private function createTransaction(
        Store $store,
        User $cashier,
        Shift $shift,
        string $invoiceCode,
        int $amount,
        string $paymentMethod,
        string $status = 'completed',
    ): Transaction {
        return Transaction::create([
            'store_id' => $store->id,
            'invoice_code' => $invoiceCode,
            'user_id' => $cashier->id,
            'shift_id' => $shift->id,
            'total_cost' => 0,
            'total_price' => $amount,
            'total_profit' => $amount,
            'pay_amount' => $amount,
            'change_amount' => 0,
            'payment_method' => $paymentMethod,
            'status' => $status,
        ]);
    }

    private function createExpense(Store $store, User $cashier, Shift $shift, int $amount): Expense
    {
        return Expense::create([
            'store_id' => $store->id,
            'shift_id' => $shift->id,
            'user_id' => $cashier->id,
            'category' => 'operational',
            'description' => 'Biaya operasional',
            'amount' => $amount,
        ]);
    }
}
