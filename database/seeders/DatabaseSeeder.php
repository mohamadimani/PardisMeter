<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Safe brand/content cleanup does not require the administrator's
        // private phone/password environment variables.
        $this->call(PardisBrandCleanupSeeder::class);
    }
}
