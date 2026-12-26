<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShopCash extends Model
{
    protected $table = 'shop_cash';

    protected $fillable = [
        'shop_id',
        'amount',
        'updated_by',
    ];

    protected $casts = [
        'shop_id' => 'integer',
        'amount' => 'decimal:2',
        'updated_by' => 'integer',
    ];
}
