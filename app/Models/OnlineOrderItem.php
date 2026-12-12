<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('online_order_items', timestamps: false)]
#[Fillable(['online_order_id', 'product_id', 'variant_id', 'name', 'qty', 'price', 'total'])]
class OnlineOrderItem extends Model
{
    public function product()
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }
}
