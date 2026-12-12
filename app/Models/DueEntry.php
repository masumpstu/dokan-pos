<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['shop_id', 'contact_id', 'type', 'amount', 'balance_after', 'reference_type', 'reference_id', 'payment_method', 'note', 'entry_date', 'user_id'])]
class DueEntry extends Model
{
    use BelongsToShop;

    public const TYPES = [
        'opening' => 'শুরুর বাকি', 'sale_due' => 'বিক্রিতে বাকি', 'purchase_due' => 'কেনায় বাকি', 'received' => 'পেয়েছি',
        'gave' => 'দিয়েছি', 'new_due' => 'নতুন বাকি', 'return' => 'ফেরত', 'adjust' => 'সমন্বয়', 'void' => 'বাতিল',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'balance_after' => 'decimal:2', 'entry_date' => 'datetime'];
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
        return $this->morphTo();
    }
}
