<?php

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Business\Employee;
use TallStackUi\Traits\Interactions;
use Illuminate\Database\Eloquent\Builder;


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
                    return $query->where('name', 'like', "%{$this->search}%")
                        ->orWhere('corporate_id', 'like', "%{$this->search}%")
                        ->orWhere('last_name', 'like', "%{$this->search}%");
                })
                ->when($this->status, function (Builder $query) {
                    return $query->where('status', $this->status);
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
                        <x-ts-badge text="DRAFT" color="green" />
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
                {{ $row->name . ' ' . $row->middle_name ?? '' . ' ' . $row->last_name }}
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
                <a href="{{ route('withdrawal.view', ['id' => $row->id]) }}">
                    <x-ts-dropdown.items text="View" separator icon="eye" />
                </a>
            </x-ts-dropdown>
        @endinteract
        </x-ts-table>
    </div>
    <x-ts-dial lg>
            <x-ts-dial.items icon="plus" label="New Withdrawal" href="{{ route('withdrawal.create')}}" navigate />
            <x-ts-dial.items icon="printer" label="Print Preview" href="/posts/1" navigate-hover />
        </x-ts-dial>
    <x-ts-back-to-top lg/>
</div>
