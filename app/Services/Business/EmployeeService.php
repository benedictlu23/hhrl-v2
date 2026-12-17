<?php

namespace App\Services\Business;

use App\Models\Business\Employee;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class EmployeeService
{
    public function __construct(protected Employee $employee)
    {
    }

    /**
     * Create a new employee record.
     *
     * @param  array{
     *     corporate_id?: ?string,
     *     name: string,
     *     middle_name?: ?string,
     *     last_name: string,
     *     position_id: int,
     *     branch_id: int,
     *     department_id: int,
     *     contact_number?: ?string,
     *     status?: string,
     *     birth_date?: ?string,
     *     gender?: ?string,
     *     religion?: ?string,
     *     address?: ?string
     * }  $data
     */
    public function create(array $data): Employee
    {
        return DB::transaction(function () use ($data): Employee {
            $payload = $this->extractPayload($data);
            $payload['status'] = $payload['status'] ?? 'ACTIVE';

            return $this->employee->newQuery()->create($payload);
        });
    }

    /**
     * Update an existing employee record.
     *
     * @param  array{
     *     corporate_id?: ?string,
     *     name: string,
     *     middle_name?: ?string,
     *     last_name: string,
     *     position_id: int,
     *     branch_id: int,
     *     department_id: int,
     *     contact_number?: ?string,
     *     status?: string,
     *     birth_date?: ?string,
     *     gender?: ?string,
     *     religion?: ?string,
     *     address?: ?string
     * }  $data
     */
    public function update(Employee|int $employee, array $data): Employee
    {
        return DB::transaction(function () use ($employee, $data): Employee {
            $record = $employee instanceof Employee
                ? $employee
                : $this->employee->newQuery()->findOrFail($employee);

            $record->update($this->extractPayload($data));

            return $record->refresh();
        });
    }

    /**
     * Extract fillable employee attributes from validated input.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function extractPayload(array $data): array
    {
        return Arr::only($data, [
            'corporate_id',
            'name',
            'middle_name',
            'last_name',
            'position_id',
            'branch_id',
            'department_id',
            'contact_number',
            'status',
            'birth_date',
            'gender',
            'religion',
            'address',
        ]);
    }
}
