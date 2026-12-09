<?php

namespace App\Http\Controllers;

use App\Models\PpobDeposit;
use App\Models\PpobServer;
use App\Models\PpobServerBalance;
use App\Models\PpobServerBalanceAdjustment;
use App\Models\Store;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use stdClass;

class OwnerPpobServerSummaryController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $reportDate = Carbon::parse($validated['date'] ?? today()->toDateString());

        $activeStoreId = $this->getActiveStoreId();

        /** @var Collection<int, Store> $stores */
        $storesQuery = Store::query();

        if ($activeStoreId !== null) {
            $storesQuery->whereKey($activeStoreId);
        }

        $stores = $storesQuery
            ->orderBy('name')
            ->get(['id', 'name', 'is_active']);
        $storeScope = $activeStoreId === null
            ? 'Semua cabang'
            : ($stores->first()?->name ?? 'Cabang tidak ditemukan');
        /** @var Collection<int, PpobServer> $servers */
        $servers = PpobServer::query()
            ->orderBy('name')
            ->get(['id', 'name']);
        $storeIds = $stores->pluck('id')->all();
        $balanceAdjustments = PpobServerBalanceAdjustment::query()
            ->with(['store', 'server', 'user'])
            ->whereIn('store_id', $storeIds)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        /** @var Collection<int, PpobServerBalance> $balanceRows */
        $balanceRows = PpobServerBalance::query()
            ->whereIn('store_id', $storeIds)
            ->get(['store_id', 'ppob_server_id', 'balance']);
        /** @var Collection<string, PpobServerBalance> $balances */
        $balances = $balanceRows->keyBy(fn (PpobServerBalance $balance): string => $this->summaryKey(
            (int) $balance->getAttribute('store_id'),
            (int) $balance->getAttribute('ppob_server_id'),
        ));

        $startOfDay = $reportDate->copy()->startOfDay();
        $startOfTomorrow = $startOfDay->copy()->addDay();

        $usageRows = DB::table('transaction_details')
            ->join('transactions', 'transactions.id', '=', 'transaction_details.transaction_id')
            ->join('ppob_servers', function (JoinClause $join): void {
                $join->whereRaw(
                    'LOWER(ppob_servers.name) = LOWER(TRIM(transaction_details.digital_provider))',
                );
            })
            ->whereIn('transactions.store_id', $storeIds)
            ->where('transactions.created_at', '>=', $startOfDay)
            ->where('transactions.created_at', '<', $startOfTomorrow)
            ->whereNotNull('transaction_details.digital_provider')
            ->select('transactions.store_id', 'ppob_servers.id as ppob_server_id')
            ->selectRaw('SUM(transaction_details.cost_price * transaction_details.qty) as usage_amount')
            ->groupBy('transactions.store_id', 'ppob_servers.id')
            ->get();
        /** @var Collection<string, float> $usageByBranchAndServer */
        $usageByBranchAndServer = $usageRows->mapWithKeys(fn (stdClass $row): array => [
            $this->summaryKey((int) $row->store_id, (int) $row->ppob_server_id) => (float) $row->usage_amount,
        ]);

        /** @var Collection<int, PpobDeposit> $reportDateDeposits */
        $reportDateDeposits = PpobDeposit::query()
            ->whereIn('store_id', $storeIds)
            ->where('created_at', '>=', $startOfDay)
            ->where('created_at', '<', $startOfTomorrow)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get(['id', 'store_id', 'ppob_server_id', 'amount', 'notes', 'created_at']);
        /** @var Collection<string, Collection<int, PpobDeposit>> $depositsByBranchAndServer */
        $depositsByBranchAndServer = $reportDateDeposits->groupBy(fn (PpobDeposit $deposit): string => $this->summaryKey(
            (int) $deposit->getAttribute('store_id'),
            (int) $deposit->getAttribute('ppob_server_id'),
        ));

        /** @var Collection<int, array<string, mixed>> $branchSummaries */
        $branchSummaries = $stores->map(fn (Store $store): array => $this->summarizeBranch(
            $store,
            $servers,
            $balances,
            $usageByBranchAndServer,
            $depositsByBranchAndServer,
        ));

        return view('owner.ppob-server-summary.index', compact(
            'balanceAdjustments',
            'branchSummaries',
            'reportDate',
            'storeScope',
        ));
    }

    public function updateBalance(Request $request, Store $store, PpobServer $server): RedirectResponse
    {
        $validationData = $request->all();
        $balanceInput = $validationData['balance'] ?? null;

        if (is_string($balanceInput) && preg_match('/^\d{1,3}(?:\.\d{3})+$/', $balanceInput) === 1) {
            $validationData['balance'] = str_replace('.', '', $balanceInput);
        }

        $validated = Validator::make($validationData, [
            'balance' => ['required', 'integer', 'min:0', 'max:9999999999999'],
            'reason' => ['nullable', 'string', 'max:500'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ], [
            'balance.integer' => 'Saldo baru harus berupa angka Rupiah tanpa desimal.',
            'balance.min' => 'Saldo baru tidak boleh kurang dari 0.',
        ])->validate();

        DB::transaction(function () use ($validated, $store, $server): void {
            $balance = PpobServerBalance::query()->firstOrCreate(
                [
                    'store_id' => $store->id,
                    'ppob_server_id' => $server->id,
                ],
                ['balance' => 0],
            );
            $balance = PpobServerBalance::query()
                ->whereKey($balance->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $previousBalance = $balance->balance;

            $balance->update(['balance' => $validated['balance']]);

            PpobServerBalanceAdjustment::create([
                'store_id' => $store->id,
                'ppob_server_id' => $server->id,
                'user_id' => Auth::id(),
                'previous_balance' => $previousBalance,
                'new_balance' => $balance->balance,
                'reason' => $validated['reason'] ?? '',
            ]);
        });

        return redirect()
            ->route('owner.ppob-server-summary', ['date' => $validated['date'] ?? today()->toDateString()])
            ->with('success', 'Saldo '.$server->name.' berhasil disesuaikan.');
    }

    private function getActiveStoreId(): int|string|null
    {
        if (session()->has('selected_store_id')) {
            $selectedStoreId = (int) session('selected_store_id');

            return $selectedStoreId > 0 ? $selectedStoreId : null;
        }

        return Auth::user()->store_id ?? 1;
    }

    /**
     * @param  Collection<int, PpobServer>  $servers
     * @param  Collection<string, PpobServerBalance>  $balances
     * @param  Collection<string, float>  $usageByBranchAndServer
     * @param  Collection<string, Collection<int, PpobDeposit>>  $depositsByBranchAndServer
     * @return array{
     *     store: Store,
     *     serverSummaries: Collection<int, array{
     *         server: PpobServer,
     *         current_balance: float,
     *         usage_on_date: float,
     *         top_up_count: int,
     *         top_up_total: float,
     *         top_ups: Collection<int, PpobDeposit>
     *     }>,
     *     totals: array{
     *         current_balance: float,
     *         usage_on_date: float,
     *         top_up_count: int,
     *         top_up_total: float
     *     }
     * }
     */
    private function summarizeBranch(
        Store $store,
        Collection $servers,
        Collection $balances,
        Collection $usageByBranchAndServer,
        Collection $depositsByBranchAndServer,
    ): array {
        $serverSummaries = $servers->map(function (PpobServer $server) use (
            $store,
            $balances,
            $usageByBranchAndServer,
            $depositsByBranchAndServer,
        ): array {
            $key = $this->summaryKey((int) $store->getKey(), (int) $server->getKey());
            $balance = $balances->get($key);
            $topUps = $depositsByBranchAndServer->get($key, collect());

            return [
                'server' => $server,
                'current_balance' => $balance instanceof PpobServerBalance ? (float) $balance->balance : 0.0,
                'usage_on_date' => (float) $usageByBranchAndServer->get($key, 0),
                'top_up_count' => $topUps->count(),
                'top_up_total' => (float) $topUps->sum('amount'),
                'top_ups' => $topUps,
            ];
        });

        return [
            'store' => $store,
            'serverSummaries' => $serverSummaries,
            'totals' => [
                'current_balance' => (float) $serverSummaries->sum('current_balance'),
                'usage_on_date' => (float) $serverSummaries->sum('usage_on_date'),
                'top_up_count' => $serverSummaries->sum('top_up_count'),
                'top_up_total' => (float) $serverSummaries->sum('top_up_total'),
            ],
        ];
    }

    private function summaryKey(int $storeId, int $serverId): string
    {
        return $storeId.':'.$serverId;
    }
}
