<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['shop_id', 'category_id', 'subcategory_id', 'name', 'sku', 'barcode', 'unit', 'image', 'gallery', 'purchase_price',
    'sale_price', 'wholesale_price', 'online_price', 'stock', 'low_stock_alert', 'expiry_date', 'warranty_days', 'vat_percent',
    'has_variants', 'track_stock', 'is_online', 'is_featured', 'description', 'is_active'])]
class Product extends Model
{
    use BelongsToShop, SoftDeletes;

    protected function casts(): array
    {
        return [
            'gallery' => 'array', 'expiry_date' => 'date', 'has_variants' => 'boolean', 'track_stock' => 'boolean',
            'is_online' => 'boolean', 'is_featured' => 'boolean', 'is_active' => 'boolean',
            'purchase_price' => 'decimal:2', 'sale_price' => 'decimal:2', 'wholesale_price' => 'decimal:2', 'online_price' => 'decimal:2',
            'stock' => 'decimal:3', 'low_stock_alert' => 'decimal:3', 'vat_percent' => 'decimal:2',
        ];
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function subcategory()
    {
        return $this->belongsTo(Category::class, 'subcategory_id');
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function movements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function scopeLowStock($q)
    {
        return $q->where('track_stock', true)->where('low_stock_alert', '>', 0)->whereColumn('stock', '<=', 'low_stock_alert');
    }

    public function scopeSearch($q, ?string $term)
    {
        if ($term = trim((string) $term)) {
            $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('barcode', $term)->orWhere('sku', $term)
                ->orWhereHas('variants', fn ($v) => $v->where('barcode', $term)));
        }

        return $q;
    }

    public function imageUrl(): string
    {
        return upload_url($this->image) ?? 'data:image/svg+xml;utf8,'.rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><rect width="100" height="100" fill="#eef0f3"/><text x="50" y="62" font-size="40" text-anchor="middle" fill="#9aa3ad" font-family="sans-serif">'.e(mb_substr($this->name, 0, 1)).'</text></svg>');
    }

    public function stockValue(): float
    {
        return (float) $this->stock * (float) $this->purchase_price;
    }

    public function isLow(): bool
    {
        return $this->track_stock && $this->low_stock_alert > 0 && $this->stock <= $this->low_stock_alert;
    }

    public function storePrice(): float
    {
        return (float) ($this->online_price ?: $this->sale_price);
    }
}
