<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Karigar extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'shop_id',
        'name',
        'phone',
        'email',
        'specialty',
        'state_id',
        'dist_id',
        'address',
        'pin_code',
        'adhar',
        'pan',
        'gst_num',
    ];

    protected $hidden = [
        'adhar',
        'pan',
    ];

    protected $casts = [
        'shop_id' => 'integer',
        'adhar' => 'encrypted',
        'pan' => 'encrypted',
    ];

    public function assignments(): HasMany
    {
        return $this->hasMany(OrderKarigarAssignment::class, 'karigar_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'karigar_id');
    }

    /**
     * Alias accessor for views reading $karigar->mobile_no.
     */
    public function getMobileNoAttribute(): ?string
    {
        return $this->phone;
    }

    /**
     * Calculate Karigar Udhar summary from assignments (issued minus received).
     * Positive = Karigar owes shop (Udhar), Negative = Shop owes Karigar (Jama).
     *
     * @return array{gold: float, gold_status: int, silver: float, silver_status: int, cash: float, cash_status: int}
     */
    public function calculateUdhar(): array
    {
        $assignments = $this->assignments()
            ->where('status', '!=', 'cancelled')
            ->get();

        $goldIssued = (float) $assignments->sum('fine_issued_gm');
        $silverIssued = (float) $assignments->sum('fine_issued_silver');
        $cashIssued = (float) $assignments->sum('cash_issued') + (float) $assignments->sum('online_issued');

        $goldReceived = (float) $assignments
            ->where('status', 'received')
            ->filter(fn ($a) => strtoupper((string) $a->metal_type) === 'GOLD')
            ->sum('received_fine_wt');

        $silverReceived = (float) $assignments
            ->where('status', 'received')
            ->filter(fn ($a) => strtoupper((string) $a->metal_type) === 'SILVER')
            ->sum('received_fine_wt');

        $labourEarned = (float) $assignments
            ->where('status', 'received')
            ->sum('labour_paid');

        $goldNet = round($goldIssued - $goldReceived, 3);
        $silverNet = round($silverIssued - $silverReceived, 3);
        $cashNet = round($cashIssued - $labourEarned, 2);

        return [
            'gold' => abs($goldNet),
            'gold_status' => $goldNet < 0 ? 1 : 0,
            'silver' => abs($silverNet),
            'silver_status' => $silverNet < 0 ? 1 : 0,
            'cash' => abs($cashNet),
            'cash_status' => $cashNet < 0 ? 1 : 0,
        ];
    }
}
