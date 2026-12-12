<?php

namespace App\Models;

use App\Support\Tenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'phone', 'email', 'password', 'avatar', 'is_super_admin', 'is_active', 'current_shop_id', 'last_login_at',
    'phone_verified_at', 'email_verified_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    use HasFactory, HasRoles, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime', 'phone_verified_at' => 'datetime', 'last_login_at' => 'datetime',
            'password' => 'hashed', 'is_super_admin' => 'boolean', 'is_active' => 'boolean',
        ];
    }

    public function shops()
    {
        return $this->belongsToMany(Shop::class)->withPivot(['is_owner', 'is_active'])->withTimestamps();
    }

    public function currentShop()
    {
        return $this->belongsTo(Shop::class, 'current_shop_id');
    }

    public function isOwnerOf(?Shop $shop): bool
    {
        if (! $shop) {
            return false;
        }

        return (bool) $this->shops->firstWhere('id', $shop->id)?->pivot?->is_owner;
    }

    /** Super admin and shop owners can do everything; others need the permission in the current shop. */
    public function canDo(string $permission): bool
    {
        if ($this->is_super_admin && ! Tenant::id()) {
            return true;
        }
        $shop = Tenant::shop();
        if ($this->isOwnerOf($shop)) {
            return true;
        }
        try {
            return $this->hasPermissionTo($permission);
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function roleName(): string
    {
        $shop = Tenant::shop();
        if ($this->isOwnerOf($shop)) {
            return 'Owner';
        }

        return $this->roles->first()?->name ?? '—';
    }
}
