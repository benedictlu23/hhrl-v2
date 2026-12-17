<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {

        Schema::create('salary_fund_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salary_fund_id')->constrained('salary_fund')->onDelete('cascade');
            $table->enum('type', ['IN', 'OUT'])->default('IN');
            $table->enum('status', ['DRAFT', 'FINAL', 'CANCELLED'])->default('DRAFT');
            $table->string('description')->nullable();
            $table->foreignId('employee_id')->constrained('employees')->onDelete('cascade');
            $table->decimal('amount', 10, 2);
            $table->decimal('balance', 10, 2);
            $table->foreignId('acknowledgedment_id')->nullable()->constrained('acknowledgement_receipts')->onDelete('cascade');
            $table->foreignId('pcv_id')->nullable()->constrained('petty_cash_vouchers')->onDelete('cascade');
            $table->foreignId('forwarded_salary_fund_id')->nullable()->constrained('salary_fund')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
    }
};
