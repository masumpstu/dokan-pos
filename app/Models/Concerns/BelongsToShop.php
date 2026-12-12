<?php

namespace App\Models\Concerns;

use App\Models\Shop;
use App\Support\Tenant;
use Illuminate\Database\Eloquent\Builder;

/** Scopes a model to the current shop and fills shop_id on create. */
trait BelongsToShop
{
    public static function bootBelongsToShop(): void
    {
        static::addGlobalScope('shop', function (Builder $q) {
            if ($id = Tenant::id()) {
                $q->where($q->getModel()->getTable().'.shop_id', $id);
            }
        });
        static::creating(function ($m) {
            if (empty($m->shop_id) && Tenant::id()) {
                $m->shop_id = Tenant::id();
            }
        });
    }

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }
}
