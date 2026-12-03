<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\IranianMobile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AdminMobileLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_iranian_mobile_numbers_are_normalized(): void
    {
        $this->assertSame('09123456789', IranianMobile::normalize('۰۹۱۲۳۴۵۶۷۸۹'));
        $this->assertSame('09123456789', IranianMobile::normalize('+98 912 345 6789'));
        $this->assertSame('09123456789', IranianMobile::normalize('00989123456789'));
        $this->assertTrue(IranianMobile::isValid('09123456789'));
        $this->assertFalse(IranianMobile::isValid('091234567'));
    }

    public function test_user_can_authenticate_with_mobile_number_and_password(): void
    {
        $admin = User::factory()->create([
            'phone' => '09123456789',
            'is_admin' => true,
            'is_super_admin' => true,
        ]);

        $this->assertTrue(Auth::guard('web')->attempt([
            'phone' => IranianMobile::normalize('۰۹۱۲۳۴۵۶۷۸۹'),
            'password' => 'password',
        ]));

        $this->assertAuthenticatedAs($admin, 'web');
    }
}
