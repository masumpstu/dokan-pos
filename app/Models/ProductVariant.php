<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['product_id', 'name', 'barcode', 'purchase_price', 'sale_price', 'stock'])]
class ProductVariant extends Model
{
    protected function casts(): array
    {
        return ['purchase_price' => 'decimal:2', 'sale_price' => 'decimal:2', 'stock' => 'decimal:3'];
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
