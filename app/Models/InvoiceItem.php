<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
    protected $fillable = [
        'invoice_id',

        'service_group_id',
        'item',
        'description',
        'quantity',

        'price',        // per piece
        'price_per_kg',
        'weight_g',

        'pvn',
        'item_sum',
    ];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function group()
    {
        return $this->belongsTo(ServiceGroup::class, 'service_group_id');
    }
}
