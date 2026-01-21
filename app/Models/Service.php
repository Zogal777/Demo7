<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Service extends Model
{
    protected $fillable = [
        'service_group_id',
        'item_name',
        'description',
        'price',
        'price_per_kg',
        'weight_g',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'price_per_kg' => 'decimal:2',
        'weight_g' => 'integer',
    ];

    public function group(): BelongsTo
    {
        return $this->belongsTo(ServiceGroup::class, 'service_group_id');
    }
}
