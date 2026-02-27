<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * DemoSeeder handles everything:
     * - 5 users (admin, manager, affiliate x2, referrer)
     * - 2 affiliate accounts + tracking codes + commission rules
     * - 8 weeks of exchange rates (USD, GBP → EUR)
     * - ~120 postback logs spread across 2 months
     * - Revenue distributions calculated per commission rules
     * - 8 weekly reports (generated status, JSON summaries)
     */
    public function run(): void
    {
        $this->call(DemoSeeder::class);
    }
}
