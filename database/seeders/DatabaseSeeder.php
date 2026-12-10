<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Only reference data is seeded. Create the company and first Admin with:
     * php artisan kotakflash:install
     */
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);
    }
}
