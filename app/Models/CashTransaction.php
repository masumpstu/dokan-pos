<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['shop_id', 'direction', 'amount', 'source', 'payment_method', 'reference_type', 'reference_id', 'contact_id', 'note', 'txn_date', 'user_id'])]
class CashTransaction extends Model
{
    use BelongsToShop;

    public const SOURCES = [
        'sale' => 'বিক্রি', 'purchase' => 'কেনা', 'expense' => 'খরচ', 'income' => 'অন্যান্য আয়', 'due_received' => 'বাকি আদায়',
        'due_paid' => 'বাকি পরিশোধ', 'salary' => 'বেতন', 'sale_return' => 'বিক্রি ফেরত', 'purchase_return' => 'কেনা ফেরত',
        'manual' => 'ম্যানুয়াল', 'online_order' => 'অনলাইন অর্ডার', 'opening' => 'শুরুর ক্যাশ',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'txn_date' => 'datetime'];
    }

    public function contact()
    {
        return $this->belongsTo(Contact::class)->withTrashed();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function reference()
    {
        return $this->morphTo()->withTrashed();
    }

    public function signed(): float
    {
        return $this->direction === 'in' ? (float) $this->amount : -(float) $this->amount;
    }
}
