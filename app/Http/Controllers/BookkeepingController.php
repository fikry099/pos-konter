<?php

namespace App\Http\Controllers;

use App\Exports\BookkeepingExport;
use App\Models\Attendance;
use App\Models\Category;
use App\Models\Restock;
use App\Models\Shift;
use App\Models\Store;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;

class BookkeepingController extends Controller
{
    private function getActiveStoreId()
    {
        if (session()->has('selected_store_id')) {
            $selectedStoreId = (int) session('selected_store_id');

            return $selectedStoreId > 0 ? $selectedStoreId : null;
        }

        return Auth::user()->store_id ?? 1;
    }

    private function getCategorySalesSummary(int|string|null $storeId, int|string $month, int|string $year): array
    {
        $categoriesById = Category::query()
            ->get(['id', 'parent_id', 'name', 'slug'])
            ->keyBy('id');

        $rootCategoryIds = [];
        foreach ($categoriesById as $category) {
            $rootCategory = $category;
            $visitedCategoryIds = [];

            while ($rootCategory->parent_id !== null) {
                if (isset($visitedCategoryIds[$rootCategory->id])) {
                    break;
                }

                $visitedCategoryIds[$rootCategory->id] = true;
                $parentCategory = $categoriesById->get($rootCategory->parent_id);

                if ($parentCategory === null) {
                    break;
                }

                $rootCategory = $parentCategory;
            }

            if ($rootCategory->parent_id === null) {
                $rootCategoryIds[$category->id] = (int) $rootCategory->id;
            }
        }

        $categorySummary = [];
        $rootCategories = $categoriesById->whereNull('parent_id')->sortBy('name');
        $manualRootCategoryIds = [];

        foreach ($rootCategories as $category) {
            $categorySummary[$category->id] = [
                'category_id' => (int) $category->id,
                'category_name' => $category->name,
                'quantity' => 0,
                'omset' => 0.0,
                'profit' => 0.0,
            ];

            $slug = strtolower($category->slug);

            foreach ([
                'pulsa' => 'pulsa',
                'voucher' => 'voucher',
                'perdana' => 'perdana',
                'pln' => 'pln',
                'bank' => 'bank',
                'ewallet' => 'ewallet',
            ] as $key => $slugPart) {
                if (str_contains($slug, $slugPart)) {
                    $manualRootCategoryIds[$key] = (int) $category->id;
                }
            }
        }

        $salesByCategory = TransactionDetail::query()
            ->join('transactions', 'transactions.id', '=', 'transaction_details.transaction_id')
            ->join('products', 'products.id', '=', 'transaction_details.product_id')
            ->where('transactions.status', 'completed')
            ->whereYear('transactions.created_at', $year)
            ->whereMonth('transactions.created_at', $month)
            ->when($storeId !== null, fn ($query) => $query->where('transactions.store_id', $storeId))
            ->select('products.category_id')
            ->selectRaw('SUM(transaction_details.qty) as quantity')
            ->selectRaw('SUM(transaction_details.subtotal) as omset')
            ->selectRaw('SUM(transaction_details.profit) as profit')
            ->groupBy('products.category_id')
            ->get();

        foreach ($salesByCategory as $sale) {
            $rootCategoryId = $rootCategoryIds[$sale->category_id] ?? null;

            if ($rootCategoryId !== null && isset($categorySummary[$rootCategoryId])) {
                $categorySummary[$rootCategoryId]['quantity'] += (int) $sale->quantity;
                $categorySummary[$rootCategoryId]['omset'] += (float) $sale->omset;
                $categorySummary[$rootCategoryId]['profit'] += (float) $sale->profit;
            }
        }

        $manualSales = TransactionDetail::query()
            ->join('transactions', 'transactions.id', '=', 'transaction_details.transaction_id')
            ->whereNull('transaction_details.product_id')
            ->where('transactions.status', 'completed')
            ->whereYear('transactions.created_at', $year)
            ->whereMonth('transactions.created_at', $month)
            ->when($storeId !== null, fn ($query) => $query->where('transactions.store_id', $storeId))
            ->select('transaction_details.custom_name')
            ->selectRaw('SUM(transaction_details.qty) as quantity')
            ->selectRaw('SUM(transaction_details.subtotal) as omset')
            ->selectRaw('SUM(transaction_details.profit) as profit')
            ->groupBy('transaction_details.custom_name')
            ->get();

        $manualCategoryRules = [
            'voucher' => ['voucher', 'vocer', 'kuota'],
            'perdana' => ['perdana', 'kartu'],
            'pulsa' => ['pulsa'],
            'pln' => ['token', 'pln'],
            'bank' => ['transfer', 'bank', 'bca', 'bri', 'mandiri', 'bni', 'bsi'],
            'ewallet' => ['e-wallet', 'ewallet', 'dana', 'ovo', 'gopay', 'shopeepay', 'linkaja', 'maxim'],
        ];

        foreach ($manualSales as $sale) {
            $customName = strtolower($sale->custom_name ?? '');
            $rootCategoryId = null;

            foreach ($manualCategoryRules as $categoryKey => $keywords) {
                if (! isset($manualRootCategoryIds[$categoryKey])) {
                    continue;
                }

                foreach ($keywords as $keyword) {
                    if (str_contains($customName, $keyword)) {
                        $rootCategoryId = $manualRootCategoryIds[$categoryKey];
                        break 2;
                    }
                }
            }

            if ($rootCategoryId === null && str_starts_with($customName, 'top-up ')) {
                $rootCategoryId = $manualRootCategoryIds['ewallet'] ?? null;
            }

            if ($rootCategoryId !== null) {
                $categorySummary[$rootCategoryId]['quantity'] += (int) $sale->quantity;
                $categorySummary[$rootCategoryId]['omset'] += (float) $sale->omset;
                $categorySummary[$rootCategoryId]['profit'] += (float) $sale->profit;
            }
        }

        return array_values($categorySummary);
    }

    /**
     * Helper privat untuk mengambil data rekap keuangan dan bonus karyawan
     */
    private function getBookkeepingData($storeId, $month, $year)
    {
        $periodStart = Carbon::createFromDate((int) $year, (int) $month, 1)
            ->startOfMonth()
            ->startOfDay();
        $periodEnd = (clone $periodStart)->endOfMonth()->endOfDay();

        $bonusByEmployee = TransactionDetail::query()
            ->eligibleForEmployeeBonus($storeId, $periodStart, $periodEnd)
            ->select('transaction_details.served_by_user_id')
            ->selectRaw('SUM(transaction_details.qty) as accessories_qty')
            ->selectRaw('SUM(transaction_details.subtotal) as accessories_omset')
            ->groupBy('transaction_details.served_by_user_id')
            ->get()
            ->keyBy('served_by_user_id');

        // Include inactive employees who earned a bonus during this period.
        $employees = User::where('role', 'karyawan')
            ->where(function ($query) use ($storeId, $bonusByEmployee) {
                $query->where(function ($activeEmployeesQuery) use ($storeId) {
                    $activeEmployeesQuery->where('is_active', true)
                        ->when($storeId !== null, fn ($query) => $query->where(function ($query) use ($storeId) {
                            $query->where('store_id', $storeId)->orWhereNull('store_id');
                        }));
                });

                if ($bonusByEmployee->isNotEmpty()) {
                    $query->orWhereIn('id', $bonusByEmployee->keys());
                }
            })
            ->get();

        $employeeReport = $employees->map(function ($employee) use ($storeId, $month, $year, $bonusByEmployee) {
            // Total Shift Ditugaskan
            $totalShifts = Shift::query()
                ->when($storeId !== null, fn ($query) => $query->where('store_id', $storeId))
                ->whereYear('created_at', $year)
                ->whereMonth('created_at', $month)
                ->get()
                ->filter(function ($shift) use ($employee) {
                    if (is_array($shift->user_ids)) {
                        return in_array($employee->id, $shift->user_ids);
                    }

                    return $shift->user_id == $employee->id;
                })->count();

            // Data Absensi
            $attendancesQuery = Attendance::where('user_id', $employee->id)
                ->when($storeId !== null, fn ($query) => $query->where('store_id', $storeId))
                ->whereYear('date', $year)
                ->whereMonth('date', $month);

            $totalOnTime = (clone $attendancesQuery)->where('is_on_time', true)->count();
            $totalLate = (clone $attendancesQuery)->where('is_on_time', false)->count();
            $attendanceList = (clone $attendancesQuery)->latest('date')->latest('check_in')->get();

            $accessoryTotals = $bonusByEmployee->get($employee->id);
            $totalAccessoriesQty = (int) ($accessoryTotals->accessories_qty ?? 0);
            $totalAccessoriesOmset = (float) ($accessoryTotals->accessories_omset ?? 0);
            $totalBonusAmount = $totalAccessoriesQty * TransactionDetail::ACCESSORY_BONUS_RATE;

            return [
                'user_id' => $employee->id,
                'name' => $employee->name,
                'role' => $employee->role,
                'total_shifts' => $totalShifts,
                'total_ontime' => $totalOnTime,
                'total_late' => $totalLate,
                'attendances' => $attendanceList,
                'accessories_qty' => $totalAccessoriesQty,
                'accessories_omset' => $totalAccessoriesOmset,
                'bonus_rate' => TransactionDetail::ACCESSORY_BONUS_RATE,
                'total_bonus' => $totalBonusAmount,
            ];
        });

        // 2. Pembukuan Keuangan
        $trxQuery = Transaction::forStore($storeId)
            ->completed()
            ->whereYear('created_at', $year)
            ->whereMonth('created_at', $month);

        $transactions = (clone $trxQuery)->with('details')->get();

        $totalOmset = (float) $transactions->sum('total_price');
        $totalCost = (float) $transactions->sum('total_cost');
        $totalProfit = (float) $transactions->sum('total_profit');

        // Penerimaan tunai reguler tidak mencakup transaksi tarik tunai.
        $regularCash = (float) $transactions->filter(function ($trx) {
            $method = strtolower($trx->payment_method ?? '');

            return ! str_starts_with($trx->invoice_code ?? '', 'WD-')
                && in_array($method, ['cash', 'tunai', 'cash/tunai', ''], true);
        })->sum('total_price');

        // Pada tarik tunai, hanya biaya admin yang dibayar tunai masuk ke laci.
        $cashWithdrawalFees = (float) $transactions->filter(function ($trx) {
            if (! str_starts_with($trx->invoice_code ?? '', 'WD-')) {
                return false;
            }

            return $trx->details->contains(function ($detail) {
                $customName = strtolower($detail->custom_name ?? '');

                return str_contains($customName, 'admin tunai')
                    || str_contains($customName, 'admin cash');
            });
        })->sum('total_price');

        $totalCash = $regularCash + $cashWithdrawalFees;

        // Penerimaan non-tunai reguler memakai nilai penjualan.
        $regularNonCash = (float) $transactions->filter(function ($trx) {
            $method = strtolower($trx->payment_method ?? '');

            return ! str_starts_with($trx->invoice_code ?? '', 'WD-')
                && in_array($method, ['qris', 'transfer', 'bank', 'ewallet', 'non-cash'], true);
        })->sum('total_price');

        // Only the earned admin fee is non-cash income from a cash withdrawal.
        $cashWithdrawalNonCashFees = (float) $transactions->filter(function ($trx) {
            $method = strtolower($trx->payment_method ?? '');

            if (! str_starts_with($trx->invoice_code ?? '', 'WD-')
                || ! in_array($method, ['qris', 'transfer', 'bank', 'ewallet', 'non-cash'], true)) {
                return false;
            }

            return $trx->details->contains(function ($detail) {
                $customName = strtolower($detail->custom_name ?? '');

                return str_contains($customName, 'admin transfer')
                    || str_contains($customName, 'admin tf')
                    || str_contains($customName, 'admin qris');
            });
        })->sum('total_price');

        $totalQris = $regularNonCash + $cashWithdrawalNonCashFees;

        $totalBonusAllocation = (float) $employeeReport->sum('total_bonus');

        $financialSummary = [
            'total_omset' => $totalOmset,
            'total_cost' => $totalCost,
            'net_profit' => $totalProfit - $totalBonusAllocation,
            'total_bonus_allocation' => $totalBonusAllocation,
            'total_cash' => $totalCash,
            'total_qris' => $totalQris,
        ];

        return [
            'employeeReport' => $employeeReport,
            'financialSummary' => $financialSummary,
        ];
    }

    /**
     * Halaman Utama Pembukuan & Rekap Bonus Karyawan (Role Owner)
     */
    public function index(Request $request)
    {
        $storeId = $this->getActiveStoreId();
        $selectedStore = Store::find($storeId);

        $month = str_pad($request->input('month', date('m')), 2, '0', STR_PAD_LEFT);
        $year = $request->input('year', date('Y'));

        $data = $this->getBookkeepingData($storeId, $month, $year);
        $categorySummary = $this->getCategorySalesSummary($storeId, $month, $year);

        $totalRestockCost = Restock::query()
            ->when($storeId !== null, fn ($query) => $query->where('store_id', $storeId))
            ->whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->sum('total_cost');

        return view('owner.bookkeeping.index', [
            'selectedStore' => $selectedStore,
            'month' => $month,
            'year' => $year,
            'employeeReport' => $data['employeeReport'],
            'financialSummary' => $data['financialSummary'],
            'categorySummary' => $categorySummary,
            'totalRestockCost' => $totalRestockCost,
        ]);
    }

    /**
     * Export Laporan Pembukuan ke Excel
     */
    public function exportExcel(Request $request)
    {
        $storeId = $this->getActiveStoreId();
        $month = str_pad($request->input('month', date('m')), 2, '0', STR_PAD_LEFT);
        $year = $request->input('year', date('Y'));

        $data = $this->getBookkeepingData($storeId, $month, $year);
        $categorySummary = $this->getCategorySalesSummary($storeId, $month, $year);

        $fileName = 'Pembukuan_Laporan_'.date('F', mktime(0, 0, 0, (int) $month, 1))."_{$year}.xlsx";

        return Excel::download(
            new BookkeepingExport(
                $data['financialSummary'],
                $data['employeeReport'],
                $month,
                $year,
                $categorySummary
            ),
            $fileName
        );
    }

    public function restockHistory(Request $request)
    {
        $storeId = $this->getActiveStoreId();
        $selectedStore = Store::find($storeId);

        $month = str_pad($request->input('month', date('m')), 2, '0', STR_PAD_LEFT);
        $year = $request->input('year', date('Y'));

        $query = Restock::where('store_id', $storeId)
            ->whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->with(['product', 'user']);

        if ($request->filled('search')) {
            $search = strtolower(trim($request->search));
            $query->whereHas('product', function ($q) use ($search) {
                $q->whereRaw('LOWER(name) LIKE ?', ["%{$search}%"])
                    ->orWhereRaw('LOWER(code) LIKE ?', ["%{$search}%"]);
            });
        }

        $totalRestockCost = (clone $query)->sum('total_cost');
        $restockHistories = $query->latest()->paginate(15)->withQueryString();

        return view('owner.bookkeeping.restock-history', compact(
            'selectedStore',
            'month',
            'year',
            'restockHistories',
            'totalRestockCost'
        ));
    }

    public function userAttendanceDetail(Request $request, User $user)
    {
        $month = str_pad($request->input('month', date('m')), 2, '0', STR_PAD_LEFT);
        $year = $request->input('year', date('Y'));

        $startDate = "{$year}-{$month}-01";
        $endDate = Carbon::parse($startDate)->endOfMonth()->toDateString();

        $baseQuery = Attendance::where('user_id', $user->id)
            ->whereBetween('date', [$startDate, $endDate]);

        $totalOnTime = (clone $baseQuery)->where('is_on_time', true)->count();
        $totalLate = (clone $baseQuery)->where('is_on_time', false)->count();

        $attendances = (clone $baseQuery)
            ->latest('date')
            ->latest('check_in')
            ->paginate(15)
            ->withQueryString();

        return view('owner.bookkeeping.user-detail', compact(
            'user', 'attendances', 'month', 'year', 'totalOnTime', 'totalLate'
        ));
    }
}
