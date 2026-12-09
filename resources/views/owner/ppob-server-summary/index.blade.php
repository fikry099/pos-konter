@extends('layouts.app')

@section('content')
    <div class="w-full space-y-5 pb-24 sm:pb-12">
        @if (session('success'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-bold text-emerald-800">
                {{ session('success') }}
            </div>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-bold text-rose-800">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:rounded-3xl sm:p-5">
            <div>
                <h1 class="flex items-center text-base font-black text-slate-800 sm:text-xl">
                    <i class="fa-solid fa-server mr-2 text-lg text-amber-500 sm:text-xl"></i>
                    Ringkasan Saldo Server
                </h1>
                <p class="mt-0.5 text-[11px] font-medium text-slate-500 sm:text-xs">
                    {{ $storeScope }} - {{ $reportDate->format('d/m/Y') }}
                </p>
            </div>

            <form action="{{ route('owner.ppob-server-summary') }}" method="GET" class="flex flex-col gap-2 sm:flex-row sm:items-end">
                <div class="space-y-1">
                    <label for="summary-report-date" class="block text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Filter tanggal</label>
                    <input
                        id="summary-report-date"
                        type="date"
                        name="date"
                        value="{{ $reportDate->format('Y-m-d') }}"
                        max="{{ today()->toDateString() }}"
                        class="w-full cursor-pointer rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold text-slate-800 transition focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    >
                </div>
                <button type="submit" class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-extrabold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-400">
                    <i class="fa-solid fa-filter"></i>
                    Tampilkan
                </button>
                @unless ($reportDate->isToday())
                    <a href="{{ route('owner.ppob-server-summary') }}" class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-600 transition hover:bg-slate-50">
                        <i class="fa-solid fa-rotate-left"></i>
                        Hari ini
                    </a>
                @endunless
            </form>
        </div>

        @forelse ($branchSummaries as $branchSummary)
            <section class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:rounded-3xl sm:p-5">
                    <h2 class="text-sm font-black uppercase tracking-wide text-slate-800">{{ $branchSummary['store']->name }}</h2>
                    @unless ($branchSummary['store']->is_active)
                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-500">Tidak aktif</span>
                    @endunless
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @forelse ($branchSummary['serverSummaries'] as $serverSummary)
                        @php
                            $serverName = strtolower($serverSummary['server']->name);
                            $currentBalance = $serverSummary['current_balance'];

                            if (str_contains($serverName, 'propana')) {
                                $imageFile = 'propana.png';
                                $cardBackground = 'bg-gradient-to-br from-rose-50/60 via-white to-rose-50/30 border-rose-200/90';
                            } elseif (str_contains($serverName, 'shopee')) {
                                $imageFile = 'mitra-shopee.png';
                                $cardBackground = 'bg-gradient-to-br from-amber-50/60 via-white to-orange-50/30 border-orange-200/90';
                            } elseif (str_contains($serverName, 'seabank')) {
                                $imageFile = 'seabank.png';
                                $cardBackground = 'bg-gradient-to-br from-sky-50/60 via-white to-blue-50/30 border-sky-200/90';
                            } elseif (str_contains($serverName, 'digipos')) {
                                $imageFile = 'digipos.png';
                                $cardBackground = 'bg-gradient-to-br from-purple-50/60 via-white to-indigo-50/30 border-purple-200/90';
                            } elseif (str_contains($serverName, 'rita')) {
                                $imageFile = 'rita.png';
                                $cardBackground = 'bg-gradient-to-br from-emerald-50/60 via-white to-teal-50/30 border-emerald-200/90';
                            } elseif (str_contains($serverName, 'dompul') || str_contains($serverName, 'sidompul')) {
                                $imageFile = 'sidompul.png';
                                $cardBackground = 'bg-gradient-to-br from-violet-50/60 via-white to-purple-50/30 border-violet-200/90';
                            } elseif (str_contains($serverName, 'simpel')) {
                                $imageFile = 'simpel.png';
                                $cardBackground = 'bg-gradient-to-br from-cyan-50/60 via-white to-blue-50/30 border-cyan-200/90';
                            } else {
                                $imageFile = null;
                                $cardBackground = 'border-slate-200/80 bg-white';
                            }

                            $isBalanceEmpty = $currentBalance <= 0;
                        @endphp

                        <article class="group relative overflow-hidden rounded-3xl border p-5 shadow-xs transition-all duration-200 hover:shadow-md {{ $cardBackground }}">
                            @if ($imageFile && file_exists(public_path('img/ppob/'.$imageFile)))
                                <div class="pointer-events-none absolute -right-2 -top-2 h-32 w-32 select-none overflow-hidden opacity-20 transition-transform group-hover:scale-105">
                                    <img src="{{ asset('img/ppob/'.$imageFile) }}" alt="" class="h-full w-full rotate-12 object-contain">
                                </div>
                            @endif

                            @php
                                $balanceAdjustmentDialogId = 'balance-adjustment-'.$branchSummary['store']->id.'-'.$serverSummary['server']->id;
                                $isBalanceAdjustmentFormOpen = $errors->any()
                                    && (string) old('editing_store_id') === (string) $branchSummary['store']->id
                                    && (string) old('editing_server_id') === (string) $serverSummary['server']->id;
                                $balanceInputValue = $isBalanceAdjustmentFormOpen
                                    ? old('balance', number_format($currentBalance, 0, ',', '.'))
                                    : number_format($currentBalance, 0, ',', '.');
                            @endphp

                            <div class="relative z-10 mb-4 flex items-center">
                                <div class="flex items-center gap-3">
                                    @if ($imageFile && file_exists(public_path('img/ppob/'.$imageFile)))
                                        <img src="{{ asset('img/ppob/'.$imageFile) }}" alt="{{ $serverSummary['server']->name }}" class="h-12 w-12 shrink-0 object-contain drop-shadow-2xs">
                                    @else
                                        <i class="fa-solid fa-server flex h-12 w-12 shrink-0 items-center justify-center text-2xl text-indigo-600"></i>
                                    @endif
                                    <span class="text-xs font-black uppercase tracking-wider text-slate-800">{{ $serverSummary['server']->name }}</span>
                                </div>
                            </div>

                            <div class="relative z-10 space-y-3">
                                <div class="flex items-center justify-between gap-3">
                                    <div class="font-mono text-2xl font-black tracking-tight text-rose-600">
                                        Rp {{ number_format($currentBalance, 0, ',', '.') }}
                                    </div>
                                    <button
                                        type="button"
                                        onclick="document.getElementById('{{ $balanceAdjustmentDialogId }}').showModal()"
                                        aria-label="Sesuaikan saldo {{ $serverSummary['server']->name }}"
                                        aria-haspopup="dialog"
                                        aria-controls="{{ $balanceAdjustmentDialogId }}"
                                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-indigo-200 bg-indigo-50 text-indigo-700 transition hover:border-indigo-300 hover:bg-indigo-100 focus:outline-none focus:ring-2 focus:ring-indigo-400"
                                    >
                                        <i class="fa-solid fa-pen-to-square text-xs"></i>
                                    </button>
                                </div>

                                <div class="flex items-center justify-between pt-1">
                                    <span class="flex items-center gap-1.5 text-[11px] font-extrabold {{ $isBalanceEmpty ? 'text-rose-600' : 'text-emerald-600' }}">
                                        @if ($isBalanceEmpty)
                                            <i class="fa-solid fa-triangle-exclamation"></i> Saldo Kosong
                                        @else
                                            <i class="fa-solid fa-circle-check"></i> Saldo Aman
                                        @endif
                                    </span>
                                    <span class="text-[10px] font-semibold text-slate-400">Saldo saat ini</span>
                                </div>
                            </div>

                            <dialog
                                id="{{ $balanceAdjustmentDialogId }}"
                                aria-labelledby="{{ $balanceAdjustmentDialogId }}-title"
                                class="max-h-[90vh] w-[calc(100%-2rem)] max-w-md overflow-y-auto rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50"
                            >
                                <form
                                    action="{{ route('owner.ppob-server-summary.balance.update', ['store' => $branchSummary['store']->id, 'server' => $serverSummary['server']->id]) }}"
                                    method="POST"
                                >
                                    @csrf
                                    <input type="hidden" name="date" value="{{ $reportDate->format('Y-m-d') }}">
                                    <input type="hidden" name="editing_store_id" value="{{ $branchSummary['store']->id }}">
                                    <input type="hidden" name="editing_server_id" value="{{ $serverSummary['server']->id }}">

                                    <div class="flex items-start justify-between gap-4 border-b border-slate-100 p-5">
                                        <div>
                                            <h3 id="{{ $balanceAdjustmentDialogId }}-title" class="text-sm font-black text-slate-800">Sesuaikan Saldo Server</h3>
                                            <p class="mt-1 text-[11px] font-medium text-slate-500">{{ $serverSummary['server']->name }} · {{ $branchSummary['store']->name }}</p>
                                        </div>
                                        <button
                                            type="button"
                                            onclick="this.closest('dialog').close()"
                                            aria-label="Tutup form penyesuaian saldo"
                                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-400"
                                        >
                                            <i class="fa-solid fa-xmark"></i>
                                        </button>
                                    </div>

                                    <div class="space-y-4 p-5">
                                        <div class="rounded-xl border border-indigo-100 bg-indigo-50/70 p-3">
                                            <p class="text-[10px] font-bold uppercase tracking-wide text-indigo-500">Saldo saat ini</p>
                                            <p class="mt-1 font-mono text-lg font-black text-indigo-800">Rp {{ number_format($currentBalance, 0, ',', '.') }}</p>
                                        </div>
                                        <div>
                                            <label for="balance-{{ $branchSummary['store']->id }}-{{ $serverSummary['server']->id }}" class="mb-1.5 block text-xs font-bold text-slate-700">Saldo terbaru</label>
                                            <input
                                                id="balance-{{ $branchSummary['store']->id }}-{{ $serverSummary['server']->id }}"
                                                type="text"
                                                name="balance"
                                                inputmode="numeric"
                                                autocomplete="off"
                                                maxlength="17"
                                                oninput="this.value = this.value.replace(/\D/g, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.')"
                                                value="{{ $balanceInputValue }}"
                                                required
                                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm font-bold text-slate-800 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200"
                                            >
                                        </div>
                                        <div>
                                            <label for="reason-{{ $branchSummary['store']->id }}-{{ $serverSummary['server']->id }}" class="mb-1.5 block text-xs font-bold text-slate-700">Alasan penyesuaian <span class="font-medium text-slate-400">(opsional)</span></label>
                                            <textarea
                                                id="reason-{{ $branchSummary['store']->id }}-{{ $serverSummary['server']->id }}"
                                                name="reason"
                                                rows="3"
                                                maxlength="500"
                                                placeholder="Tambahkan alasan jika diperlukan"
                                                class="w-full resize-y rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-xs font-medium text-slate-800 placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200"
                                            >{{ $isBalanceAdjustmentFormOpen ? old('reason') : '' }}</textarea>
                                        </div>
                                    </div>

                                    <div class="flex justify-end gap-2 border-t border-slate-100 p-4">
                                        <button
                                            type="button"
                                            onclick="this.closest('dialog').close()"
                                            class="rounded-lg border border-slate-200 px-4 py-2 text-xs font-bold text-slate-600 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300"
                                        >
                                            Batal
                                        </button>
                                        <button
                                            type="submit"
                                            class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-4 py-2 text-xs font-extrabold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-400"
                                        >
                                            <i class="fa-solid fa-floppy-disk"></i>
                                            Simpan Perubahan
                                        </button>
                                    </div>
                                </form>
                            </dialog>
                            @if ($isBalanceAdjustmentFormOpen)
                                <script>
                                    document.getElementById('{{ $balanceAdjustmentDialogId }}').showModal();
                                </script>
                            @endif
                        </article>
                    @empty
                        <div class="col-span-full rounded-3xl border border-slate-200 bg-white p-8 text-center text-xs font-bold text-slate-400 shadow-sm">
                            Belum ada data server PPOB.
                        </div>
                    @endforelse
                </div>

                <div class="space-y-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:rounded-3xl sm:p-5">
                    <div class="border-b border-slate-100 pb-3">
                        <h3 class="text-xs font-black uppercase tracking-wider text-slate-800">Ringkasan Detail {{ $reportDate->isToday() ? 'Hari Ini' : 'Tanggal '.$reportDate->format('d/m/Y') }}</h3>
                        <p class="mt-1 text-[11px] font-medium text-slate-400">{{ $branchSummary['store']->name }} - {{ $reportDate->format('d/m/Y') }}</p>
                    </div>

                    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                            <p class="text-[10px] font-extrabold uppercase text-slate-500">Total saldo saat ini</p>
                            <p class="mt-1 text-sm font-black text-slate-800">Rp {{ number_format($branchSummary['totals']['current_balance'], 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-xl border border-rose-100 bg-rose-50 p-3">
                            <p class="text-[10px] font-extrabold uppercase text-rose-700">Penjualan {{ $reportDate->isToday() ? 'hari ini' : 'tanggal ini' }}</p>
                            <p class="mt-1 text-sm font-black text-rose-800">Rp {{ number_format($branchSummary['totals']['usage_on_date'], 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-xl border border-indigo-100 bg-indigo-50 p-3">
                            <p class="text-[10px] font-extrabold uppercase text-indigo-700">Jumlah top-up {{ $reportDate->isToday() ? 'hari ini' : 'tanggal ini' }}</p>
                            <p class="mt-1 text-sm font-black text-indigo-800">{{ $branchSummary['totals']['top_up_count'] }} kali</p>
                        </div>
                        <div class="rounded-xl border border-emerald-100 bg-emerald-50 p-3">
                            <p class="text-[10px] font-extrabold uppercase text-emerald-700">Total top-up {{ $reportDate->isToday() ? 'hari ini' : 'tanggal ini' }}</p>
                            <p class="mt-1 text-sm font-black text-emerald-800">Rp {{ number_format($branchSummary['totals']['top_up_total'], 0, ',', '.') }}</p>
                        </div>
                    </div>

                    <div class="overflow-x-auto rounded-xl border border-slate-200">
                        <table class="w-full min-w-[900px] text-left text-xs">
                            <thead class="border-b border-slate-100 bg-slate-50 text-[10px] font-black uppercase text-slate-400">
                                <tr>
                                    <th class="px-5 py-3.5">Provider</th>
                                    <th class="px-5 py-3.5 text-right">Pengurangan</th>
                                    <th class="px-5 py-3.5 text-right">Jumlah top-up</th>
                                    <th class="px-5 py-3.5 text-right">Total top-up</th>
                                    <th class="px-5 py-3.5">Rincian nominal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 font-bold text-slate-700">
                                @forelse ($branchSummary['serverSummaries'] as $serverSummary)
                                    <tr class="transition hover:bg-slate-50/60">
                                        <td class="px-5 py-3.5">{{ $serverSummary['server']->name }}</td>
                                        <td class="px-5 py-3.5 text-right font-mono text-rose-700">Rp {{ number_format($serverSummary['usage_on_date'], 0, ',', '.') }}</td>
                                        <td class="px-5 py-3.5 text-right">{{ $serverSummary['top_up_count'] }} kali</td>
                                        <td class="px-5 py-3.5 text-right font-mono text-emerald-700">Rp {{ number_format($serverSummary['top_up_total'], 0, ',', '.') }}</td>
                                        <td class="px-5 py-3.5">
                                            @if ($serverSummary['top_ups']->isNotEmpty())
                                                @php
                                                    $historyDialogId = 'topup-history-'.$branchSummary['store']->id.'-'.$serverSummary['server']->id;
                                                @endphp
                                                <button
                                                    type="button"
                                                    onclick="document.getElementById('{{ $historyDialogId }}').showModal()"
                                                    aria-haspopup="dialog"
                                                    aria-controls="{{ $historyDialogId }}"
                                                    class="inline-flex items-center gap-1.5 rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-[10px] font-bold text-indigo-700 transition hover:border-indigo-300 hover:bg-indigo-100 focus:outline-none focus:ring-2 focus:ring-indigo-400"
                                                >
                                                    <i class="fa-solid fa-clock-rotate-left"></i>
                                                    Detail
                                                </button>
                                            @else
                                                <span class="text-[10px] font-medium text-slate-400">Belum ada top-up</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-5 py-12 text-center font-bold text-slate-400">Belum ada provider server.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @foreach ($branchSummary['serverSummaries'] as $serverSummary)
                        @if ($serverSummary['top_ups']->isNotEmpty())
                            @php
                                $historyDialogId = 'topup-history-'.$branchSummary['store']->id.'-'.$serverSummary['server']->id;
                            @endphp
                            <dialog
                                id="{{ $historyDialogId }}"
                                aria-labelledby="{{ $historyDialogId }}-title"
                                class="w-[calc(100%-2rem)] max-w-lg rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50"
                            >
                                <div class="flex items-start justify-between gap-4 border-b border-slate-100 p-5">
                                    <div>
                                        <h4 id="{{ $historyDialogId }}-title" class="text-sm font-black text-slate-800">
                                            Riwayat Top-up - {{ $serverSummary['server']->name }}
                                        </h4>
                                        <p class="mt-1 text-[11px] font-medium text-slate-500">
                                            {{ $branchSummary['store']->name }} - {{ $reportDate->format('d/m/Y') }}
                                        </p>
                                    </div>
                                    <button
                                        type="button"
                                        onclick="this.closest('dialog').close()"
                                        aria-label="Tutup riwayat top-up"
                                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-400"
                                    >
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                </div>

                                <div class="max-h-[60vh] space-y-3 overflow-y-auto p-5">
                                    @foreach ($serverSummary['top_ups'] as $topUp)
                                        <article class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                                            <div class="flex items-start justify-between gap-4">
                                                <div>
                                                    <p class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Waktu top-up</p>
                                                    <p class="mt-1 text-xs font-bold text-slate-700">{{ $topUp->created_at->format('d/m/Y H:i') }}</p>
                                                </div>
                                                <div class="text-right">
                                                    <p class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Nominal</p>
                                                    <p class="mt-1 font-mono text-sm font-black text-emerald-700">Rp {{ number_format((float) $topUp->amount, 0, ',', '.') }}</p>
                                                </div>
                                            </div>
                                            <div class="mt-3 border-t border-slate-200 pt-3">
                                                <p class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Catatan</p>
                                                <p class="mt-1 text-xs font-medium text-slate-600">{{ $topUp->notes ?: 'Tanpa catatan' }}</p>
                                            </div>
                                        </article>
                                    @endforeach
                                </div>

                                <div class="flex justify-end border-t border-slate-100 p-4">
                                    <button
                                        type="button"
                                        onclick="this.closest('dialog').close()"
                                        class="rounded-lg bg-slate-800 px-4 py-2 text-xs font-bold text-white transition hover:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-slate-400"
                                    >
                                        Tutup
                                    </button>
                                </div>
                            </dialog>
                        @endif
                    @endforeach
                </div>
            </section>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm font-semibold text-slate-500 shadow-xs">
                Tidak ada cabang yang sesuai dengan pilihan saat ini.
            </div>
        @endforelse

        @if ($balanceAdjustments->isNotEmpty())
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm sm:rounded-3xl">
                <div class="border-b border-slate-100 p-4 sm:p-5">
                    <h2 class="text-xs font-black uppercase tracking-wider text-slate-800">Riwayat Penyesuaian Saldo</h2>
                    <p class="mt-1 text-[11px] font-medium text-slate-500">Maksimal 50 penyesuaian terbaru untuk cabang yang ditampilkan.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[760px] text-left text-xs">
                        <thead class="border-b border-slate-100 bg-slate-50 text-[10px] font-black uppercase text-slate-400">
                            <tr>
                                <th class="px-4 py-3">Waktu</th>
                                <th class="px-4 py-3">Cabang</th>
                                <th class="px-4 py-3">Provider</th>
                                <th class="px-4 py-3 text-right">Saldo Sebelum</th>
                                <th class="px-4 py-3 text-right">Saldo Sesudah</th>
                                <th class="px-4 py-3">Alasan</th>
                                <th class="px-4 py-3">Diubah Oleh</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                            @foreach ($balanceAdjustments as $adjustment)
                                <tr>
                                    <td class="whitespace-nowrap px-4 py-3">{{ $adjustment->created_at->format('d/m/Y H:i') }}</td>
                                    <td class="px-4 py-3">{{ $adjustment->store->name }}</td>
                                    <td class="px-4 py-3">{{ $adjustment->server->name }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right font-mono">Rp {{ number_format((float) $adjustment->previous_balance, 0, ',', '.') }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right font-mono">Rp {{ number_format((float) $adjustment->new_balance, 0, ',', '.') }}</td>
                                    <td class="max-w-xs whitespace-normal px-4 py-3">{{ $adjustment->reason ?: 'Tanpa alasan' }}</td>
                                    <td class="px-4 py-3">{{ $adjustment->user?->name ?? 'Pengguna dihapus' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
@endsection
