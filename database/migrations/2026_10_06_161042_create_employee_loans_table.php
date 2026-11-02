<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete(); // Karyawan peminjam
            $table->string('loan_code')->unique(); // Kode Transaksi e.g. KSB-20261006-001
            $table->decimal('amount', 12, 2); // Nominal Pinjaman Awal
            $table->decimal('remaining_amount', 12, 2); // Sisa Utang Berjalan
            $table->date('loan_date'); // Tanggal Pinjam
            $table->date('due_date'); // Tanggal Jatuh Tempo Pengembalian
            $table->enum('status', ['unpaid', 'partially_paid', 'paid'])->default('unpaid');
            $table->text('notes')->nullable(); // Alasan / Keterangan Kasbon
            $table->foreignId('created_by')->constrained('users'); // Owner yang menginput
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_loans');
    }
};