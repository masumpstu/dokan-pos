<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['shop_id', 'code', 'type', 'value', 'min_order', 'max_discount', 'max_uses', 'used', 'expires_at', 'is_active'])]
class PromoCode extends Model
{
    use BelongsToShop;

    protected function casts(): array
    {
        return ['expires_at' => 'date', 'is_active' => 'boolean', 'value' => 'decimal:2', 'min_order' => 'decimal:2', 'max_discount' => 'decimal:2'];
    }

    /** Discount for a subtotal, or null with a reason in $error. */
    public function discountFor(float $subtotal, ?string &$error = null): ?float
    {
        if (! $this->is_active || ($this->expires_at && $this->expires_at->endOfDay()->isPast()) || ($this->max_uses && $this->used >= $this->max_uses)) {
            $error = __('প্রোমো কোডটি আর চালু নেই');

            return null;
        }
        if ($subtotal < (float) $this->min_order) {
            $error = __('কমপক্ষে :a টাকার অর্ডারে প্রযোজ্য', ['a' => taka($this->min_order, 0)]);

            return null;
        }
        $d = $this->type === 'percent' ? $subtotal * (float) $this->value / 100 : (float) $this->value;
        if ($this->max_discount) {
            $d = min($d, (float) $this->max_discount);
        }

        return round(min($d, $subtotal), 2);
    }
}
