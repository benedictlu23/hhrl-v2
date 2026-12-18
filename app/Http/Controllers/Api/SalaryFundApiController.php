<?php

namespace App\Http\Controllers\Api;

use App\Models\Transaction\Acknowledgement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class SalaryFundApiController extends Controller
{
    public function activeAcknowledgementForSalaryFund(Request $request): JsonResponse
    {
        $userBranchId = $request->user()?->branch_id;
        $branchId = $request->query('branch_id', $userBranchId);

        if ($userBranchId !== null && (int) $branchId !== (int) $userBranchId) {
            abort(403, 'Unauthorized branch access.');
        }

        $acknowledgement = Acknowledgement::query()
            ->where('branch_id', $branchId)
            ->where('status', 'OPEN')
            ->where('target_fund', 'SALARY')
            ->get();

        return response()->json($acknowledgement);
    }
}
