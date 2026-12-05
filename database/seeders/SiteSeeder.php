<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\IranianMobile;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SiteSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedAdmin();
        $this->call([
            PardisBrandCleanupSeeder::class,
            PardisPropertyHomepageSeeder::class,
        ]);
    }

    private function seedAdmin(): void
    {
        $phone = IranianMobile::normalize((string) config('pardis.admin.phone'));
        $password = (string) config('pardis.admin.password');
        $email = (string) config('pardis.admin.email');

        if (! IranianMobile::isValid($phone)) {
            throw new \RuntimeException('شماره مدیرکل را در PARDIS_ADMIN_PHONE با قالب 09xxxxxxxxx وارد کنید.');
        }

        if (mb_strlen($password) < 8) {
            throw new \RuntimeException('رمز مدیرکل باید حداقل ۸ کاراکتر باشد؛ مقدار PARDIS_ADMIN_PASSWORD را در فایل .env تنظیم کنید.');
        }

        $admin = User::query()->where('phone', $phone)->first()
            ?? User::query()->where('is_super_admin', true)->first()
            ?? User::query()->where('is_admin', true)->orderBy('id')->first()
            ?? User::query()->where('email', $email)->first();

        if (! $admin) {
            $admin = new User(['email' => $email]);
        }

        $admin->forceFill([
            'name' => 'مدیر کل پردیس متر',
            'phone' => $phone,
            'password' => Hash::make($password),
            'is_admin' => true,
            'is_super_admin' => true,
        ])->save();
    }
}
