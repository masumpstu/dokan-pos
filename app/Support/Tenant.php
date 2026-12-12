<?php

namespace App\Support;

use App\Models\Shop;

/** Holds the shop the current request works on. Every shop-owned model is scoped to it. */
class Tenant
{
    protected static ?Shop $shop = null;

    public static function set(?Shop $shop): void
    {
        static::$shop = $shop;
        if (class_exists(\Spatie\Permission\PermissionRegistrar::class)) {
            app(\Spatie\Permission\PermissionRegistrar::class)->setPermissionsTeamId($shop?->id);
        }
    }

    public static function shop(): ?Shop
    {
        return static::$shop;
    }

    public static function id(): ?int
    {
        return static::$shop?->id;
    }

    /** Run a callback as a given shop, then restore the previous one (used by jobs and the storefront). */
    public static function as(Shop $shop, callable $fn)
    {
        $prev = static::$shop;
        static::set($shop);
        try {
            return $fn();
        } finally {
            static::set($prev);
        }
    }
}
