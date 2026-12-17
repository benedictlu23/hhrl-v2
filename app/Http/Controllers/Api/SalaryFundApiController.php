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
        $branchId = $request->query('branch_id');
        $acknowledgement = Acknowledgement::query()
            ->where('branch_id', $branchId)
            ->where('status', 'OPEN')
            ->get();

        return response()->json($acknowledgement);
    }
}
