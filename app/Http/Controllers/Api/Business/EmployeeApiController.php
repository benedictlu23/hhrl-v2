<?php

namespace App\Http\Controllers\Api\Business;

use App\Models\Business\Department;
use App\Models\Business\Employee;
use App\Models\Settings\Position;
use App\Models\Transaction\EmployeeAdvance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class EmployeeApiController extends Controller
{
    public function getActiveBranchEmployees(Request $request)
    {
        $branchId = $request->query('branch_id');
        $employees = Employee::where('branch_id', $branchId)
            ->where('status', 'ACTIVE')
            ->get()
            ->map(function ($emp) {
                return [
                    'id' => $emp->id,
                    'label' => $emp->full_name,
                    'description' => $emp->position_name,
                ];
            });
        return response()->json($employees);
    }
    public function getActiveCashAdvancesForDisburse(Request $request)
    {
        $branchId = $request->query('branch_id');
        $lists = EmployeeAdvance::where('branch_id', $branchId)->where('status', 'FOR DISBURSEMENT')->get();
        return response()->json($lists);
    }
    public function getActiveBranchEmployeePosition(Request $request): JsonResponse
    {
        $companyId = $request->query('company_id');
        $search = $request->query('search');

        $positions = Position::query()
            ->where('position_status', 'ACTIVE')
            // ->when($companyId, function ($query) use ($companyId): void {
            //     $query->where('company_id', $companyId);
            // })
            // ->when($search, function ($query) use ($search): void {
            //     $query->where('position_name', 'like', "%{$search}%");
            // })
            ->orderBy('position_name')
            ->get()
            ->map(function (Position $position): array {
                return [
                    'id' => $position->id,
                    'label' => $position->position_name,
                    'description' => $position->position_description,
                ];
            });

        return response()->json($positions);
    }

    public function getActiveBranchDepartments(Request $request): JsonResponse
    {
        $branchId = $request->query('branch_id');
        $search = $request->query('search');

        if (! $branchId) {
            return response()->json([]);
        }

        $departments = Department::query()
            ->where('branch_id', $branchId)
            ->where('department_status', 'ACTIVE')
            ->when($search, function ($query) use ($search): void {
                $query->where('department_name', 'like', "%{$search}%");
            })
            ->orderBy('department_name')
            ->get()
            ->map(function (Department $department): array {
                return [
                    'id' => $department->id,
                    'label' => $department->department_name,
                    'description' => $department->department_description,
                ];
            });

        return response()->json($departments);
    }
    public function getActiveBranchHousekeepers(Request $request)
    {
        $validated = $request->validate([
            'branch_id' => ['required'],
        ]);

        $housekeepers = Employee::query()
            ->with(['position', 'user'])
            ->where('branch_id', $validated['branch_id'])
            ->where('status', 'ACTIVE')
            ->whereHas('position', function ($query) {
                $query->where('position_name', 'like', '%Housekeep%');
            })
            // ->whereHas('user') // remove if employees without a user account should still be returned
            ->get()
            ->map(function ($emp) {
                return [
                    'id' => $emp->user?->id ?? $emp->id,
                    'label' => $emp->full_name,
                    'description' => $emp->position?->position_name,
                ];
            })
            ->values();

        return response()->json($housekeepers);
    }
}
