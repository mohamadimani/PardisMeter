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

        // One idempotent entry point prepares the public homepage for demo
        // and staging: showcase projects/units, cover art and active slider.
        $this->call(PardisPropertyHomepageSeeder::class);
    }
}
