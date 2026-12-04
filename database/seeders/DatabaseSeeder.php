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

        // Fictional, noindex showcase records keep a fresh demo/staging install
        // from having an empty property catalogue. These seeders are idempotent.
        $this->call([
            PardisPropertyDemoSeeder::class,
            PardisPropertyShowcaseSeeder::class,
            PardisPropertyPresentationSeeder::class,
        ]);
    }
}
