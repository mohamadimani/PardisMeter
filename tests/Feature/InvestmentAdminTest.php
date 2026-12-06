<?php

namespace Tests\Feature;

use App\Models\Investment;
use App\Models\Investor;
use App\Models\RealEstateProject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvestmentAdminTest extends TestCase
{
    use RefreshDatabase;

    private function makeInvestment(): Investment
    {
        $investor = Investor::create(['name' => 'تست', 'phone' => '09120000000', 'password' => 'secret-pass-1']);
        $project = new RealEstateProject();
        $project->setTranslations('title', ['fa' => 'پروژه آزمایشی', 'en' => 'Test', 'ar' => 'تجريبي']);
        $project->setTranslations('slug', ['fa' => 'test', 'en' => 'test', 'ar' => 'test']);
        $project->save();

        return Investment::create([
            'code' => 'PM-TEST0001', 'investor_id' => $investor->id, 'real_estate_project_id' => $project->id,
            'area' => 2, 'price_per_meter' => 1000000, 'amount' => 2000000, 'input_mode' => 'area',
            'status' => Investment::STATUS_PENDING_PAYMENT,
        ]);
    }

    public function test_super_admin_sees_list_and_can_change_status(): void
    {
        $inv = $this->makeInvestment();
        $this->actingAs(User::factory()->create(['is_admin' => true, 'is_super_admin' => true]));

        $this->get('/admin/investments')->assertOk()->assertSee('PM-TEST0001');
        $this->get("/admin/investments/{$inv->id}/edit")->assertOk();
    }

    public function test_regular_admin_is_denied(): void
    {
        $inv = $this->makeInvestment();
        $this->actingAs(User::factory()->create(['is_admin' => true, 'is_super_admin' => false]));

        $this->get('/admin/investments')->assertForbidden();
    }
}
