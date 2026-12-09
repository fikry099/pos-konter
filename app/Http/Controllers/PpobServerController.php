<?php

namespace App\Http\Controllers;

use App\Models\PpobDeposit;
use App\Models\PpobServer;
use App\Models\PpobServerBalance;
use App\Models\Store;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PpobServerController extends Controller
{
    /**
     * Menampilkan halaman utama monitoring saldo server dan riwayat isi ulang
     */
    public function index(Request $request): View|RedirectResponse
    {
        $store = $this->activeStore();

        if (! $store) {
            $redirectRoute = Auth::user()->isOwner() ? 'dashboard' : 'shifts.index';

            return redirect()->route($redirectRoute)
                ->with('error', 'Pilih satu cabang terlebih dahulu untuk melihat saldo server.');
        }

        $servers = PpobServer::with([
            'balances' => function (HasMany $balances) use ($store): void {
                $balances->where('store_id', $store->id);
            },
        ])->get();
        $month = $request->input('month', date('Y-m'));

        $recentDeposits = PpobDeposit::with(['server', 'user'])
            ->where('store_id', $store->id)
            ->whereYear('created_at', substr($month, 0, 4))
            ->whereMonth('created_at', substr($month, 5, 2))
            ->latest()
            ->paginate(10)
            ->appends(['month' => $month]);

        return view('ppob_servers.index', compact('servers', 'recentDeposits', 'store'));
    }

    /**
     * Menyimpan server / aplikasi PPOB baru (misal: Propana, Seabank, Mitra Shopee)
     */
    public function storeServer(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|unique:ppob_servers,name|max:50',
        ], [
            'name.unique' => 'Nama server/aplikasi ini sudah terdaftar!',
        ]);

        DB::transaction(function () use ($request): void {
            $server = PpobServer::create([
                'name' => trim($request->name),
                'is_active' => true,
            ]);

            foreach (Store::query()->pluck('id') as $storeId) {
                PpobServerBalance::create([
                    'store_id' => $storeId,
                    'ppob_server_id' => $server->id,
                    'balance' => 0,
                ]);
            }
        });

        return back()->with('success', 'Server PPOB baru berhasil ditambahkan!');
    }

    /**
     * Menambahkan isi ulang saldo (deposit) ke server tertentu
     */
    public function addDeposit(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ppob_server_id' => 'required|exists:ppob_servers,id',
            'amount' => 'required|numeric|min:1',
            'notes' => 'nullable|string|max:255',
        ]);

        $store = $this->activeStore();

        if (! $store) {
            return back()->with('error', 'Pilih satu cabang terlebih dahulu untuk mengisi saldo server.');
        }

        $server = PpobServer::findOrFail($validated['ppob_server_id']);

        DB::transaction(function () use ($validated, $server, $store): void {
            $balance = PpobServerBalance::firstOrCreate(
                [
                    'store_id' => $store->id,
                    'ppob_server_id' => $server->id,
                ],
                ['balance' => 0],
            );
            $balance->increment('balance', $validated['amount']);

            PpobDeposit::create([
                'ppob_server_id' => $server->id,
                'store_id' => $store->id,
                'amount' => $validated['amount'],
                'notes' => $validated['notes'] ?? null,
                'user_id' => Auth::id(),
            ]);
        });

        return back()->with(
            'success',
            'Isi ulang saldo '.$server->name.' cabang '.$store->name.' sebesar Rp '.number_format((float) $validated['amount'], 0, ',', '.').' berhasil!',
        );
    }

    private function activeStore(): ?Store
    {
        $user = Auth::user();

        if (session()->has('selected_store_id')) {
            $selectedStoreId = (int) session('selected_store_id');
            $storeId = $selectedStoreId > 0 ? $selectedStoreId : null;
        } elseif ($user->isOwner()) {
            $storeId = (int) ($user->store_id ?? 1);
        } else {
            $storeId = $user->store_id;
        }

        return $storeId ? Store::find($storeId) : null;
    }
}
