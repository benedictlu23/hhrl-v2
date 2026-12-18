<?php

namespace App\Http\Controllers\Api;

use Illuminate\Routing\Controller;
use Illuminate\Http\Request;
use App\Models\Transaction\Acknowledgement;

class RevolvingFundApiController extends Controller
{
    public function activeAcknowledgementForRevolvingFund(Request $request)
    {
        $userBranchId = $request->user()?->branch_id;
        $branchId = $request->query('branch_id', $userBranchId);

        if ($userBranchId !== null && (int) $branchId !== (int) $userBranchId) {
            abort(403, 'Unauthorized branch access.');
        }

        $acknowledgement = Acknowledgement::query()
            ->where('branch_id', $branchId)
            ->where('status', 'OPEN')
            ->where('target_fund', 'REVOLVING')
            ->get();

        return response()->json($acknowledgement);
    }
}
