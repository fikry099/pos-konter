@php
    $isOwner = auth()->check() && auth()->user()->role === 'owner';
    $colSpanTotal = $isOwner ? 11 : 9;
@endphp

<table>
    {{-- JUDUL LAPORAN --}}
    <tr>
        <td colspan="{{ $colSpanTotal }}" style="font-weight: bold; font-size: 14pt;">LAPORAN TERPISAH RIWAYAT TRANSAKSI PENJUALAN</td>
    </tr>
    <tr>
        <td colspan="{{ $colSpanTotal }}">Diunduh pada: {{ date('d/m/Y H:i:s') }} WIB</td>
    </tr>

    <tr><td colspan="{{ $colSpanTotal }}"></td></tr>

    {{-- ======================================================== --}}
    {{-- RINGKASAN REKAPITULASI SHIFT KASIR (JIKA ADA FILTER SHIFT) --}}
    {{-- ======================================================== --}}
    @if($shift)
        @php
            $initialCash     = $shift->cash_initial ?? 0;
            
            $cashSales       = $shift->total_cash_sales;
            $cashReturnReceipts = $shift->total_cash_return_receipts;
            $qrisSales       = $shift->total_qris_sales;
            $totalExpense    = $shift->total_expenses;
            $expectedCash    = $shift->calculateExpectedCash();
            $actualCash      = $shift->cash_actual;
            $differenceCash  = $actualCash !== null ? (float) $actualCash - $expectedCash : null;
            
            $cashierName     = $shift->user->name ?? 'Kasir';
            $startTime       = $shift->start_time ? \Carbon\Carbon::parse($shift->start_time)->format('d/m/Y H:i') : '-';
            $endTime         = $shift->end_time ? \Carbon\Carbon::parse($shift->end_time)->format('d/m/Y H:i') : 'Aktif';
        @endphp
        <tr>
            <td colspan="{{ $colSpanTotal }}" style="font-weight: bold; font-size: 12pt; background-color: #312E81; color: #FFFFFF; text-align: center;">
                REKAPITULASI SHIFT #{{ $shift->id }} - KASIR: {{ strtoupper($cashierName) }}
            </td>
        </tr>
        <tr>
            <td colspan="3" style="font-weight: bold; background-color: #EEF2FF;">WAKTU MULAI:</td>
            <td colspan="3" style="background-color: #EEF2FF;">{{ $startTime }} WIB</td>
            <td colspan="3" style="font-weight: bold; background-color: #EEF2FF;">WAKTU SELESAI:</td>
            <td colspan="{{ $isOwner ? 2 : 0 }}" style="background-color: #EEF2FF;">{{ $endTime }} WIB</td>
        </tr>
        <tr>
            <td colspan="6" style="font-weight: bold; background-color: #F8FAFC;">MODAL AWAL LACI</td>
            <td colspan="{{ $isOwner ? 5 : 3 }}" style="text-align: right; font-weight: bold;">{{ $initialCash }}</td>
        </tr>
        <tr>
            <td colspan="6" style="font-weight: bold; background-color: #F8FAFC;">(+) PENJUALAN TUNAI</td>
            <td colspan="{{ $isOwner ? 5 : 3 }}" style="text-align: right; color: #047857; font-weight: bold;">{{ $cashSales }}</td>
        </tr>
        <tr>
            <td colspan="6" style="font-weight: bold; background-color: #F8FAFC;">(+) SELISIH RETUR TUNAI</td>
            <td colspan="{{ $isOwner ? 5 : 3 }}" style="text-align: right; color: #047857; font-weight: bold;">{{ $cashReturnReceipts }}</td>
        </tr>
        <tr>
            <td colspan="6" style="font-weight: bold; background-color: #F8FAFC;">(+) PENJUALAN NON-TUNAI</td>
            <td colspan="{{ $isOwner ? 5 : 3 }}" style="text-align: right; color: #854D0E; font-weight: bold;">{{ $qrisSales }}</td>
        </tr>
        <tr>
            <td colspan="6" style="font-weight: bold; background-color: #F8FAFC;">(-) PENGELUARAN KAS</td>
            <td colspan="{{ $isOwner ? 5 : 3 }}" style="text-align: right; color: #B91C1C; font-weight: bold;">{{ $totalExpense }}</td>
        </tr>
        <tr>
            <td colspan="6" style="font-weight: bold; background-color: #E0E7FF;">EKSPEKTASI KAS LACI (TUNAI)</td>
            <td colspan="{{ $isOwner ? 5 : 3 }}" style="text-align: right; font-weight: bold; background-color: #E0E7FF;">{{ $expectedCash }}</td>
        </tr>
        <tr>
            <td colspan="6" style="font-weight: bold; background-color: #E0E7FF;">FISIK LACI ASLI (INPUT KASIR)</td>
            <td colspan="{{ $isOwner ? 5 : 3 }}" style="text-align: right; font-weight: bold; background-color: #E0E7FF;">{{ $actualCash ?? '-' }}</td>
        </tr>
        <tr>
            <td colspan="6" style="font-weight: bold; background-color: {{ $differenceCash === null ? '#F1F5F9' : ($differenceCash < 0 ? '#FEE2E2' : '#DCFCE7') }};">SELISIH PEMBUKUAN</td>
            <td colspan="{{ $isOwner ? 5 : 3 }}" style="text-align: right; font-weight: bold; background-color: {{ $differenceCash === null ? '#F1F5F9' : ($differenceCash < 0 ? '#FEE2E2' : '#DCFCE7') }}; color: {{ $differenceCash === null ? '#475569' : ($differenceCash < 0 ? '#B91C1C' : '#15803D') }};">
                {{ $differenceCash === null ? 'Belum Ditutup' : (($differenceCash >= 0 ? '+' : '').$differenceCash) }}
            </td>
        </tr>

        <tr><td colspan="{{ $colSpanTotal }}"></td></tr>
        <tr><td colspan="{{ $colSpanTotal }}"></td></tr>
    @endif

    {{-- KODE MEMISAHKAN TRANSAKSI --}}
    @php
        $physicalTrx   = collect();
        $digitalTrx    = collect();
        $withdrawalTrx = collect();

        foreach($transactions as $trx) {
            $allDetailsNames = strtolower($trx->details->pluck('custom_name')->implode(' '));
            
            // 1. CEK TARIK TUNAI / ADMIN CASH
            $isWd = str_starts_with($trx->invoice_code, 'WD-') || str_contains($allDetailsNames, 'tarik tunai');

            if ($isWd) {
                $withdrawalTrx->push($trx);
                continue;
            }

            // 2. CEK PRODUK DIGITAL, PULSA, TOPUP, E-WALLET & TRANSFER BANK
            $digitalKeywords = [
                'pulsa', 'kuota', 'paket', 'top-up', 'topup', 'dana', 'gopay', 'ovo', 
                'shopee', 'shopeepay', 'linkaja', 'transfer', 'token', 'pln', 
                'emoney', 'e-money', 'bank bri', 'bank bca', 'bank mandiri', 'seabank', 'bank bni'
            ];

            // Kata kunci produk fisik mutlak
            $physicalKeywords = ['perdana', 'casing', 'tempered', 'charger', 'kabel', 'headset', 'aksesoris', 'casing '];

            $hasDigital = $trx->details->contains(function($d) use ($digitalKeywords, $physicalKeywords) {
                $itemName = strtolower($d->custom_name ?? $d->product->name ?? '');
                
                // Jika mengandung kata kunci produk fisik mutlak, paksa dianggap fisik
                foreach ($physicalKeywords as $pkw) {
                    if (str_contains($itemName, $pkw)) return false;
                }

                if ($d->product && $d->product->type === 'digital') return true;
                if (!empty($d->digital_provider)) return true;

                foreach ($digitalKeywords as $kw) {
                    if (str_contains($itemName, $kw)) return true;
                }

                return false;
            });

            if ($hasDigital) {
                $digitalTrx->push($trx);
            } else {
                $physicalTrx->push($trx);
            }
        }
    @endphp

    {{-- ======================================================== --}}
    {{-- 1. TRANSAKSI PRODUK FISIK --}}
    {{-- ======================================================== --}}
    <tr>
        <td colspan="{{ $colSpanTotal }}" style="font-weight: bold; font-size: 11pt; background-color: #DBEAFE; color: #1E40AF;">
            1. RIWAYAT TRANSAKSI PRODUK FISIK DAN AKSESORIS (Total: {{ $physicalTrx->count() }} Transaksi)
        </td>
    </tr>
    <tr>
        <th style="font-weight: bold; background-color: #1E40AF; color: #FFFFFF; text-align: center;">No</th>
        <th style="font-weight: bold; background-color: #1E40AF; color: #FFFFFF; text-align: center;">Waktu</th>
        <th style="font-weight: bold; background-color: #1E40AF; color: #FFFFFF; text-align: center;">Kode Nota</th>
        <th style="font-weight: bold; background-color: #1E40AF; color: #FFFFFF; text-align: center;">Kasir / Penjual</th>
        <th style="font-weight: bold; background-color: #1E40AF; color: #FFFFFF; text-align: center;">Shift dan Karyawan</th>
        <th style="font-weight: bold; background-color: #1E40AF; color: #FFFFFF; text-align: center;">Detail Item Belanja</th>
        <th style="font-weight: bold; background-color: #1E40AF; color: #FFFFFF; text-align: center;">Target HP / Catatan</th>
        <th style="font-weight: bold; background-color: #1E40AF; color: #FFFFFF; text-align: center;">Metode dan Status</th>
        
        @if($isOwner)
            <th style="font-weight: bold; background-color: #1E40AF; color: #FFFFFF; text-align: center;">Total Modal</th>
        @endif
        
        <th style="font-weight: bold; background-color: #1E40AF; color: #FFFFFF; text-align: center;">Total Tagihan</th>
        
        @if($isOwner)
            <th style="font-weight: bold; background-color: #1E40AF; color: #FFFFFF; text-align: center;">Profit</th>
        @endif
    </tr>
    @php $pCost = 0; $pPrice = 0; $pProfit = 0; @endphp
    @forelse($physicalTrx as $idx => $trx)
        @php
            $allDetailsNames = strtolower($trx->details->pluck('custom_name')->implode(' '));
            $isCancelled     = $trx->status === 'cancelled';
            $isQris          = strtolower($trx->payment_method) === 'qris';
            $storeName       = $trx->store->name ?? $trx->user->store->name ?? session('selected_store_name') ?? 'Cabang';

            $accessoryStaffNames = $trx->details ? $trx->details->filter(function ($d) {
                if (empty($d->served_by_user_id) || !$d->servedBy) return false;
                $itemName = strtolower($d->custom_name ?? $d->product->name ?? '');
                $ignoredKeywords = ['voucher', 'pulsa', 'kuota', 'perdana', 'paket', 'top-up', 'topup', 'dana', 'gopay', 'ovo', 'shopee', 'linkaja', 'transfer', 'bank', 'admin', 'tarik', 'tunai', 'qris'];
                foreach ($ignoredKeywords as $keyword) { if (str_contains($itemName, $keyword)) return false; }
                return true;
            })->map(fn($d) => $d->servedBy->name)->filter()->unique()->implode(', ') : '';

            $cashierDisplay = strtoupper(!empty($accessoryStaffNames) ? $accessoryStaffNames : $storeName);
            $itemNames = []; $targets = [];
            if ($trx->details) {
                foreach ($trx->details as $det) {
                    $itemNames[] = ($det->custom_name ? $det->custom_name : ($det->product->name ?? 'Produk')) . ' (x' . $det->qty . ')';
                    if (!empty($det->target_phone) && $det->target_phone !== '-') {
                        $targets[] = $det->target_phone . ($det->digital_provider ? ' [' . $det->digital_provider . ']' : '');
                    }
                }
            }

            $statusLabel = $isCancelled ? 'BATAL' . ($trx->cancel_reason ? ' (' . $trx->cancel_reason . ')' : '') : ($isQris ? 'QRIS' : 'TUNAI');
            $shiftLabel  = ($trx->shift && $trx->shift->user) ? 'Shift #' . $trx->shift_id . ' (' . strtoupper($trx->shift->user->name) . ')' : ($trx->shift_id ? 'Shift #' . $trx->shift_id : '-');

            $c  = $isCancelled ? 0 : ($trx->total_cost ?? 0);
            $p  = $isCancelled ? 0 : ($trx->total_price ?? 0);
            $pr = $isCancelled ? 0 : ($trx->total_profit ?? 0);

            $pCost += $c; $pPrice += $p; $pProfit += $pr;
            $cellBg = $isQris ? 'background-color: #FEF08A;' : '';
        @endphp
        <tr>
            <td style="{{ $cellBg }}">{{ $idx + 1 }}</td>
            <td style="{{ $cellBg }}">{{ $trx->created_at ? $trx->created_at->format('d/m/Y H:i') : '-' }}</td>
            <td style="{{ $cellBg }}">{{ $trx->invoice_code }}</td>
            <td style="{{ $cellBg }}">{{ $cashierDisplay }}</td>
            <td style="{{ $cellBg }}">{{ $shiftLabel }}</td>
            <td style="{{ $cellBg }}">{{ count($itemNames) > 0 ? implode(', ', $itemNames) : '-' }}</td>
            <td style="{{ $cellBg }}">{{ count($targets) > 0 ? implode(', ', $targets) : '-' }}</td>
            <td style="{{ $cellBg }} {{ $isQris ? 'font-weight: bold; color: #854D0E;' : '' }}">{{ $statusLabel }}</td>
            
            @if($isOwner)
                <td style="{{ $cellBg }}">{{ $c }}</td>
            @endif
            
            <td style="{{ $cellBg }}">{{ $p }}</td>
            
            @if($isOwner)
                <td style="{{ $cellBg }}">{{ $pr }}</td>
            @endif
        </tr>
    @empty
        <tr><td colspan="{{ $colSpanTotal }}" style="text-align: center;">Tidak ada transaksi produk fisik.</td></tr>
    @endforelse
    <tr>
        <td colspan="8" style="font-weight: bold; text-align: right; background-color: #F1F5F9;">SUBTOTAL PRODUK FISIK:</td>
        
        @if($isOwner)
            <td style="font-weight: bold; background-color: #F1F5F9;">{{ $pCost }}</td>
        @endif
        
        <td style="font-weight: bold; background-color: #F1F5F9;">{{ $pPrice }}</td>
        
        @if($isOwner)
            <td style="font-weight: bold; background-color: #F1F5F9; color: #047857;">{{ $pProfit }}</td>
        @endif
    </tr>

    <tr><td colspan="{{ $colSpanTotal }}"></td></tr>
    <tr><td colspan="{{ $colSpanTotal }}"></td></tr>

    {{-- ======================================================== --}}
    {{-- 2. TRANSAKSI PRODUK DIGITAL --}}
    {{-- ======================================================== --}}
    <tr>
        <td colspan="{{ $colSpanTotal }}" style="font-weight: bold; font-size: 11pt; background-color: #DCFCE7; color: #166534;">
            2. RIWAYAT TRANSAKSI PRODUK DIGITAL DAN PULSA (Total: {{ $digitalTrx->count() }} Transaksi)
        </td>
    </tr>
    <tr>
        <th style="font-weight: bold; background-color: #166534; color: #FFFFFF; text-align: center;">No</th>
        <th style="font-weight: bold; background-color: #166534; color: #FFFFFF; text-align: center;">Waktu</th>
        <th style="font-weight: bold; background-color: #166534; color: #FFFFFF; text-align: center;">Kode Nota</th>
        <th style="font-weight: bold; background-color: #166534; color: #FFFFFF; text-align: center;">Kasir / Penjual</th>
        <th style="font-weight: bold; background-color: #166534; color: #FFFFFF; text-align: center;">Shift dan Karyawan</th>
        <th style="font-weight: bold; background-color: #166534; color: #FFFFFF; text-align: center;">Detail Produk Digital</th>
        <th style="font-weight: bold; background-color: #166534; color: #FFFFFF; text-align: center;">No. Tujuan / Provider</th>
        <th style="font-weight: bold; background-color: #166534; color: #FFFFFF; text-align: center;">Metode dan Status</th>
        
        @if($isOwner)
            <th style="font-weight: bold; background-color: #166534; color: #FFFFFF; text-align: center;">Total Modal</th>
        @endif
        
        <th style="font-weight: bold; background-color: #166534; color: #FFFFFF; text-align: center;">Total Tagihan</th>
        
        @if($isOwner)
            <th style="font-weight: bold; background-color: #166534; color: #FFFFFF; text-align: center;">Profit</th>
        @endif
    </tr>
    @php $dCost = 0; $dPrice = 0; $dProfit = 0; @endphp
    @forelse($digitalTrx as $idx => $trx)
        @php
            $allDetailsNames = strtolower($trx->details->pluck('custom_name')->implode(' '));
            $isCancelled     = $trx->status === 'cancelled';
            $isQris          = strtolower($trx->payment_method) === 'qris';
            $storeName       = $trx->store->name ?? $trx->user->store->name ?? session('selected_store_name') ?? 'Cabang';

            $accessoryStaffNames = $trx->details ? $trx->details->filter(function ($d) {
                if (empty($d->served_by_user_id) || !$d->servedBy) return false;
                $itemName = strtolower($d->custom_name ?? $d->product->name ?? '');
                $ignoredKeywords = ['voucher', 'pulsa', 'kuota', 'perdana', 'paket', 'top-up', 'topup', 'dana', 'gopay', 'ovo', 'shopee', 'linkaja', 'transfer', 'bank', 'admin', 'tarik', 'tunai', 'qris'];
                foreach ($ignoredKeywords as $keyword) { if (str_contains($itemName, $keyword)) return false; }
                return true;
            })->map(fn($d) => $d->servedBy->name)->filter()->unique()->implode(', ') : '';

            $cashierDisplay = strtoupper(!empty($accessoryStaffNames) ? $accessoryStaffNames : $storeName);
            $itemNames = []; $targets = [];
            if ($trx->details) {
                foreach ($trx->details as $det) {
                    $itemNames[] = ($det->custom_name ? $det->custom_name : ($det->product->name ?? 'Produk')) . ' (x' . $det->qty . ')';
                    if (!empty($det->target_phone) && $det->target_phone !== '-') {
                        $targets[] = $det->target_phone . ($det->digital_provider ? ' [' . $det->digital_provider . ']' : '');
                    }
                }
            }

            $statusLabel = $isCancelled ? 'BATAL' . ($trx->cancel_reason ? ' (' . $trx->cancel_reason . ')' : '') : ($isQris ? 'QRIS' : 'TUNAI');
            $shiftLabel  = ($trx->shift && $trx->shift->user) ? 'Shift #' . $trx->shift_id . ' (' . strtoupper($trx->shift->user->name) . ')' : ($trx->shift_id ? 'Shift #' . $trx->shift_id : '-');

            $c  = $isCancelled ? 0 : ($trx->total_cost ?? 0);
            $p  = $isCancelled ? 0 : ($trx->total_price ?? 0);
            $pr = $isCancelled ? 0 : ($trx->total_profit ?? 0);

            $dCost += $c; $dPrice += $p; $dProfit += $pr;
            $cellBg = $isQris ? 'background-color: #FEF08A;' : '';
        @endphp
        <tr>
            <td style="{{ $cellBg }}">{{ $idx + 1 }}</td>
            <td style="{{ $cellBg }}">{{ $trx->created_at ? $trx->created_at->format('d/m/Y H:i') : '-' }}</td>
            <td style="{{ $cellBg }}">{{ $trx->invoice_code }}</td>
            <td style="{{ $cellBg }}">{{ $cashierDisplay }}</td>
            <td style="{{ $cellBg }}">{{ $shiftLabel }}</td>
            <td style="{{ $cellBg }}">{{ count($itemNames) > 0 ? implode(', ', $itemNames) : '-' }}</td>
            <td style="{{ $cellBg }}">{{ count($targets) > 0 ? implode(', ', $targets) : '-' }}</td>
            <td style="{{ $cellBg }} {{ $isQris ? 'font-weight: bold; color: #854D0E;' : '' }}">{{ $statusLabel }}</td>
            
            @if($isOwner)
                <td style="{{ $cellBg }}">{{ $c }}</td>
            @endif
            
            <td style="{{ $cellBg }}">{{ $p }}</td>
            
            @if($isOwner)
                <td style="{{ $cellBg }}">{{ $pr }}</td>
            @endif
        </tr>
    @empty
        <tr><td colspan="{{ $colSpanTotal }}" style="text-align: center;">Tidak ada transaksi produk digital.</td></tr>
    @endforelse
    <tr>
        <td colspan="8" style="font-weight: bold; text-align: right; background-color: #F1F5F9;">SUBTOTAL PRODUK DIGITAL:</td>
        
        @if($isOwner)
            <td style="font-weight: bold; background-color: #F1F5F9;">{{ $dCost }}</td>
        @endif
        
        <td style="font-weight: bold; background-color: #F1F5F9;">{{ $dPrice }}</td>
        
        @if($isOwner)
            <td style="font-weight: bold; background-color: #F1F5F9; color: #047857;">{{ $dProfit }}</td>
        @endif
    </tr>

    <tr><td colspan="{{ $colSpanTotal }}"></td></tr>
    <tr><td colspan="{{ $colSpanTotal }}"></td></tr>

    {{-- ======================================================== --}}
    {{-- 3. TRANSAKSI TARIK TUNAI --}}
    {{-- ======================================================== --}}
    <tr>
        <td colspan="{{ $colSpanTotal }}" style="font-weight: bold; font-size: 11pt; background-color: #FEF3C7; color: #92400E;">
            3. RIWAYAT TRANSAKSI TARIK TUNAI / ADMIN CASH (Total: {{ $withdrawalTrx->count() }} Transaksi)
        </td>
    </tr>
    <tr>
        <th style="font-weight: bold; background-color: #92400E; color: #FFFFFF; text-align: center;">No</th>
        <th style="font-weight: bold; background-color: #92400E; color: #FFFFFF; text-align: center;">Waktu</th>
        <th style="font-weight: bold; background-color: #92400E; color: #FFFFFF; text-align: center;">Kode Nota</th>
        <th style="font-weight: bold; background-color: #92400E; color: #FFFFFF; text-align: center;">Kasir / Penjual</th>
        <th style="font-weight: bold; background-color: #92400E; color: #FFFFFF; text-align: center;">Shift dan Karyawan</th>
        <th style="font-weight: bold; background-color: #92400E; color: #FFFFFF; text-align: center;">Jenis Layanan Tarik Tunai</th>
        <th style="font-weight: bold; background-color: #92400E; color: #FFFFFF; text-align: center;">Nomor Rekening / Tujuan</th>
        <th style="font-weight: bold; background-color: #92400E; color: #FFFFFF; text-align: center;">Metode dan Status</th>
        
        @if($isOwner)
            <th style="font-weight: bold; background-color: #92400E; color: #FFFFFF; text-align: center;">Modal / Uang Keluar</th>
        @endif
        
        <th style="font-weight: bold; background-color: #92400E; color: #FFFFFF; text-align: center;">Total Terima (Jual)</th>
        
        @if($isOwner)
            <th style="font-weight: bold; background-color: #92400E; color: #FFFFFF; text-align: center;">Profit Admin</th>
        @endif
    </tr>
    @php $wCost = 0; $wPrice = 0; $wProfit = 0; @endphp
    @forelse($withdrawalTrx as $idx => $trx)
        @php
            $allDetailsNames = strtolower($trx->details->pluck('custom_name')->implode(' '));
            $isAdminTunai    = str_contains($allDetailsNames, 'admin tunai') || str_contains($allDetailsNames, 'admin cash');
            $isCancelled     = $trx->status === 'cancelled';
            $isQris          = strtolower($trx->payment_method) === 'qris' || str_contains($allDetailsNames, 'qris');
            $storeName       = $trx->store->name ?? $trx->user->store->name ?? session('selected_store_name') ?? 'Cabang';

            $accessoryStaffNames = $trx->details ? $trx->details->filter(function ($d) {
                if (empty($d->served_by_user_id) || !$d->servedBy) return false;
                $itemName = strtolower($d->custom_name ?? $d->product->name ?? '');
                $ignoredKeywords = ['voucher', 'pulsa', 'kuota', 'perdana', 'paket', 'top-up', 'topup', 'dana', 'gopay', 'ovo', 'shopee', 'linkaja', 'transfer', 'bank', 'admin', 'tarik', 'tunai', 'qris'];
                foreach ($ignoredKeywords as $keyword) { if (str_contains($itemName, $keyword)) return false; }
                return true;
            })->map(fn($d) => $d->servedBy->name)->filter()->unique()->implode(', ') : '';

            $cashierDisplay = strtoupper(!empty($accessoryStaffNames) ? $accessoryStaffNames : $storeName);
            $itemNames = []; $targets = [];
            if ($trx->details) {
                foreach ($trx->details as $det) {
                    $itemNames[] = ($det->custom_name ? $det->custom_name : ($det->product->name ?? 'Produk')) . ' (x' . $det->qty . ')';
                    if (!empty($det->target_phone) && $det->target_phone !== '-') {
                        $targets[] = $det->target_phone . ($det->digital_provider ? ' [' . $det->digital_provider . ']' : '');
                    }
                }
            }

            $statusLabel = $isCancelled ? 'BATAL' . ($trx->cancel_reason ? ' (' . $trx->cancel_reason . ')' : '') : ($isAdminTunai ? 'TARIK TUNAI (TUNAI)' : 'TARIK TUNAI (QRIS)');
            $shiftLabel  = ($trx->shift && $trx->shift->user) ? 'Shift #' . $trx->shift_id . ' (' . strtoupper($trx->shift->user->name) . ')' : ($trx->shift_id ? 'Shift #' . $trx->shift_id : '-');

            $c  = $isCancelled ? 0 : ($trx->total_cost ?? 0);
            $p  = $isCancelled ? 0 : ($trx->total_price ?? 0);
            $pr = $isCancelled ? 0 : ($trx->total_profit ?? 0);

            $wCost += $c; $wPrice += $p; $wProfit += $pr;
            $cellBg = $isQris ? 'background-color: #FEF08A;' : '';
        @endphp
        <tr>
            <td style="{{ $cellBg }}">{{ $idx + 1 }}</td>
            <td style="{{ $cellBg }}">{{ $trx->created_at ? $trx->created_at->format('d/m/Y H:i') : '-' }}</td>
            <td style="{{ $cellBg }}">{{ $trx->invoice_code }}</td>
            <td style="{{ $cellBg }}">{{ $cashierDisplay }}</td>
            <td style="{{ $cellBg }}">{{ $shiftLabel }}</td>
            <td style="{{ $cellBg }}">{{ count($itemNames) > 0 ? implode(', ', $itemNames) : '-' }}</td>
            <td style="{{ $cellBg }}">{{ count($targets) > 0 ? implode(', ', $targets) : '-' }}</td>
            <td style="{{ $cellBg }} {{ $isQris ? 'font-weight: bold; color: #854D0E;' : '' }}">{{ $statusLabel }}</td>
            
            @if($isOwner)
                <td style="{{ $cellBg }}">{{ $c }}</td>
            @endif
            
            <td style="{{ $cellBg }}">{{ $p }}</td>
            
            @if($isOwner)
                <td style="{{ $cellBg }}">{{ $pr }}</td>
            @endif
        </tr>
    @empty
        <tr><td colspan="{{ $colSpanTotal }}" style="text-align: center;">Tidak ada transaksi tarik tunai.</td></tr>
    @endforelse
    <tr>
        <td colspan="8" style="font-weight: bold; text-align: right; background-color: #F1F5F9;">SUBTOTAL TARIK TUNAI:</td>
        
        @if($isOwner)
            <td style="font-weight: bold; background-color: #F1F5F9;">{{ $wCost }}</td>
        @endif
        
        <td style="font-weight: bold; background-color: #F1F5F9;">{{ $wPrice }}</td>
        
        @if($isOwner)
            <td style="font-weight: bold; background-color: #F1F5F9; color: #047857;">{{ $wProfit }}</td>
        @endif
    </tr>

    <tr><td colspan="{{ $colSpanTotal }}"></td></tr>

    {{-- GRAND TOTAL KESELURUHAN --}}
    <tr>
        <td colspan="8" style="font-weight: bold; text-align: right; background-color: #E0E7FF; font-size: 11pt;">GRAND TOTAL (SEMUA LAYANAN):</td>
        
        @if($isOwner)
            <td style="font-weight: bold; background-color: #E0E7FF;">{{ $pCost + $dCost + $wCost }}</td>
        @endif
        
        <td style="font-weight: bold; background-color: #E0E7FF;">{{ $pPrice + $dPrice + $wPrice }}</td>
        
        @if($isOwner)
            <td style="font-weight: bold; background-color: #E0E7FF; color: #047857;">{{ $pProfit + $dProfit + $wProfit }}</td>
        @endif
    </tr>
</table>