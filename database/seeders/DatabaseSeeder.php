<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            CategorySeeder::class,
            SiteSettingSeeder::class,
            ProviderPricingSeeder::class,
            ToolRegistrySeeder::class,
            AdminUserSeeder::class,
            BlogPostSeeder::class,
        ]);
    }
}
