<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['shop_id', 'slug', 'title', 'body', 'is_active'])]
class StorePage extends Model
{
    use BelongsToShop;

    public const DEFAULTS = ['return-policy' => 'রিটার্ন পলিসি', 'privacy-policy' => 'প্রাইভেসি পলিসি', 'terms' => 'শর্তাবলী', 'about' => 'আমাদের সম্পর্কে'];
}
