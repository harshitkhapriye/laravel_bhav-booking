<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JewelleryType extends Model
{
    use HasFactory;

    protected $fillable = [
        'metal',
        'name',
    ];

    public function products(): HasMany
    {
        return $this->hasMany(JewelleryProduct::class, 'jewellery_type_id');
    }
}
