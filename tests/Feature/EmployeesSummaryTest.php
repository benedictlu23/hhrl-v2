<?php

declare(strict_types=1);

use App\Models\Business\Branch;
use App\Models\Business\Company;
use App\Models\Business\Department;
use App\Models\Business\Employee;
use App\Models\Settings\Position;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;

beforeEach(function (): void {
    if (! Schema::hasTable('companies')) {
        Schema::create('companies', function (Blueprint $table): void {
            $table->id();
            $table->string('company_name');
            $table->string('company_code')->nullable();
            $table->string('company_description')->nullable();
            $table->enum('company_status', ['ACTIVE', 'INACTIVE'])->default('ACTIVE');
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('branches')) {
        Schema::create('branches', function (Blueprint $table): void {
            $table->id();
            $table->string('branch_name', 100);
            $table->string('branch_address', 150)->nullable();
            $table->string('branch_code', 50)->nullable();
            $table->string('branch_type', 100)->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->string('branch_email', 80)->nullable();
            $table->string('branch_cell', 25)->default('0000000000');
            $table->enum('branch_status', ['ACTIVE', 'INACTIVE'])->default('ACTIVE');
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('departments')) {
        Schema::create('departments', function (Blueprint $table): void {
            $table->id();
            $table->string('department_name');
            $table->string('department_description')->nullable();
            $table->enum('department_status', ['ACTIVE', 'INACTIVE'])->default('ACTIVE');
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('company_id');
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('employee_positions')) {
        Schema::create('employee_positions', function (Blueprint $table): void {
            $table->id();
            $table->string('position_name', 100);
            $table->string('position_description')->nullable();
            $table->enum('position_status', ['ACTIVE', 'INACTIVE'])->default('ACTIVE');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('employees')) {
        Schema::create('employees', function (Blueprint $table): void {
            $table->id();
            $table->string('corporate_id', 50)->nullable();
            $table->string('name', 50);
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->string('contact_number')->nullable();
            $table->unsignedBigInteger('position_id')->nullable();
            $table->string('religion')->nullable();
            $table->date('birth_date')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('department_id')->nullable();
            $table->enum('status', ['ACTIVE', 'INACTIVE'])->default('ACTIVE');
            $table->enum('gender', ['MALE', 'FEMALE'])->nullable();
            $table->string('address')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('role')->default('admin');
            $table->unsignedBigInteger('emp_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
    }
});

function createEmployeeTestContext(): array
{
    $company = Company::query()->create([
        'company_name' => 'Acme Corp',
        'company_status' => 'ACTIVE',
    ]);

    $branch = Branch::query()->create([
        'branch_name' => 'Main Branch',
        'branch_address' => '123 Main St',
        'branch_cell' => '09171234567',
        'company_id' => $company->id,
        'branch_status' => 'ACTIVE',
    ]);

    $department = Department::query()->create([
        'department_name' => 'Operations',
        'department_description' => 'Ops Dept',
        'department_status' => 'ACTIVE',
        'branch_id' => $branch->id,
        'company_id' => $company->id,
    ]);

    $position = Position::query()->create([
        'position_name' => 'Supervisor',
        'position_description' => 'Team Supervisor',
        'position_status' => 'ACTIVE',
        'branch_id' => $branch->id,
        'company_id' => $company->id,
    ]);

    $user = User::query()->create([
        'name' => 'Admin User',
        'email' => 'admin-'.uniqid().'@example.com',
        'password' => bcrypt('password'),
        'branch_id' => $branch->id,
    ]);

    return compact('company', 'branch', 'department', 'position', 'user');
}

it('creates an employee from the employees summary modal', function (): void {
    $ctx = createEmployeeTestContext();
    $this->actingAs($ctx['user']);

    Livewire::test('business.employee.employees-summary')
        ->call('openCreateModal')
        ->assertSet('employeeModal', true)
        ->assertSet('branch_id', $ctx['branch']->id)
        ->set('corporate_id', 'EMP-001')
        ->set('name', 'Juan')
        ->set('middle_name', 'Santos')
        ->set('last_name', 'Dela Cruz')
        ->set('gender', 'MALE')
        ->set('birth_date', '1995-05-15')
        ->set('contact_number', '09170001111')
        ->set('religion', 'Catholic')
        ->set('address', 'Manila')
        ->set('department_id', $ctx['department']->id)
        ->set('position_id', $ctx['position']->id)
        ->set('employeeStatus', 'ACTIVE')
        ->call('saveEmployee')
        ->assertHasNoErrors()
        ->assertSet('employeeModal', false);

    $employee = Employee::query()->where('corporate_id', 'EMP-001')->first();

    expect($employee)->not->toBeNull()
        ->and($employee->name)->toBe('Juan')
        ->and($employee->last_name)->toBe('Dela Cruz')
        ->and($employee->gender)->toBe('MALE')
        ->and($employee->branch_id)->toBe($ctx['branch']->id)
        ->and($employee->department_id)->toBe($ctx['department']->id)
        ->and($employee->position_id)->toBe($ctx['position']->id);
});

it('edits an existing employee from the employees summary modal', function (): void {
    $ctx = createEmployeeTestContext();
    $this->actingAs($ctx['user']);

    $secondBranch = Branch::query()->create([
        'branch_name' => 'North Branch',
        'branch_address' => '456 North Ave',
        'branch_cell' => '09179998888',
        'company_id' => $ctx['company']->id,
        'branch_status' => 'ACTIVE',
    ]);

    $secondDepartment = Department::query()->create([
        'department_name' => 'Finance',
        'department_description' => 'Finance Dept',
        'department_status' => 'ACTIVE',
        'branch_id' => $secondBranch->id,
        'company_id' => $ctx['company']->id,
    ]);

    $employee = Employee::query()->create([
        'corporate_id' => 'EMP-002',
        'name' => 'Maria',
        'last_name' => 'Clara',
        'gender' => 'FEMALE',
        'branch_id' => $ctx['branch']->id,
        'department_id' => $ctx['department']->id,
        'position_id' => $ctx['position']->id,
        'status' => 'ACTIVE',
    ]);

    Livewire::test('business.employee.employees-summary')
        ->call('openEditModal', $employee->id)
        ->assertSet('employeeModal', true)
        ->assertSet('editingEmployeeId', $employee->id)
        ->assertSet('name', 'Maria')
        ->set('name', 'Maria Updated')
        ->set('branch_id', $secondBranch->id)
        ->assertSet('department_id', null)
        ->set('department_id', $secondDepartment->id)
        ->set('employeeStatus', 'INACTIVE')
        ->call('saveEmployee')
        ->assertHasNoErrors()
        ->assertSet('employeeModal', false);

    $employee->refresh();

    expect($employee->name)->toBe('Maria Updated')
        ->and($employee->branch_id)->toBe($secondBranch->id)
        ->and($employee->department_id)->toBe($secondDepartment->id)
        ->and($employee->status)->toBe('INACTIVE');
});

it('validates required fields when saving an employee', function (): void {
    $ctx = createEmployeeTestContext();
    $this->actingAs($ctx['user']);

    Livewire::test('business.employee.employees-summary')
        ->call('openCreateModal')
        ->set('branch_id', null)
        ->call('saveEmployee')
        ->assertHasErrors(['name', 'last_name', 'branch_id', 'department_id', 'position_id']);
});

it('returns active branches, departments, and positions from dropdown api endpoints', function (): void {
    $ctx = createEmployeeTestContext();

    Branch::query()->create([
        'branch_name' => 'Inactive Branch',
        'branch_cell' => '09170000000',
        'company_id' => $ctx['company']->id,
        'branch_status' => 'INACTIVE',
    ]);

    Department::query()->create([
        'department_name' => 'Inactive Dept',
        'department_status' => 'INACTIVE',
        'branch_id' => $ctx['branch']->id,
        'company_id' => $ctx['company']->id,
    ]);

    $this->getJson(route('api.branches.active'))->assertUnauthorized();
    $this->getJson(route('api.employee.departments'))->assertUnauthorized();

    Sanctum::actingAs($ctx['user']);

    $this->getJson(route('api.branches.active', ['company_id' => $ctx['company']->id]))
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonFragment([
            'id' => $ctx['branch']->id,
            'label' => 'Main Branch',
            'description' => '123 Main St',
        ]);

    $this->getJson(route('api.employee.departments', ['branch_id' => $ctx['branch']->id]))
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonFragment([
            'id' => $ctx['department']->id,
            'label' => 'Operations',
            'description' => 'Ops Dept',
        ]);

    $this->getJson(route('api.employee.positions', ['company_id' => $ctx['company']->id]))
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonFragment([
            'id' => $ctx['position']->id,
            'label' => 'Supervisor',
            'description' => 'Team Supervisor',
        ]);
});
