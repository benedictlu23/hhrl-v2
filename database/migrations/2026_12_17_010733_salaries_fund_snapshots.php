<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('salary_fund_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salary_fund_id')->constrained('salary_funds')->onDelete('cascade');
            $table->enum('type', ['IN', 'OUT']);
            $table->enum('status', ['DRAFT', 'FINAL', 'CANCELLED'])->default('DRAFT');
            $table->foreignId('employee_id')->constrained('employees')->onDelete('cascade');
            $table->decimal('amount', 10, 2);
            $table->string('status')->default('pending'); // pending, approved, rejected
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
