<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JewelleryProduct extends Model
{
    use HasFactory;

    protected $fillable = [
        'jewellery_type_id',
        'item_name',
        'tounch',
        'karet',
        'wastage',
        'labour_value',
    ];

    protected $casts = [
        'tounch' => 'decimal:2',
        'wastage' => 'decimal:3',
        'labour_value' => 'decimal:2',
    ];

    public function jewelleryType(): BelongsTo
    {
        return $this->belongsTo(JewelleryType::class, 'jewellery_type_id');
    }
}
