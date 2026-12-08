<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Shift;
use App\Models\Store;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardNetProfitTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_and_charts_subtract_employee_bonuses_from_completed_profit(): void
    {
        $this->travelTo(Carbon::parse('2026-11-15 12:00:00'));

        $store = Store::create(['name' => 'Toko Utama', 'code' => 'UTAMA']);
        $otherStore = Store::create(['name' => 'Toko Lain', 'code' => 'LAIN']);
        $owner = User::factory()->create(['role' => 'owner', 'store_id' => $store->id]);
        $employee = User::factory()->create(['role' => 'karyawan', 'store_id' => $store->id]);
        $otherEmployee = User::factory()->create(['role' => 'karyawan', 'store_id' => $otherStore->id]);
        $shift = $this->createShift($store, $employee);
        $otherShift = $this->createShift($otherStore, $otherEmployee);

        $accessories = Category::create(['name' => 'Aksesoris HP', 'slug' => 'aksesoris-hp']);
        $accessoryProduct = Product::create([
            'category_id' => $accessories->id,
            'name' => 'Casing HP',
            'type' => 'physical',
            'cost_price' => 10000,
            'selling_price' => 20000,
        ]);

        $completedSale = $this->createTransaction($store, $employee, $shift, 'TRX-COMPLETED', 10000);
        $this->addAccessoryDetail($completedSale, $accessoryProduct, $employee, 2);
        Expense::create([
            'store_id' => $store->id,
            'shift_id' => $shift->id,
            'category' => 'operational',
            'user_id' => $employee->id,
            'description' => 'Biaya operasional',
            'amount' => 3000,
        ]);

        $cancelledSale = $this->createTransaction($store, $employee, $shift, 'TRX-CANCELLED', 9000, 'cancelled');
        $this->addAccessoryDetail($cancelledSale, $accessoryProduct, $employee, 9);

        $otherStoreSale = $this->createTransaction($otherStore, $otherEmployee, $otherShift, 'TRX-OTHER', 5000);
        $this->addAccessoryDetail($otherStoreSale, $accessoryProduct, $otherEmployee, 5);

        $response = $this->actingAs($owner)->get(route('dashboard'));

        $response->assertOk();
        $this->assertSame(8000.0, $response->viewData('todayNetProfit'));
        $this->assertSame(3000.0, (float) $response->viewData('todayExpenses'));
        $this->assertSame(8000.0, $response->viewData('monthNetProfit'));
        $this->assertSame(8000.0, collect($response->viewData('dailyChartData'))->last()['profit']);
        $this->assertSame(8000.0, collect($response->viewData('monthlyChartData'))->last()['profit']);
    }

    private function createShift(Store $store, User $employee): Shift
    {
        return Shift::create([
            'store_id' => $store->id,
            'user_id' => $employee->id,
            'user_ids' => [$employee->id],
            'start_time' => '2026-11-15 08:00:00',
            'cash_initial' => 0,
        ]);
    }

    private function createTransaction(
        Store $store,
        User $employee,
        Shift $shift,
        string $invoiceCode,
        int $profit,
        string $status = 'completed',
    ): Transaction {
        return Transaction::create([
            'store_id' => $store->id,
            'invoice_code' => $invoiceCode,
            'user_id' => $employee->id,
            'shift_id' => $shift->id,
            'total_cost' => 0,
            'total_price' => $profit,
            'total_profit' => $profit,
            'pay_amount' => $profit,
            'change_amount' => 0,
            'payment_method' => 'cash',
            'status' => $status,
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
