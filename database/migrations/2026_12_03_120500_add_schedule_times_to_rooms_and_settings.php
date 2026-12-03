<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('rooms')) {
            Schema::table('rooms', function (Blueprint $table) {
                if (! Schema::hasColumn('rooms', 'overnight_check_in_time')) {
                    $table->time('overnight_check_in_time')->nullable()->after('type');
                }
                if (! Schema::hasColumn('rooms', 'overnight_check_out_time')) {
                    $table->time('overnight_check_out_time')->nullable()->after('overnight_check_in_time');
                }
                if (! Schema::hasColumn('rooms', 'day_pass_check_in_time')) {
                    $table->time('day_pass_check_in_time')->nullable()->after('overnight_check_out_time');
                }
                if (! Schema::hasColumn('rooms', 'day_pass_check_out_time')) {
                    $table->time('day_pass_check_out_time')->nullable()->after('day_pass_check_in_time');
                }
            });
        }

        if (Schema::hasTable('room_resort_settings')) {
            $defaults = [
                'room_overnight_check_in_time' => '14:00',
                'room_overnight_check_out_time' => '12:00',
                'room_day_pass_check_in_time' => '06:00',
                'room_day_pass_check_out_time' => '18:00',
                'cottage_overnight_check_in_time' => '14:00',
                'cottage_overnight_check_out_time' => '12:00',
                'cottage_day_pass_check_in_time' => '06:00',
                'cottage_day_pass_check_out_time' => '18:00',
                'turnaround_buffer_minutes' => '60',
            ];

            $now = now();
            foreach ($defaults as $key => $value) {
                if (! DB::table('room_resort_settings')->where('key', $key)->exists()) {
                    DB::table('room_resort_settings')->insert([
                        'key' => $key,
                        'value' => $value,
                        'group' => 'schedules',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }

        if (Schema::hasTable('room_bookings')) {
            $bookings = DB::table('room_bookings')
                ->whereRaw("check_in LIKE '%00:00:00' AND check_out LIKE '%00:00:00'")
                ->get(['id', 'booking_type', 'check_in', 'check_out']);

            foreach ($bookings as $booking) {
                $inDate = Carbon::parse($booking->check_in)->toDateString();
                $outDate = Carbon::parse($booking->check_out)->toDateString();

                if ($booking->booking_type === 'day_pass') {
                    $newIn = "{$inDate} 06:00:00";
                    $newOut = "{$inDate} 18:00:00";
                } else {
                    $newIn = "{$inDate} 14:00:00";
                    $newOut = ($outDate <= $inDate ? Carbon::parse($inDate)->addDay()->toDateString() : $outDate).' 12:00:00';
                }

                DB::table('room_bookings')->where('id', $booking->id)->update([
                    'check_in' => $newIn,
                    'check_out' => $newOut,
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('rooms')) {
            Schema::table('rooms', function (Blueprint $table) {
                $columns = array_filter([
                    Schema::hasColumn('rooms', 'overnight_check_in_time') ? 'overnight_check_in_time' : null,
                    Schema::hasColumn('rooms', 'overnight_check_out_time') ? 'overnight_check_out_time' : null,
                    Schema::hasColumn('rooms', 'day_pass_check_in_time') ? 'day_pass_check_in_time' : null,
                    Schema::hasColumn('rooms', 'day_pass_check_out_time') ? 'day_pass_check_out_time' : null,
                ]);

                if (! empty($columns)) {
                    $table->dropColumn($columns);
                }
            });
        }
    }
};
