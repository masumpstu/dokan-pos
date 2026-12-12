<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\URL;

#[Fillable(['shop_id', 'type', 'number', 'contact_id', 'customer_name', 'customer_phone', 'invoice_date', 'subtotal', 'item_discount',
    'discount_type', 'discount_value', 'discount', 'vat_percent', 'vat', 'shipping', 'total', 'paid', 'due', 'cost_total', 'payment_method',
    'payment_ref', 'price_tier', 'status', 'source', 'return_of_id', 'note', 'client_uuid', 'user_id'])]
class Invoice extends Model
{
    use BelongsToShop, SoftDeletes;

    public const TYPES = ['sale' => 'বিক্রি', 'purchase' => 'কেনা', 'quick_sale' => 'দ্রুত বিক্রি', 'sale_return' => 'বিক্রি ফেরত', 'purchase_return' => 'কেনা ফেরত'];

    protected function casts(): array
    {
        $m = 'decimal:2';

        return ['invoice_date' => 'datetime', 'subtotal' => $m, 'item_discount' => $m, 'discount_value' => $m, 'discount' => $m,
            'vat_percent' => $m, 'vat' => $m, 'shipping' => $m, 'total' => $m, 'paid' => $m, 'due' => $m, 'cost_total' => $m];
    }

    public function items()
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function contact()
    {
        return $this->belongsTo(Contact::class)->withTrashed();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function returnOf()
    {
        return $this->belongsTo(Invoice::class, 'return_of_id');
    }

    public function returns()
    {
        return $this->hasMany(Invoice::class, 'return_of_id');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function isSale(): bool
    {
        return in_array($this->type, ['sale', 'quick_sale']);
    }

    public function partyName(): string
    {
        return $this->contact?->name ?? $this->customer_name ?? ($this->type === 'purchase' ? __('সাপ্লায়ার') : __('সাধারণ কাস্টমার'));
    }

    public function partyPhone(): ?string
    {
        return $this->contact?->phone ?? $this->customer_phone;
    }

    public function profit(): float
    {
        return $this->isSale() ? round((float) $this->total - (float) $this->vat - (float) $this->shipping - (float) $this->cost_total, 2) : 0;
    }

    /** Link anyone can open (no login), used for SMS/WhatsApp sharing. */
    public function publicUrl(): string
    {
        return URL::signedRoute('invoice.public', ['invoice' => $this->id]);
    }
}
