<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BullionStock extends Model
{
    protected $table = 'bullion_stocks';

    protected $fillable = [
        'shop_id',
        'metal',
        'fine_weight',
        'updated_by',
    ];

    protected $casts = [
        'shop_id' => 'integer',
        'fine_weight' => 'decimal:3',
        'updated_by' => 'integer',
    ];
}
