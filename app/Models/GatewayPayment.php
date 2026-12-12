<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['shop_id', 'payable_type', 'payable_id', 'scope', 'gateway', 'reference', 'gateway_id', 'amount', 'status', 'checkout_url', 'raw', 'paid_at'])]
class GatewayPayment extends Model
{
    protected function casts(): array
    {
        return ['raw' => 'array', 'paid_at' => 'datetime', 'amount' => 'decimal:2'];
    }

    public function payable()
    {
        return $this->morphTo();
    }

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }
}
