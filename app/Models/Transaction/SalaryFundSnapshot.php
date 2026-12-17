<?php

namespace App\Models\Transaction;

use App\Models\Business\Employee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalaryFundSnapshot extends Model
{
    protected $table = 'salary_fund_snapshots';

    protected $fillable = [
        'salary_fund_id',
        'type',
        'status',
        'description',
        'employee_id',
        'amount',
        'balance',
        'acknowledgedment_id',
        'pcv_id',
        'forwarded_salary_fund_id',
    ];

    public function salaryFund(): BelongsTo
    {
        return $this->belongsTo(SalaryFund::class, 'salary_fund_id');
    }

    public function acknowledgement(): BelongsTo
    {
        return $this->belongsTo(Acknowledgement::class, 'acknowledgedment_id');
    }

    public function pettyCashVoucher(): BelongsTo
    {
        return $this->belongsTo(PettyCashVoucher::class, 'pcv_id');
    }

    public function forwardedSalaryFund(): BelongsTo
    {
        return $this->belongsTo(SalaryFund::class, 'forwarded_salary_fund_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }
}
