<?php

declare(strict_types=1);

use App\Models\Business\Branch;
use App\Models\Business\Employee;
use App\Models\Transaction\Acknowledgement;
use App\Models\Transaction\SalaryFund;
use App\Models\Transaction\SalaryFundSnapshot;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;

it('creates and rolls over a salary fund batch via the overview component', function (): void {
    $branch = Branch::query()->create([
        'branch_name' => 'Main Branch',
        'branch_code' => 'MB',
        'branch_cell' => '09171234567',
        'branch_status' => 'ACTIVE',
    ]);

    $employee = Employee::query()->create([
        'name' => 'Jane',
        'last_name' => 'Doe',
        'branch_id' => $branch->id,
        'status' => 'ACTIVE',
    ]);

    $user = User::query()->create([
        'name' => 'Finance User',
        'email' => 'finance-'.uniqid().'@example.com',
        'password' => bcrypt('password'),
        'branch_id' => $branch->id,
        'emp_id' => $employee->id,
    ]);

    $ack1 = Acknowledgement::query()->create([
        'branch_id' => $branch->id,
        'reference' => 'ACK-001',
        'target_fund' => 'SALARY',
        'status' => 'OPEN',
        'check_number' => 'CHK-1001',
        'check_amount' => 50000,
        'check_date' => now()->toDateString(),
        'account_name' => 'Main Account',
    ]);

    $this->actingAs($user);

    Livewire::test('transactions.salary-fund.salary-fund-overview')
        ->set('acknowlegementId', $ack1->id)
        ->call('replenish')
        ->assertSet('replenishModal', false);

    $firstBatch = SalaryFund::query()->where('branch_id', $branch->id)->first();

    expect($firstBatch)->not->toBeNull()
        ->and($firstBatch->status)->toBe('OPEN')
        ->and((float) $firstBatch->replenished_amount)->toBe(50000.0)
        ->and((float) $firstBatch->starting_balance)->toBe(50000.0);

    $ack2 = Acknowledgement::query()->create([
        'branch_id' => $branch->id,
        'reference' => 'ACK-002',
        'target_fund' => 'SALARY',
        'status' => 'OPEN',
        'check_number' => 'CHK-1002',
        'check_amount' => 25000,
        'check_date' => now()->toDateString(),
        'account_name' => 'Main Account',
    ]);

    Livewire::test('transactions.salary-fund.salary-fund-overview')
        ->set('acknowlegementId', $ack2->id)
        ->call('replenish');

    $firstBatch->refresh();
    $secondBatch = SalaryFund::query()->where('id', '!=', $firstBatch->id)->first();

    expect($firstBatch->status)->toBe('CLOSED')
        ->and((float) $firstBatch->ending_balance)->toBe(50000.0)
        ->and($secondBatch)->not->toBeNull()
        ->and($secondBatch->status)->toBe('OPEN')
        ->and((float) $secondBatch->starting_balance)->toBe(75000.0)
        ->and(SalaryFundSnapshot::query()->where('salary_fund_id', $secondBatch->id)->count())->toBe(2);
});

it('returns open acknowledgements for salary fund api', function (): void {
    $branch = Branch::query()->create([
        'branch_name' => 'Main Branch',
        'branch_code' => 'MB',
        'branch_cell' => '09171234567',
        'branch_status' => 'ACTIVE',
    ]);

    $user = User::query()->create([
        'name' => 'Finance User',
        'email' => 'finance-api-'.uniqid().'@example.com',
        'password' => bcrypt('password'),
        'branch_id' => $branch->id,
    ]);

    Acknowledgement::query()->create([
        'branch_id' => $branch->id,
        'reference' => 'ACK-OPEN',
        'target_fund' => 'SALARY',
        'status' => 'OPEN',
        'check_number' => 'CHK-2001',
        'check_amount' => 10000,
        'check_date' => now()->toDateString(),
        'account_name' => 'Main Account',
    ]);

    Acknowledgement::query()->create([
        'branch_id' => $branch->id,
        'reference' => 'ACK-REVOLVING',
        'target_fund' => 'REVOLVING',
        'status' => 'OPEN',
        'check_number' => 'CHK-2003',
        'check_amount' => 10000,
        'check_date' => now()->toDateString(),
        'account_name' => 'Main Account',
    ]);

    Acknowledgement::query()->create([
        'branch_id' => $branch->id,
        'reference' => 'ACK-CLOSED',
        'target_fund' => 'SALARY',
        'status' => 'CLOSED',
        'check_number' => 'CHK-2002',
        'check_amount' => 10000,
        'check_date' => now()->toDateString(),
        'account_name' => 'Main Account',
    ]);

    $this->getJson(route('api.get.active.acknowledgement-for-salary-fund', ['branch_id' => $branch->id]))
        ->assertUnauthorized();

    Sanctum::actingAs($user);

    $this->getJson(route('api.get.active.acknowledgement-for-salary-fund', ['branch_id' => $branch->id]))
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonFragment(['reference' => 'ACK-OPEN']);
});
