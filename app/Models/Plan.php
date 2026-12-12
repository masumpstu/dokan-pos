<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'price', 'duration_days', 'max_products', 'max_users', 'free_sms', 'online_shop', 'features', 'is_active', 'sort'])]
class Plan extends Model
{
    protected function casts(): array
    {
        return ['features' => 'array', 'online_shop' => 'boolean', 'is_active' => 'boolean', 'price' => 'decimal:2'];
    }
}
