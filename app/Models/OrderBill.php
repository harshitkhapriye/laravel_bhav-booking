<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderBill extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'bill_no',
        'request_token',
        'bill_date',
        'items_total',
        'misc_charges',
        'discount',
        'total_amount',
        'advance_adjusted',
        'paid_now',
        'payment_mode',
        'bank_id',
        'balance',
        'remark',
    ];

    protected $casts = [
        'bill_date' => 'date:Y-m-d',
        'items_total' => 'decimal:2',
        'misc_charges' => 'decimal:2',
        'discount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'advance_adjusted' => 'decimal:2',
        'paid_now' => 'decimal:2',
        'balance' => 'decimal:2',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class, 'bank_id');
    }

    /**
     * Generate the next unique bill number formatted like "BILL-000001".
     * Supports optional row locking inside database transactions.
     */
    public static function nextBillNo(bool $lock = false): string
    {
        $prefix = (string) config('order.bill_no_prefix', 'BILL-');
        $query = static::orderBy('id', 'desc');

        if ($lock) {
            $query->lockForUpdate();
        }

        $lastBill = $query->first();
        $pattern = '/' . preg_quote($prefix, '/') . '(\d+)/i';

        if ($lastBill && preg_match($pattern, $lastBill->bill_no, $matches)) {
            $nextNumber = intval($matches[1]) + 1;
        } else {
            $nextNumber = static::count() + 1;
        }

        do {
            $billNo = sprintf('%s%06d', $prefix, $nextNumber);
            $exists = static::where('bill_no', $billNo)->exists();
            if ($exists) {
                $nextNumber++;
            }
        } while ($exists);

        return $billNo;
    }
}
