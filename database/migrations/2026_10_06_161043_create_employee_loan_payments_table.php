<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_loan_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_loan_id')->constrained('employee_loans')->cascadeOnDelete();
            $table->string('payment_code')->unique(); // Kode Pembayaran e.g. PAY-KSB-001
            $table->decimal('amount_paid', 12, 2); // Nominal yang dibayarkan
            $table->date('payment_date'); // Tanggal Pembayaran
            $table->enum('payment_method', ['cash', 'transfer'])->default('cash');
            $table->text('notes')->nullable(); // Catatan tambahan (opsional)
            $table->foreignId('recorded_by')->constrained('users'); // Owner yang mencatat
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_loan_payments');
    }
};