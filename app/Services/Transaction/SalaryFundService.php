<?php

namespace App\Services\Transaction;

use App\Models\Business\Branch;
use App\Models\Transaction\Acknowledgement;
use App\Models\Transaction\SalaryFund;
use App\Models\Transaction\SalaryFundSnapshot;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SalaryFundService
{
    public function __construct(
        protected Branch $branch,
        protected SalaryFund $salaryFund,
        protected SalaryFundSnapshot $salaryFundSnapshot
    ) {
    }

    /**
     * Create a new salary fund batch and close any active previous batch.
     *
     * @param  array{
     *     branch_id: int|string,
     *     prepared_by: int|string,
     *     balance: float|int,
     *     previous_balance?: float|int,
     *     replenished_amount: float|int,
     *     current_salary_fund_id?: int|string|null,
     *     acknowledgement_id?: int|string|null,
     *     note?: ?string,
     *     items: array<int, array{
     *         forwarded_salary_fund_id?: int|string|null,
     *         amount: float|int,
     *         description: string,
     *         prepared_by?: int|string,
     *         acknowledgement_id?: int|string|null,
     *         balance: float|int
     *     }>
     * }  $data
     */
    public function createBatch(array $data): SalaryFund
    {
        return DB::transaction(function () use ($data): SalaryFund {
            $branchId = $data['branch_id'];
            $branch = $this->branch->findOrFail($branchId);

            $acknowledgement = null;
            if (! empty($data['acknowledgement_id'])) {
                $acknowledgement = Acknowledgement::query()
                    ->lockForUpdate()
                    ->findOrFail($data['acknowledgement_id']);

                if ((int) $acknowledgement->branch_id !== (int) $branchId) {
                    throw new InvalidArgumentException('Acknowledgement receipt does not belong to this branch.');
                }

                if ($acknowledgement->status !== 'OPEN') {
                    throw new InvalidArgumentException('Acknowledgement receipt is no longer OPEN.');
                }

                if ($acknowledgement->target_fund !== 'SALARY') {
                    throw new InvalidArgumentException('Acknowledgement receipt is not designated for Salary Fund.');
                }
            }

            $ceilingAmount = (float) ($branch->ceilingAmount?->name ?? 0);
            $replenishedAmount = (float) $data['replenished_amount'];
            $branchCode = $branch->branch_code ?? 'BR';
            $currentYear = now()->year;

            $yearlyCount = $this->salaryFund
                ->where('branch_id', $branchId)
                ->whereYear('created_at', $currentYear)
                ->count() + 1;

            $reference = 'SAL-' . $branchCode . '-' . now()->format('my') . '-' . str_pad((string) $yearlyCount, 2, '0', STR_PAD_LEFT);

            $salaryFund = $this->salaryFund->create([
                'reference' => $reference,
                'branch_id' => $branchId,
                'replenished_amount' => $replenishedAmount,
                'status' => 'OPEN',
                'prepared_by' => $data['prepared_by'],
                'ceiling_amount' => $ceilingAmount,
                'starting_balance' => (float) $data['balance'],
                'ending_balance' => 0,
                'open_date' => now(),
                'note' => $data['note'] ?? null,
                'acknowledgedment_id' => $data['acknowledgement_id'] ?? null,
            ]);

            $itemsToInsert = [];
            foreach ($data['items'] as $item) {
                $itemsToInsert[] = [
                    'forwarded_salary_fund_id' => $item['forwarded_salary_fund_id'] ?? null,
                    'type' => 'IN',
                    'acknowledgedment_id' => $item['acknowledgement_id'] ?? null,
                    'description' => $item['description'],
                    'amount' => (float) $item['amount'],
                    'employee_id' => $item['prepared_by'] ?? $data['prepared_by'],
                    'balance' => (float) $item['balance'],
                    'status' => 'FINAL',
                ];
            }

            if (! empty($data['current_salary_fund_id'])) {
                $this->salaryFund->findOrFail($data['current_salary_fund_id'])->update([
                    'status' => 'CLOSED',
                    'ending_balance' => (float) ($data['previous_balance'] ?? $data['balance']),
                    'close_date' => now(),
                ]);
            }

            if ($itemsToInsert !== []) {
                $salaryFund->salaryFundSnapshot()->createMany($itemsToInsert);
            }

            if ($acknowledgement !== null) {
                $acknowledgement->update(['status' => 'CLOSED']);
            }

            return $salaryFund;
        });
    }

    public static function currentBalance(int|string|null $branchId): float
    {
        if (! $branchId) {
            return 0.0;
        }

        $fundId = SalaryFund::query()
            ->where('branch_id', $branchId)
            ->where('status', 'OPEN')
            ->value('id');

        if (! $fundId) {
            return 0.0;
        }

        $detailData = SalaryFundSnapshot::query()
            ->where('salary_fund_id', $fundId)
            ->where('status', 'FINAL')
            ->get();

        $expense = $detailData->where('type', 'OUT')->sum('amount');
        $fund = $detailData->where('type', 'IN')->sum('amount');

        return (float) ($fund - $expense);
    }

    public static function expensedAmount(int|string|null $branchId): float
    {
        if (! $branchId) {
            return 0.0;
        }

        $fundId = SalaryFund::query()
            ->where('branch_id', $branchId)
            ->where('status', 'OPEN')
            ->value('id');

        if (! $fundId) {
            return 0.0;
        }

        return (float) SalaryFundSnapshot::query()
            ->where('salary_fund_id', $fundId)
            ->where('status', 'FINAL')
            ->where('type', 'OUT')
            ->sum('amount');
    }
}
