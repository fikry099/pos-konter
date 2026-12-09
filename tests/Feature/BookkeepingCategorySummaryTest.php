<?php

namespace Tests\Feature;

use App\Exports\BookkeepingExport;
use App\Models\Category;
use App\Models\Product;
use App\Models\Shift;
use App\Models\Store;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class BookkeepingCategorySummaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_calculates_bookkeeping_totals_for_completed_transactions_only(): void
    {
        $store = Store::create(['name' => 'Toko Utama', 'code' => 'UTAMA']);
        $otherStore = Store::create(['name' => 'Toko Lain', 'code' => 'LAIN']);
        $owner = User::factory()->create(['role' => 'owner', 'store_id' => $store->id]);
        $cashier = User::factory()->create(['role' => 'karyawan', 'store_id' => $store->id]);
        $inactiveEmployee = User::factory()->create([
            'role' => 'karyawan',
            'store_id' => null,
            'is_active' => false,
        ]);
        $shift = $this->createShift($store, $cashier);
        $accessories = Category::create(['name' => 'Aksesoris HP', 'slug' => 'aksesoris-hp']);
        $accessoryProduct = Product::create([
            'category_id' => $accessories->id,
            'name' => 'Casing HP',
            'type' => 'physical',
            'cost_price' => 10000,
            'selling_price' => 20000,
        ]);

        $cashSale = $this->createTransaction($store, $cashier, $shift, 'TRX-CASH', '2026-11-10 10:00:00');
        $cashSale->update([
            'total_cost' => 40000,
            'total_price' => 60000,
            'total_profit' => 20000,
            'pay_amount' => 60000,
            'payment_method' => 'cash',
        ]);
        $this->addAccessoryDetail($cashSale, $accessoryProduct, $cashier, 2);

        $qrisSale = $this->createTransaction($store, $cashier, $shift, 'TRX-QRIS', '2026-11-11 10:00:00');
        $qrisSale->update([
            'total_cost' => 15000,
            'total_price' => 25000,
            'total_profit' => 10000,
            'pay_amount' => 25000,
            'payment_method' => 'qris',
        ]);
        $this->addAccessoryDetail($qrisSale, $accessoryProduct, $inactiveEmployee, 3);

        $cashWithdrawal = $this->createTransaction($store, $cashier, $shift, 'WD-20261112', '2026-11-12 10:00:00');
        $cashWithdrawal->update([
            'total_cost' => 0,
            'total_price' => 5000,
            'total_profit' => 5000,
            'pay_amount' => 505000,
            'payment_method' => 'transfer',
        ]);
        TransactionDetail::create([
            'transaction_id' => $cashWithdrawal->id,
            'custom_name' => 'Tarik Tunai BCA - Rp 500.000 (Admin Transfer)',
            'qty' => 1,
            'cost_price' => 0,
            'selling_price' => 5000,
            'subtotal' => 5000,
            'profit' => 5000,
        ]);

        $cancelledSale = $this->createTransaction(
            $store,
            $cashier,
            $shift,
            'TRX-CANCELLED',
            '2026-11-13 10:00:00',
            'cancelled',
        );
        $cancelledSale->update([
            'total_cost' => 90000,
            'total_price' => 100000,
            'total_profit' => 10000,
            'pay_amount' => 100000,
            'payment_method' => 'cash',
        ]);

        $otherStoreSale = $this->createTransaction($otherStore, $cashier, $shift, 'TRX-OTHER', '2026-11-14 10:00:00');
        $otherStoreSale->update([
            'total_cost' => 30000,
            'total_price' => 40000,
            'total_profit' => 10000,
            'pay_amount' => 40000,
            'payment_method' => 'cash',
        ]);

        $this->actingAs($owner);

        $response = $this->get(route('owner.bookkeeping', ['month' => '11', 'year' => '2026']));

        $response->assertOk();
        $this->assertSame([
            'total_omset' => 90000.0,
            'total_cost' => 55000.0,
            'net_profit' => 30000.0,
            'total_bonus_allocation' => 5000.0,
            'total_cash' => 60000.0,
            'total_qris' => 30000.0,
        ], $response->viewData('financialSummary'));
        $response->assertSeeText('Termasuk biaya admin non-tunai; tanpa nominal tarik tunai');
        $inactiveEmployeeBonus = collect($response->viewData('employeeReport'))
            ->firstWhere('user_id', $inactiveEmployee->id);
        $this->assertSame(3000, $inactiveEmployeeBonus['total_bonus']);

        Excel::fake();

        $exportResponse = $this->get(route('owner.bookkeeping.export', ['month' => '11', 'year' => '2026']));

        $exportResponse->assertOk();
        Excel::assertDownloaded('Pembukuan_Laporan_November_2026.xlsx', function (BookkeepingExport $export): bool {
            $exportHtml = $export->view()->render();

            return str_contains($exportHtml, 'Laba Bersih (Profit Transaksi dikurangi Beban Bonus Karyawan)')
                && str_contains($exportHtml, 'Penerimaan Non-Tunai (Termasuk Biaya Admin, Tanpa Nominal Tarik Tunai)')
                && str_contains($exportHtml, 'Rp 30.000')
                && str_contains($exportHtml, 'Rp 5.000');
        });

        $otherStoreResponse = $this->withSession(['selected_store_id' => $otherStore->id])
            ->get(route('owner.bookkeeping', ['month' => '11', 'year' => '2026']));

        $otherStoreResponse->assertOk();
        $this->assertSame(40000.0, $otherStoreResponse->viewData('financialSummary')['total_omset']);
    }

    public function test_it_summarizes_completed_sales_by_root_category_for_the_selected_month_and_store(): void
    {
        $store = Store::create(['name' => 'Toko Utama', 'code' => 'UTAMA']);
        $otherStore = Store::create(['name' => 'Toko Lain', 'code' => 'LAIN']);
        $owner = User::factory()->create(['role' => 'owner', 'store_id' => $store->id]);
        $cashier = User::factory()->create(['role' => 'karyawan', 'store_id' => $store->id]);
        $otherCashier = User::factory()->create(['role' => 'karyawan', 'store_id' => $otherStore->id]);
        $shift = $this->createShift($store, $cashier);
        $otherShift = $this->createShift($otherStore, $otherCashier);

        $voucher = Category::create(['name' => 'Voucher Internet', 'slug' => 'voucher-internet']);
        $dataPackage = Category::create([
            'parent_id' => $voucher->id,
            'name' => 'Paket Data',
            'slug' => 'paket-data',
        ]);
        $dailyPackage = Category::create([
            'parent_id' => $dataPackage->id,
            'name' => 'Paket Harian',
            'slug' => 'paket-harian',
        ]);
        $pulsa = Category::create(['name' => 'Pulsa Reguler', 'slug' => 'pulsa-reguler']);
        $accessories = Category::create(['name' => 'Aksesoris HP', 'slug' => 'aksesoris-hp']);
        $voucherProduct = $this->createProduct($dailyPackage, 'Voucher Harian');
        $dataProduct = $this->createProduct($dataPackage, 'Paket Data');
        $pulsaProduct = $this->createProduct($pulsa, 'Pulsa');
        $voucherSale = $this->createTransaction($store, $cashier, $shift, 'TRX-VOUCHER-1', '2026-11-03 10:00:00');
        $this->addDetail($voucherSale, $voucherProduct, 2, 20000, 5000);

        $dataSale = $this->createTransaction($store, $cashier, $shift, 'TRX-VOUCHER-2', '2026-11-04 10:00:00');
        $this->addDetail($dataSale, $dataProduct, 1, 15000, 4000);

        $pulsaSale = $this->createTransaction($store, $cashier, $shift, 'TRX-PULSA-1', '2026-11-05 10:00:00');
        $this->addDetail($pulsaSale, $pulsaProduct, 1, 10000, 2000);

        $manualVoucherSale = $this->createTransaction($store, $cashier, $shift, 'TRX-VOUCHER-MANUAL', '2026-11-08 10:00:00');
        $this->addManualDetail($manualVoucherSale, 'Top-Up VOUCHER TELKOMSEL 10.000', 1, 12000, 2000);

        $manualPulsaSale = $this->createTransaction($store, $cashier, $shift, 'TRX-PULSA-MANUAL', '2026-11-09 10:00:00');
        $this->addManualDetail($manualPulsaSale, 'Pulsa TELKOMSEL 15.000', 2, 34000, 3000);

        $cancelledSale = $this->createTransaction($store, $cashier, $shift, 'TRX-CANCELLED', '2026-11-06 10:00:00', 'cancelled');
        $this->addDetail($cancelledSale, $voucherProduct, 9, 90000, 9000);

        $previousMonthSale = $this->createTransaction($store, $cashier, $shift, 'TRX-OLD', '2026-10-31 10:00:00');
        $this->addDetail($previousMonthSale, $voucherProduct, 5, 50000, 10000);

        $otherStoreSale = $this->createTransaction($otherStore, $otherCashier, $otherShift, 'TRX-OTHER-STORE', '2026-11-07 10:00:00');
        $this->addDetail($otherStoreSale, $voucherProduct, 7, 70000, 14000);

        $this->actingAs($owner);

        $response = $this->get(route('owner.bookkeeping', ['month' => '11', 'year' => '2026']));

        $response->assertOk();
        $response->assertSeeText('Ringkasan Penjualan per Kategori');
        $response->assertSeeText('Rp 47.000');
        $this->assertSame([
            [
                'category_id' => $accessories->id,
                'category_name' => 'Aksesoris HP',
                'quantity' => 0,
                'omset' => 0.0,
                'profit' => 0.0,
            ],
            [
                'category_id' => $pulsa->id,
                'category_name' => 'Pulsa Reguler',
                'quantity' => 3,
                'omset' => 44000.0,
                'profit' => 5000.0,
            ],
            [
                'category_id' => $voucher->id,
                'category_name' => 'Voucher Internet',
                'quantity' => 4,
                'omset' => 47000.0,
                'profit' => 11000.0,
            ],
        ], $response->viewData('categorySummary'));

        Excel::fake();

        $exportResponse = $this->get(route('owner.bookkeeping.export', ['month' => '11', 'year' => '2026']));

        $exportResponse->assertOk();
        Excel::assertDownloaded('Pembukuan_Laporan_November_2026.xlsx', function (BookkeepingExport $export): bool {
            $exportHtml = $export->view()->render();

            return str_contains($exportHtml, 'Voucher Internet')
                && str_contains($exportHtml, '4 unit')
                && str_contains($exportHtml, 'Rp 47.000')
                && str_contains($exportHtml, 'Rp 11.000')
                && str_contains($exportHtml, 'Laba Bersih');
        });
    }

    private function createShift(Store $store, User $cashier): Shift
    {
        return Shift::create([
            'store_id' => $store->id,
            'user_id' => $cashier->id,
            'user_ids' => [$cashier->id],
            'start_time' => '2026-11-01 08:00:00',
            'cash_initial' => 0,
        ]);
    }

    private function createProduct(Category $category, string $name): Product
    {
        return Product::create([
            'category_id' => $category->id,
            'name' => $name,
            'type' => 'digital',
            'cost_price' => 5000,
            'selling_price' => 10000,
        ]);
    }

    private function createTransaction(
        Store $store,
        User $cashier,
        Shift $shift,
        string $invoiceCode,
        string $createdAt,
        string $status = 'completed',
    ): Transaction {
        $transaction = Transaction::create([
            'store_id' => $store->id,
            'invoice_code' => $invoiceCode,
            'user_id' => $cashier->id,
            'shift_id' => $shift->id,
            'total_cost' => 0,
            'total_price' => 0,
            'total_profit' => 0,
            'pay_amount' => 0,
            'change_amount' => 0,
            'status' => $status,
        ]);

        $transaction->created_at = $createdAt;
        $transaction->save();

        return $transaction;
    }

    private function addDetail(
        Transaction $transaction,
        Product $product,
        int $quantity,
        int $subtotal,
        int $profit,
    ): void {
        TransactionDetail::create([
            'transaction_id' => $transaction->id,
            'product_id' => $product->id,
            'qty' => $quantity,
            'cost_price' => 5000,
            'selling_price' => 10000,
            'subtotal' => $subtotal,
            'profit' => $profit,
        ]);
    }

    private function addManualDetail(
        Transaction $transaction,
        string $customName,
        int $quantity,
        int $subtotal,
        int $profit,
    ): void {
        TransactionDetail::create([
            'transaction_id' => $transaction->id,
            'custom_name' => $customName,
            'qty' => $quantity,
            'cost_price' => 5000,
            'selling_price' => 10000,
            'subtotal' => $subtotal,
            'profit' => $profit,
        ]);
    }

    private function addAccessoryDetail(
        Transaction $transaction,
        Product $product,
        User $employee,
        int $quantity,
    ): void {
        TransactionDetail::create([
            'transaction_id' => $transaction->id,
            'product_id' => $product->id,
            'served_by_user_id' => $employee->id,
            'qty' => $quantity,
            'cost_price' => 10000,
            'selling_price' => 20000,
            'subtotal' => $quantity * 20000,
            'profit' => $quantity * 10000,
        ]);
    }
}
