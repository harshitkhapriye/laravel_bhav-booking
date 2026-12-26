<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockSummaryLog extends Model
{
    protected $table = 'stock_summary_logs';

    public const UPDATED_AT = null;

    protected $fillable = [
        'shop_id',
        'target',
        'target_id',
        'old_value',
        'new_value',
        'remark',
        'user_id',
        'ip',
        'user_agent',
        'created_at',
    ];

    protected $casts = [
        'shop_id' => 'integer',
        'target_id' => 'integer',
        'old_value' => 'decimal:3',
        'new_value' => 'decimal:3',
        'user_id' => 'integer',
        'created_at' => 'datetime',
    ];
}
