<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $roomDiscountsIsErpTable = Schema::hasTable('room_discounts')
            && ! Schema::hasColumn('room_discounts', 'value')
            && Schema::hasColumn('room_discounts', 'percentage');

        if ($roomDiscountsIsErpTable) {
            if (DB::getDriverName() !== 'sqlite') {
                try {
                    Schema::table('room_bookings', function (Blueprint $table) {
                        $table->dropForeign('room_bookings_discount_id_foreign');
                    });
                } catch (Throwable) {
                    // Ignore if foreign key does not exist
                }
            }

            if (! Schema::hasTable('discounts')) {
                Schema::rename('room_discounts', 'discounts');
            }
        }

        if (Schema::hasTable('room_booking_discounts') && ! Schema::hasTable('room_discounts')) {
            Schema::rename('room_booking_discounts', 'room_discounts');
        } elseif (! Schema::hasTable('room_discounts')) {
            Schema::create('room_discounts', function (Blueprint $table) {
                $table->id();
                $table->string('code')->unique();
                $table->string('description')->nullable();
                $table->string('type')->default('percentage');
                $table->decimal('value', 10, 2);
                $table->decimal('minimum_amount', 10, 2)->nullable();
                $table->unsignedInteger('max_uses')->nullable();
                $table->unsignedInteger('used_count')->default(0);
                $table->date('valid_from')->nullable();
                $table->date('valid_until')->nullable();
                $table->json('applicable_days')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (DB::getDriverName() !== 'sqlite' && Schema::hasTable('room_bookings') && Schema::hasTable('room_discounts')) {
            try {
                Schema::table('room_bookings', function (Blueprint $table) {
                    $table->foreign('discount_id')
                        ->references('id')
                        ->on('room_discounts')
                        ->nullOnDelete();
                });
            } catch (Throwable) {
                // Foreign key may already point to room_discounts
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Non-destructive fix; no reverse action needed.
    }
};
