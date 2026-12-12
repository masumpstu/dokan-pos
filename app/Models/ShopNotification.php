<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['shop_id', 'type', 'title', 'body', 'url', 'dedupe_key', 'read_at'])]
class ShopNotification extends Model
{
    use BelongsToShop;

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    /** Creates a notification once per dedupe key. */
    public static function notify(int $shopId, string $type, string $title, ?string $body = null, ?string $url = null, ?string $key = null): void
    {
        $attrs = ['shop_id' => $shopId, 'type' => $type, 'title' => $title, 'body' => $body, 'url' => $url];
        $key ? static::withoutGlobalScopes()->firstOrCreate(['shop_id' => $shopId, 'dedupe_key' => $key], $attrs) : static::create($attrs);
    }
}
