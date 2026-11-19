<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TransactionHistoryExport implements FromView, WithStyles, WithColumnWidths, WithColumnFormatting
{
    public function __construct(
        protected Collection $transactions,
        protected mixed $shift = null
    ) {}

    public function view(): View
    {
        return view('transactions.export-excel', [
            'transactions' => $this->transactions,
            'shift'        => $this->shift,
        ]);
    }

    public function columnWidths(): array
    {
        return [
            'A' => 6,   // No
            'B' => 18,  // Waktu
            'C' => 24,  // Kode Nota
            'D' => 22,  // Kasir / Penjual
            'E' => 22,  // Shift & Karyawan
            'F' => 45,  // Detail Item Belanja
            'G' => 24,  // Target HP / Provider
            'H' => 22,  // Metode & Status
            'I' => 16,  // Total Modal
            'J' => 16,  // Total Tagihan
            'K' => 16,  // Profit
        ];
    }

    public function columnFormats(): array
    {
        return [
            'I' => '#,##0',
            'J' => '#,##0',
            'K' => '#,##0',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        // Pengaturan Wrap Text agar item belanja yang panjang otomatis ganti baris
        return [
            'F' => ['alignment' => ['wrapText' => true]],
        ];
    }
}