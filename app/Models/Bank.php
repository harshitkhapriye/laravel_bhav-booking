<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Bank extends Model
{
    use HasFactory;

    protected $fillable = [
        'shop_id',
        'name',
        'account_no',
        'is_active',
    ];

    protected $casts = [
        'shop_id' => 'integer',
        'is_active' => 'boolean',
    ];
}
