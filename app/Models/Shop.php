<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'slug', 'phone', 'email', 'address', 'business_type', 'logo', 'plan_id', 'plan_expires_at', 'sms_balance',
    'custom_domain', 'status', 'owner_id'])]
class Shop extends Model
{
    protected function casts(): array
    {
        return ['plan_expires_at' => 'date'];
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function users()
    {
        return $this->belongsToMany(User::class)->withPivot(['is_owner', 'is_active'])->withTimestamps();
    }

    public function isExpired(): bool
    {
        return $this->plan_expires_at && $this->plan_expires_at->endOfDay()->isPast();
    }

    public function storeUrl(): string
    {
        if ($this->custom_domain) {
            return 'https://'.$this->custom_domain;
        }
        if ($root = env('STORE_ROOT_DOMAIN')) {
            return request()->getScheme().'://'.$this->slug.'.'.$root;
        }

        return url('/s/'.$this->slug);
    }
}
