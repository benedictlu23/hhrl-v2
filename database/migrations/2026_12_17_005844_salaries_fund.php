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
        Schema::create('salary_fund', function (Blueprint $table) {
            $table->id();
            $table->string('reference');
            $table->foreignId('branch_id')->constrained('branches')->onDelete('cascade');
            $table->foreignId('prepared_by')->constrained('employees')->onDelete('cascade');
            $table->enum('status', ['DRAFT', 'OPEN', 'CLOSED', 'CANCELLED'])->default('DRAFT');
            $table->decimal('replenished_amount', 10, 2);
            $table->decimal('ceiling_amount', 10, 2);
            $table->decimal('starting_balance', 10, 2);
            $table->decimal('ending_balance', 10, 2);
            $table->timestamp('open_date')->nullable();
            $table->timestamp('close_date')->nullable();
            $table->string('note')->nullable();
            $table->foreignId('acknowledgedment_id')->nullable()->constrained('acknowledgement_receipts')->onDelete('cascade');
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
