<?php

declare(strict_types=1);

use App\Models\Suite\RoomDiscount;
use Illuminate\Database\Schema\Blueprint;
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

    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->timestamp('email_verified_at')->nullable();
        $table->string('password');
        $table->rememberToken();
        $table->timestamps();
    });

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
});

test('discounts list route and component render properly', function () {
    expect(route('suite.discounts.list', [], false))->toBe('/bookings/discounts/list');

    Livewire::test('suites.discount.discounts-list')
        ->assertOk()
        ->assertSee('No discounts yet')
        ->assertSee('+ New Discount');
});

test('can create a new discount from the modal', function () {
    Livewire::test('suites.discount.discounts-list')
        ->call('openCreateModal')
        ->assertSet('discountModal', true)
        ->set('code', 'summer20')
        ->set('type', 'percentage')
        ->set('value', '20')
        ->set('minimum_amount', '1500')
        ->set('max_uses', '50')
        ->set('valid_from', '2026-12-01')
        ->set('valid_until', '2026-12-31')
        ->set('description', 'December holiday promo')
        ->set('is_active', true)
        ->call('saveDiscount')
        ->assertHasNoErrors()
        ->assertSet('discountModal', false)
        ->assertSee('SUMMER20');

    $discount = RoomDiscount::query()->where('code', 'SUMMER20')->first();

    expect($discount)->not->toBeNull()
        ->and($discount->type)->toBe('percentage')
        ->and((float) $discount->value)->toBe(20.0)
        ->and((float) $discount->minimum_amount)->toBe(1500.0)
        ->and($discount->max_uses)->toBe(50)
        ->and($discount->is_active)->toBeTrue();
});

test('can edit and update an existing discount', function () {
    $discount = RoomDiscount::query()->create([
        'code' => 'WELCOME10',
        'type' => 'percentage',
        'value' => 10,
        'minimum_amount' => 1000,
        'max_uses' => 25,
        'is_active' => true,
    ]);

    Livewire::test('suites.discount.discounts-list')
        ->call('openEditModal', $discount->id)
        ->assertSet('discountModal', true)
        ->assertSet('editingDiscountId', $discount->id)
        ->assertSet('code', 'WELCOME10')
        ->set('code', 'WELCOME500')
        ->set('type', 'fixed')
        ->set('value', '500')
        ->set('minimum_amount', '')
        ->set('max_uses', '')
        ->set('is_active', false)
        ->call('saveDiscount')
        ->assertHasNoErrors()
        ->assertSet('discountModal', false);

    $discount->refresh();

    expect($discount->code)->toBe('WELCOME500')
        ->and($discount->type)->toBe('fixed')
        ->and((float) $discount->value)->toBe(500.0)
        ->and($discount->minimum_amount)->toBeNull()
        ->and($discount->max_uses)->toBeNull()
        ->and($discount->is_active)->toBeFalse();
});

test('validates duplicate code, percentage max 100, and validity date order', function () {
    RoomDiscount::query()->create([
        'code' => 'EXISTING',
        'type' => 'fixed',
        'value' => 100,
        'is_active' => true,
    ]);

    Livewire::test('suites.discount.discounts-list')
        ->call('openCreateModal')
        ->set('code', 'existing')
        ->set('type', 'percentage')
        ->set('value', '150')
        ->set('valid_from', '2026-12-10')
        ->set('valid_until', '2026-12-05')
        ->call('saveDiscount')
        ->assertHasErrors(['code', 'value', 'valid_until']);
});

test('can toggle status and delete a discount', function () {
    $discount = RoomDiscount::query()->create([
        'code' => 'FLASH50',
        'type' => 'fixed',
        'value' => 50,
        'is_active' => true,
    ]);

    Livewire::test('suites.discount.discounts-list')
        ->call('toggleStatus', $discount->id)
        ->call('confirmDelete', $discount->id)
        ->assertSet('deletingDiscountId', $discount->id)
        ->call('deleteDiscount')
        ->assertSet('deletingDiscountId', null);

    expect(RoomDiscount::query()->find($discount->id))->toBeNull();
});
