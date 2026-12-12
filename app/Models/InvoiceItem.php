<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['invoice_id', 'product_id', 'variant_id', 'name', 'unit', 'qty', 'unit_price', 'unit_cost', 'discount', 'vat_percent', 'vat',
    'total', 'new_sale_price', 'serial', 'warranty_until', 'returned_qty'])]
class InvoiceItem extends Model
{
    protected function casts(): array
    {
        return ['qty' => 'decimal:3', 'unit_price' => 'decimal:2', 'unit_cost' => 'decimal:2', 'discount' => 'decimal:2',
            'vat_percent' => 'decimal:2', 'vat' => 'decimal:2', 'total' => 'decimal:2', 'returned_qty' => 'decimal:3', 'warranty_until' => 'date'];
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class)->withTrashed();
    }

    public function product()
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class);
    }
}
