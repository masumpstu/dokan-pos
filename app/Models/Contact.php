<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['shop_id', 'type', 'name', 'phone', 'email', 'address', 'photo', 'designation', 'salary', 'opening_balance', 'balance', 'note'])]
class Contact extends Model
{
    use BelongsToShop, SoftDeletes;

    public const TYPES = ['customer' => 'কাস্টমার', 'supplier' => 'সাপ্লায়ার', 'employee' => 'কর্মচারী'];

    protected function casts(): array
    {
        return ['opening_balance' => 'decimal:2', 'balance' => 'decimal:2', 'salary' => 'decimal:2'];
    }

    public function dueEntries()
    {
        return $this->hasMany(DueEntry::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function photoUrl(): ?string
    {
        return upload_url($this->photo);
    }

    /** "পাবো" (receivable) when positive, "দেবো" (payable) when negative */
    public function balanceLabel(): string
    {
        return $this->balance > 0 ? __('পাবো') : ($this->balance < 0 ? __('দেবো') : __('হিসাব সমান'));
    }
}
