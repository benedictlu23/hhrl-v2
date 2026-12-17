<?php

namespace App\Http\Controllers\Api\Business;

use App\Models\Business\Branch;
use App\Models\Business\Company;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CompanyApiController
{
    public function getActiveBranches(Request $request): JsonResponse
    {
        $companyId = $request->query('company_id');
        $search = $request->query('search');

        $result = Branch::query()
            ->where('branch_status', 'ACTIVE')
            ->when($companyId, function ($query) use ($companyId): void {
                $query->where('company_id', $companyId);
            })
            ->when($search, function ($query) use ($search): void {
                $query->where('branch_name', 'like', "%{$search}%");
            })
            ->orderBy('branch_name')
            ->get()
            ->map(function (Branch $branch): array {
                return [
                    'id' => $branch->id,
                    'label' => $branch->branch_name,
                    'description' => $branch->branch_address,
                ];
            });

        return response()->json($result);
    }

    public function myBranches(Request $request)
    {

        $result = Branch::whereIn('id', $request->query('branches', []))
            ->where('branch_status', 'ACTIVE')
            ->get()->map(function ($branch) {
                return [
                    'id' => $branch->id,
                    'label' => $branch->branch_name,
                    'description' => $branch->branch_address,
                ];
            });
        return response()->json($result);
    }

    public function getActiveCompanies()
    {
        $result = Company::where('company_status', 'ACTIVE')
            ->get()->map(function ($company) {
                return [
                    'id' => $company->id,
                    'label' => $company->company_name,
                    'description' => $company->company_description,
                ];
            });
        return response()->json($result);
    }
}
