<?php

namespace App\Models\Transaction;

use App\Models\Business\Branch;
use App\Models\Business\Employee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalaryFund extends Model
{
    protected $table = 'salary_fund';

    protected $fillable = [
        'reference',
        'branch_id',
        'prepared_by',
        'status',
        'replenished_amount',
        'ceiling_amount',
        'starting_balance',
        'ending_balance',
        'open_date',
        'close_date',
        'note',
        'acknowledgedment_id',
    ];

    public function salaryFundSnapshot(): HasMany
    {
        return $this->hasMany(SalaryFundSnapshot::class, 'salary_fund_id');
    }

    public function acknowledgement(): BelongsTo
    {
        return $this->belongsTo(Acknowledgement::class, 'acknowledgedment_id');
    }

    public function preparedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'prepared_by');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }
}
