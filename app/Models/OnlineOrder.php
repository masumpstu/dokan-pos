<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['shop_id', 'number', 'customer_name', 'phone', 'email', 'address', 'area', 'note', 'subtotal', 'delivery_charge', 'discount', 'promo_code',
    'total', 'payment_method', 'payment_status', 'payment_ref', 'status', 'courier', 'tracking_code', 'courier_response', 'invoice_id', 'contact_id', 'ip'])]
class OnlineOrder extends Model
{
    use BelongsToShop;

    public const STATUS = ['pending' => 'নতুন', 'confirmed' => 'কনফার্ম', 'processing' => 'প্রস্তুত হচ্ছে', 'shipped' => 'কুরিয়ারে পাঠানো',
        'delivered' => 'ডেলিভারি সম্পন্ন', 'cancelled' => 'বাতিল', 'returned' => 'ফেরত'];

    public const ACTIVE = ['pending', 'confirmed', 'processing', 'shipped'];

    protected function casts(): array
    {
        return ['subtotal' => 'decimal:2', 'delivery_charge' => 'decimal:2', 'discount' => 'decimal:2', 'total' => 'decimal:2'];
    }

    public function items()
    {
        return $this->hasMany(OnlineOrderItem::class);
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class)->withTrashed();
    }

    public function statusBadge(): string
    {
        return match ($this->status) {
            'delivered' => 'badge-green', 'cancelled', 'returned' => 'badge-red', 'pending' => 'badge-amber', default => 'badge-blue',
        };
    }
}
