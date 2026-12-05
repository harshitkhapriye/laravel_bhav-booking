<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderKarigarAssignment extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'request_token',
        'karigar_id',
        'order_item_id',
        'metal_type',
        'approx_weight',
        'less_weight',
        'net_weight',
        'metal_touch',
        'wastage_per',
        'wastage_gm',
        'approx_fine',
        'fine_issued_gm',
        'fine_issued_silver',
        'cash_issued',
        'online_issued',
        'bank_id',
        'delivery_date',
        'received_gross_wt',
        'received_less_wt',
        'received_net_wt',
        'received_fine_wt',
        'labour_paid',
        'received_at',
        'status',
        'remark',
    ];

    protected $casts = [
        'order_item_id' => 'array',
        'approx_weight' => 'decimal:3',
        'less_weight' => 'decimal:3',
        'net_weight' => 'decimal:3',
        'wastage_per' => 'decimal:2',
        'wastage_gm' => 'decimal:3',
        'approx_fine' => 'decimal:3',
        'fine_issued_gm' => 'decimal:3',
        'fine_issued_silver' => 'decimal:3',
        'cash_issued' => 'decimal:2',
        'online_issued' => 'decimal:2',
        'delivery_date' => 'date:Y-m-d',
        'received_gross_wt' => 'decimal:3',
        'received_less_wt' => 'decimal:3',
        'received_net_wt' => 'decimal:3',
        'received_fine_wt' => 'decimal:3',
        'labour_paid' => 'decimal:2',
        'received_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function karigar(): BelongsTo
    {
        return $this->belongsTo(Karigar::class, 'karigar_id');
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class, 'bank_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'karigar_assignment_id');
    }
}
