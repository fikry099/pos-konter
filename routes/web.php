<?php

use App\Http\Controllers\AiAssistantController;
// Controllers
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\BookkeepingController;
use App\Http\Controllers\CashOutController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\OwnerPpobServerSummaryController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\PpobServerController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReturnController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\TransactionController;
use App\Http\Middleware\EnsureShiftIsOpen;
// Middlewares
use App\Http\Middleware\EnsureUserIsOwner;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 1. RUTE AUTH (GUEST ONLY)
|--------------------------------------------------------------------------
*/
Route::middleware(['guest'])->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::get('/', function () {
    return redirect()->route('shifts.index');
});

/*
|--------------------------------------------------------------------------
| 2. RUTE APLIKASI TERPROTEKSI (AKUN CABANG & OWNER)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])->group(function () {

    // Self-Service Profile & Ganti Password
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    // Logout
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Switcher Filter Cabang (Khusus Akses Owner via Navbar)
    Route::post('/stores/switch', [StoreController::class, 'switchStore'])->name('stores.switch');

    // Shift & Absensi Kasir
    Route::get('/shift', [ShiftController::class, 'index'])->name('shifts.index');
    Route::post('/shift/open', [ShiftController::class, 'store'])->name('shifts.store');
    Route::post('/shift/close/{id}', [ShiftController::class, 'closeShift'])->name('shifts.close');
    Route::post('/shift/switch/{id}', [ShiftController::class, 'switchShift'])->name('shifts.switch');
    Route::put('/shifts/{shift}/update-initial-cash', [ShiftController::class, 'updateInitialCash'])->name('shifts.update_initial_cash');

    // Restok & Reorder Voucher
    Route::get('/products/restock', [ProductController::class, 'restockView'])->name('products.restock.index');
    Route::post('/products/restock', [ProductController::class, 'processRestock'])->name('products.restock.process');
    Route::get('/products/reorder', [ProductController::class, 'reorderOrder'])->name('products.reorder');
    Route::get('/restocks/export-excel', [ProductController::class, 'exportExcel'])->name('restocks.export_excel');

    // Riwayat Transaksi & Audit Struk
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/export-excel', [TransactionController::class, 'exportExcel'])->name('transactions.export_excel');
    Route::get('/transactions/{id}', [TransactionController::class, 'show'])->name('transactions.show');
    Route::post('/transactions/{id}/cancel', [TransactionController::class, 'cancel'])->name('transactions.cancel');

    // API Sub-Kategori untuk Filter Transaksi
    Route::get('/categories/{parentId}/sub-categories', [TransactionController::class, 'getSubCategories'])->name('categories.sub_categories');

    // Modul Pengeluaran Kas Operasional (Expenses)
    Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
    Route::get('/expenses/export-excel', [ExpenseController::class, 'exportExcel'])->name('expenses.export_excel');
    Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
    Route::delete('/expenses/{id}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');

    // Asisten AI
    Route::get('/ai-assistant', [AiAssistantController::class, 'index'])->name('ai.index');
    Route::post('/ai-assistant/chat', [AiAssistantController::class, 'chat'])->name('ai.chat');

    // Modul Retur Barang
    Route::get('/returns', [ReturnController::class, 'index'])->name('returns.index');
    Route::get('/returns/create', [ReturnController::class, 'create'])->name('returns.create');
    Route::get('/returns/search-transaction', [ReturnController::class, 'searchTransaction'])->name('returns.search');
    Route::post('/returns', [ReturnController::class, 'store'])->name('returns.store');

    // Saldo Server PPOB
    Route::get('/ppob-servers', [PpobServerController::class, 'index'])->name('ppob_servers.index');
    Route::post('/ppob-servers/add-server', [PpobServerController::class, 'storeServer'])->name('ppob_servers.store');
    Route::post('/ppob-servers/add-deposit', [PpobServerController::class, 'addDeposit'])->name('ppob_servers.deposit');

    /*
    |--------------------------------------------------------------------------
    | 3. ROUTE KHUSUS ROLE OWNER (MANAGEMENT, HPP, & DASHBOARD TOKO)
    |--------------------------------------------------------------------------
    */
    Route::middleware([EnsureUserIsOwner::class])->group(function () {

        // Dashboard Analisis Keuangan & Profits
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Monitoring Shift, Absensi, & Audit Laci Seluruh Toko
        Route::get('/owner/monitoring', [DashboardController::class, 'monitoring'])->name('owner.monitoring');

        // Ringkasan Saldo Server PPOB Seluruh Cabang
        Route::get('/owner/ppob-server-summary', [OwnerPpobServerSummaryController::class, 'index'])
            ->name('owner.ppob-server-summary');
        Route::post(
            '/owner/ppob-server-summary/stores/{store}/servers/{server}/balance',
            [OwnerPpobServerSummaryController::class, 'updateBalance'],
        )->name('owner.ppob-server-summary.balance.update');

        // Pembukuan Keuangan, Export Excel, Rekap Bonus, & Detail Absensi Karyawan
        Route::get('/owner/bookkeeping', [BookkeepingController::class, 'index'])->name('owner.bookkeeping');
        Route::get('/owner/bookkeeping/export', [BookkeepingController::class, 'exportExcel'])->name('owner.bookkeeping.export');
        Route::get('/owner/attendances/{user}', [BookkeepingController::class, 'userAttendanceDetail'])->name('owner.attendances.detail');

        // Halaman Khusus Riwayat Restok Barang
        Route::get('/owner/restock-history', [BookkeepingController::class, 'restockHistory'])->name('owner.restock.history');

        // Master Produk & Katalog Terpusat (Pengaturan HPP & Harga Modal)
        Route::resource('products', ProductController::class)->except(['show']);

        // Modul Pengeluaran Toko (Role Owner)
        Route::get('/owner/expenses', [ExpenseController::class, 'ownerIndex'])->name('owner.expenses.index');
        Route::post('/owner/expenses', [ExpenseController::class, 'ownerStore'])->name('owner.expenses.store');
        Route::delete('/owner/expenses/{id}', [ExpenseController::class, 'ownerDestroy'])->name('owner.expenses.destroy');

        // Manajemen Data Karyawan (Bukan Akun Login)
        Route::resource('owner/employees', EmployeeController::class)
            ->except(['show'])
            ->names([
                'index' => 'owner.employees.index',
                'create' => 'owner.employees.create',
                'store' => 'owner.employees.store',
                'edit' => 'owner.employees.edit',
                'update' => 'owner.employees.update',
                'destroy' => 'owner.employees.destroy',
            ]);

    });

    /*
    |--------------------------------------------------------------------------
    | 4. ROUTE POS (Dapat Diakses Akun Cabang & Owner saat Shift AKTIF)
    |--------------------------------------------------------------------------
    */
    Route::middleware([EnsureShiftIsOpen::class])->group(function () {
        Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
        Route::post('/pos/cart/add', [PosController::class, 'addToCart'])->name('pos.cart.add');
        Route::post('/pos/cart/update/{key}', [PosController::class, 'updateCart'])->name('pos.cart.update');
        Route::get('/pos/cart/remove/{key}', [PosController::class, 'removeFromCart'])->name('pos.cart.remove');
        Route::get('/pos/cart/clear', [PosController::class, 'clearCart'])->name('pos.cart.clear');
        Route::post('/pos/checkout', [PosController::class, 'store'])->name('pos.checkout');
        Route::post('/pos/cart/assign-staff/{key}', [PosController::class, 'assignStaff'])->name('pos.cart.assign_staff');
        Route::get('/pos/products/by-category', [PosController::class, 'getProductsByCategory'])->name('pos.products.by-category');
        // Modul Tarik Tunai Mandiri
        Route::get('/cash-out', [CashOutController::class, 'index'])->name('cash_out.index');
        Route::post('/cash-out', [CashOutController::class, 'store'])->name('cash_out.store');
    });

});
