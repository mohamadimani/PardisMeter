<?php

namespace Tests\Feature;

use App\Models\Investment;
use App\Models\Investor;
use App\Models\RealEstateProject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvestorPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_panel_lists_paid_projects_with_progress(): void
    {
        $investor = Investor::create(['name' => 'علی', 'phone' => '09120000001', 'password' => 'secret-pass-1']);
        $project = new RealEstateProject();
        $project->setTranslations('title', ['fa' => 'برج آزمایشی', 'en' => 'Tower', 'ar' => 'برج']);
        $project->setTranslations('slug', ['fa' => 'tower', 'en' => 'tower', 'ar' => 'tower']);
        $project->construction_progress = 40;
        $project->save();
        Investment::create(['code' => 'PM-AAAA0001', 'investor_id' => $investor->id, 'real_estate_project_id' => $project->id,
            'area' => 3, 'price_per_meter' => 1000000, 'amount' => 3000000, 'input_mode' => 'area', 'status' => Investment::STATUS_PAID]);

        $this->actingAs($investor, 'investor')->get('/fa/investor/panel')
            ->assertOk()->assertSee('پروژه‌های من')->assertSee('برج آزمایشی')->assertSee('40%');
    }
}
