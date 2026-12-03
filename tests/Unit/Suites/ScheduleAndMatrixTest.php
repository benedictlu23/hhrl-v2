<?php

declare(strict_types=1);

use App\Models\Suite\ResortSetting;
use App\Models\Suite\Room;
use App\Models\Suite\RoomBooking;
use App\Models\Suite\RoomCategory;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    config()->set('database.default', 'sqlite');
    config()->set('database.connections.sqlite', [
        'driver' => 'sqlite',
        'database' => ':memory:',
        'prefix' => '',
    ]);
    DB::purge('sqlite');
    DB::reconnect('sqlite');

    Schema::create('room_resort_settings', function (Blueprint $table) {
        $table->id();
        $table->string('key')->unique();
        $table->text('value')->nullable();
        $table->string('group')->default('general');
        $table->timestamps();
    });

    Schema::create('room_categories', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('slug')->unique();
        $table->text('description')->nullable();
        $table->string('icon')->nullable();
        $table->unsignedInteger('sort_order')->default(0);
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('rooms', function (Blueprint $table) {
        $table->id();
        $table->foreignId('category_id');
        $table->string('room_number')->unique();
        $table->string('name');
        $table->text('description')->nullable();
        $table->json('gallery')->nullable();
        $table->unsignedSmallInteger('capacity_adults')->default(2);
        $table->unsignedSmallInteger('capacity_children')->default(0);
        $table->boolean('allows_pets')->default(false);
        $table->decimal('pet_fee', 10, 2)->default(0);
        $table->decimal('base_price', 10, 2);
        $table->unsignedSmallInteger('floor_number')->nullable();
        $table->string('status')->default('available');
        $table->string('booking_type')->default('both');
        $table->string('type')->default('room');
        $table->time('overnight_check_in_time')->nullable();
        $table->time('overnight_check_out_time')->nullable();
        $table->time('day_pass_check_in_time')->nullable();
        $table->time('day_pass_check_out_time')->nullable();
        $table->boolean('is_active')->default(true);
        $table->timestamps();
        $table->softDeletes();
    });

    Schema::create('room_bookings', function (Blueprint $table) {
        $table->id();
        $table->string('booking_code')->unique();
        $table->foreignId('room_id');
        $table->foreignId('user_id')->nullable();
        $table->foreignId('discount_id')->nullable();
        $table->string('guest_name');
        $table->string('guest_email')->nullable();
        $table->string('guest_phone')->nullable();
        $table->dateTime('check_in');
        $table->dateTime('check_out');
        $table->string('booking_type')->default('overnight');
        $table->unsignedSmallInteger('adults')->default(1);
        $table->unsignedSmallInteger('children')->default(0);
        $table->unsignedSmallInteger('pets')->default(0);
        $table->decimal('base_price', 10, 2);
        $table->decimal('addons_total', 10, 2)->default(0);
        $table->decimal('pet_fee_total', 10, 2)->default(0);
        $table->decimal('discount_amount', 10, 2)->default(0);
        $table->decimal('total_price', 10, 2);
        $table->decimal('amount_paid', 10, 2)->default(0);
        $table->string('status')->default('pending');
        $table->string('payment_status')->default('unpaid');
        $table->string('payment_method')->nullable();
        $table->string('payment_proof')->nullable();
        $table->boolean('is_walk_in')->default(false);
        $table->text('special_requests')->nullable();
        $table->string('qr_code_path')->nullable();
        $table->timestamp('checked_in_at')->nullable();
        $table->timestamp('checked_out_at')->nullable();
        $table->timestamps();
        $table->softDeletes();
    });
});

test('room booking nights accessor handles 14:00 check-in and 12:00 check-out accurately', function () {
    $category = RoomCategory::create(['name' => 'Suites', 'slug' => 'suites', 'is_active' => true]);
    $room = Room::create([
        'category_id' => $category->id,
        'room_number' => '101',
        'name' => 'Suite 101',
        'base_price' => 2500,
        'type' => 'room',
        'is_active' => true,
    ]);

    $d1 = Carbon::today()->addDays(2)->toDateString();
    $d2 = Carbon::today()->addDays(3)->toDateString();

    $oneNight = RoomBooking::create([
        'booking_code' => 'NIGHT-1',
        'room_id' => $room->id,
        'guest_name' => 'One Night Guest',
        'check_in' => "{$d1} 14:00:00",
        'check_out' => "{$d2} 12:00:00",
        'booking_type' => 'overnight',
        'base_price' => 2500,
        'total_price' => 2500,
    ]);

    $dayPass = RoomBooking::create([
        'booking_code' => 'DAY-1',
        'room_id' => $room->id,
        'guest_name' => 'Day Stay Guest',
        'check_in' => "{$d1} 06:00:00",
        'check_out' => "{$d1} 18:00:00",
        'booking_type' => 'day_pass',
        'base_price' => 1200,
        'total_price' => 1200,
    ]);

    expect($oneNight->nights)->toBe(1)
        ->and($dayPass->nights)->toBe(1);
});

test('hhrl-v2 matrix displays day pass and overnight badges and filters units cleanly', function () {
    ResortSetting::set('cottage_day_pass_check_in_time', '06:00', 'schedules');
    ResortSetting::set('cottage_day_pass_check_out_time', '18:00', 'schedules');

    $category = RoomCategory::create(['name' => 'Cabanas', 'slug' => 'cabanas', 'is_active' => true]);
    $room = Room::create([
        'category_id' => $category->id,
        'room_number' => 'R-1',
        'name' => 'Deluxe Room',
        'base_price' => 2500,
        'type' => 'room',
        'is_active' => true,
    ]);
    $cottage = Room::create([
        'category_id' => $category->id,
        'room_number' => 'C-1',
        'name' => 'River Cottage',
        'base_price' => 1500,
        'type' => 'cottage',
        'is_active' => true,
    ]);

    $todayStr = Carbon::today()->format('Y-m-d');
    $tomorrowStr = Carbon::today()->addDay()->format('Y-m-d');

    RoomBooking::create([
        'booking_code' => 'RM-ON1',
        'room_id' => $room->id,
        'guest_name' => 'Elena Overnight',
        'check_in' => "{$todayStr} 14:00:00",
        'check_out' => "{$tomorrowStr} 12:00:00",
        'booking_type' => 'overnight',
        'base_price' => 2500,
        'total_price' => 2500,
        'status' => 'confirmed',
    ]);

    RoomBooking::create([
        'booking_code' => 'CT-DP1',
        'room_id' => $cottage->id,
        'guest_name' => 'Marco DayPass',
        'check_in' => "{$todayStr} 06:00:00",
        'check_out' => "{$todayStr} 18:00:00",
        'booking_type' => 'day_pass',
        'base_price' => 1500,
        'total_price' => 1500,
        'status' => 'checked_in',
    ]);

    Livewire::test('suites.matrix', ['initialStart' => $todayStr, 'initialDays' => 7])
        ->assertSee('Elena Overnight')
        ->assertSee('IN 2p')
        ->assertSee('↗ Out Elena Overnight')
        ->assertSee('Marco DayPass')
        ->assertSee('DAY 6a–6p')
        ->set('unitTypeFilter', 'cottage')
        ->assertDontSee('R-1')
        ->assertSee('C-1')
        ->set('unitTypeFilter', '')
        ->set('bookingTypeFilter', 'overnight')
        ->assertSee('Elena Overnight')
        ->assertDontSee('Marco DayPass');
});
