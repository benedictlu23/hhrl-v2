<?php

namespace App\Services\Transaction;

use App\Models\Business\Branch;
use Illuminate\Support\Facades\DB;
use App\Models\Transaction\Acknowledgement;

class AcknowledgementReceiptService
{
    protected $acknowledgement;
    protected $branch;

    public function __construct(Acknowledgement $acknowledgement, Branch $branch)
    {
        $this->acknowledgement = $acknowledgement;
        $this->branch = $branch;
    }

    public function create(array $data): Acknowledgement
    {

        return DB::transaction(function () use ($data) {
            $branchId = $data['branch_id'];
            $branch = $this->branch->findOrFail($branchId);
            $branchCode = $branch->branch_code;
            $currentYear = now()->year;
            $yearlyCount = $this->acknowledgement
                ->where('branch_id', $branchId)
                ->whereYear('created_at', $currentYear)
                ->count() + 1;

            $reference = 'AR-' . $branchCode . '-' . now()->format('my') . '-' . str_pad($yearlyCount, 2, '0', STR_PAD_LEFT);
            $ar = $this->acknowledgement->create([
                'reference' => $reference,
                'company_id' => $data['company_id'],
                'branch_id' => $branchId,
                'customer_id' => $data['customer_id'],
                'bank_id' => $data['bank_id'],
                'account_name' => $data['account_name'],
                'check_number' => $data['check_number'],
                'check_amount' => $data['check_amount'],
                'check_date' => $data['check_date'],
                'amount_in_words' => $data['amount_in_words'],
                'check_status' => $data['check_status'],
                'created_by' => $data['created_by'],
                'event_id' => $data['event_id'],
                'status' => $data['status'],
                'notes' => $data['note'],
                'target_fund' => $data['target_fund']
            ]);
            return $ar;
        });
    }

    public function update(array $data): Acknowledgement
    {
        return DB::transaction(function () use ($data) {
            $ar = $this->acknowledgement->findOrFail($data['id']);
            $ar->update([
                'customer_id' => $data['customer_id'],
                'bank_id' => $data['bank_id'],
                'account_name' => $data['account_name'],
                'check_number' => $data['check_number'],
                'check_amount' => $data['check_amount'],
                'check_date' => $data['check_date'],
                'amount_in_words' => $data['amount_in_words'],
                'check_status' => $data['check_status'],
                'updated_by' => $data['updated_by'] ?? $ar->updated_by,
                'event_id' => $data['event_id'],
                'status' => $data['status'],
                'notes' => $data['note'],
                'target_fund' => $data['target_fund']
            ]);
            return $ar;
        });
    }


    public static function eventCheckData(int $event, int $branch)
    {
        $data = Acknowledgement::where('event_id', $event)->where('branch_id', $branch)->first();

        return $data;
    }

    public static function convertNumberToWords(float|int $number): string
    {
        $pesos = (int) floor($number);
        $centavos = (int) round(($number - $pesos) * 100);

        $pesosInWords = self::numberToWords($pesos);
        $result = ucfirst($pesosInWords) . ' PESO' . ($pesos !== 1 ? 'S' : '');

        if ($centavos > 0) {
            $centavosInWords = self::numberToWords($centavos);
            $result .= ' AND ' . $centavosInWords . ' CENTAVO' . ($centavos !== 1 ? 'S' : '');
        }

        return $result . ' ONLY';
    }

    private static function numberToWords(int $number): string
    {
        $ones = ['', 'ONE', 'TWO', 'THREE', 'FOUR', 'FIVE', 'SIX', 'SEVEN', 'EIGHT', 'NINE'];
        $tens = ['', '', 'TWENTY', 'THIRTY', 'FORTY', 'FIFTY', 'SIXTY', 'SEVENTY', 'EIGHTY', 'NINETY'];
        $teens = ['TEN', 'ELEVEN', 'TWELVE', 'THIRTEEN', 'FOURTEEN', 'FIFTEEN', 'SIXTEEN', 'SEVENTEEN', 'EIGHTEEN', 'NINETEEN'];

        if ($number === 0) {
            return 'ZERO';
        }

        $words = '';

        if ($number >= 1000000000) {
            $words .= self::numberToWords((int) floor($number / 1000000000)) . ' BILLION ';
            $number %= 1000000000;
        }

        if ($number >= 1000000) {
            $words .= self::numberToWords((int) floor($number / 1000000)) . ' MILLION ';
            $number %= 1000000;
        }

        if ($number >= 1000) {
            $words .= self::numberToWords((int) floor($number / 1000)) . ' THOUSAND ';
            $number %= 1000;
        }

        if ($number >= 100) {
            $words .= $ones[(int) floor($number / 100)] . ' HUNDRED ';
            $number %= 100;
        }

        if ($number >= 20) {
            $words .= $tens[(int) floor($number / 10)] . ' ';
            $number %= 10;
        } elseif ($number >= 10) {
            $words .= $teens[$number - 10] . ' ';
            $number = 0;
        }

        if ($number > 0) {
            $words .= $ones[$number] . ' ';
        }

        return trim($words);
    }
}
