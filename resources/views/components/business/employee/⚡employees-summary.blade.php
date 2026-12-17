<?php

use App\Models\Business\Employee;
use App\Services\Business\EmployeeService;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;
use Livewire\WithPagination;
use TallStackUi\Traits\Interactions;

new class extends Component
{
    use Interactions;
    use WithPagination;

    public ?int $quantity = 10;
    public ?string $search = null;
    public ?string $status = null;
    public ?array $dates = null;
    public ?int $empStatusAction = null;
    public ?string $action = null;

    public bool $employeeModal = false;
    public bool $viewEmployeeModal = false;
    public ?array $viewingEmployee = null;
    public ?int $editingEmployeeId = null;
    public ?string $corporate_id = null;
    public ?string $name = null;
    public ?string $middle_name = null;
    public ?string $last_name = null;
    public ?string $gender = null;
    public ?string $birth_date = null;
    public ?string $contact_number = null;
    public ?string $religion = null;
    public ?string $address = null;
    public ?int $branch_id = null;
    public ?int $department_id = null;
    public ?int $position_id = null;
    public string $employeeStatus = 'ACTIVE';

    public array $sort = [
            'column' => 'created_at',
            'direction' => 'desc',
        ];
    public function with(): array
    {

        return [
            'headers' => [
                ['index' => 'status', 'label' => 'Status'],
                ['index' => 'corporate_id', 'label' => 'corporate id'],
                ['index' => 'id', 'label' => 'name', 'sortable' => false],
                ['index' => 'position_id', 'label' => 'position',  'sortable' => false],
                ['index' => 'gender', 'label' => 'gender'],
                ['index' => 'department_id', 'label' => 'department',  'sortable' => false],
                ['index' => 'branch_id', 'label' => 'branch',  'sortable' => false],
                ['index' => 'created_at', 'label' => 'Created Date'],
                ['index' => 'action', 'label' => 'action'],

            ],
            'rows' => Employee::query()
                ->with(['position', 'department', 'branch'])
                ->when($this->search, function (Builder $query) {
                    return $query->where(function (Builder $subQuery) {
                        $subQuery->where('name', 'like', "%{$this->search}%")
                            ->orWhere('corporate_id', 'like', "%{$this->search}%")
                            ->orWhere('last_name', 'like', "%{$this->search}%");
                    });
                })
                ->when($this->status, function (Builder $query) {
                    return $query->where('status', $this->status);
                })
                ->when($this->dates, function (Builder $query) {
                    if (is_array($this->dates) && count($this->dates) === 2 && ! empty($this->dates[0]) && ! empty($this->dates[1])) {
                        $query->whereBetween('created_at', [
                            \Illuminate\Support\Carbon::parse($this->dates[0])->startOfDay(),
                            \Illuminate\Support\Carbon::parse($this->dates[1])->endOfDay(),
                        ]);
                    }
                })
                ->orderBy(...array_values($this->sort))
                ->paginate($this->quantity)
                ->withQueryString()
        ];
    }


   
    public function setStatusAction($id, $empName, $action)
    {
        $this->empStatusAction = $id;
        $this->action = $action;
        $this->dialog()
        ->question('Set Status?', "Are you sure you want to set the status of employee  {$empName} to {$action}?")
        ->confirm(
            'Confirm',
            'confirmStatusAction', //pass a function to call
            )
        ->cancel('Cancel')
        ->send();
    }
    public function confirmStatusAction()
    {
        try {
                $employee = Employee::findOrFail($this->empStatusAction);
                $employee->update(['status' => $this->action]);
                $this->toast()->success('Success', "Employee '{$employee->name}' has been updated.")->send();

        } catch (\Exception $e) {
            $this->toast()->error('Error', "Failed to update employee status: {$e->getMessage()}")->send();
        }
    }

    public function openCreateModal(): void
    {
        $this->resetEmployeeForm();
        $this->branch_id = auth()->user()?->branch_id;
        $this->employeeModal = true;
    }

    public function openEditModal(int $id): void
    {
        $this->resetEmployeeForm();

        $employee = Employee::query()->findOrFail($id);

        $this->editingEmployeeId = $employee->id;
        $this->corporate_id = $employee->corporate_id;
        $this->name = $employee->name;
        $this->middle_name = $employee->middle_name;
        $this->last_name = $employee->last_name;
        $this->gender = $employee->gender;
        $this->birth_date = $employee->birth_date ? (string) $employee->birth_date : null;
        $this->contact_number = $employee->contact_number;
        $this->religion = $employee->religion;
        $this->address = $employee->address;
        $this->branch_id = $employee->branch_id;
        $this->department_id = $employee->department_id;
        $this->position_id = $employee->position_id;
        $this->employeeStatus = $employee->status ?? 'ACTIVE';
        $this->employeeModal = true;
    }

    public function closeEmployeeModal(): void
    {
        $this->employeeModal = false;
        $this->resetEmployeeForm();
    }

    public function openViewModal(int $id): void
    {
        $employee = Employee::query()
            ->with(['position', 'department', 'branch'])
            ->findOrFail($id);

        $this->viewingEmployee = [
            'corporate_id' => $employee->corporate_id ?? '—',
            'status' => $employee->status ?? '—',
            'full_name' => trim(collect([$employee->name, $employee->middle_name, $employee->last_name])->filter()->implode(' ')),
            'gender' => $employee->gender ?? '—',
            'birth_date' => $employee->birth_date ? \Illuminate\Support\Carbon::parse($employee->birth_date)->format('M d, Y') : '—',
            'contact_number' => $employee->contact_number ?? '—',
            'religion' => $employee->religion ?? '—',
            'address' => $employee->address ?? '—',
            'branch' => $employee->branch?->branch_name ?? '—',
            'department' => $employee->department?->department_name ?? '—',
            'position' => $employee->position?->position_name ?? '—',
        ];
        $this->viewEmployeeModal = true;
    }

    public function updatedBranchId(): void
    {
        $this->department_id = null;
    }

    public function saveEmployee(EmployeeService $employeeService): void
    {
        $validated = $this->validate([
            'corporate_id' => ['nullable', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:50'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'gender' => ['nullable', 'in:MALE,FEMALE'],
            'birth_date' => ['nullable', 'date'],
            'contact_number' => ['nullable', 'string', 'max:255'],
            'religion' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'position_id' => ['required', 'integer', 'exists:employee_positions,id'],
            'employeeStatus' => ['required', 'in:ACTIVE,INACTIVE'],
        ]);

        $payload = [
            'corporate_id' => $validated['corporate_id'],
            'name' => $validated['name'],
            'middle_name' => $validated['middle_name'],
            'last_name' => $validated['last_name'],
            'gender' => $validated['gender'],
            'birth_date' => $validated['birth_date'],
            'contact_number' => $validated['contact_number'],
            'religion' => $validated['religion'],
            'address' => $validated['address'],
            'branch_id' => $validated['branch_id'],
            'department_id' => $validated['department_id'],
            'position_id' => $validated['position_id'],
            'status' => $validated['employeeStatus'],
        ];

        try {
            if ($this->editingEmployeeId) {
                $employee = $employeeService->update($this->editingEmployeeId, $payload);
                $this->toast()->success('Success', "Employee '{$employee->full_name}' has been updated.")->send();
            } else {
                $employee = $employeeService->create($payload);
                $this->toast()->success('Success', "Employee '{$employee->full_name}' has been created.")->send();
            }

            $this->closeEmployeeModal();
        } catch (\Throwable $e) {
            $this->toast()->error('Error', "Failed to save employee: {$e->getMessage()}")->send();
        }
    }

    protected function resetEmployeeForm(): void
    {
        $this->resetValidation();
        $this->editingEmployeeId = null;
        $this->corporate_id = null;
        $this->name = null;
        $this->middle_name = null;
        $this->last_name = null;
        $this->gender = null;
        $this->birth_date = null;
        $this->contact_number = null;
        $this->religion = null;
        $this->address = null;
        $this->branch_id = null;
        $this->department_id = null;
        $this->position_id = null;
        $this->employeeStatus = 'ACTIVE';
    }
};
?>

<div>
    <div class="lg:flex lg:justify-between grid mb-4">
            <x-ts-breadcrumbs separator="icon:chevron-right" :items="[
                          ['label' => 'Business','link' => route('employees.list'), 'icon' => 'user-group' ],
                          ['label' => 'Employee List', 'icon' => 'list-bullet'],
              ]"  />
                <div class="lg:flex gap-3 grid grid-cols-3">
                    <x-ts-select.native wire:model.live="status"
                            placeholder="All Statuses"
                            :options="[
                            ['name' => 'All', 'id' => null],
                            ['name' => 'ACTIVE', 'id' => 'ACTIVE'],
                            ['name' => 'INACTIVE', 'id' => 'INACTIVE'],
                    ]" select="label:name|value:id" />
                    <x-ts-date wire:model.live="dates" range placeholder="Date range" />
                </div>
    </div>

    <div>
        <x-ts-table :$headers :$rows :$sort paginate persistent filter loading striped compact>
            @interact('column_status', $row)
                <div class="flex items-center gap-2">
                    @if($row->status == 'ACTIVE')
                        <x-ts-badge text="ACTIVE" color="green" />
                    @elseif($row->status == 'INACTIVE')
                        <x-ts-badge :text="$row->status" color="rose" />
                    @endif
                </div>
            @endinteract
            @interact('column_department_id', $row)
                {{ $row->department?->department_name ?? '' }}
            @endinteract
            @interact('column_corporate_id', $row)
                {{ $row->corporate_id }}
            @endinteract
            @interact('column_id', $row)
                {{ trim(collect([$row->name, $row->middle_name, $row->last_name])->filter()->implode(' ')) }}
            @endinteract
            @interact('column_position_id', $row)
                {{ $row->position?->position_name ?? '' }}
            @endinteract
            @interact('column_gender', $row)
                {{ $row->gender }}
            @endinteract
            @interact('column_branch_id', $row)
                {{ $row->branch?->branch_name ?? 'Unknown' }}
            @endinteract
            @interact('column_created_at', $row)
                {{ $row->created_at->format('M d, Y') }}
            @endinteract
            @interact('column_action', $row)
            <x-ts-dropdown icon="ellipsis-vertical" static lg>
                @if ($row->status == 'ACTIVE')
                    <x-ts-dropdown.items text="INACTIVATE" icon="x-circle" wire:click="setStatusAction({{ $row->id }}, '{{ $row->name }}', 'INACTIVE')" />
                @elseif ($row->status == 'INACTIVE')
                        <x-ts-dropdown.items text="Activate" icon="check-circle" wire:click="setStatusAction({{ $row->id }}, '{{ $row->name }}', 'ACTIVE')" />
                @endif
                <x-ts-dropdown.items text="Edit" separator icon="pencil" wire:click="openEditModal({{ $row->id }})" />
                <x-ts-dropdown.items text="View" separator icon="eye" wire:click="openViewModal({{ $row->id }})" />
            </x-ts-dropdown>
        @endinteract
        </x-ts-table>
    </div>

    <x-ts-modal :title="$editingEmployeeId ? 'Edit Employee' : 'Create Employee'" size="3xl" wire="employeeModal" persistent center>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-ts-input label="Corporate ID" wire:model="corporate_id" placeholder="Optional corporate ID" />
            <x-ts-select.native
                label="Status *"
                wire:model="employeeStatus"
                :options="[
                    ['label' => 'ACTIVE', 'value' => 'ACTIVE'],
                    ['label' => 'INACTIVE', 'value' => 'INACTIVE'],
                ]"
            />

            <x-ts-input label="First Name *" wire:model="name" placeholder="First name" />
            <x-ts-input label="Middle Name" wire:model="middle_name" placeholder="Middle name" />
            <x-ts-input label="Last Name *" wire:model="last_name" placeholder="Last name" />

            <x-ts-select.native
                label="Gender"
                wire:model="gender"
                placeholder="Select gender"
                :options="[
                    ['label' => 'MALE', 'value' => 'MALE'],
                    ['label' => 'FEMALE', 'value' => 'FEMALE'],
                ]"
            />

            <x-ts-date label="Birth Date" wire:model="birth_date" />
            <x-ts-input label="Contact Number" wire:model="contact_number" placeholder="Contact number" />
            <x-ts-input label="Religion" wire:model="religion" placeholder="Religion" />
            <x-ts-input label="Address" wire:model="address" placeholder="Address" />

            <x-ts-select.styled
                indicator="spinner.bars"
                label="Branch *"
                wire:model.live="branch_id"
                :request="route('api.branches.active', ['company_id' => auth()->user()?->branch?->company_id])"
                select="label:label|value:id|description:description"
                :placeholders="[
                    'default' => 'Select branch',
                    'empty' => 'No branches found',
                ]"
                required
            />

            <div wire:key="employee-department-{{ $branch_id ?? 'none' }}">
                <x-ts-select.styled
                    indicator="spinner.bars"
                    label="Department *"
                    wire:model="department_id"
                    :request="route('api.employee.departments', ['branch_id' => $branch_id])"
                    select="label:label|value:id|description:description"
                    :disabled="! $branch_id"
                    :placeholders="[
                        'default' => 'Select department',
                        'empty' => 'No departments found',
                    ]"
                    required
                />
            </div>

            <div class="sm:col-span-2">
                <x-ts-select.styled
                    indicator="spinner.bars"
                    label="Position *"
                    wire:model="position_id"
                    :request="route('api.employee.positions', ['company_id' => auth()->user()?->branch?->company_id])"
                    select="label:label|value:id|description:description"
                    :placeholders="[
                        'default' => 'Select position',
                        'empty' => 'No positions found',
                    ]"
                    required
                />
            </div>
        </div>

        <x-slot:footer>
            <x-ts-button flat text="Cancel" wire:click="closeEmployeeModal" />
            <x-ts-button :text="$editingEmployeeId ? 'Update Employee' : 'Save Employee'" wire:click="saveEmployee" loading="saveEmployee" />
        </x-slot:footer>
    </x-ts-modal>

    <x-ts-modal title="Employee Details" size="2xl" wire="viewEmployeeModal" center>
        @if ($viewingEmployee)
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div>
                    <p class="text-xs text-gray-500">Corporate ID</p>
                    <p class="font-medium">{{ $viewingEmployee['corporate_id'] }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">Status</p>
                    <p class="font-medium">{{ $viewingEmployee['status'] }}</p>
                </div>
                <div class="sm:col-span-2">
                    <p class="text-xs text-gray-500">Full Name</p>
                    <p class="font-medium">{{ $viewingEmployee['full_name'] }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">Gender</p>
                    <p class="font-medium">{{ $viewingEmployee['gender'] }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">Birth Date</p>
                    <p class="font-medium">{{ $viewingEmployee['birth_date'] }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">Contact Number</p>
                    <p class="font-medium">{{ $viewingEmployee['contact_number'] }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">Religion</p>
                    <p class="font-medium">{{ $viewingEmployee['religion'] }}</p>
                </div>
                <div class="sm:col-span-2">
                    <p class="text-xs text-gray-500">Address</p>
                    <p class="font-medium">{{ $viewingEmployee['address'] }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">Branch</p>
                    <p class="font-medium">{{ $viewingEmployee['branch'] }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">Department</p>
                    <p class="font-medium">{{ $viewingEmployee['department'] }}</p>
                </div>
                <div class="sm:col-span-2">
                    <p class="text-xs text-gray-500">Position</p>
                    <p class="font-medium">{{ $viewingEmployee['position'] }}</p>
                </div>
            </div>
        @endif

        <x-slot:footer>
            <x-ts-button flat text="Close" wire:click="$toggle('viewEmployeeModal')" />
        </x-slot:footer>
    </x-ts-modal>

    <x-ts-dial lg>
        <x-ts-dial.items icon="plus" label="New Employee" wire:click="openCreateModal" />
    </x-ts-dial>
    <x-ts-back-to-top lg/>
</div>
