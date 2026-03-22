<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Production-ready: only platform settings, categories, and admin accounts.
     * All demo/test data (businesses, clients, gigs, orders, reviews, etc.) removed.
     */
    public function run(): void
    {
        $this->call([
            PlatformSettingsSeeder::class,  // Platform configuration
            CategorySeeder::class,          // Marketplace categories
            AdminSeeder::class,             // 5 administrator accounts
        ]);
    }
}
