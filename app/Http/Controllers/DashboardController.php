<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Shift;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    private function getActiveStoreId()
    {
        if (session()->has('selected_store_id')) {
            $selectedStoreId = (int) session('selected_store_id');

            return $selectedStoreId > 0 ? $selectedStoreId : null;
        }

        return Auth::user()->store_id ?? 1;
    }

    /**
     * Menampilkan Halaman Dashboard Pemilik Toko
     */
    public function index()
    {
        $activeStoreId = $this->getActiveStoreId();

        $today = Carbon::today();
        $startOfMonth = Carbon::now()->startOfMonth();

        // 1. STATISTIK HARI INI (FILTER BY STORE_ID & CATEGORY OPERATIONAL)
        $todaySales = Transaction::forStore($activeStoreId)->completed()->whereDate('created_at', $today)->sum('total_price');
        $todayGrossProfit = Transaction::forStore($activeStoreId)->completed()->whereDate('created_at', $today)->sum('total_profit');

        $todayExpenses = Expense::where('store_id', $activeStoreId)
            ->whereDate('created_at', $today)
            ->where('category', 'operational')
            ->sum('amount');

        // 2. STATISTIK BULAN INI (FILTER BY STORE_ID)
        $monthSales = Transaction::forStore($activeStoreId)->completed()->whereDate('created_at', '>=', $startOfMonth)->sum('total_price');
        $monthGrossProfit = Transaction::forStore($activeStoreId)->completed()->whereDate('created_at', '>=', $startOfMonth)->sum('total_profit');

        $chartStart = $today->copy()->subMonths(5)->startOfMonth()->startOfDay();
        $bonusByDate = TransactionDetail::query()
            ->eligibleForEmployeeBonus($activeStoreId, $chartStart, $today->copy()->endOfDay())
            ->selectRaw('DATE(transactions.created_at) as bonus_date')
            ->selectRaw('SUM(transaction_details.qty) as accessory_qty')
            ->groupByRaw('DATE(transactions.created_at)')
            ->get()
            ->keyBy('bonus_date');

        $todayBonus = (int) data_get($bonusByDate->get($today->toDateString()), 'accessory_qty', 0)
            * TransactionDetail::ACCESSORY_BONUS_RATE;
        $monthBonusQuantity = $bonusByDate
            ->filter(fn ($bonus) => str_starts_with($bonus->bonus_date, $today->format('Y-m')))
            ->sum('accessory_qty');

        $todayNetProfit = (float) $todayGrossProfit - $todayBonus;
        $monthNetProfit = (float) $monthGrossProfit
            - ((int) $monthBonusQuantity * TransactionDetail::ACCESSORY_BONUS_RATE);

        // 3. SHIFT SAAT INI / SHIFT TERAKHIR (FILTER BY STORE_ID)
        $activeShift = Shift::getActiveShift($activeStoreId);
        $recentShifts = Shift::where('store_id', $activeStoreId)->with('user')->latest()->take(5)->get();

        // 4. TRANSAKSI TERBARU (FILTER BY STORE_ID)
        $latestTransactions = Transaction::forStore($activeStoreId)->with(['user', 'details.product'])->latest()->take(5)->get();

        // 5. DATA GRAFIK PENJUALAN & PROFIT 6 BULAN TERAKHIR
        $monthlyChartData = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            $year = $date->year;
            $month = $date->month;

            $sales = Transaction::forStore($activeStoreId)
                ->completed()
                ->whereYear('created_at', $year)
                ->whereMonth('created_at', $month)
                ->sum('total_price');

            $grossProfit = Transaction::forStore($activeStoreId)
                ->completed()
                ->whereYear('created_at', $year)
                ->whereMonth('created_at', $month)
                ->sum('total_profit');
            $monthBonusQuantity = $bonusByDate
                ->filter(fn ($bonus) => str_starts_with($bonus->bonus_date, $date->format('Y-m')))
                ->sum('accessory_qty');

            $monthlyChartData[] = [
                'month_name' => $date->format('M Y'),
                'sales' => (float) $sales,
                'profit' => (float) $grossProfit
                    - ((int) $monthBonusQuantity * TransactionDetail::ACCESSORY_BONUS_RATE),
            ];
        }

        // 6. DATA GRAFIK HARIAN (KHUSUS 7 HARI TERAKHIR)
        $dailyChartData = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i);

            $sales = Transaction::forStore($activeStoreId)
                ->completed()
                ->whereDate('created_at', $date)
                ->sum('total_price');

            $grossProfit = Transaction::forStore($activeStoreId)
                ->completed()
                ->whereDate('created_at', $date)
                ->sum('total_profit');
            $bonusQuantity = (int) data_get($bonusByDate->get($date->toDateString()), 'accessory_qty', 0);

            $dailyChartData[] = [
                'day_label' => $date->format('d M'),
                'sales' => (float) $sales,
                'profit' => (float) $grossProfit
                    - ($bonusQuantity * TransactionDetail::ACCESSORY_BONUS_RATE),
            ];
        }

        return view('dashboard.index', compact(
            'activeStoreId',
            'todaySales',
            'todayExpenses',
            'todayNetProfit',
            'monthSales',
            'monthNetProfit',
            'activeShift',
            'recentShifts',
            'latestTransactions',
            'monthlyChartData',
            'dailyChartData'
        ));
    }

    /**
     * Menampilkan Halaman Monitoring Absensi Karyawan & Audit Kas Toko (Khusus Owner)
     */
    public function monitoring()
    {
        $storeId = $this->getActiveStoreId();

        $activeShift = Shift::where('store_id', $storeId)->where('status', 'open')->with(['user', 'expenses'])->first();

        $currentCashSales = 0;
        $currentExpenses = 0;

        if ($activeShift) {
            $currentExpenses = $activeShift->expenses->sum('amount');
            $currentCashSales = Transaction::forStore($storeId)
                ->where('shift_id', $activeShift->id)
                ->where('payment_method', 'cash')
                ->sum('total_price');
        }

        $shifts = Shift::where('store_id', $storeId)->with(['user', 'expenses'])->latest()->get();

        $startOfMonth = Carbon::now()->startOfMonth();

        $totalSelisihBulanIni = Shift::where('store_id', $storeId)
            ->where('status', 'closed')
            ->whereDate('created_at', '>=', $startOfMonth)
            ->get()
            ->sum(function ($shift) {
                $expected = ($shift->start_cash ?? 0) + ($shift->cash_sales ?? 0) - ($shift->total_expenses ?? 0);

                return ($shift->end_cash ?? 0) - $expected;
            });

        $expenses = Expense::where('store_id', $storeId)->with('user')->latest()->get();

        return view('owner.monitoring', compact(
            'activeShift',
            'currentCashSales',
            'currentExpenses',
            'shifts',
            'totalSelisihBulanIni',
            'expenses'
        ));
    }
}
