<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['shop_id', 'phone', 'message', 'type', 'segments', 'status', 'response'])]
class SmsLog extends Model
{
    use BelongsToShop;
}
