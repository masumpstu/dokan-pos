<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['shop_id', 'product_id', 'variant_id', 'type', 'qty', 'unit_cost', 'balance_after', 'reference_type', 'reference_id', 'note', 'user_id'])]
class StockMovement extends Model
{
    use BelongsToShop;

    public const TYPES = [
        'opening' => 'শুরুর স্টক', 'purchase' => 'কেনা', 'sale' => 'বিক্রি', 'sale_return' => 'বিক্রি ফেরত', 'purchase_return' => 'কেনা ফেরত',
        'adjust_in' => 'স্টক যোগ', 'adjust_out' => 'স্টক বাদ', 'damage' => 'নষ্ট/হারানো', 'online_order' => 'অনলাইন অর্ডার', 'void' => 'বাতিল',
    ];

    protected function casts(): array
    {
        return ['qty' => 'decimal:3', 'unit_cost' => 'decimal:2', 'balance_after' => 'decimal:3'];
    }

    public function product()
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function reference()
    {
        return $this->morphTo();
    }
}
