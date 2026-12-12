<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Services\ShopService;
use Illuminate\Database\Seeder;

/** Base data every installation needs: permissions and subscription plans. */
class PlatformSeeder extends Seeder
{
    public function run(): void
    {
        ShopService::syncPermissions();
        if (! Plan::exists()) {
            Plan::create(['name' => 'ফ্রি ট্রায়াল', 'price' => 0, 'duration_days' => 14, 'max_products' => 100, 'max_users' => 2, 'free_sms' => 20, 'sort' => 1]);
            Plan::create(['name' => 'বেসিক', 'price' => 299, 'duration_days' => 30, 'max_products' => 1000, 'max_users' => 3, 'free_sms' => 50, 'sort' => 2]);
            Plan::create(['name' => 'প্রো', 'price' => 599, 'duration_days' => 30, 'max_products' => 0, 'max_users' => 10, 'free_sms' => 150, 'sort' => 3]);
            Plan::create(['name' => 'বার্ষিক প্রো', 'price' => 5999, 'duration_days' => 365, 'max_products' => 0, 'max_users' => 0, 'free_sms' => 2000, 'sort' => 4]);
        }
    }
}
