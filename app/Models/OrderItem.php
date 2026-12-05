<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'karigar_assignment_id',
        'sort_order',
        'metal_type',
        'jewellery_type',
        'product_name',
        'purity',
        'touch',
        'size',
        'qty',
        'gross_wt',
        'less_wt',
        'net_wt',
        'wastage_per',
        'wastage_percent',
        'fine_wt',
        'rate',
        'rate_unit',
        'making_charge',
        'making_type',
        'labor_charge',
        'making_total',
        'metal_value',
        'total_amount',
        'item_remarks',
        'status',
    ];

    protected $casts = [
        'order_id' => 'integer',
        'karigar_assignment_id' => 'integer',
        'sort_order' => 'integer',
        'qty' => 'integer',
        'touch' => 'decimal:2',
        'gross_wt' => 'decimal:3',
        'less_wt' => 'decimal:3',
        'net_wt' => 'decimal:3',
        'wastage_per' => 'decimal:3',
        'wastage_percent' => 'decimal:2',
        'fine_wt' => 'decimal:3',
        'rate' => 'decimal:2',
        'making_charge' => 'decimal:2',
        'labor_charge' => 'decimal:2',
        'making_total' => 'decimal:2',
        'metal_value' => 'decimal:2',
        'total_amount' => 'decimal:2',
    ];

    protected $appends = [
        'jewelry_order_id',
        'karigar_name',
        'amount',
        'item_total',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function karigarAssignment(): BelongsTo
    {
        return $this->belongsTo(OrderKarigarAssignment::class, 'karigar_assignment_id');
    }

    public function getJewelryOrderIdAttribute(): int
    {
        return (int) $this->order_id;
    }

    public function getKarigarNameAttribute(): ?string
    {
        return $this->karigarAssignment?->karigar?->name;
    }

    public function getAmountAttribute(): float
    {
        return (float) ($this->total_amount ?? 0);
    }

    public function getItemTotalAttribute(): float
    {
        return (float) ($this->total_amount ?? 0);
    }

    /**
     * Null-safe stub for views that inspect $item->inventoryStock with fallback.
     */
    public function getInventoryStockAttribute(): mixed
    {
        return null;
    }
}
