<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUS_PENDING = 0;
    public const STATUS_IN_PROCESS = 1;
    public const STATUS_READY = 2;
    public const STATUS_DELIVERED = 3;

    protected $fillable = [
        'shop_id',
        'order_unique',
        'request_token',
        'customer_id',
        'custo_type',
        'custo_name',
        'custo_phone',
        'order_date',
        'delivery_date',
        'is_urgent',
        'rate_type',
        'making_weight_basis',
        'fine_formula',
        'amount_round',
        'metal_rate',
        'making_rate',
        'total_making',
        'misc_charges',
        'ghat_allowance',
        'total_payable',
        'cash_adv',
        'online_adv',
        'bank_id',
        'metal_adv_type',
        'metal_adv_category',
        'metal_adv_wt',
        'metal_adv_amount',
        'gold_adv_category',
        'gold_adv_jewellery_type',
        'gold_adv_gross',
        'gold_adv_net',
        'gold_adv_tunch',
        'gold_adv_wt',
        'gold_adv_rate',
        'gold_adv_amount',
        'silver_adv_category',
        'silver_adv_jewellery_type',
        'silver_adv_gross',
        'silver_adv_net',
        'silver_adv_tunch',
        'silver_adv_wt',
        'silver_adv_rate',
        'silver_adv_amount',
        'balance_due',
        'status',
        'karigar_id',
        'remarks',
        'design_image',
        'created_by',
    ];

    protected $casts = [
        'shop_id' => 'integer',
        'is_urgent' => 'boolean',
        'amount_round' => 'integer',
        'metal_rate' => 'decimal:2',
        'making_rate' => 'decimal:2',
        'total_making' => 'decimal:2',
        'misc_charges' => 'decimal:2',
        'ghat_allowance' => 'decimal:2',
        'total_payable' => 'decimal:2',
        'cash_adv' => 'decimal:2',
        'online_adv' => 'decimal:2',
        'metal_adv_wt' => 'decimal:3',
        'metal_adv_amount' => 'decimal:2',
        'gold_adv_gross' => 'decimal:3',
        'gold_adv_net' => 'decimal:3',
        'gold_adv_tunch' => 'decimal:2',
        'gold_adv_wt' => 'decimal:3',
        'gold_adv_rate' => 'decimal:2',
        'gold_adv_amount' => 'decimal:2',
        'silver_adv_gross' => 'decimal:3',
        'silver_adv_net' => 'decimal:3',
        'silver_adv_tunch' => 'decimal:2',
        'silver_adv_wt' => 'decimal:3',
        'silver_adv_rate' => 'decimal:2',
        'silver_adv_amount' => 'decimal:2',
        'balance_due' => 'decimal:2',
        'status' => 'integer',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    /**
     * Alias relationship used by order views ($order->party).
     */
    public function party(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class, 'bank_id');
    }

    public function karigar(): BelongsTo
    {
        return $this->belongsTo(Karigar::class, 'karigar_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id')
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(OrderPayment::class, 'order_id')
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc');
    }

    public function karigarIssues(): HasMany
    {
        return $this->hasMany(OrderKarigarAssignment::class, 'order_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(OrderKarigarAssignment::class, 'order_id');
    }

    public function latestIssue(): HasOne
    {
        return $this->hasOne(OrderKarigarAssignment::class, 'order_id')->latestOfMany();
    }

    public function bills(): HasMany
    {
        return $this->hasMany(OrderBill::class, 'order_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(OrderLog::class, 'order_id')
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Format order_date as Y-m-d string so <input type="date"> values render cleanly in edit views.
     */
    public function getOrderDateAttribute($value): ?string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        return $value ? substr((string) $value, 0, 10) : null;
    }

    public function setOrderDateAttribute($value): void
    {
        $this->attributes['order_date'] = $value instanceof \DateTimeInterface
            ? $value->format('Y-m-d')
            : ($value ? substr((string) $value, 0, 10) : null);
    }

    /**
     * Format delivery_date as Y-m-d string so <input type="date"> values render cleanly in edit views.
     */
    public function getDeliveryDateAttribute($value): ?string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        return $value ? substr((string) $value, 0, 10) : null;
    }

    public function setDeliveryDateAttribute($value): void
    {
        $this->attributes['delivery_date'] = $value instanceof \DateTimeInterface
            ? $value->format('Y-m-d')
            : ($value ? substr((string) $value, 0, 10) : null);
    }

    /**
     * View compatibility accessor: $order->custo_id -> customer_id.
     */
    public function getCustoIdAttribute(): ?int
    {
        return $this->customer_id;
    }

    /**
     * Virtual stage accessor derived from integer status.
     */
    public function getStageAttribute(): string
    {
        return match ((int) $this->status) {
            self::STATUS_IN_PROCESS => 'karigar',
            self::STATUS_READY => 'billing',
            self::STATUS_DELIVERED => 'delivered',
            default => 'order',
        };
    }

    /**
     * Gold advance weight read by views ($order->getGoldAdvWeight()).
     */
    public function getGoldAdvWeight(): float
    {
        $goldWt = (float) ($this->gold_adv_wt ?? 0);
        if ($goldWt > 0) {
            return $goldWt;
        }

        if ($this->metal_adv_type === 'gold') {
            return (float) ($this->metal_adv_wt ?? 0);
        }

        return 0.0;
    }

    /**
     * Silver advance weight read by views ($order->getSilverAdvWeight()).
     */
    public function getSilverAdvWeight(): float
    {
        $silverWt = (float) ($this->silver_adv_wt ?? 0);
        if ($silverWt > 0) {
            return $silverWt;
        }

        if ($this->metal_adv_type === 'silver') {
            return (float) ($this->metal_adv_wt ?? 0);
        }

        return 0.0;
    }

    /**
     * Fallback accessors for single-metal edit mode in receive/create.blade.php.
     */
    public function getMetalAdvGrossAttribute(): float
    {
        return $this->metal_adv_type === 'silver'
            ? (float) ($this->silver_adv_gross ?? 0)
            : (float) ($this->gold_adv_gross ?? 0);
    }

    public function getMetalAdvNetAttribute(): float
    {
        return $this->metal_adv_type === 'silver'
            ? (float) ($this->silver_adv_net ?? 0)
            : (float) ($this->gold_adv_net ?? 0);
    }

    public function getMetalAdvTunchAttribute(): float
    {
        return $this->metal_adv_type === 'silver'
            ? (float) ($this->silver_adv_tunch ?? 0)
            : (float) ($this->gold_adv_tunch ?? 0);
    }

    public function getMetalAdvRateAttribute(): float
    {
        return $this->metal_adv_type === 'silver'
            ? (float) ($this->silver_adv_rate ?? 0)
            : (float) ($this->gold_adv_rate ?? 0);
    }

    public function getMetalAdvJewelleryTypeAttribute(): ?string
    {
        return $this->metal_adv_type === 'silver'
            ? $this->silver_adv_jewellery_type
            : $this->gold_adv_jewellery_type;
    }

    /**
     * Generate the next unique order number formatted like "ORD-000001".
     * Supports optional row locking inside database transactions.
     */
    public static function nextOrderNo(bool $lock = false): string
    {
        $prefix = (string) config('order.order_no_prefix', 'ORD-');
        $query = static::withTrashed()->orderBy('id', 'desc');

        if ($lock) {
            $query->lockForUpdate();
        }

        $lastOrder = $query->first();
        $pattern = '/' . preg_quote($prefix, '/') . '(\d+)/i';

        if ($lastOrder && preg_match($pattern, $lastOrder->order_unique, $matches)) {
            $nextNumber = intval($matches[1]) + 1;
        } else {
            $nextNumber = static::withTrashed()->count() + 1;
        }

        do {
            $orderNo = sprintf('%s%06d', $prefix, $nextNumber);
            $exists = static::withTrashed()->where('order_unique', $orderNo)->exists();
            if ($exists) {
                $nextNumber++;
            }
        } while ($exists);

        return $orderNo;
    }
}
