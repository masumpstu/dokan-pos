<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\Shop;
use App\Models\User;
use App\Support\Settings;
use App\Support\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class ShopService
{
    /** All permission names from config/dokan.php */
    public static function permissionNames(): array
    {
        $names = [];
        foreach (config('dokan.modules') as $module => $actions) {
            foreach ($actions as $a) {
                $names[] = "{$module}.{$a}";
            }
        }

        return $names;
    }

    public static function syncPermissions(): void
    {
        foreach (static::permissionNames() as $n) {
            Permission::findOrCreate($n, 'web');
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'shop';
        $slug = $base;
        $i = 1;
        while (Shop::where('slug', $slug)->exists() || in_array($slug, ['www', 'admin', 'api', 'app', 'mail'])) {
            $slug = $base.'-'.(++$i);
        }

        return $slug;
    }

    public function create(User $owner, array $data): Shop
    {
        return DB::transaction(function () use ($owner, $data) {
            $plan = Plan::where('is_active', true)->orderBy('price')->first();
            $shop = Shop::create([
                'name' => $data['name'], 'slug' => static::uniqueSlug($data['slug'] ?? 'shop-'.Str::lower(Str::random(5))),
                'phone' => $data['phone'] ?? $owner->phone, 'email' => $data['email'] ?? $owner->email,
                'address' => $data['address'] ?? null, 'business_type' => $data['business_type'] ?? null,
                'plan_id' => $plan?->id, 'plan_expires_at' => now()->addDays((int) Settings::platform('trial_days', 14)),
                'sms_balance' => $plan?->free_sms ?? 0, 'owner_id' => $owner->id, 'status' => 'active',
            ]);
            $shop->users()->attach($owner->id, ['is_owner' => true]);
            $this->createRoles($shop);
            Tenant::as($shop, fn () => $owner->assignRole('Owner'));
            if (! $owner->current_shop_id) {
                $owner->update(['current_shop_id' => $shop->id]);
            }

            return $shop;
        });
    }

    public function createRoles(Shop $shop): void
    {
        static::syncPermissions();
        $all = static::permissionNames();
        Tenant::as($shop, function () use ($shop, $all) {
            foreach (config('dokan.roles') as $name => $perms) {
                $role = Role::firstOrCreate(['name' => $name, 'guard_name' => 'web', 'shop_id' => $shop->id]);
                $list = $perms === '*' ? $all : collect($all)->filter(function ($p) use ($perms) {
                    foreach ($perms as $pat) {
                        if ($pat === $p || (str_ends_with($pat, '.*') && str_starts_with($p, substr($pat, 0, -1)))) {
                            return true;
                        }
                    }

                    return false;
                })->values()->all();
                $role->syncPermissions($list);
            }
        });
    }
}
