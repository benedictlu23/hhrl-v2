<?php

use App\Models\Business\Branch;
use App\Models\Transaction\Acknowledgement;
use App\Models\Transaction\SalaryFund;
use App\Models\Transaction\SalaryFundSnapshot;
use App\Services\Transaction\SalaryFundService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;
use TallStackUi\Traits\Interactions;

new class extends Component
{
    use Interactions;
    use WithPagination;

    public ?int $quantity = 100;

    public array $sort = [
        'column' => 'created_at',
        'direction' => 'asc',
    ];

    public array $sortBathHistory = [
        'column' => 'open_date',
        'direction' => 'desc',
    ];

    public $salaryFundId;

    public $balance = 0;

    public $reference;

    public $ceilingAmount;

    public $maxEpenditurePercentage;

    public $replenishedAmount;

    public $expensedAmount = 0;

    public $expenditurePercentage;

    public $acknowlegementId;

    public $source;

    public $checkName;

    public $checkDate;

    public $checkNumber;

    public $checkAmount;

    public $note;

    public array $currentBatchData = [];

    public bool $replenishModal = false;

    public function mount(): void
    {
        $branchId = Auth::user()->branch_id;
        $activeSalaryFund = SalaryFund::query()
            ->where('status', 'OPEN')
            ->where('branch_id', $branchId)
            ->first();

        $myBranch = Branch::find($branchId);

        $this->salaryFundId = $activeSalaryFund->id ?? null;
        $this->reference = $activeSalaryFund->reference ?? 'NOT AVAILABLE';
        $this->replenishedAmount = $activeSalaryFund->replenished_amount ?? 0;
        $this->ceilingAmount = $activeSalaryFund?->starting_balance ?? 0;
        $this->maxEpenditurePercentage = (float) ($myBranch?->maxExpenditurePercentage?->name ?? 80);
        $this->balance = SalaryFundService::currentBalance($branchId);
        $this->expensedAmount = ($activeSalaryFund?->starting_balance ?? 0) - $this->balance;

        if ($this->ceilingAmount > 0) {
            $this->expenditurePercentage = (float) ($this->expensedAmount / $this->ceilingAmount) * 100;
        } else {
            $this->expenditurePercentage = 0.0;
        }
    }

    public function replenishmentAction(): void
    {
        if (! $this->acknowlegementId) {
            $this->toast()->warning('Warning', 'Please select an acknowledgement first.')->send();

            return;
        }

        $this->dialog()
            ->question('Generate new batch?', 'Are you sure you want to generate a new salary fund batch?')
            ->confirm('Yes', 'replenish')
            ->cancel('Cancel')
            ->send();
    }

    public function replenish(SalaryFundService $salaryFundService): void
    {
        $this->replenishModal = false;

        $branchId = Auth::user()?->branch_id;
        $empId = Auth::user()?->emp_id;

        if (! $branchId || ! $empId) {
            $this->toast()
                ->error('Error', 'Your account must be linked to a branch and employee record before replenishing.')
                ->send();

            return;
        }

        try {
            $data = [
                'branch_id' => $branchId,
                'prepared_by' => $empId,
                'previous_balance' => $this->balance,
                'balance' => $this->balance + (float) $this->checkAmount,
                'replenished_amount' => (float) $this->checkAmount,
                'current_salary_fund_id' => $this->salaryFundId,
                'acknowledgement_id' => $this->acknowlegementId,
                'note' => $this->note,
                'items' => $this->currentBatchData,
            ];

            $batch = $salaryFundService->createBatch($data);

            $this->toast()
                ->success('Success', "Salary Fund Batch {$batch->reference} generated successfully!, with replenished amount of ₱{$batch->replenished_amount}")
                ->send();

            $this->reset();
            $this->mount();
        } catch (\Throwable $e) {
            $this->toast()
                ->error('Error', 'Something went wrong while generating new batch: ' . $e->getMessage())
                ->send();
        }
    }

    public function with(): array
    {
        return [
            'headers' => [
                ['index' => 'created_at', 'label' => 'Date'],
                ['index' => 'reference', 'label' => 'reference', 'sortable' => false],
                ['index' => 'description', 'label' => 'description', 'sortable' => false],
                ['index' => 'amount', 'label' => 'amount', 'sortable' => false],
                ['index' => 'balance', 'label' => 'running balance', 'sortable' => false],
            ],

            'batchHistoryHeader' => [
                ['index' => 'status', 'label' => 'status', 'sortable' => false],
                ['index' => 'reference', 'label' => 'reference', 'sortable' => false],
                ['index' => 'prepared_by', 'label' => 'prepared by', 'sortable' => false],
                ['index' => 'replenished_amount', 'label' => 'replenished amount', 'sortable' => false],
                ['index' => 'starting_balance', 'label' => 'starting balance', 'sortable' => false],
                ['index' => 'ending_balance', 'label' => 'Ending balance', 'sortable' => false],
                ['index' => 'open_date', 'label' => 'Opened date'],
                ['index' => 'close_date', 'label' => 'closed date'],
            ],

            'rows' => SalaryFundSnapshot::query()
                ->with([
                    'acknowledgement.customer',
                    'forwardedSalaryFund',
                    'pettyCashVoucher.paidToEmployee',
                    'pettyCashVoucher.paidToCustomer',
                    'pettyCashVoucher.event',
                    'pettyCashVoucher.preparedBy',
                    'pettyCashVoucher.purchaseOrder',
                ])
                ->where('salary_fund_id', $this->salaryFundId)
                ->orderBy(...array_values($this->sort))
                ->paginate($this->quantity),

            'batchHistoryRows' => SalaryFund::query()
                ->with([
                    'preparedBy',
                    'salaryFundSnapshot.acknowledgement',
                    'salaryFundSnapshot.pettyCashVoucher',
                    'salaryFundSnapshot.forwardedSalaryFund',
                ])
                ->where('branch_id', Auth::user()->branch_id)
                ->orderBy(...array_values($this->sortBathHistory))
                ->paginate($this->quantity),
        ];
    }

    public function updatedAcknowlegementId(): void
    {
        $this->currentBatchData = [];

        if (! $this->acknowlegementId) {
            $this->source = null;
            $this->checkName = null;
            $this->checkDate = null;
            $this->checkNumber = null;
            $this->checkAmount = null;
            $this->note = null;

            return;
        }

        $data = Acknowledgement::with('customer')->find($this->acknowlegementId);

        if (! $data) {
            return;
        }

        $this->source = $data->customer?->full_name;
        $this->checkName = $data->account_name;
        $this->checkDate = $data->check_date;
        $this->checkNumber = $data->check_number;
        $this->checkAmount = $data->check_amount;
        $this->note = $data->notes;

        if ($this->salaryFundId !== null && $this->balance > 0) {
            $this->currentBatchData[] = [
                'forwarded_salary_fund_id' => $this->salaryFundId,
                'amount' => $this->balance,
                'description' => 'FORWARDED BALANCE',
                'prepared_by' => Auth::user()->emp_id,
                'acknowledgement_id' => null,
                'balance' => $this->balance,
            ];
        }

        $this->currentBatchData[] = [
            'forwarded_salary_fund_id' => null,
            'amount' => $this->checkAmount,
            'description' => 'REPLENISHMENT',
            'prepared_by' => Auth::user()->emp_id,
            'acknowledgement_id' => $this->acknowlegementId,
            'balance' => $this->balance + (float) $this->checkAmount,
        ];
    }

    public function cancelReplenish(): void
    {
        $this->replenishModal = false;
        $this->acknowlegementId = null;
        $this->source = null;
        $this->checkName = null;
        $this->checkDate = null;
        $this->checkNumber = null;
        $this->checkAmount = null;
        $this->note = null;
        $this->currentBatchData = [];
    }
};
?>

<div class="space-y-6">
    <x-ts-loading delay="longest" />
    <x-ts-tab selected="Active">
        <x-ts-tab.items tab="Active">

            <!-- SUMMARY CARD -->
            <x-ts-card class="p-6">
                <div class="flex justify-between items-start">

                    <!-- Left Side: Ref No & Balance -->
                    <div>
                        <div class="flex items-center space-x-3 mb-2">
                            <h2 class="text-xl font-bold">Batch reference#</h2>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                {{ strtoupper($reference) }}
                            </span>
                        </div>
                        <p class="text-sm">Replenished Amount : ₱{{ number_format((float) $replenishedAmount, 2) }}</p>
                        <p class="text-sm mt-4">Current Balance</p>
                        <h1 class="text-4xl font-black mt-1">
                            ₱{{ number_format((float) $balance, 2) }}
                        </h1>
                    </div>
                    <x-ts-button icon="arrow-path" wire:click="$toggle('replenishModal')" loading>Replenish &
                        Rollover</x-ts-button>
                </div>

                <!-- Visual Progress Bar indicator for Balance -->
                <div class="mt-6">
                    <div class="flex justify-between text-xs text-gray-500">
                        <span>Depletion Level</span>
                        <span>Ceiling: ₱{{ number_format((float) $ceilingAmount, 2) }}</span>
                    </div>
                    @if ($expenditurePercentage >= $maxEpenditurePercentage)
                        <x-ts-progress percent="{{ number_format((float) $expenditurePercentage, 2) }}" md floating
                            color="orange" light />
                    @else
                        <x-ts-progress percent="{{ number_format((float) $expenditurePercentage, 2) }}" md floating />
                    @endif
                    @if ($expenditurePercentage >= $maxEpenditurePercentage)
                        <p class="text-xs text-red-600 mt-2 font-medium">⚠️ Low balance! Consider replenishing soon.</p>
                    @endif
                </div>
            </x-ts-card>

            <!-- RECENT TRANSACTIONS TABLE -->
            <x-ts-card class="mt-4 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
                    <h3 class="text-lg font-semibold text-gray-800">Batch Ledger</h3>
                </div>

                <x-ts-table :$headers :$rows striped expandable>
                    @interact('column_reference', $row)
                    @if ($row->description === 'REPLENISHMENT')
                        <x-ts-button class="font-mono" flat>{{ $row->acknowledgement?->reference }}</x-ts-button>
                    @elseif ($row->description === 'FORWARDED BALANCE')
                        {{ $row->forwardedSalaryFund?->reference ?? '—' }}
                    @elseif ($row->description === 'PETTY CASH VOUCHER')
                        <x-ts-button class="font-mono" flat>{{ $row->pettyCashVoucher?->reference }}
                            <x-slot:right>
                                @if ($row->pettyCashVoucher?->status === 'OPEN')
                                    <x-ts-badge color="yellow" text="{{ $row->pettyCashVoucher->status }}" round light xs />
                                @elseif ($row->pettyCashVoucher?->status === 'CLOSED')
                                    <x-ts-badge color="green" text="{{ $row->pettyCashVoucher->status }}" round light xs />
                                @elseif ($row->pettyCashVoucher?->status === 'DRAFT')
                                    <x-ts-badge color="gray" text="{{ $row->pettyCashVoucher->status }}" round light xs />
                                @elseif ($row->pettyCashVoucher)
                                    <x-ts-badge color="red" text="{{ $row->pettyCashVoucher->status }}" round light xs />
                                @endif
                            </x-slot:right>
                        </x-ts-button>
                    @endif
                    @endinteract
                    @interact('column_created_at', $row)
                    {{ $row->created_at?->format('M. d, Y') }}
                    @endinteract
                    @interact('column_amount', $row)
                    @if ($row->type === 'IN')
                        <x-ts-badge :text="'+ ₱ ' . number_format((float) $row->amount, 2)" color="green" outline />
                    @else
                        <x-ts-badge :text="'- ₱' . number_format((float) $row->amount, 2)" color="red" outline />
                    @endif
                    @endinteract
                    @interact('column_balance', $row)
                    @if ($row->pettyCashVoucher?->status === 'DRAFT' || $row->pettyCashVoucher?->status === 'CANCELLED')
                        ₱ --.--
                    @else
                        ₱ {{ number_format((float) $row->balance, 2) }}
                    @endif
                    @endinteract
                    @interact('sub_table', $row)
                    @if ($row->description === 'REPLENISHMENT' && $row->acknowledgement)
                        @php
                            $headers = [
                                ['index' => 'reference', 'label' => 'acknowledgement ref.'],
                                ['index' => 'source', 'label' => 'Source'],
                                ['index' => 'check_name', 'label' => 'Check name'],
                                ['index' => 'check_date', 'label' => 'Check date'],
                                ['index' => 'check_number', 'label' => 'Check number'],
                                ['index' => 'check_amount', 'label' => 'Check amount'],
                            ];
                            $subRows = [
                                [
                                    'reference' => $row->acknowledgement->reference,
                                    'source' => $row->acknowledgement->customer?->full_name,
                                    'check_name' => $row->acknowledgement->account_name,
                                    'check_date' => \Carbon\Carbon::parse($row->acknowledgement->check_date)->format('M d, Y'),
                                    'check_number' => $row->acknowledgement->check_number,
                                    'check_amount' => '₱ ' . number_format((float) $row->acknowledgement->check_amount, 2),
                                ],
                            ];
                        @endphp
                        <x-ts-table :headers="$headers" :rows="$subRows" />
                    @elseif ($row->description === 'PETTY CASH VOUCHER' && $row->pettyCashVoucher)
                        @php
                            $headers = [
                                ['index' => 'payee', 'label' => 'Payee'],
                                ['index' => 'event', 'label' => 'event'],
                                ['index' => 'preparedBy', 'label' => 'prepared by'],
                                ['index' => 'purchase_order', 'label' => 'purchase order'],
                                ['index' => 'transaction', 'label' => 'transaction'],
                            ];
                            $subRows = [
                                [
                                    'payee' => $row->pettyCashVoucher->paid_to_employee_id
                                        ? $row->pettyCashVoucher->paidToEmployee?->full_name
                                        : $row->pettyCashVoucher->paidToCustomer?->full_name,
                                    'event' => $row->pettyCashVoucher->event?->event_name,
                                    'preparedBy' => $row->pettyCashVoucher->preparedBy?->full_name,
                                    'purchase_order' => $row->pettyCashVoucher->purchaseOrder?->requisition_number,
                                    'transaction' => $row->pettyCashVoucher->transaction_title,
                                ],
                            ];
                        @endphp
                        <x-ts-table :headers="$headers" :rows="$subRows" />
                    @endif
                    @endinteract
                </x-ts-table>
            </x-ts-card>

            <x-ts-modal id="salary-fund-replenish-modal" wire="replenishModal" z-index="z-10" center>
                <x-ts-card>
                    <x-ts-select.styled
                        :request="route('api.get.active.acknowledgement-for-salary-fund', ['branch_id' => auth()->user()->branch_id])"
                        select="label:reference|value:id|description:additional_details"
                        label="Acknowledgement"
                        wire:model.live="acknowlegementId"
                        :placeholders="[
                            'default' => 'Select',
                            'empty' => 'No acknowledgement found',
                        ]"
                        required
                        id="salaryAcknowledgementSelect"
                    />
                    <div class="grid grid-cols-2 gap-3 mt-4">
                        <x-ts-input label="Source" readonly wire:model="source" />
                        <x-ts-input label="Check name" readonly wire:model="checkName" />
                        <x-ts-input label="Check date" readonly wire:model="checkDate" />
                        <x-ts-input label="Check number" readonly wire:model="checkNumber" />
                        <x-ts-input label="Check amount" readonly wire:model="checkAmount" />
                        <x-ts-textarea label="Note" readonly wire:model="note" />
                    </div>
                </x-ts-card>
                <x-slot:footer>
                    <x-ts-button flat wire:click="cancelReplenish">Cancel</x-ts-button>
                    <x-ts-button wire:click="replenishmentAction">Confirm</x-ts-button>
                </x-slot:footer>
            </x-ts-modal>
        </x-ts-tab.items>

        <x-ts-tab.items tab="Batch History">
            <x-ts-table :headers="$batchHistoryHeader" :rows="$batchHistoryRows" striped :sort="$sortBathHistory" expandable>
                @interact('column_status', $row)
                @if ($row->status === 'OPEN')
                    <x-ts-badge color="yellow">OPEN</x-ts-badge>
                @elseif ($row->status === 'CLOSED')
                    <x-ts-badge color="green">CLOSED</x-ts-badge>
                @elseif ($row->status === 'DRAFT')
                    <x-ts-badge color="gray">DRAFT</x-ts-badge>
                @else
                    <x-ts-badge color="red">{{ $row->status }}</x-ts-badge>
                @endif
                @endinteract
                @interact('column_reference', $row)
                {{ $row->reference }}
                @endinteract
                @interact('column_prepared_by', $row)
                {{ $row->preparedBy?->full_name ?? '—' }}
                @endinteract
                @interact('column_replenished_amount', $row)
                ₱ {{ number_format((float) $row->replenished_amount, 2) }}
                @endinteract
                @interact('column_starting_balance', $row)
                ₱ {{ number_format((float) $row->starting_balance, 2) }}
                @endinteract
                @interact('column_ending_balance', $row)
                @if ((float) $row->ending_balance === 0.0)
                    N/A
                @else
                    ₱ {{ number_format((float) $row->ending_balance, 2) }}
                @endif
                @endinteract
                @interact('column_open_date', $row)
                {{ $row->open_date ? \Carbon\Carbon::parse($row->open_date)->format('M d, Y') : '—' }}
                @endinteract
                @interact('column_close_date', $row)
                {{ $row->close_date ? \Carbon\Carbon::parse($row->close_date)->format('M d, Y') : '—' }}
                @endinteract
                @interact('sub_table', $row)
                @php
                    $insertRow = [];
                    foreach ($row->salaryFundSnapshot as $value) {
                        $insertRow[] = [
                            'created_at' => $value->created_at?->format('M d, Y'),
                            'reference' => $value->reference,
                            'description' => $value->description,
                            'type' => $value->type,
                            'amount' => $value->amount,
                            'balance' => $value->balance,
                            'acknowledgement' => $value->acknowledgement?->reference,
                            'pettyCashVoucher' => $value->pettyCashVoucher?->reference,
                            'forwardedSalaryFund' => $value->forwardedSalaryFund?->reference,
                        ];
                    }
                @endphp
                <x-ts-table :headers="[
                    ['index' => 'created_at', 'label' => 'Date'],
                    ['index' => 'reference', 'label' => 'reference'],
                    ['index' => 'description', 'label' => 'description'],
                    ['index' => 'amount', 'label' => 'amount'],
                    ['index' => 'balance', 'label' => 'running balance'],
                ]" :rows="$insertRow">
                    @interact('column_reference', $row)
                        @if ($row['description'] === 'REPLENISHMENT')
                            {{ $row['acknowledgement'] }}
                        @elseif ($row['description'] === 'FORWARDED BALANCE')
                            {{ $row['forwardedSalaryFund'] }}
                        @elseif ($row['description'] === 'PETTY CASH VOUCHER')
                            {{ $row['pettyCashVoucher'] }}
                        @endif
                    @endinteract
                    @interact('column_amount', $row)
                        @if ($row['type'] === 'IN')
                            <x-ts-badge :text="'+ ₱ ' . number_format((float) $row['amount'], 2)" color="green" outline />
                        @else
                            <x-ts-badge :text="'- ₱' . number_format((float) $row['amount'], 2)" color="red" outline />
                        @endif
                    @endinteract
                </x-ts-table>
                @endinteract
            </x-ts-table>
        </x-ts-tab.items>
    </x-ts-tab>

    <x-ts-back-to-top lg />
</div>
