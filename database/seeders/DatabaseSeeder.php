<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(PlatformSeeder::class);
        if (class_exists(DemoSeeder::class)) {
            $this->call(DemoSeeder::class);
        }
    }
}
