<?php

namespace App\Services\Transaction;

use App\Models\Business\Branch;
use App\Models\Transaction\PettyCashVoucher;
use App\Models\Transaction\PettyCashVoucherDetail;
use App\Models\Inventory\PurchaseOrder;
use App\Models\Accounting\AccountType;
use App\Models\Accounting\TransactionTemplate;
use Illuminate\Support\Facades\DB;
use App\Models\Transaction\RevolvingFund;
use App\Models\Transaction\SalaryFund;
use App\Models\Transaction\AdvancesForLiquidation;
use App\Models\Transaction\PcvLiquidationSnapshot;
use App\Models\Transaction\EmployeeAdvance;
use App\Models\Transaction\CashReturn;

class PettyCashVoucherService
{
    protected $branch;
    protected $pettyCashVoucher;
    protected $pettyCashVoucherDetail;
    protected $purchaseOrder;
    protected $accountType;
    protected $transactionTemplate;
    protected $revolvingFund;
    protected $salaryFund;
    protected $advancesForLiquidation;
    protected $pcvLiquidationSnapshot;
    private $activeRevolving;
    private $activeSalaryFund;
    protected $employeeAdvance;






    public function __construct(
        PettyCashVoucher $pettyCashVoucher,
        PettyCashVoucherDetail $pettyCashVoucherDetail,
        Branch $branch,
        PurchaseOrder $purchaseOrder,
        AccountType $accountType,
        TransactionTemplate $transactionTemplate,
        RevolvingFund $revolvingFund,
        SalaryFund $salaryFund,
        AdvancesForLiquidation $advancesForLiquidation,
        PcvLiquidationSnapshot $pcvLiquidationSnapshot,
        EmployeeAdvance $employeeAdvance
    ) {
        $this->pettyCashVoucher = $pettyCashVoucher;
        $this->pettyCashVoucherDetail = $pettyCashVoucherDetail;
        $this->branch = $branch;
        $this->purchaseOrder = $purchaseOrder;
        $this->accountType = $accountType;
        $this->transactionTemplate = $transactionTemplate;
        $this->revolvingFund = $revolvingFund;
        $this->salaryFund = $salaryFund;
        $this->advancesForLiquidation = $advancesForLiquidation;
        $this->pcvLiquidationSnapshot = $pcvLiquidationSnapshot;
        $this->employeeAdvance = $employeeAdvance;
    }

    public function create(array $data): PettyCashVoucher
    {

        return DB::transaction(function () use ($data) {
            $branchId = $data['branch_id'];
            $branch = $this->branch->findOrFail($branchId);
            if (!$data['requisition_id']) {
                $event_id = null;
            } else {
                $event_id = $this->purchaseOrder->findOrFail($data['requisition_id'])->event_id;
            }

            $accountType = $this->accountType->findOrFail($data['account_types_id']);
            $transactionTitle = $this->transactionTemplate->findOrFail($data['template_id'])->templateName->template_name;
            $branchCode = $branch->branch_code;
            $company_id = $branch->company_id;
            $currentYear = now()->year;
            $yearlyCount = $this->pettyCashVoucher
                ->where('branch_id', $branchId)
                ->whereYear('created_at', $currentYear)
                ->count() + 1;

            $reference = 'PCV-' . $branchCode . '-' . now()->format('my') . '-' . str_pad($yearlyCount, 2, '0', STR_PAD_LEFT);
            $pcv = $this->pettyCashVoucher->create([
                'branch_id' => $branchId,
                'company_id' => $company_id,
                'event_id' => $event_id,
                'reference' => $reference,
                'paid_to_employee_id' => $data['paid_to_employee_id'],
                'paid_to_customer_id' => $data['paid_to_customer_id'],
                'total_amount' => $data['total_amount'],
                'purpose' => $data['purpose'],
                'status' => $data['status'],
                'created_by' => $data['created_by'],
                'requisition_id' => $data['requisition_id'],
                'account_types_id' => $data['account_types_id'],
                'account_type' => $accountType->type_name,
                'template_id' => $data['template_id'],
                'transaction_title' => $transactionTitle,
                'advance_liquidation_id' => $data['afl_id'],
                'employee_advance_id' => $data['employee_advance_id'],

            ]);
            $pcvItems = [];
            foreach ($data['items'] as $item) {
                $pcvItems[] = [
                    'transaction_title_id'      => $item['transaction_title_id'],
                    'transaction_title'         => $item['transaction_title'],
                    'type'                      => $item['type'],
                    'amount'                    => $item['debit'] == 0 ? $item['credit'] : $item['debit'],
                ];
            }

            $pcv->pettyCashVoucherDetail()->createMany($pcvItems);

            // check if the fund source passed is revolving fund, salary fund, or AFL fund
            $balance = $data['fund_balance'] - $data['total_amount'];
            if ($data['fund_source'] == 'REVOLVING') {
                $this->activeRevolving = $this->revolvingFund->where('branch_id', $branchId)->where('status', 'OPEN')->first();
                if (! $this->activeRevolving) {
                    throw new \DomainException('No open revolving fund batch found for this branch.');
                }

                //save expense on revolving fund ledger
                $this->activeRevolving->revolvingFundSnapshot()->create([
                    'type' => 'OUT',
                    'pcv_id' => $pcv->id,
                    'status' => $data['status'] == 'OPEN' ? 'FINAL' : 'DRAFT',
                    'amount' => $data['total_amount'],
                    'balance' => $balance,
                    'description' => 'PETTY CASH VOUCHER',
                ]);
            } elseif ($data['fund_source'] == 'SALARY') {
                $this->activeSalaryFund = $this->salaryFund->where('branch_id', $branchId)->where('status', 'OPEN')->first();
                if (! $this->activeSalaryFund) {
                    throw new \DomainException('No open salary fund batch found for this branch.');
                }

                $this->activeSalaryFund->salaryFundSnapshot()->create([
                    'type' => 'OUT',
                    'pcv_id' => $pcv->id,
                    'employee_id' => $pcv->created_by,
                    'status' => $data['status'] == 'OPEN' ? 'FINAL' : 'DRAFT',
                    'amount' => $data['total_amount'],
                    'balance' => $balance,
                    'description' => 'PETTY CASH VOUCHER',
                ]);
            } else {
                $afl = $this->advancesForLiquidation->findOrFail($data['afl_id']);
                $afl->advanceLiquidationSnapshot()->create([
                    'branch_id' => $branchId,
                    'type' => 'OUT',
                    'pcv_id' => $pcv->id,
                    'status' => $data['status'] == 'OPEN' ? 'FINAL' : 'DRAFT',
                    'amount' => $data['total_amount'],
                    'balance' => $balance,
                    'description' => 'PETTY CASH VOUCHER',
                ]);
            }

            // check if the transaction is cash advance to record on cash advance ledger
            if ($data['isCashAdvance']) {
                // 1. Fetch to a local variable. Use find() or fail gracefully if needed.
                $employeeAdvance = $this->employeeAdvance->find($data['employee_advance_id']);

                if ($employeeAdvance) {
                    $isOpen = ($data['status'] === 'OPEN');

                    // 2. Create the snapshot
                    $employeeAdvance->employeeAdvanceSnapshot()->create([
                        'type'              => 'IN',
                        'status'            => $isOpen ? 'FINAL' : 'DRAFT',
                        'description'       => 'DISBURSEMENT',
                        'amount'            => $data['total_amount'],
                        'balance'           => $data['total_amount'],
                        'pcv_id'            => $pcv->id,
                        'revolving_fund_id' => $this->activeRevolving?->id,
                    ]);

                    // 3. Update the advance status if open
                    if ($isOpen) {
                        $employeeAdvance->update(['status' => 'OPEN', 'opened_at' => now()]);
                        //close the pcv status
                        $pcv->update(['status' => 'CLOSED']);
                    }
                }
            }
            return $pcv;
        });
    }

    public function update(array $data): PettyCashVoucher
    {
        return DB::transaction(function () use ($data) {
            $itemsToInsert = [];
            if (!$data['requisition_id']) {
                $event_id = null;
            } else {
                $event_id = $this->purchaseOrder->findOrFail($data['requisition_id'])->event_id ?? null;
            }
            $accountType = $this->accountType->findOrFail($data['account_types_id']);
            $transactionTitle = $this->transactionTemplate->findOrFail($data['template_id'])->templateName->template_name;

            foreach ($data['items'] as $item) {
                $itemsToInsert[] = [
                    'transaction_title_id'      => $item['transaction_title_id'],
                    'transaction_title'         => $item['transaction_title'],
                    'type'                      => $item['type'],
                    'amount'                    => $item['debit'] == 0 ? $item['credit'] : $item['debit'],
                ];
            }
            $pcv = $this->pettyCashVoucher->findOrFail($data['petty_cash_voucher_id']);
            $pcv->update([
                'event_id' => $event_id,
                'paid_to_employee_id' => $data['paid_to_employee_id'],
                'paid_to_customer_id' => $data['paid_to_customer_id'],
                'total_amount' => $data['total_amount'],
                'purpose' => $data['purpose'],
                'status' => $data['status'],
                'created_by' => $data['created_by'],
                'requisition_id' => $data['requisition_id'],
                'account_types_id' => $data['account_types_id'],
                'account_type' => $accountType->type_name,
                'template_id' => $data['template_id'],
                'transaction_title' => $transactionTitle,
            ]);

            // Delete existing PCV details, AFL snapshots, Revolving Fund, and Salary Fund snapshots related to this PCV before inserting updated records
            $pcv->advancesForLiquidationSnapshot()->delete();
            $pcv->revolvingFundSnapshot()->delete();
            $pcv->salaryFundSnapshot()->delete();
            $pcv->pettyCashVoucherDetail()->delete();
            $pcv->pettyCashVoucherDetail()->createMany($itemsToInsert);
            // check if the fund source passed is revolving fund, salary fund, or AFL fund
            $balance = $data['fund_balance'] - $data['total_amount'];
            if ($data['fund_source'] == 'REVOLVING') {
                $this->activeRevolving = $this->revolvingFund->where('branch_id', $data['branch_id'])->where('status', 'OPEN')->first();
                if (! $this->activeRevolving) {
                    throw new \DomainException('No open revolving fund batch found for this branch.');
                }

                //save expense on revolving fund ledger
                $this->activeRevolving->revolvingFundSnapshot()->create([
                    'type' => 'OUT',
                    'pcv_id' => $pcv->id,
                    'status' => $data['status'] == 'OPEN' ? 'FINAL' : 'DRAFT',
                    'amount' => $data['total_amount'],
                    'balance' => $balance,
                    'description' => 'PETTY CASH VOUCHER',
                ]);
            } elseif ($data['fund_source'] == 'SALARY') {
                $this->activeSalaryFund = $this->salaryFund->where('branch_id', $data['branch_id'])->where('status', 'OPEN')->first();
                if (! $this->activeSalaryFund) {
                    throw new \DomainException('No open salary fund batch found for this branch.');
                }

                $this->activeSalaryFund->salaryFundSnapshot()->create([
                    'type' => 'OUT',
                    'pcv_id' => $pcv->id,
                    'employee_id' => $pcv->created_by,
                    'status' => $data['status'] == 'OPEN' ? 'FINAL' : 'DRAFT',
                    'amount' => $data['total_amount'],
                    'balance' => $balance,
                    'description' => 'PETTY CASH VOUCHER',
                ]);
            } else {
                $afl = $this->advancesForLiquidation->findOrFail($data['afl_id']);
                $afl->advanceLiquidationSnapshot()->create([
                    'branch_id' => $data['branch_id'],
                    'type' => 'OUT',
                    'pcv_id' => $pcv->id,
                    'status' => $data['status'] == 'OPEN' ? 'FINAL' : 'DRAFT',
                    'amount' => $data['total_amount'],
                    'balance' => $balance,
                    'description' => 'PETTY CASH VOUCHER',
                ]);
            }

            if ($data['isCashAdvance']) {
                // 1. Fetch to a local variable. Use find() or fail gracefully if needed.
                $employeeAdvance = $this->employeeAdvance->find($data['employee_advance_id']);
                if ($employeeAdvance) {
                    $employeeAdvance->employeeAdvanceSnapshot()->delete();
                    $isOpen = ($data['status'] === 'OPEN');

                    // 2. Create the snapshot
                    $employeeAdvance->employeeAdvanceSnapshot()->create([
                        'type'              => 'IN',
                        'status'            => $isOpen ? 'FINAL' : 'DRAFT',
                        'description'       => 'DISBURSEMENT',
                        'amount'            => $data['total_amount'],
                        'balance'           => $data['total_amount'],
                        'pcv_id'            => $pcv->id,
                        'revolving_fund_id' => $this->activeRevolving?->id,
                    ]);

                    // 3. Update the advance status if open
                    if ($isOpen) {
                        $employeeAdvance->update(['status' => 'OPEN', 'opened_at' => now()]);
                        // close the pcv status
                        $pcv->update(['status' => 'CLOSED']);
                    }
                }
            }

            return $pcv;
        });
    }

    public function liquidate(array $data): PettyCashVoucher
    {
        return DB::transaction(function () use ($data) {
            $itemsToInsert = [];
            foreach ($data['items'] as $item) {
                $itemsToInsert[] = [
                    'pcv_id'                    => $data['pcv_id'],
                    'branch_id'                 => $data['branch_id'],
                    'purchase_date'             => $item['purchase_date'],
                    'vendor'                    => $item['vendor'],
                    'reference'                 => $item['reference'],
                    'particular'                => $item['particular'],
                    'amount'                    => (float) str_replace(",", "", $item['amount']),
                ];
            }
            // Change 'createMany' to 'insert'
            $this->pcvLiquidationSnapshot->insert($itemsToInsert);

            $pcvHeader = $this->pettyCashVoucher->findOrFail($data['pcv_id']);
            $liquidationId = $pcvHeader->advance_liquidation_id;
            $liquidatedAmt = collect($itemsToInsert)->sum('amount');
            if ($pcvHeader->total_amount == $liquidatedAmt) {
                $pcvHeader->update([
                    'status' => 'CLOSED',
                ]);
            }
            if ($liquidationId) {
                $hasPendingTransaction = AdvancesForLiquidationService::hasPendingTransaction($liquidationId);
                $aflCurrentBalance = round(AdvancesForLiquidationService::currentBalance($liquidationId), 2);
                if (!$hasPendingTransaction && $aflCurrentBalance == 0) {
                    //update liquidation status to closed
                    $this->advancesForLiquidation->findOrFail($liquidationId)->update(['status' => 'CLOSED']);
                }
            }
            return $pcvHeader;
        });
    }

    public static function liquidatedAmount(int $id)
    {
        $detailData = PcvLiquidationSnapshot::where('pcv_id', $id)->get();
        $expense = $detailData->sum('amount');
        return $expense;
    }

    //used by petty cash on employee cash advances
    public static function hasPendingCashAdvance(int $id): ?int
    {
        return PettyCashVoucher::where('employee_advance_id', $id)
            ->where('status', 'DRAFT')
            ->value('id');
    }

    public static function pcvListsCollection(int $event, int $branch)
    {
        $pcvCollection = PettyCashVoucher::where('event_id', $event)
            ->where('branch_id', $branch)->get();
        return $pcvCollection;
    }
    // Querying directly from the CashReturn model (Cleaner & Fastest)
    public static function totalPcvRetunAmount(int $event, int $branch): float
    {
        return (float) CashReturn::where('status', '!=', 'CANCELLED')
            ->whereHas('pettyCashVoucher', function ($query) use ($event, $branch) {
                $query->where('event_id', $event)
                    ->where('branch_id', $branch);
            })
            ->sum('amount_returned');
    }
}
