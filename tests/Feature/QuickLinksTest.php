<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuickLinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_the_five_quick_links_to_a_super_admin(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true, 'is_super_admin' => true]));

        $this->get('/admin')->assertOk()
            ->assertSee('wm-quick-item', false)
            ->assertSee(\App\Filament\Pages\MorningReport::getUrl(), false)
            ->assertSee(\App\Filament\Resources\ClientResource::getUrl(), false);
    }

    public function test_hidden_from_admins_without_those_sections(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true, 'is_super_admin' => false]));

        $this->get('/admin')->assertOk()->assertDontSee('wm-quick-item', false);
    }
}
